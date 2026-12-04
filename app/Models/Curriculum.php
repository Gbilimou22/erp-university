<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Définit le cursus d’un programme pour une année universitaire, organisé en semestres. */
class Curriculum extends Model
{
    use HasUuids;

    protected $fillable = ['program_id', 'academic_year_id', 'name', 'version'];

    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Program.
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et AcademicYear.
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et CurriculumSemester.
     */
    public function semesters(): HasMany
    {
        return $this->hasMany(CurriculumSemester::class)->orderBy('position');
    }
}
