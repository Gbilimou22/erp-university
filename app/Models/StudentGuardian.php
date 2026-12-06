<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lien entre un compte parent/tuteur et un étudiant, avec les droits accordés et le consentement. */
class StudentGuardian extends Model
{
    public const RELATIONSHIPS = ['father', 'mother', 'legal_guardian', 'other'];

    /** Droits que le lien peut accorder (colonnes can_view_*). */
    public const RIGHTS = ['grades', 'payments', 'documents'];

    protected $fillable = [
        'guardian_user_id',
        'student_id',
        'relationship',
        'can_view_grades',
        'can_view_payments',
        'can_view_documents',
        'consent_given_by',
        'consent_recorded_at',
        'consent_recorded_by',
        'consent_reference',
        'revoked_at',
        'revoked_by',
    ];

    protected function casts(): array
    {
        return [
            'can_view_grades' => 'boolean',
            'can_view_payments' => 'boolean',
            'can_view_documents' => 'boolean',
            'consent_recorded_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_user_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function consentRecordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consent_recorded_by');
    }

    /**
     * Le consentement est valide s'il est enregistré, non révoqué, et si un consentement donné
     * par le tuteur concerne toujours un étudiant mineur (à la majorité, l'étudiant doit consentir lui-même).
     */
    public function hasValidConsent(): bool
    {
        if ($this->consent_recorded_at === null || $this->revoked_at !== null) {
            return false;
        }

        return $this->consent_given_by === 'student'
            || ($this->consent_given_by === 'guardian' && $this->student->isMinor());
    }

    /** État lisible du consentement : pending, valid, expired (consentement du tuteur devenu caduc à la majorité) ou revoked. */
    public function consentStatus(): string
    {
        if ($this->revoked_at !== null) {
            return 'revoked';
        }

        if ($this->consent_recorded_at === null) {
            return 'pending';
        }

        return $this->hasValidConsent() ? 'valid' : 'expired';
    }

    /** Vrai seulement si le consentement est valide ET si le droit demandé est accordé sur ce lien. */
    public function allows(string $right): bool
    {
        return in_array($right, self::RIGHTS, true)
            && $this->hasValidConsent()
            && (bool) $this->{'can_view_'.$right};
    }

    /** Enregistre le consentement : donné par le tuteur si l'étudiant est mineur, par l'étudiant sinon. */
    public function recordConsent(User $agent, ?string $reference = null): void
    {
        $this->forceFill([
            'consent_given_by' => $this->student->isMinor() ? 'guardian' : 'student',
            'consent_recorded_at' => now(),
            'consent_recorded_by' => $agent->id,
            'consent_reference' => $reference,
            'revoked_at' => null,
            'revoked_by' => null,
        ])->save();
    }

    /** Révoque le lien en gardant la trace du consentement initial. */
    public function revoke(User $by): void
    {
        $this->forceFill(['revoked_at' => now(), 'revoked_by' => $by->id])->save();
    }
}

