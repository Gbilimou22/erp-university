<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Room;
use App\Models\SubjectTeacherAssignment;
use App\Models\TeacherTimetableProposal;
use App\Services\CourseEnrollmentResolver;
use App\Services\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TimetableProposalController extends Controller
{
    public function index(Request $request, CourseEnrollmentResolver $resolver): Response
    {
        $year = AcademicYear::query()->where('is_current', true)->first();
        $assignments = $year
            ? SubjectTeacherAssignment::query()
                ->with('subject:id,course_unit_id,code,name')
                ->where('teacher_id', $request->user()->id)
                ->where('academic_year_id', $year->id)
                ->get()
            : collect();

        return Inertia::render('Teacher/TimetableProposals/Index', [
            'academicYear' => $year?->only(['id', 'name']),
            'assignments' => $assignments->map(fn (SubjectTeacherAssignment $assignment) => [
                'id' => $assignment->id,
                'subject' => $assignment->subject?->only(['code', 'name']),
                'groups' => $resolver->classGroupsForAssignment($assignment, true)
                    ->map(fn ($group) => $group->only(['id', 'code', 'name']))->values(),
            ])->values(),
            'rooms' => Room::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'proposals' => TeacherTimetableProposal::query()
                ->with(['assignment.subject:id,code,name', 'classGroup:id,code,name', 'room:id,code,name'])
                ->where('teacher_id', $request->user()->id)
                ->latest()->get()
                ->map(fn (TeacherTimetableProposal $proposal) => [
                    'id' => $proposal->id,
                    'weekday' => (int) $proposal->weekday,
                    'start_time' => substr((string) $proposal->start_time, 0, 5),
                    'end_time' => substr((string) $proposal->end_time, 0, 5),
                    'status' => $proposal->status,
                    'reason' => $proposal->decision_reason,
                    'subject' => $proposal->assignment?->subject?->only(['code', 'name']),
                    'group' => $proposal->classGroup?->only(['code', 'name']),
                    'room' => $proposal->room?->only(['code', 'name']),
                ]),
        ]);
    }

    public function store(
        Request $request,
        CourseEnrollmentResolver $resolver,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $data = $request->validate([
            'assignment_id' => ['required', 'integer'],
            'class_id' => ['nullable', 'uuid'],
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')->where('is_active', true)],
            'weekday' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);
        $assignment = SubjectTeacherAssignment::query()
            ->whereKey($data['assignment_id'])
            ->where('teacher_id', $request->user()->id)
            ->whereHas('academicYear', fn ($query) => $query->where('is_current', true))
            ->firstOrFail();
        if (! empty($data['class_id'])) {
            abort_unless($resolver->classMatchesAssignmentCurriculum($assignment, $data['class_id']), 404);
        }

        TeacherTimetableProposal::query()->create([
            'subject_teacher_assignment_id' => $assignment->id,
            'teacher_id' => $request->user()->id,
            'class_id' => $data['class_id'] ?? null,
            'room_id' => $data['room_id'],
            'weekday' => $data['weekday'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
        ]);
        $notifier->toPermission(
            'scheduling.manage',
            'timetable.proposal_submitted',
            'Proposition de planning à examiner',
            'Un enseignant a soumis une proposition de créneau hebdomadaire.',
            route('admin.timetable-proposals.index'),
            null,
            $request->user()->id,
        );

        return back()->with('success', 'Proposition de créneau hebdomadaire envoyée à l’administration.');
    }
}
