<?php

namespace App\Http\Controllers;

use App\Models\AssessmentAttempt;
use App\Models\AuditEvent;
use App\Services\AcademicScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AssessmentAntiCheatController extends Controller
{
    public function index(Request $request, AcademicScope $scope): Response
    {
        $departmentIds = $scope->isRestricted($request->user())
            ? $scope->departmentIds($request->user())
            : null;

        $attempts = AssessmentAttempt::query()
            ->with([
                'assessment:id,teacher_id,department_id,title,subject_id',
                'assessment.subject:id,code,name',
                'assessment.teacher:id,name',
                'enrollment.student:id,department_id,registration_number,first_name,last_name',
                'violations:id,attempt_id,signal,created_at',
                'reviewedBy:id,name',
            ])
            ->where('status', 'in_progress')
            ->whereNull('anti_cheat_exempted_at')
            ->whereHas('assessment', fn ($query) => $query
                ->where('anti_cheat_enabled', true)
                ->when($departmentIds !== null, fn ($query) => $query->whereIn('department_id', $departmentIds)))
            ->latest('started_at')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Admin/AssessmentAttempts/AntiCheat', [
            'attempts' => $attempts->through(fn (AssessmentAttempt $attempt) => [
                'id' => $attempt->id,
                'focus_violations' => (int) $attempt->focus_violations,
                'anti_cheat_reviewed_at' => $attempt->anti_cheat_reviewed_at?->toIso8601String(),
                'reviewed_by' => $attempt->reviewedBy?->name,
                'assessment' => [
                    'id' => $attempt->assessment->id,
                    'title' => $attempt->assessment->title,
                    'subject' => $attempt->assessment->subject->only(['code', 'name']),
                    'teacher' => $attempt->assessment->teacher->name,
                ],
                'student' => [
                    'registration_number' => $attempt->enrollment->student->registration_number,
                    'name' => trim($attempt->enrollment->student->first_name.' '.$attempt->enrollment->student->last_name),
                ],
                'signals' => $attempt->violations->map(fn ($violation) => [
                    'signal' => $violation->signal,
                    'occurred_at' => $violation->created_at?->toIso8601String(),
                ])->values(),
            ]),
        ]);
    }

    public function exempt(Request $request, AssessmentAttempt $attempt, AcademicScope $scope): RedirectResponse
    {
        $attempt->loadMissing('assessment', 'enrollment.student');
        $user = $request->user();
        $isAssessmentTeacher = $user->hasRole('teacher') && $attempt->assessment->teacher_id === $user->id;
        $isScopedManager = ($user->hasRole('admin') || $user->hasRole('department_head'))
            && $scope->allowsDepartment($user, $attempt->assessment->department_id);

        abort_unless($isAssessmentTeacher || $isScopedManager, 404);
        abort_unless($attempt->assessment->anti_cheat_enabled, 404);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        DB::transaction(function () use ($attempt, $request, $data) {
            $lockedAttempt = AssessmentAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            abort_if($lockedAttempt->status !== 'in_progress', 409, 'Seules les tentatives en cours peuvent bénéficier d’un aménagement.');
            abort_if($lockedAttempt->anti_cheat_exempted_at, 409, 'Un aménagement a déjà été enregistré pour cette tentative.');

            $reason = trim($data['reason']);
            $lockedAttempt->forceFill([
                'anti_cheat_exempted_at' => now(),
                'anti_cheat_exempted_by' => $request->user()->id,
                'anti_cheat_exemption_reason' => $reason,
            ])->save();

            AuditEvent::query()->create([
                'actor_id' => $request->user()->id,
                'action' => 'assessment.anti_cheat_exemption_granted',
                'auditable_type' => AssessmentAttempt::class,
                'auditable_id' => $lockedAttempt->id,
                'after' => ['reason' => $reason],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', 'L’aménagement anti-triche a été enregistré et journalisé.');
    }

    public function markReviewed(Request $request, AssessmentAttempt $attempt, AcademicScope $scope): RedirectResponse
    {
        $attempt->loadMissing('assessment');
        $user = $request->user();
        $isAssessmentTeacher = $user->hasRole('teacher') && $attempt->assessment->teacher_id === $user->id;
        $isScopedManager = ($user->hasRole('admin') || $user->hasRole('department_head'))
            && $scope->allowsDepartment($user, $attempt->assessment->department_id);

        abort_unless($isAssessmentTeacher || $isScopedManager, 404);
        abort_if((int) $attempt->focus_violations === 0, 409, 'Aucun signalement n’est à examiner.');

        DB::transaction(function () use ($attempt, $request) {
            $lockedAttempt = AssessmentAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            abort_if((int) $lockedAttempt->focus_violations === 0, 409, 'Aucun signalement n’est à examiner.');
            if ($lockedAttempt->anti_cheat_reviewed_at) {
                return;
            }

            $lockedAttempt->forceFill([
                'anti_cheat_reviewed_at' => now(),
                'anti_cheat_reviewed_by' => $request->user()->id,
            ])->save();

        });

        return back()->with('success', 'Le signalement a été marqué comme examiné. Aucune sanction automatique n’a été appliquée.');
    }
}
