<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Conserve un suivi manuel immuable d’une relance liée à une échéance impayée. */
class FinanceFollowUp extends Model
{
    protected $fillable = [
        'student_fee_id',
        'recorded_by',
        'channel',
        'outcome',
        'notes',
        'contacted_at',
        'next_follow_up_at',
    ];

    protected $casts = [
        'contacted_at' => 'datetime',
        'next_follow_up_at' => 'date',
    ];

    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
