<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Stocke une note d’inscription et sa matière, son évaluation, son auteur et son état de publication. */
class Grade extends Model
{
    use HasFactory;

    protected $fillable = [
        'enrollment_id',
        'subject_id',
        'score',
        'type',
        'assessment_label',
        'assessment_id',
        'entered_by',
        'status',
        'published_by',
        'published_at',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'published_at' => 'datetime',
    ];

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Enrollment.
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Subject.
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Assessment.
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
