<?php
// FICHIER MAINTENABLE : app/Models/Curriculum.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// SECTION FRANCAISE : classe Curriculum — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Curriculum extends Model
{
    use HasUuids;

    protected $fillable = ['program_id', 'academic_year_id', 'name', 'version'];

    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    // SECTION FRANCAISE : methode program — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    // SECTION FRANCAISE : methode academicYear — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    // SECTION FRANCAISE : methode semesters — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function semesters(): HasMany
    {
        return $this->hasMany(CurriculumSemester::class)->orderBy('position');
    }
}
