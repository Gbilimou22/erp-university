<?php
// FICHIER MAINTENABLE : app/Models/CurriculumSemester.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// SECTION FRANCAISE : classe CurriculumSemester — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class CurriculumSemester extends Model
{
    protected $fillable = ['curriculum_id', 'code', 'name', 'position', 'target_credits'];

    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array
    {
        return ['position' => 'integer', 'target_credits' => 'integer'];
    }

    // SECTION FRANCAISE : methode curriculum — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }

    // SECTION FRANCAISE : methode courseUnits — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function courseUnits(): BelongsToMany
    {
        return $this->belongsToMany(CourseUnit::class, 'curriculum_course_units')
            ->withPivot('is_required')->withTimestamps()->orderBy('course_units.code');
    }
}
