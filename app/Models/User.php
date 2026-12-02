<?php
// Rôle du fichier : app/Models/User.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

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

// Rôle de la classe : User — encapsuler uniquement les responsabilités propres à ce domaine.
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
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
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new AccountPasswordResetNotification($token));
    }

    // Helper functions pour vérifier le rôle
    // Rôle de la méthode : roles — effectue le traitement métier propre à roles.
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    // Rôle de la méthode : scopeAssignments — définit une portée Eloquent réutilisable pour filtrer les données.
    public function scopeAssignments(): HasMany
    {
        return $this->hasMany(UserScopeAssignment::class);
    }

    // Rôle de la méthode : hasRole — effectue le traitement métier propre à hasRole.
    public function hasRole(string $role): bool
    {
        return $this->role === $role
            || $this->roles()->where('name', $role)->exists();
    }

    // Rôle de la méthode : hasPermission — effectue le traitement métier propre à hasPermission.
    public function hasPermission(string $permission): bool
    {
        if ($this->hasRole('admin')) {
            return true;
        }

        return $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('name', $permission))
            ->exists();
    }

    // Rôle de la méthode : hasScope — effectue le traitement métier propre à hasScope.
    public function hasScope(string $scopeType, int|string $scopeId): bool
    {
        return $this->hasRole('admin')
            || $this->hasRole('registrar')
            || $this->scopeAssignments()
                ->where('scope_type', $scopeType)
                ->where('scope_id', $scopeId)
                ->exists();
    }

    // Rôle de la méthode : isAdmin — effectue le traitement métier propre à isAdmin.
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    // Rôle de la méthode : isTeacher — effectue le traitement métier propre à isTeacher.
    public function isTeacher(): bool
    {
        return $this->hasRole('teacher');
    }

    // Rôle de la méthode : isStudent — effectue le traitement métier propre à isStudent.
    public function isStudent(): bool
    {
        return $this->hasRole('student');
    }

    // Rôle de la méthode : isParent — effectue le traitement métier propre à isParent.
    public function isParent(): bool
    {
        return $this->hasRole('parent');
    }

    // Relation avec l'étudiant
    // Rôle de la méthode : student — effectue le traitement métier propre à student.
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    // Rôle de la méthode : taughtSubjectAssignments — effectue le traitement métier propre à taughtSubjectAssignments.
    public function taughtSubjectAssignments(): HasMany
    {
        return $this->hasMany(SubjectTeacherAssignment::class, 'teacher_id');
    }

    // Rôle de la méthode : taughtSubjects — effectue le traitement métier propre à taughtSubjects.
    public function taughtSubjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_teacher_assignments', 'teacher_id', 'subject_id')
            ->withPivot('academic_year_id')->withTimestamps();
    }
}
