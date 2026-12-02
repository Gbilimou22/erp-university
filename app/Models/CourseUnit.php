<?php
// Rôle du fichier : app/Models/CourseUnit.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Rôle de la classe : CourseUnit — encapsuler uniquement les responsabilités propres à ce domaine.
class CourseUnit extends Model
{
    use HasFactory;

    protected $fillable = [
        'faculty_id',
        'code',
        'name',
        'credits',
    ];

    /**
     * L'UE appartient à une faculté.
     */
    // Rôle de la méthode : faculty — effectue le traitement métier propre à faculty.
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * Une UE est composée de plusieurs matières (ECUE).
     */
    // Rôle de la méthode : subjects — effectue le traitement métier propre à subjects.
    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    // Rôle de la méthode : curriculumSemesters — effectue le traitement métier propre à curriculumSemesters.
    public function curriculumSemesters(): BelongsToMany
    {
        return $this->belongsToMany(CurriculumSemester::class, 'curriculum_course_units')
            ->withPivot('is_required')->withTimestamps();
    }
}
