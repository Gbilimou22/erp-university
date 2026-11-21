<?php
// FICHIER MAINTENABLE : app/Models/Admission.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\AdmissionDocument;

// SECTION FRANCAISE : classe Admission — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Admission extends Model
{
    use HasFactory;

    protected $fillable = [
        'candidate_first_name', 'candidate_last_name', 'email', 'phone',
        'birth_date', 'birth_place', 'desired_program_id', 'desired_level',
        'status', 'decision', 'decision_reason', 'decided_by', 'decided_at', 'student_id',
    ];

    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array
    {
        return ['birth_date' => 'date', 'decided_at' => 'datetime'];
    }

    // SECTION FRANCAISE : methode program — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'desired_program_id');
    }

    // SECTION FRANCAISE : methode decidedBy — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    // SECTION FRANCAISE : methode student — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // SECTION FRANCAISE : methode documents — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function documents(): HasMany
    {
        return $this->hasMany(AdmissionDocument::class);
    }
}
