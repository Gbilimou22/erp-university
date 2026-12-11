<?php

namespace App\Models;

use App\Notifications\AccountPasswordResetNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

/** Représente un compte authentifiable et ses rôles, permissions, périmètres et rattachements métier. */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Attributs qui peuvent être renseignés lors de la création ou de la mise à jour en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role', // 'admin', 'teacher', 'student', 'parent'
        'is_active',
        'must_change_password',
    ];

    /**
     * Attributs sensibles exclus des représentations sérialisées du compte.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * Envoie la notification personnalisée de réinitialisation au compte utilisateur.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new AccountPasswordResetNotification($token));
    }

    // Ces vérifications sont réutilisées par les contrôles d’accès des différents espaces.
    /**
     * Expose une relation plusieurs-à-plusieurs entre ce modèle et Role.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et UserScopeAssignment.
     */
    public function scopeAssignments(): HasMany
    {
        return $this->hasMany(UserScopeAssignment::class);
    }

    /**
     * Vérifie le rôle principal et les rôles attribués au compte, y compris les associations de rôle.
     */
    public function hasRole(string $role): bool
    {
        return $this->role === $role
            || $this->roles()->where('name', $role)->exists();
    }

    /**
     * Autorise les administrateurs par défaut; pour les autres comptes, cherche la permission dans les rôles attribués.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->hasRole('admin')) {
            return true;
        }

        return $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('name', $permission))
            ->exists();
    }

    /**
     * Autorise les administrateurs et la scolarité sans affectation, sinon vérifie le périmètre exact du compte.
     */
    public function hasScope(string $scopeType, int|string $scopeId): bool
    {
        return $this->hasRole('admin')
            || $this->hasRole('registrar')
            || $this->scopeAssignments()
                ->where('scope_type', $scopeType)
                ->where('scope_id', $scopeId)
                ->exists();
    }

    /**
     * Indique si le compte possède le rôle administrateur.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Indique si le compte possède le rôle enseignant.
     */
    public function isTeacher(): bool
    {
        return $this->hasRole('teacher');
    }

    /**
     * Indique si le compte possède le rôle étudiant.
     */
    public function isStudent(): bool
    {
        return $this->hasRole('student');
    }

    /**
     * Indique si le compte possède le rôle parent.
     */
    public function isParent(): bool
    {
        return $this->hasRole('parent');
    }

    /**
     * Expose une relation un-à-un entre ce modèle et Student.
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et SubjectTeacherAssignment.
     */
    public function taughtSubjectAssignments(): HasMany
    {
        return $this->hasMany(SubjectTeacherAssignment::class, 'teacher_id');
    }

    /**
     * Expose une relation plusieurs-à-plusieurs entre ce modèle et Subject.
     */
    public function taughtSubjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_teacher_assignments', 'teacher_id', 'subject_id')
            ->withPivot('academic_year_id')->withTimestamps();
    }

    /** Liens de ce compte parent/tuteur avec des étudiants. */
    public function guardianLinks(): HasMany
    {
        return $this->hasMany(StudentGuardian::class, 'guardian_user_id');
    }

    /** Étudiants rattachés à ce compte parent/tuteur. */
    public function guardedStudents(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_guardians', 'guardian_user_id', 'student_id')
            ->withPivot(['relationship', 'consent_recorded_at', 'revoked_at'])
            ->withTimestamps();
    }
}
