<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Journalise de manière unique chaque relance automatique d’une échéance. */
class FinanceFollowUpDelivery extends Model
{
    protected $fillable = [
        'student_fee_id',
        'reminder_number',
        'status',
        'attempt_count',
        'attempted_at',
        'sent_at',
        'error_code',
    ];

    protected $casts = [
        'attempted_at' => 'datetime',
        'sent_at' => 'datetime',
        'reminder_number' => 'integer',
        'attempt_count' => 'integer',
    ];

    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class);
    }
}
