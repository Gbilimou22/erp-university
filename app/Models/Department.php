<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Représente un département et ses programmes, étudiants, cours et barèmes de frais. */
class Department extends Model
{
    use HasFactory; // <-- Assurez-vous de RETIRER HasUids ou HasUuids d'ici

    protected $fillable = [
        'faculty_id',
        'code',
        'name',
    ];

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Faculty.
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Course.
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Program.
     */
    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Student.
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et DepartmentFeeSchedule.
     */
    public function feeSchedules(): HasMany
    {
        return $this->hasMany(DepartmentFeeSchedule::class);
    }
}
