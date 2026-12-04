<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Suit une demande et une décision d’approbation séparée pour une opération financière sensible. */
class FinanceOperationApproval extends Model
{
    protected $fillable = [
        'operation_type',
        'status',
        'target_type',
        'target_id',
        'requested_by',
        'reviewed_by',
        'reason',
        'payload',
        'payload_hash',
        'decision_note',
        'reviewed_at',
        'executed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'reviewed_at' => 'datetime',
        'executed_at' => 'datetime',
    ];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function target(): MorphTo
    {
        return $this->morphTo();
    }
}
