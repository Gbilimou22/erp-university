<?php
// FICHIER MAINTENABLE : app/Models/Faculty.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

// SECTION FRANCAISE : classe Faculty — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Faculty extends Model
{
    use HasFactory;

    protected $fillable = [
        'campus_id',
        'code',
        'name',
        'description',
    ];

    /**
     * La faculté appartient à un campus.
     */
    // SECTION FRANCAISE : methode campus — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * Une faculté possède plusieurs départements.
     */
    // SECTION FRANCAISE : methode departments — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    /**
     * La faculté possède plusieurs inscriptions d'étudiants.
     */
    // SECTION FRANCAISE : methode enrollments — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Les étudiants rattachés à la faculté via leurs inscriptions.
     */
    // SECTION FRANCAISE : methode students — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function students(): HasManyThrough
    {
        return $this->hasManyThrough(Student::class, Enrollment::class, 'faculty_id', 'id', 'id', 'student_id');
    }

    /**
     * La faculté possède plusieurs unités d'enseignement (UE).
     */
    // SECTION FRANCAISE : methode courseUnits — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function courseUnits(): HasMany
    {
        return $this->hasMany(CourseUnit::class);
    }

    // SECTION FRANCAISE : methode faculties — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function faculties()
{
    return $this->hasMany(Faculty::class);
}
}
