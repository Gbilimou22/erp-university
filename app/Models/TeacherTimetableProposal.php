<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherTimetableProposal extends Model
{
    protected $fillable = [
        'subject_teacher_assignment_id',
        'teacher_id',
        'class_id',
        'room_id',
        'weekday',
        'start_time',
        'end_time',
        'status',
        'decided_by',
        'decided_at',
        'decision_reason',
    ];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(SubjectTeacherAssignment::class, 'subject_teacher_assignment_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
