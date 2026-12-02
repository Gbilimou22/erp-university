<?php
// Rôle du fichier : app/Models/StudentDocument.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Rôle de la classe : StudentDocument — encapsuler uniquement les responsabilités propres à ce domaine.
class StudentDocument extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'document_type', 'title', 'storage_path', 'original_name', 'verification_status', 'verified_by', 'verified_at'];

    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    // Rôle de la méthode : student — effectue le traitement métier propre à student.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // Rôle de la méthode : verifier — effectue le traitement métier propre à verifier.
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
