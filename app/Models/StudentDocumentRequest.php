<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentDocumentRequest extends Model
{
    protected $fillable = [
        'student_id',
        'request_type',
        'status',
        'decision_note',
        'processed_by',
        'processed_at',
        'assigned_to',
        'student_certificate_id',
    ];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function certificate(): BelongsTo
    {
        return $this->belongsTo(StudentCertificate::class, 'student_certificate_id');
    }
}
