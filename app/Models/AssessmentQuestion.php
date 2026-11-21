<?php
// FICHIER MAINTENABLE : app/Models/AssessmentQuestion.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentQuestion extends Model
{
    protected $fillable = ['assessment_id', 'question_text', 'type', 'points', 'position'];
    protected function casts(): array { return ['points' => 'decimal:2']; }
    public function assessment(): BelongsTo { return $this->belongsTo(Assessment::class); }
    public function options(): HasMany { return $this->hasMany(AssessmentOption::class, 'question_id')->orderBy('position'); }
}
