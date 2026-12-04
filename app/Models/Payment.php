<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Enregistre un paiement et son cycle de confirmation, annulation ou remboursement avec les comptes responsables. */
class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_fee_id',
        'payment_request_id',
        'reference_number',
        'receipt_number',
        'amount',
        'payment_method',
        'paid_at',
        'recorded_by',
        'status',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'refunded_at',
        'refunded_by',
        'refund_reason',
        'refund_reference',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et StudentFee.
     */
    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class);
    }

    /**
     * Expose la demande idempotente qui a créé ce paiement.
     */
    public function paymentRequest(): BelongsTo
    {
        return $this->belongsTo(PaymentRequest::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function refunder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }
}
