<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Définit une évaluation créée pour une matière, une année universitaire et un enseignant. */
class Assessment extends Model
{
    protected $fillable = [
        'teacher_id', 'subject_id', 'department_id', 'academic_year_id', 'title', 'instructions',
        'type', 'starts_at', 'ends_at', 'duration_minutes', 'anti_cheat_enabled', 'status', 'launched_at',
    ];

    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'launched_at' => 'datetime', 'anti_cheat_enabled' => 'boolean'];
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function teacher(): BelongsTo { return $this->belongsTo(User::class, 'teacher_id'); }
    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Subject.
     */
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Department.
     */
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et AcademicYear.
     */
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    /**
     * Expose une relation un-à-plusieurs entre ce modèle et AssessmentQuestion.
     */
    public function questions(): HasMany { return $this->hasMany(AssessmentQuestion::class)->orderBy('position'); }
    /**
     * Expose une relation un-à-plusieurs entre ce modèle et AssessmentAttempt.
     */
    public function attempts(): HasMany { return $this->hasMany(AssessmentAttempt::class); }
}
