<?php
// FICHIER MAINTENABLE : app/Models/AcademicYear.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

// SECTION FRANCAISE : classe AcademicYear — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class AcademicYear extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'start_date',
        'end_date',
        'is_current',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_current' => 'boolean',
    ];

    /**
     * Une année académique regroupe plusieurs inscriptions.
     */
    // SECTION FRANCAISE : methode enrollments — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Une année académique contient plusieurs notes enregistrées.
     */
    // SECTION FRANCAISE : methode grades — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function grades(): HasManyThrough
    {
        return $this->hasManyThrough(Grade::class, Enrollment::class, 'academic_year_id', 'enrollment_id', 'id', 'id');
    }

    // SECTION FRANCAISE : methode curricula — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function curricula(): HasMany
    {
        return $this->hasMany(Curriculum::class);
    }
}
