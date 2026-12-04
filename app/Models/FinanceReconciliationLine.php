<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Représente une ligne de relevé ou un paiement ERP absent du relevé importé. */
class FinanceReconciliationLine extends Model
{
    protected $fillable = [
        'finance_reconciliation_id',
        'line_number',
        'reference_number',
        'statement_date',
        'system_date',
        'statement_amount',
        'payment_id',
        'system_amount',
        'status',
    ];

    protected $casts = [
        'statement_date' => 'date',
        'system_date' => 'date',
        'statement_amount' => 'decimal:2',
        'system_amount' => 'decimal:2',
    ];

    public function reconciliation(): BelongsTo
    {
        return $this->belongsTo(FinanceReconciliation::class, 'finance_reconciliation_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
