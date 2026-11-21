<?php
// Rôle du fichier : app/Models/AdmissionDocument.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Rôle de la classe : AdmissionDocument — encapsuler uniquement les responsabilités propres à ce domaine.
class AdmissionDocument extends Model
{
    use HasFactory;

    protected $fillable = ['admission_id', 'document_type', 'storage_path', 'original_name', 'checksum', 'is_required', 'verification_status', 'verified_by', 'verified_at'];

    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'verified_at' => 'datetime'];
    }

    // Rôle de la méthode : admission — effectue le traitement métier propre à admission.
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    // Rôle de la méthode : verifier — effectue le traitement métier propre à verifier.
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
