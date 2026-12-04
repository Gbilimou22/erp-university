<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Représente une échéance due par une inscription, ses réductions et les paiements associés. */
class StudentFee extends Model
{
    use HasFactory;

    protected $fillable = [
        'enrollment_id',
        'title',
        'fee_type',
        'installment_number',
        'amount',
        'discount_amount',
        'discount_type',
        'discount_reason',
        'discount_applied_by',
        'discount_applied_at',
        'due_date',
        'follow_ups_paused_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'due_date' => 'date',
        'installment_number' => 'integer',
        'discount_applied_at' => 'datetime',
        'follow_ups_paused_at' => 'datetime',
    ];

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Enrollment.
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Payment.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre cette échéance et les suivis de relance.
     */
    public function financeFollowUps(): HasMany
    {
        return $this->hasMany(FinanceFollowUp::class);
    }

    public function financeFollowUpDeliveries(): HasMany
    {
        return $this->hasMany(FinanceFollowUpDelivery::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function discountApplier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discount_applied_by');
    }
}
