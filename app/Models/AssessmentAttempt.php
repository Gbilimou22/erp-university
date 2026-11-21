<?php
// FICHIER MAINTENABLE : app/Models/AssessmentAttempt.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// SECTION FRANCAISE : classe AssessmentAttempt — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class AssessmentAttempt extends Model
{
    protected $fillable = ['assessment_id', 'enrollment_id', 'started_at', 'submitted_at', 'score', 'status', 'submission_reason', 'focus_violations'];
    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array { return ['started_at' => 'datetime', 'submitted_at' => 'datetime', 'score' => 'decimal:2']; }
    // SECTION FRANCAISE : methode assessment — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function assessment(): BelongsTo { return $this->belongsTo(Assessment::class); }
    // SECTION FRANCAISE : methode enrollment — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function enrollment(): BelongsTo { return $this->belongsTo(Enrollment::class); }
    // SECTION FRANCAISE : methode answers — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function answers(): HasMany { return $this->hasMany(AssessmentAnswer::class, 'attempt_id'); }
}
