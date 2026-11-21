<?php
// FICHIER MAINTENABLE : app/Models/Enrollment.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// SECTION FRANCAISE : classe Enrollment — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Enrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'faculty_id',
        'program_id',
        'class_id',
        'academic_year_id',
        'level',
        'status',
        'administrative_status',
        'pedagogical_status',
        'admission_id',
    ];

    /**
     * L'inscription appartient à un étudiant.
     */
    // SECTION FRANCAISE : methode student — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * L'inscription appartient à une faculté.
     */
    // SECTION FRANCAISE : methode faculty — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    // SECTION FRANCAISE : methode program — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    // SECTION FRANCAISE : methode classGroup — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_id');
    }

    /**
     * L'inscription appartient à une année académique.
     */
    // SECTION FRANCAISE : methode admission — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    // SECTION FRANCAISE : methode academicYear — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    // SECTION FRANCAISE : methode grades — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    // SECTION FRANCAISE : methode fees — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function fees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }
}
