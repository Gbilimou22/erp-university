<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Enregistre une sanction disciplinaire infligée à un étudiant et son auteur. */
class DisciplinarySanction extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'sanction_type', 'reason', 'authority', 'imposed_at', 'effective_until', 'document_path', 'recorded_by'];

    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array
    {
        return ['imposed_at' => 'date', 'effective_until' => 'date'];
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Student.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
