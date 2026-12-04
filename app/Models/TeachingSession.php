<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Enregistre une séance d’enseignement réalisée pour une affectation enseignant-matière. */
class TeachingSession extends Model
{
    protected $fillable = [
        'subject_teacher_assignment_id',
        'recorded_by',
        'delivered_on',
        'hours',
        'topic',
    ];

    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array
    {
        return [
            'delivered_on' => 'date',
            'hours' => 'decimal:2',
        ];
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et SubjectTeacherAssignment.
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(SubjectTeacherAssignment::class, 'subject_teacher_assignment_id');
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
