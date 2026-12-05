<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SubjectTeacherAssignment;
use App\Models\TeachingEvaluationCampaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TeachingEvaluationCampaignController extends Controller
{
    public function index(): Response
    {
        $campaigns = TeachingEvaluationCampaign::query()
            ->with(['assignments.subject:id,code,name', 'assignments.teacher:id,name'])
            ->withCount('assignments')
            ->latest()->get()
            ->map(function (TeachingEvaluationCampaign $campaign) {
                $closed = $campaign->closed_at !== null || $campaign->closes_at->isPast();
                return [
                    'id' => $campaign->id,
                    'title' => $campaign->title,
                    'opens_at' => $campaign->opens_at->toIso8601String(),
                    'closes_at' => $campaign->closes_at->toIso8601String(),
                    'closed' => $closed,
                    'assignments' => $campaign->assignments->map(fn (SubjectTeacherAssignment $assignment) => [
                        'id' => $assignment->id,
                        'subject' => $assignment->subject?->only(['code', 'name']),
                        'teacher' => $assignment->teacher?->name,
                        'aggregate' => $closed ? $this->aggregate($campaign, $assignment) : null,
                    ])->values(),
                ];
            });

        return Inertia::render('Admin/TeachingEvaluations/Index', [
            'campaigns' => $campaigns,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name']),
            'assignments' => SubjectTeacherAssignment::query()
                ->with(['subject:id,code,name', 'teacher:id,name'])
                ->orderByDesc('academic_year_id')->get()
                ->map(fn (SubjectTeacherAssignment $assignment) => [
                    'id' => $assignment->id,
                    'academic_year_id' => $assignment->academic_year_id,
                    'subject' => $assignment->subject?->only(['code', 'name']),
                    'teacher' => $assignment->teacher?->name,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
            'assignment_ids' => ['required', 'array', 'min:1'],
            'assignment_ids.*' => ['required', 'integer', 'distinct', 'exists:subject_teacher_assignments,id'],
        ]);

        $assignmentCount = SubjectTeacherAssignment::query()
            ->where('academic_year_id', $data['academic_year_id'])
            ->whereIn('id', $data['assignment_ids'])
            ->count();
        if ($assignmentCount !== count($data['assignment_ids'])) {
            throw ValidationException::withMessages([
                'assignment_ids' => 'Toutes les matières sélectionnées doivent appartenir à l’année universitaire choisie.',
            ]);
        }

        DB::transaction(function () use ($data, $request) {
            $campaign = TeachingEvaluationCampaign::query()->create([
                'academic_year_id' => $data['academic_year_id'],
                'created_by' => $request->user()->id,
                'title' => trim($data['title']),
                'opens_at' => $data['opens_at'],
                'closes_at' => $data['closes_at'],
            ]);
            $campaign->assignments()->sync($data['assignment_ids']);
        });

        return back()->with('success', 'Campagne d’évaluation créée.');
    }

    public function close(TeachingEvaluationCampaign $campaign): RedirectResponse
    {
        if ($campaign->closed_at === null) {
            $campaign->update(['closed_at' => now()]);
        }

        return back()->with('success', 'Campagne clôturée; ses résultats agrégés sont maintenant disponibles.');
    }

    private function aggregate(TeachingEvaluationCampaign $campaign, SubjectTeacherAssignment $assignment): array
    {
        $ratings = DB::table('teaching_evaluation_responses')
            ->where('teaching_evaluation_campaign_id', $campaign->id)
            ->where('subject_teacher_assignment_id', $assignment->id)
            ->select('rating', DB::raw('COUNT(*) as total'))
            ->groupBy('rating')
            ->pluck('total', 'rating');
        $total = (int) $ratings->sum();
        $weightedTotal = $ratings->map(fn ($count, $rating) => (int) $count * (int) $rating)->sum();

        return [
            'responses' => $total,
            'average' => $total > 0 ? round($weightedTotal / $total, 2) : null,
            'ratings' => collect(range(1, 5))->map(fn (int $rating) => [
                'rating' => $rating,
                'count' => (int) ($ratings[$rating] ?? 0),
            ])->values(),
        ];
    }
}
