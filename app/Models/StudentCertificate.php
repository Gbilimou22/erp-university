<?php
// FICHIER MAINTENABLE : app/Models/StudentCertificate.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// SECTION FRANCAISE : classe StudentCertificate — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class StudentCertificate extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'certificate_type', 'reference_number', 'document_path', 'issued_at', 'issued_by'];

    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array
    {
        return ['issued_at' => 'date'];
    }

    // SECTION FRANCAISE : methode student — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // SECTION FRANCAISE : methode issuer — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
