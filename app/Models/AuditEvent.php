<?php
// FICHIER MAINTENABLE : app/Models/AuditEvent.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

// SECTION FRANCAISE : classe AuditEvent — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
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

    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
        ];
    }

    // SECTION FRANCAISE : methode booted — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit events are immutable.'));
        static::deleting(fn () => throw new LogicException('Audit events are immutable.'));
    }

    // SECTION FRANCAISE : methode actor — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    // SECTION FRANCAISE : methode auditable — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}
