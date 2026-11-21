<?php
// Rôle du fichier : app/Models/Faculty.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

// Rôle de la classe : Faculty — encapsuler uniquement les responsabilités propres à ce domaine.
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
    // Rôle de la méthode : campus — effectue le traitement métier propre à campus.
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * Une faculté possède plusieurs départements.
     */
    // Rôle de la méthode : departments — effectue le traitement métier propre à departments.
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    /**
     * La faculté possède plusieurs inscriptions d'étudiants.
     */
    // Rôle de la méthode : enrollments — effectue le traitement métier propre à enrollments.
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Les étudiants rattachés à la faculté via leurs inscriptions.
     */
    // Rôle de la méthode : students — effectue le traitement métier propre à students.
    public function students(): HasManyThrough
    {
        return $this->hasManyThrough(Student::class, Enrollment::class, 'faculty_id', 'id', 'id', 'student_id');
    }

    /**
     * La faculté possède plusieurs unités d'enseignement (UE).
     */
    // Rôle de la méthode : courseUnits — effectue le traitement métier propre à courseUnits.
    public function courseUnits(): HasMany
    {
        return $this->hasMany(CourseUnit::class);
    }

    // Rôle de la méthode : faculties — effectue le traitement métier propre à faculties.
    public function faculties()
{
    return $this->hasMany(Faculty::class);
}
}
