<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Représente une pièce justificative téléversée pour une candidature, avec son état de vérification. */
class AdmissionDocument extends Model
{
    use HasFactory;

    protected $fillable = ['admission_id', 'document_type', 'storage_path', 'original_name', 'checksum', 'is_required', 'verification_status', 'verified_by', 'verified_at'];

    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'verified_at' => 'datetime'];
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Admission.
     */
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
