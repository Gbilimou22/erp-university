<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\SubjectTeacherAssignment;
use App\Models\TeachingEvaluationCampaign;
use App\Services\CourseEnrollmentResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TeachingEvaluationController extends Controller
{
    public function index(Request $request, CourseEnrollmentResolver $resolver): Response
    {
        $student = $request->user()->student()->firstOrFail();
        $campaigns = TeachingEvaluationCampaign::query()
            ->with(['assignments.subject:id,course_unit_id,code,name', 'assignments.teacher:id,name'])
            ->whereNull('closed_at')
            ->where('opens_at', '<=', now())
            ->where('closes_at', '>', now())
            ->orderBy('closes_at')->get()
            ->map(function (TeachingEvaluationCampaign $campaign) use ($student, $resolver) {
                $assignments = $campaign->assignments->filter(function (SubjectTeacherAssignment $assignment) use ($student, $resolver) {
                    return $resolver->forAssignment($assignment)->where('student_id', $student->id)->exists();
                })->map(function (SubjectTeacherAssignment $assignment) use ($student, $campaign) {
                    return [
                        'id' => $assignment->id,
                        'subject' => $assignment->subject?->only(['code', 'name']),
                        'teacher' => $assignment->teacher?->name,
                        'submitted' => DB::table('teaching_evaluation_participations')
                            ->where('teaching_evaluation_campaign_id', $campaign->id)
                            ->where('subject_teacher_assignment_id', $assignment->id)
                            ->where('student_id', $student->id)
                            ->exists(),
                    ];
                })->values();

                return [
                    'id' => $campaign->id,
                    'title' => $campaign->title,
                    'closes_at' => $campaign->closes_at->toIso8601String(),
                    'assignments' => $assignments,
                ];
            })
            ->filter(fn (array $campaign) => $campaign['assignments']->isNotEmpty())
            ->values();

        return Inertia::render('Student/TeachingEvaluations/Index', ['campaigns' => $campaigns]);
    }

    public function store(
        Request $request,
        TeachingEvaluationCampaign $campaign,
        SubjectTeacherAssignment $assignment,
        CourseEnrollmentResolver $resolver,
    ): RedirectResponse {
        abort_unless(
            $campaign->closed_at === null && $campaign->opens_at->lte(now()) && $campaign->closes_at->gt(now()),
            404,
        );
        abort_unless($campaign->assignments()->whereKey($assignment->id)->exists(), 404);
        $data = $request->validate(['rating' => ['required', 'integer', Rule::in([1, 2, 3, 4, 5])]]);
        $student = $request->user()->student()->firstOrFail();
        $enrollment = $resolver->forAssignment($assignment)
            ->where('student_id', $student->id)->firstOrFail();

        DB::transaction(function () use ($campaign, $assignment, $enrollment, $student, $data) {
            $inserted = DB::table('teaching_evaluation_participations')->insertOrIgnore([
                'teaching_evaluation_campaign_id' => $campaign->id,
                'subject_teacher_assignment_id' => $assignment->id,
                'enrollment_id' => $enrollment->id,
                'student_id' => $student->id,
                'submitted_at' => now(),
            ]);
            if ($inserted === 0) {
                throw ValidationException::withMessages(['rating' => 'Vous avez déjà répondu à cette évaluation.']);
            }

            DB::table('teaching_evaluation_responses')->insert([
                'teaching_evaluation_campaign_id' => $campaign->id,
                'subject_teacher_assignment_id' => $assignment->id,
                'rating' => $data['rating'],
            ]);
        });

        return back()->with('success', 'Votre évaluation anonyme a été enregistrée.');
    }
}
