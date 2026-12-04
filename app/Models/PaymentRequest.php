<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Lie une requête de paiement à ses résultats pour rendre les répétitions sûres. */
class PaymentRequest extends Model
{
    protected $fillable = [
        'idempotency_key',
        'user_id',
        'request_scope',
        'request_hash',
        'result',
        'completed_at',
    ];

    protected $casts = [
        'result' => 'array',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
