<?php
// FICHIER MAINTENABLE : app/Models/Subject.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// SECTION FRANCAISE : classe Subject — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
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
    // SECTION FRANCAISE : methode courseUnit — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function courseUnit(): BelongsTo
    {
        return $this->belongsTo(CourseUnit::class);
    }

    // SECTION FRANCAISE : methode department — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * La matière possède plusieurs notes attribuées.
     */
    // SECTION FRANCAISE : methode grades — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    // SECTION FRANCAISE : methode teachers — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'subject_teacher_assignments', 'subject_id', 'teacher_id')
            ->withPivot('academic_year_id')->withTimestamps();
    }

    // SECTION FRANCAISE : methode teacherAssignments — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function teacherAssignments(): HasMany
    {
        return $this->hasMany(SubjectTeacherAssignment::class);
    }
}
