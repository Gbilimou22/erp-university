<?php
// FICHIER MAINTENABLE : app/Models/AssessmentAnswer.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// SECTION FRANCAISE : classe AssessmentAnswer — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class AssessmentAnswer extends Model
{
    protected $fillable = ['attempt_id', 'question_id', 'option_id', 'answer_text'];
    // SECTION FRANCAISE : methode attempt — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function attempt(): BelongsTo { return $this->belongsTo(AssessmentAttempt::class, 'attempt_id'); }
    // SECTION FRANCAISE : methode question — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function question(): BelongsTo { return $this->belongsTo(AssessmentQuestion::class); }
    // SECTION FRANCAISE : methode option — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function option(): BelongsTo { return $this->belongsTo(AssessmentOption::class); }
}
