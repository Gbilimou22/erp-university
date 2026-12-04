<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Garde le résumé et la période d’un rapprochement importé sans modifier les paiements. */
class FinanceReconciliation extends Model
{
    protected $fillable = [
        'performed_by',
        'statement_filename',
        'statement_sha256',
        'period_start',
        'period_end',
        'statement_rows',
        'matched_rows',
        'amount_mismatch_rows',
        'unknown_reference_rows',
        'duplicate_reference_rows',
        'reversed_payment_rows',
        'date_mismatch_rows',
        'missing_in_statement_rows',
        'statement_total',
        'system_total',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'statement_total' => 'decimal:2',
        'system_total' => 'decimal:2',
    ];

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(FinanceReconciliationLine::class);
    }
}
