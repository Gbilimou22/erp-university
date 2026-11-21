<?php
// FICHIER MAINTENABLE : app/Models/AssessmentAnswer.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentAnswer extends Model
{
    protected $fillable = ['attempt_id', 'question_id', 'option_id', 'answer_text'];
    public function attempt(): BelongsTo { return $this->belongsTo(AssessmentAttempt::class, 'attempt_id'); }
    public function question(): BelongsTo { return $this->belongsTo(AssessmentQuestion::class); }
    public function option(): BelongsTo { return $this->belongsTo(AssessmentOption::class); }
}
