<?php
// Rôle du fichier : événement de parcours d’un étudiant, immuable une fois enregistré.

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class StudentStatusEvent extends Model
{
    use HasUuids;

    protected $fillable = [
        'student_id', 'enrollment_id', 'event_type',
        'from_value', 'to_value', 'reason', 'effective_at', 'actor_id',
    ];

    protected function casts(): array
    {
        return ['effective_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Un événement de parcours est immuable.'));
        static::deleting(fn () => throw new LogicException('Un événement de parcours ne peut pas être supprimé.'));
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
