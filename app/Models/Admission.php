<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\AdmissionDocument;

/** Représente une candidature et son cheminement de revue, de décision et de rattachement à un étudiant. */
class Admission extends Model
{
    use HasFactory;

    protected $fillable = [
        'candidate_first_name', 'candidate_last_name', 'email', 'phone',
        'birth_date', 'birth_place', 'desired_program_id', 'desired_level',
        'status', 'decision', 'decision_reason', 'decided_by', 'decided_at', 'student_id',
        'department_review_status', 'department_review_reason', 'department_reviewed_by', 'department_reviewed_at',
    ];

    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'decided_at' => 'datetime',
            'department_reviewed_at' => 'datetime',
        ];
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Program.
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'desired_program_id');
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function departmentReviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'department_reviewed_by');
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Student.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et AdmissionDocument.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(AdmissionDocument::class);
    }
}
