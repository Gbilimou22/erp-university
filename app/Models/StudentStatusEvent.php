<?php
// Rôle du fichier : événement de parcours d’un étudiant, immuable une fois enregistré.

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Conserve les transitions du parcours étudiant sous forme d’événements immuables. */
class StudentStatusEvent extends Model
{
    use HasUuids;

    protected $fillable = [
        'student_id', 'enrollment_id', 'event_type',
        'from_value', 'to_value', 'reason', 'effective_at', 'actor_id',
    ];

    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array
    {
        return ['effective_at' => 'datetime'];
    }

    /**
     * Protège l’historique du parcours en refusant la modification ou la suppression des événements.
     */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Un événement de parcours est immuable.'));
        static::deleting(fn () => throw new LogicException('Un événement de parcours ne peut pas être supprimé.'));
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Student.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Enrollment.
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
