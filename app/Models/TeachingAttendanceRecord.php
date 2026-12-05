<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeachingAttendanceRecord extends Model
{
    protected $fillable = [
        'teaching_attendance_session_id',
        'enrollment_id',
        'status',
        'justification',
        'recorded_by',
        'corrected_by',
        'correction_reason',
    ];

    public function attendanceSession(): BelongsTo
    {
        return $this->belongsTo(TeachingAttendanceSession::class, 'teaching_attendance_session_id');
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
