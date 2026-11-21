<?php
// FICHIER MAINTENABLE : app/Models/Curriculum.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Curriculum extends Model
{
    use HasUuids;

    protected $fillable = ['program_id', 'academic_year_id', 'name', 'version'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(CurriculumSemester::class)->orderBy('position');
    }
}
