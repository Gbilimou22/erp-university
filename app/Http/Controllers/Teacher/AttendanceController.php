<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\TeachingAttendanceSession;
use App\Models\TimetableEntry;
use App\Services\CourseEnrollmentResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request, CourseEnrollmentResolver $enrollments): Response
    {
        $year = AcademicYear::query()->where('is_current', true)->first();
        $entries = $year
            ? TimetableEntry::query()
                ->with(['assignment.subject:id,course_unit_id,code,name', 'classGroup:id,code,name'])
                ->whereHas('assignment', fn ($query) => $query
                    ->where('teacher_id', $request->user()->id)
                    ->where('academic_year_id', $year->id))
                ->orderBy('weekday')->orderBy('start_time')->get()
            : collect();

        $entry = $entries->firstWhere('id', $request->integer('entry_id')) ?? $entries->first();
        $sessionDate = (string) $request->input('session_date', now()->toDateString());
        $dateIsValid = $entry !== null
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $sessionDate) === 1
            && $sessionDate <= now()->toDateString()
            && $sessionDate >= $year->start_date->toDateString()
            && $sessionDate <= $year->end_date->toDateString()
            && (int) date('N', strtotime($sessionDate)) === (int) $entry->weekday;

        $session = $dateIsValid
            ? TeachingAttendanceSession::query()
                ->with('records.enrollment.student:id,registration_number,first_name,last_name')
                ->where('timetable_entry_id', $entry->id)
                ->whereDate('session_date', $sessionDate)
                ->first()
            : null;
        $students = $dateIsValid
            ? $enrollments->forAssignment($entry->assignment, $entry->class_id)->get()
                ->map(fn ($enrollment) => [
                    'id' => $enrollment->id,
                    'registration_number' => $enrollment->student->registration_number,
                    'name' => trim($enrollment->student->first_name.' '.$enrollment->student->last_name),
                    'status' => $session?->records->firstWhere('enrollment_id', $enrollment->id)?->status ?? 'present',
                    'justification' => $session?->records->firstWhere('enrollment_id', $enrollment->id)?->justification,
                ])->values()
            : collect();

        return Inertia::render('Teacher/Attendance/Index', [
            'academicYear' => $year?->only(['id', 'name']),
            'entries' => $entries->map(fn (TimetableEntry $item) => [
                'id' => $item->id,
                'weekday' => (int) $item->weekday,
                'start_time' => substr((string) $item->start_time, 0, 5),
                'end_time' => substr((string) $item->end_time, 0, 5),
                'subject' => $item->assignment?->subject?->only(['code', 'name']),
                'group' => $item->classGroup?->only(['code', 'name']),
            ])->values(),
            'selectedEntryId' => $entry?->id,
            'sessionDate' => $sessionDate,
            'dateIsValid' => $dateIsValid,
            'session' => $session ? [
                'id' => $session->id,
                'closed_at' => $session->closed_at?->toIso8601String(),
            ] : null,
            'students' => $students,
        ]);
    }

    public function store(Request $request, TimetableEntry $entry, CourseEnrollmentResolver $enrollments): RedirectResponse
    {
        $entry = TimetableEntry::query()
            ->with('assignment')
            ->whereKey($entry->id)
            ->whereHas('assignment', fn ($query) => $query
                ->where('teacher_id', $request->user()->id)
                ->whereHas('academicYear', fn ($year) => $year->where('is_current', true)))
            ->firstOrFail();

        $data = $request->validate([
            'session_date' => ['required', 'date', 'before_or_equal:today'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.enrollment_id' => ['required', 'integer', 'distinct', 'exists:enrollments,id'],
            'records.*.status' => ['required', Rule::in(['present', 'absent', 'late', 'justified'])],
            'records.*.justification' => ['nullable', 'string', 'max:1000'],
        ]);

        $year = AcademicYear::query()->findOrFail($entry->assignment->academic_year_id);
        $date = $data['session_date'];
        if ($date < $year->start_date->toDateString()
            || $date > $year->end_date->toDateString()
            || (int) date('N', strtotime($date)) !== (int) $entry->weekday) {
            throw ValidationException::withMessages([
                'session_date' => 'La date doit appartenir à l’année universitaire et correspondre au jour de ce créneau.',
            ]);
        }

        $existingSession = TeachingAttendanceSession::query()
            ->with('records:id,teaching_attendance_session_id,enrollment_id')
            ->where('timetable_entry_id', $entry->id)
            ->whereDate('session_date', $date)
            ->first();
        if ($existingSession?->closed_at !== null) {
            throw ValidationException::withMessages([
                'session_date' => 'Cet appel est clôturé. Une correction doit être demandée à un responsable.',
            ]);
        }

        $eligibleIds = $existingSession?->records->isNotEmpty()
            ? $existingSession->records->pluck('enrollment_id')->map(fn ($id) => (int) $id)->all()
            : $enrollments->forAssignment($entry->assignment, $entry->class_id)
                ->pluck('id')->map(fn ($id) => (int) $id)->all();
        $providedIds = collect($data['records'])->pluck('enrollment_id')->map(fn ($id) => (int) $id)->all();
        sort($eligibleIds);
        sort($providedIds);
        if ($eligibleIds !== $providedIds) {
            throw ValidationException::withMessages([
                'records' => 'La liste de présence doit contenir exactement les étudiants actifs du cours.',
            ]);
        }

        foreach ($data['records'] as $index => $record) {
            if ($record['status'] === 'justified' && trim((string) ($record['justification'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    "records.$index.justification" => 'Indiquez le motif de l’absence justifiée.',
                ]);
            }
        }

        DB::transaction(function () use ($data, $entry, $request) {
            $session = TeachingAttendanceSession::query()->firstOrCreate(
                ['timetable_entry_id' => $entry->id, 'session_date' => $data['session_date']],
                ['created_by' => $request->user()->id],
            );
            $session = TeachingAttendanceSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();
            if ($session->closed_at !== null) {
                throw ValidationException::withMessages([
                    'session_date' => 'Cet appel est clôturé. Une correction doit être demandée à un responsable.',
                ]);
            }

            foreach ($data['records'] as $record) {
                $session->records()->updateOrCreate(
                    ['enrollment_id' => $record['enrollment_id']],
                    [
                        'status' => $record['status'],
                        'justification' => $record['status'] === 'justified' ? trim($record['justification']) : null,
                        'recorded_by' => $request->user()->id,
                    ],
                );
            }
        });

        return back()->with('success', 'Appel enregistré. Vous pouvez encore le modifier avant sa clôture.');
    }

    public function close(Request $request, TeachingAttendanceSession $session): RedirectResponse
    {
        $session = TeachingAttendanceSession::query()
            ->with('timetableEntry.assignment')
            ->whereKey($session->id)
            ->whereHas('timetableEntry.assignment', fn ($query) => $query->where('teacher_id', $request->user()->id))
            ->firstOrFail();

        if ($session->records()->doesntExist()) {
            throw ValidationException::withMessages(['session' => 'Enregistrez l’appel avant de le clôturer.']);
        }

        if ($session->closed_at === null) {
            $session->update(['closed_at' => now(), 'closed_by' => $request->user()->id]);
        }

        return back()->with('success', 'Appel clôturé. Toute correction ultérieure doit être motivée et auditée.');
    }
}
