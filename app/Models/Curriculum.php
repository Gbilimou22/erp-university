<?php
// Rôle du fichier : app/Models/Curriculum.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Rôle de la classe : Curriculum — encapsuler uniquement les responsabilités propres à ce domaine.
class Curriculum extends Model
{
    use HasUuids;

    protected $fillable = ['program_id', 'academic_year_id', 'name', 'version'];

    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    // Rôle de la méthode : program — effectue le traitement métier propre à program.
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    // Rôle de la méthode : academicYear — effectue le traitement métier propre à academicYear.
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    // Rôle de la méthode : semesters — effectue le traitement métier propre à semesters.
    public function semesters(): HasMany
    {
        return $this->hasMany(CurriculumSemester::class)->orderBy('position');
    }
}
