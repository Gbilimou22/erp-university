<?php
// Rôle du fichier : app/Models/Department.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Rôle de la classe : Department — encapsuler uniquement les responsabilités propres à ce domaine.
class Department extends Model
{
    use HasFactory; // <-- Assurez-vous de RETIRER HasUids ou HasUuids d'ici

    protected $fillable = [
        'faculty_id',
        'code',
        'name',
    ];

    // Rôle de la méthode : faculty — effectue le traitement métier propre à faculty.
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    // Rôle de la méthode : courses — effectue le traitement métier propre à courses.
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    // Rôle de la méthode : programs — effectue le traitement métier propre à programs.
    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    // Rôle de la méthode : students — effectue le traitement métier propre à students.
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    // Rôle de la méthode : feeSchedules — effectue le traitement métier propre à feeSchedules.
    public function feeSchedules(): HasMany
    {
        return $this->hasMany(DepartmentFeeSchedule::class);
    }
}
