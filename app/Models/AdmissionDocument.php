<?php
// FICHIER MAINTENABLE : app/Models/AdmissionDocument.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// SECTION FRANCAISE : classe AdmissionDocument — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class AdmissionDocument extends Model
{
    use HasFactory;

    protected $fillable = ['admission_id', 'document_type', 'storage_path', 'original_name', 'checksum', 'is_required', 'verification_status', 'verified_by', 'verified_at'];

    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'verified_at' => 'datetime'];
    }

    // SECTION FRANCAISE : methode admission — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    // SECTION FRANCAISE : methode verifier — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
