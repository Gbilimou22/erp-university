<?php
// Rôle du fichier : app/Models/ClassGroup.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Rôle de la classe : ClassGroup — encapsuler uniquement les responsabilités propres à ce domaine.
class ClassGroup extends Model
{
    use HasUuids;

    protected $table = 'classes';

    protected $fillable = [
        'program_id',
        'academic_year_id',
        'code',
        'name',
        'level',
        'level_code',
        'capacity',
    ];

    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array
    {
        return ['level' => 'integer', 'capacity' => 'integer'];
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

    // Rôle de la méthode : enrollments — effectue le traitement métier propre à enrollments.
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'class_id');
    }
}
