<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany; // <-- Ajouter HasMany

/** Regroupe l’identité et le parcours administratif d’un étudiant, ses inscriptions et ses pièces. */
class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'department_id',
        'registration_number',
        'first_name',
        'last_name',
        'email',
        'phone',
        'gender',
        'birth_date',
        'birth_place',
        'nationality',
        'address',
        'photo_path',
        'status',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Department.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Enrollment.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Admission.
     */
    public function admissions(): HasMany
    {
        return $this->hasMany(Admission::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et StudentDocument.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function documentRequests(): HasMany
    {
        return $this->hasMany(StudentDocumentRequest::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et DisciplinarySanction.
     */
    public function sanctions(): HasMany
    {
        return $this->hasMany(DisciplinarySanction::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et StudentCertificate.
     */
    public function certificates(): HasMany
    {
        return $this->hasMany(StudentCertificate::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et StudentStatusEvent.
     */
    public function statusEvents(): HasMany
    {
        return $this->hasMany(StudentStatusEvent::class)->orderByDesc('effective_at');
    }
}
