<?php
// FICHIER MAINTENABLE : app/Models/Course.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids; // À inclure si UUID

// SECTION FRANCAISE : classe Course — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Course extends Model
{
    use HasFactory, HasUuids; // Retirez HasUuids si vous utilisez des ID entiers

    protected $fillable = [
        'department_id',
        'code',
        'name',
        'description',
        'credits',
    ];

    /**
     * Un cours appartient à un département.
     */
    // SECTION FRANCAISE : methode department — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
