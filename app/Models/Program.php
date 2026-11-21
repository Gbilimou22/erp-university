<?php
// FICHIER MAINTENABLE : app/Models/Program.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// SECTION FRANCAISE : classe Program — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Program extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'department_id',
        'code',
        'name',
        'degree_level',
        'duration_years',
    ];

    /**
     * Relation : Une filière appartient à un département.
     */
    // SECTION FRANCAISE : methode department — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    // SECTION FRANCAISE : methode curricula — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function curricula(): HasMany
    {
        return $this->hasMany(Curriculum::class);
    }
}
