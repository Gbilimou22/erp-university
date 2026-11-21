<?php
// Rôle du fichier : app/Models/AcademicYear.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

// Rôle de la classe : AcademicYear — encapsuler uniquement les responsabilités propres à ce domaine.
class AcademicYear extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'start_date',
        'end_date',
        'is_current',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_current' => 'boolean',
    ];

    /**
     * Une année académique regroupe plusieurs inscriptions.
     */
    // Rôle de la méthode : enrollments — effectue le traitement métier propre à enrollments.
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Une année académique contient plusieurs notes enregistrées.
     */
    // Rôle de la méthode : grades — effectue le traitement métier propre à grades.
    public function grades(): HasManyThrough
    {
        return $this->hasManyThrough(Grade::class, Enrollment::class, 'academic_year_id', 'enrollment_id', 'id', 'id');
    }

    // Rôle de la méthode : curricula — effectue le traitement métier propre à curricula.
    public function curricula(): HasMany
    {
        return $this->hasMany(Curriculum::class);
    }
}
