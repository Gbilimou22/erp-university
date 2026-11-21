<?php
// FICHIER MAINTENABLE : app/Models/DisciplinarySanction.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// SECTION FRANCAISE : classe DisciplinarySanction — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class DisciplinarySanction extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'sanction_type', 'reason', 'authority', 'imposed_at', 'effective_until', 'document_path', 'recorded_by'];

    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array
    {
        return ['imposed_at' => 'date', 'effective_until' => 'date'];
    }

    // SECTION FRANCAISE : methode student — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // SECTION FRANCAISE : methode recorder — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
