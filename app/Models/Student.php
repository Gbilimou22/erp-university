<?php
// Rôle du fichier : app/Models/Student.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany; // <-- Ajouter HasMany

// Rôle de la classe : Student — encapsuler uniquement les responsabilités propres à ce domaine.
class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'department_id',
        'registration_number',
        'first_name',
        'last_name',
        'email',
        'phone',
        'gender',
        'birth_date',
        'birth_place',
        'nationality',
        'address',
        'photo_path',
        'status',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    /**
     * Relation avec le modèle User
     */
    // Rôle de la méthode : user — effectue le traitement métier propre à user.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relation avec le département
     */
    // Rôle de la méthode : department — effectue le traitement métier propre à department.
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Relation avec les inscriptions (Enrollments)
     */
    // Rôle de la méthode : enrollments — effectue le traitement métier propre à enrollments.
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    // Rôle de la méthode : admissions — effectue le traitement métier propre à admissions.
    public function admissions(): HasMany
    {
        return $this->hasMany(Admission::class);
    }

    // Rôle de la méthode : documents — effectue le traitement métier propre à documents.
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    // Rôle de la méthode : sanctions — effectue le traitement métier propre à sanctions.
    public function sanctions(): HasMany
    {
        return $this->hasMany(DisciplinarySanction::class);
    }

    // Rôle de la méthode : certificates — effectue le traitement métier propre à certificates.
    public function certificates(): HasMany
    {
        return $this->hasMany(StudentCertificate::class);
    }

    public function statusEvents(): HasMany
    {
        return $this->hasMany(StudentStatusEvent::class)->orderByDesc('effective_at');
    }
}
