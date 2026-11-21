<?php
// Rôle du fichier : app/Models/StudentCertificate.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Rôle de la classe : StudentCertificate — encapsuler uniquement les responsabilités propres à ce domaine.
class StudentCertificate extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'certificate_type', 'reference_number', 'document_path', 'issued_at', 'issued_by'];

    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array
    {
        return ['issued_at' => 'date'];
    }

    // Rôle de la méthode : student — effectue le traitement métier propre à student.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // Rôle de la méthode : issuer — effectue le traitement métier propre à issuer.
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
