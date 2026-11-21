<?php
// Rôle du fichier : app/Models/Program.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Rôle de la classe : Program — encapsuler uniquement les responsabilités propres à ce domaine.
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
    // Rôle de la méthode : department — effectue le traitement métier propre à department.
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    // Rôle de la méthode : curricula — effectue le traitement métier propre à curricula.
    public function curricula(): HasMany
    {
        return $this->hasMany(Curriculum::class);
    }
}
