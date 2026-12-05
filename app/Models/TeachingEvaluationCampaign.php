<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TeachingEvaluationCampaign extends Model
{
    protected $fillable = ['academic_year_id', 'created_by', 'title', 'opens_at', 'closes_at', 'closed_at'];

    protected function casts(): array
    {
        return ['opens_at' => 'datetime', 'closes_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function assignments(): BelongsToMany
    {
        return $this->belongsToMany(
            SubjectTeacherAssignment::class,
            'teaching_evaluation_campaign_assignments',
            'teaching_evaluation_campaign_id',
            'subject_teacher_assignment_id'
        );
    }
}
