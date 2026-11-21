<?php
// Rôle du fichier : app/Models/AuditEvent.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

// Rôle de la classe : AuditEvent — encapsuler uniquement les responsabilités propres à ce domaine.
class AuditEvent extends Model
{
    protected $fillable = [
        'actor_id',
        'action',
        'auditable_type',
        'auditable_id',
        'before',
        'after',
        'ip_address',
        'user_agent',
    ];

    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
        ];
    }

    // Rôle de la méthode : booted — effectue le traitement métier propre à booted.
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit events are immutable.'));
        static::deleting(fn () => throw new LogicException('Audit events are immutable.'));
    }

    // Rôle de la méthode : actor — effectue le traitement métier propre à actor.
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    // Rôle de la méthode : auditable — effectue le traitement métier propre à auditable.
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}
