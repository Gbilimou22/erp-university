<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Représente un semestre d’un cursus et les unités de cours qui le composent. */
class CurriculumSemester extends Model
{
    protected $fillable = ['curriculum_id', 'code', 'name', 'position', 'target_credits'];

    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array
    {
        return ['position' => 'integer', 'target_credits' => 'integer'];
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Curriculum.
     */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }

    /**
     * Expose une relation plusieurs-à-plusieurs entre ce modèle et CourseUnit.
     */
    public function courseUnits(): BelongsToMany
    {
        return $this->belongsToMany(CourseUnit::class, 'curriculum_course_units')
            ->withPivot('is_required')->withTimestamps()->orderBy('course_units.code');
    }
}
