<?php
// Rôle du fichier : app/Models/Subject.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Rôle de la classe : Subject — encapsuler uniquement les responsabilités propres à ce domaine.
class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_unit_id',
        'department_id',
        'code',
        'name',
        'coefficient',
        'hours_cm',
        'hours_td',
        'hours_tp',
    ];

    /**
     * La matière appartient à une Unité d'Enseignement.
     */
    // Rôle de la méthode : courseUnit — effectue le traitement métier propre à courseUnit.
    public function courseUnit(): BelongsTo
    {
        return $this->belongsTo(CourseUnit::class);
    }

    // Rôle de la méthode : department — effectue le traitement métier propre à department.
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * La matière possède plusieurs notes attribuées.
     */
    // Rôle de la méthode : grades — effectue le traitement métier propre à grades.
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    // Rôle de la méthode : teachers — effectue le traitement métier propre à teachers.
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'subject_teacher_assignments', 'subject_id', 'teacher_id')
            ->withPivot('academic_year_id')->withTimestamps();
    }

    // Rôle de la méthode : teacherAssignments — effectue le traitement métier propre à teacherAssignments.
    public function teacherAssignments(): HasMany
    {
        return $this->hasMany(SubjectTeacherAssignment::class);
    }
}
