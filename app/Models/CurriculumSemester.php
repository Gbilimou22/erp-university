<?php
// Rôle du fichier : app/Models/CurriculumSemester.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Rôle de la classe : CurriculumSemester — encapsuler uniquement les responsabilités propres à ce domaine.
class CurriculumSemester extends Model
{
    protected $fillable = ['curriculum_id', 'code', 'name', 'position', 'target_credits'];

    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array
    {
        return ['position' => 'integer', 'target_credits' => 'integer'];
    }

    // Rôle de la méthode : curriculum — effectue le traitement métier propre à curriculum.
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }

    // Rôle de la méthode : courseUnits — effectue le traitement métier propre à courseUnits.
    public function courseUnits(): BelongsToMany
    {
        return $this->belongsToMany(CourseUnit::class, 'curriculum_course_units')
            ->withPivot('is_required')->withTimestamps()->orderBy('course_units.code');
    }
}
