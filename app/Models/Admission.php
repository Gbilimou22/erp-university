<?php
// Rôle du fichier : app/Models/Admission.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\AdmissionDocument;

// Rôle de la classe : Admission — encapsuler uniquement les responsabilités propres à ce domaine.
class Admission extends Model
{
    use HasFactory;

    protected $fillable = [
        'candidate_first_name', 'candidate_last_name', 'email', 'phone',
        'birth_date', 'birth_place', 'desired_program_id', 'desired_level',
        'status', 'decision', 'decision_reason', 'decided_by', 'decided_at', 'student_id',
        'department_review_status', 'department_review_reason', 'department_reviewed_by', 'department_reviewed_at',
    ];

    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'decided_at' => 'datetime',
            'department_reviewed_at' => 'datetime',
        ];
    }

    // Rôle de la méthode : program — effectue le traitement métier propre à program.
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'desired_program_id');
    }

    // Rôle de la méthode : decidedBy — effectue le traitement métier propre à decidedBy.
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function departmentReviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'department_reviewed_by');
    }

    // Rôle de la méthode : student — effectue le traitement métier propre à student.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // Rôle de la méthode : documents — effectue le traitement métier propre à documents.
    public function documents(): HasMany
    {
        return $this->hasMany(AdmissionDocument::class);
    }
}
