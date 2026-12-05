<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeachingAttendanceSession extends Model
{
    protected $fillable = ['timetable_entry_id', 'session_date', 'created_by', 'closed_by', 'closed_at'];

    protected function casts(): array
    {
        return ['session_date' => 'date', 'closed_at' => 'datetime'];
    }

    public function timetableEntry(): BelongsTo
    {
        return $this->belongsTo(TimetableEntry::class);
    }

    public function records(): HasMany
    {
        return $this->hasMany(TeachingAttendanceRecord::class);
    }
}
