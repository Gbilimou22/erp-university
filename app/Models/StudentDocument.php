<?php
// FICHIER MAINTENABLE : app/Models/StudentDocument.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// SECTION FRANCAISE : classe StudentDocument — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class StudentDocument extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'document_type', 'title', 'storage_path', 'original_name', 'verification_status', 'verified_by', 'verified_at'];

    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    // SECTION FRANCAISE : methode student — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // SECTION FRANCAISE : methode verifier — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
