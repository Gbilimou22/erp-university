<?php
// Rôle du fichier : app/Models/Enrollment.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Rôle de la classe : Enrollment — encapsuler uniquement les responsabilités propres à ce domaine.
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
        'cancellation_reason',
        'cancelled_at',
    ];

    /**
     * L'inscription appartient à un étudiant.
     */
    // Rôle de la méthode : student — effectue le traitement métier propre à student.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * L'inscription appartient à une faculté.
     */
    // Rôle de la méthode : faculty — effectue le traitement métier propre à faculty.
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    // Rôle de la méthode : program — effectue le traitement métier propre à program.
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    // Rôle de la méthode : classGroup — effectue le traitement métier propre à classGroup.
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_id');
    }

    /**
     * L'inscription appartient à une année académique.
     */
    // Rôle de la méthode : admission — effectue le traitement métier propre à admission.
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    // Rôle de la méthode : academicYear — effectue le traitement métier propre à academicYear.
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    // Rôle de la méthode : grades — effectue le traitement métier propre à grades.
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    // Rôle de la méthode : fees — effectue le traitement métier propre à fees.
    public function fees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }

    public function statusEvents(): HasMany
    {
        return $this->hasMany(StudentStatusEvent::class);
    }
}
