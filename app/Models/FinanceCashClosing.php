<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Conserve un instantané immuable de la clôture espèces quotidienne d’un agent. */
class FinanceCashClosing extends Model
{
    protected $fillable = [
        'cashier_id',
        'business_date',
        'cash_collected',
        'cash_refunded',
        'expected_cash',
        'counted_cash',
        'variance',
        'payment_count',
        'refund_count',
        'notes',
        'closed_at',
    ];

    protected $casts = [
        'business_date' => 'date',
        'cash_collected' => 'decimal:2',
        'cash_refunded' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'counted_cash' => 'decimal:2',
        'variance' => 'decimal:2',
        'closed_at' => 'datetime',
    ];

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }
}
