<?php
// FICHIER MAINTENABLE : app/Models/Enrollment.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * L'inscription appartient à une faculté.
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_id');
    }

    /**
     * L'inscription appartient à une année académique.
     */
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }
}
