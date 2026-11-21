<?php
// FICHIER MAINTENABLE : app/Models/CourseUnit.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// SECTION FRANCAISE : classe CourseUnit — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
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
    // SECTION FRANCAISE : methode faculty — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * Une UE est composée de plusieurs matières (ECUE).
     */
    // SECTION FRANCAISE : methode subjects — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    // SECTION FRANCAISE : methode curriculumSemesters — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function curriculumSemesters(): BelongsToMany
    {
        return $this->belongsToMany(CurriculumSemester::class, 'curriculum_course_units')
            ->withPivot('is_required')->withTimestamps();
    }
}
