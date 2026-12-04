<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Représente une pièce justificative du dossier étudiant et son état de vérification. */
class StudentDocument extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'document_type', 'title', 'storage_path', 'original_name', 'verification_status', 'verified_by', 'verified_at'];

    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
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
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
