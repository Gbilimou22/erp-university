<?php
// FICHIER MAINTENABLE : app/Models/Student.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany; // <-- Ajouter HasMany

// SECTION FRANCAISE : classe Student — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'department_id',
        'registration_number',
        'first_name',
        'last_name',
        'email',
        'phone',
        'gender',
        'birth_date',
        'birth_place',
        'nationality',
        'address',
        'photo_path',
        'status',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    /**
     * Relation avec le modèle User
     */
    // SECTION FRANCAISE : methode user — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relation avec le département
     */
    // SECTION FRANCAISE : methode department — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Relation avec les inscriptions (Enrollments)
     */
    // SECTION FRANCAISE : methode enrollments — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    // SECTION FRANCAISE : methode admissions — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function admissions(): HasMany
    {
        return $this->hasMany(Admission::class);
    }

    // SECTION FRANCAISE : methode documents — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    // SECTION FRANCAISE : methode sanctions — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function sanctions(): HasMany
    {
        return $this->hasMany(DisciplinarySanction::class);
    }

    // SECTION FRANCAISE : methode certificates — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function certificates(): HasMany
    {
        return $this->hasMany(StudentCertificate::class);
    }
}
