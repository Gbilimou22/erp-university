<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Représente l’inscription d’un étudiant à un programme pour une année, avec son groupe, ses notes et ses frais. */
class Enrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'faculty_id',
        'program_id',
        'class_id',
        'academic_year_id',
        'level',
        'status',
        'administrative_status',
        'pedagogical_status',
        'admission_id',
        'cancellation_reason',
        'cancelled_at',
    ];

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Student.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Faculty.
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Program.
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et ClassGroup.
     */
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_id');
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Admission.
     */
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et AcademicYear.
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Grade.
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et StudentFee.
     */
    public function fees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et StudentStatusEvent.
     */
    public function statusEvents(): HasMany
    {
        return $this->hasMany(StudentStatusEvent::class);
    }
}
