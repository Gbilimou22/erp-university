<?php
// FICHIER MAINTENABLE : app/Models/ClassGroup.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// SECTION FRANCAISE : classe ClassGroup — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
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

    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array
    {
        return ['level' => 'integer', 'capacity' => 'integer'];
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

    // SECTION FRANCAISE : methode enrollments — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'class_id');
    }
}
