<?php
// FICHIER MAINTENABLE : app/Models/AssessmentOption.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// SECTION FRANCAISE : classe AssessmentOption — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class AssessmentOption extends Model
{
    protected $fillable = ['question_id', 'option_text', 'is_correct', 'position'];
    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array { return ['is_correct' => 'boolean']; }
    // SECTION FRANCAISE : methode question — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function question(): BelongsTo { return $this->belongsTo(AssessmentQuestion::class, 'question_id'); }
}
