<?php
// Rôle du fichier : app/Models/DisciplinarySanction.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Rôle de la classe : DisciplinarySanction — encapsuler uniquement les responsabilités propres à ce domaine.
class DisciplinarySanction extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'sanction_type', 'reason', 'authority', 'imposed_at', 'effective_until', 'document_path', 'recorded_by'];

    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array
    {
        return ['imposed_at' => 'date', 'effective_until' => 'date'];
    }

    // Rôle de la méthode : student — effectue le traitement métier propre à student.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // Rôle de la méthode : recorder — effectue le traitement métier propre à recorder.
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
