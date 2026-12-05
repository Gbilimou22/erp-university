<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\TeachingAttendanceRecord;
use App\Models\TeachingAttendanceSession;
use App\Services\AcademicScope;
use App\Services\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceCorrectionController extends Controller
{
    public function index(Request $request, AcademicScope $scope): Response
    {
        $departmentIds = $scope->isRestricted($request->user())
            ? $scope->departmentIds($request->user())
            : null;
        $query = TeachingAttendanceSession::query()
            ->with([
                'timetableEntry.assignment.subject:id,code,name',
                'timetableEntry.classGroup:id,code,name',
                'records' => fn ($records) => $records
                    ->when($departmentIds !== null, fn ($query) => $query->whereHas(
                        'enrollment.student',
                        fn ($students) => $students->whereIn('department_id', $departmentIds),
                    ))
                    ->with('enrollment.student:id,department_id,registration_number,first_name,last_name'),
            ])
            ->whereNotNull('closed_at')
            ->latest('session_date');

        if ($departmentIds !== null) {
            $query->whereHas('records.enrollment.student', fn ($students) => $students->whereIn('department_id', $departmentIds));
        }

        $sessions = $query->paginate(20)->withQueryString();

        return Inertia::render('Admin/AttendanceCorrections/Index', [
            'sessions' => $sessions->through(fn (TeachingAttendanceSession $session) => [
                'id' => $session->id,
                'date' => $session->session_date->toDateString(),
                'closed_at' => $session->closed_at?->toIso8601String(),
                'subject' => $session->timetableEntry?->assignment?->subject?->only(['code', 'name']),
                'group' => $session->timetableEntry?->classGroup?->only(['code', 'name']),
                'records' => $session->records->map(fn (TeachingAttendanceRecord $record) => [
                    'id' => $record->id,
                    'status' => $record->status,
                    'justification' => $record->justification,
                    'student' => [
                        'registration_number' => $record->enrollment?->student?->registration_number,
                        'name' => trim(($record->enrollment?->student?->first_name ?? '').' '.($record->enrollment?->student?->last_name ?? '')),
                    ],
                ])->values(),
            ]),
        ]);
    }

    public function update(
        Request $request,
        TeachingAttendanceRecord $record,
        AcademicScope $scope,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $record->loadMissing('attendanceSession', 'enrollment.student');
        abort_unless($record->attendanceSession?->closed_at !== null, 404);
        abort_unless($scope->allowsDepartment($request->user(), $record->enrollment?->student?->department_id), 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(['present', 'absent', 'late', 'justified'])],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $record, $data, $notifier) {
            $lockedRecord = TeachingAttendanceRecord::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $lockedRecord->loadMissing('enrollment.student.user');
            $before = [
                'status' => $lockedRecord->status,
                'justification' => $lockedRecord->justification,
            ];
            $lockedRecord->update([
                'status' => $data['status'],
                'justification' => $data['status'] === 'justified' ? trim($data['reason']) : null,
                'corrected_by' => $request->user()->id,
                'correction_reason' => trim($data['reason']),
            ]);

            AuditEvent::query()->create([
                'actor_id' => $request->user()->id,
                'action' => 'attendance.corrected',
                'auditable_type' => TeachingAttendanceRecord::class,
                'auditable_id' => $lockedRecord->id,
                'before' => $before,
                'after' => [
                    'status' => $lockedRecord->status,
                    'justification' => $lockedRecord->justification,
                    'reason' => trim($data['reason']),
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            $statusLabel = match ($lockedRecord->status) {
                'present' => 'présent',
                'absent' => 'absent',
                'late' => 'en retard',
                'justified' => 'absence justifiée',
            };
            $notifier->toUser(
                $lockedRecord->enrollment?->student?->user,
                'attendance.corrected',
                'Présence mise à jour',
                "Votre présence a été corrigée : {$statusLabel}. Consultez votre relevé de présence.",
                route('student.attendance.index'),
            );
        });

        return back()->with('success', 'Présence corrigée et correction ajoutée au journal d’audit.');
    }
}
