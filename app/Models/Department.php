<?php
// FICHIER MAINTENABLE : app/Models/Department.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// SECTION FRANCAISE : classe Department — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Department extends Model
{
    use HasFactory; // <-- Assurez-vous de RETIRER HasUids ou HasUuids d'ici

    protected $fillable = [
        'faculty_id',
        'code',
        'name',
    ];

    // SECTION FRANCAISE : methode faculty — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    // SECTION FRANCAISE : methode courses — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    // SECTION FRANCAISE : methode programs — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    // SECTION FRANCAISE : methode students — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    // SECTION FRANCAISE : methode feeSchedules — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function feeSchedules(): HasMany
    {
        return $this->hasMany(DepartmentFeeSchedule::class);
    }
}
