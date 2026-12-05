<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\TeachingEvaluationCampaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TeachingEvaluationController extends Controller
{
    public function index(Request $request): Response
    {
        $campaigns = TeachingEvaluationCampaign::query()
            ->with(['assignments.subject:id,code,name', 'assignments.teacher:id,name'])
            ->whereHas('assignments', fn ($query) => $query->where('teacher_id', $request->user()->id))
            ->where(function ($query) {
                $query->whereNotNull('closed_at')->orWhere('closes_at', '<=', now());
            })
            ->latest('closes_at')->get()
            ->map(fn (TeachingEvaluationCampaign $campaign) => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'closed_at' => ($campaign->closed_at ?? $campaign->closes_at)->toIso8601String(),
                'assignments' => $campaign->assignments
                    ->where('teacher_id', $request->user()->id)
                    ->map(fn ($assignment) => [
                        'id' => $assignment->id,
                        'subject' => $assignment->subject?->only(['code', 'name']),
                        'aggregate' => $this->aggregate($campaign, $assignment->id),
                    ])->values(),
            ]);

        return Inertia::render('Teacher/TeachingEvaluations/Index', ['campaigns' => $campaigns]);
    }

    private function aggregate(TeachingEvaluationCampaign $campaign, int $assignmentId): array
    {
        $ratings = DB::table('teaching_evaluation_responses')
            ->where('teaching_evaluation_campaign_id', $campaign->id)
            ->where('subject_teacher_assignment_id', $assignmentId)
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
