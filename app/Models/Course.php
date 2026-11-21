<?php
// Rôle du fichier : app/Models/Course.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids; // À inclure si UUID

// Rôle de la classe : Course — encapsuler uniquement les responsabilités propres à ce domaine.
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
    // Rôle de la méthode : department — effectue le traitement métier propre à department.
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
