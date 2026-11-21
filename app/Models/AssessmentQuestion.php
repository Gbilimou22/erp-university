<?php
// FICHIER MAINTENABLE : app/Models/AssessmentQuestion.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// SECTION FRANCAISE : classe AssessmentQuestion — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class AssessmentQuestion extends Model
{
    protected $fillable = ['assessment_id', 'question_text', 'type', 'points', 'position'];
    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array { return ['points' => 'decimal:2']; }
    // SECTION FRANCAISE : methode assessment — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function assessment(): BelongsTo { return $this->belongsTo(Assessment::class); }
    // SECTION FRANCAISE : methode options — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function options(): HasMany { return $this->hasMany(AssessmentOption::class, 'question_id')->orderBy('position'); }
}
