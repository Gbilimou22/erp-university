<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\ClassGroup;
use App\Models\TeacherTimetableProposal;
use App\Models\TimetableEntry;
use App\Services\TimetableConflictChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TimetableProposalController extends Controller
{
    public function index(): Response
    {
        $proposals = TeacherTimetableProposal::query()
            ->with([
                'assignment.subject:id,code,name',
                'assignment.academicYear:id,name',
                'teacher:id,name',
                'classGroup:id,code,name',
                'room:id,code,name',
            ])
            ->where('status', 'pending')->oldest()
            ->get()
            ->map(fn (TeacherTimetableProposal $proposal) => [
                'id' => $proposal->id,
                'weekday' => (int) $proposal->weekday,
                'start_time' => substr((string) $proposal->start_time, 0, 5),
                'end_time' => substr((string) $proposal->end_time, 0, 5),
                'subject' => $proposal->assignment?->subject?->only(['code', 'name']),
                'academic_year' => $proposal->assignment?->academicYear?->name,
                'teacher' => $proposal->teacher?->name,
                'group' => $proposal->classGroup?->only(['code', 'name']),
                'room' => $proposal->room?->only(['code', 'name']),
            ]);

        return Inertia::render('Admin/TimetableProposals/Index', ['proposals' => $proposals]);
    }

    public function decide(
        Request $request,
        TeacherTimetableProposal $proposal,
        TimetableConflictChecker $checker,
    ): RedirectResponse {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'reason' => ['nullable', 'string', 'max:1000', 'required_if:decision,rejected'],
        ]);

        DB::transaction(function () use ($request, $proposal, $checker, $data) {
            $lockedProposal = TeacherTimetableProposal::query()
                ->with(['assignment.subject.courseUnit', 'assignment.teacher'])
                ->whereKey($proposal->id)->lockForUpdate()->firstOrFail();
            if ($lockedProposal->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'Cette proposition a déjà été traitée.']);
            }

            if ($data['decision'] === 'approved') {
                $classGroup = $lockedProposal->class_id
                    ? ClassGroup::query()->findOrFail($lockedProposal->class_id)
                    : null;
                abort_unless($lockedProposal->assignment->teacher->is_active, 404);
                $checker->assertClassCompatible($lockedProposal->assignment, $classGroup);
                $checker->assertNoConflicts(
                    $lockedProposal->assignment,
                    $classGroup,
                    (int) $lockedProposal->room_id,
                    (int) $lockedProposal->weekday,
                    substr((string) $lockedProposal->start_time, 0, 5),
                    substr((string) $lockedProposal->end_time, 0, 5),
                );
                TimetableEntry::query()->create([
                    'subject_teacher_assignment_id' => $lockedProposal->subject_teacher_assignment_id,
                    'class_id' => $lockedProposal->class_id,
                    'room_id' => $lockedProposal->room_id,
                    'weekday' => $lockedProposal->weekday,
                    'start_time' => $lockedProposal->start_time,
                    'end_time' => $lockedProposal->end_time,
                ]);
            }

            $before = ['status' => $lockedProposal->status];
            $lockedProposal->update([
                'status' => $data['decision'],
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
                'decision_reason' => $data['reason'] ?? null,
            ]);
            AuditEvent::query()->create([
                'actor_id' => $request->user()->id,
                'action' => 'timetable.proposal_'.$data['decision'],
                'auditable_type' => TeacherTimetableProposal::class,
                'auditable_id' => $lockedProposal->id,
                'before' => $before,
                'after' => [
                    'status' => $lockedProposal->status,
                    'reason' => $lockedProposal->decision_reason,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', $data['decision'] === 'approved'
            ? 'Proposition approuvée et ajoutée au planning hebdomadaire.'
            : 'Proposition refusée.');
    }
}
