<?php
// FICHIER MAINTENABLE : app/Models/User.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

// SECTION FRANCAISE : classe User — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    // Helper functions pour vérifier le rôle
    // SECTION FRANCAISE : methode roles — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    // SECTION FRANCAISE : methode scopeAssignments — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function scopeAssignments(): HasMany
    {
        return $this->hasMany(UserScopeAssignment::class);
    }

    // SECTION FRANCAISE : methode hasRole — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function hasRole(string $role): bool
    {
        return $this->role === $role
            || $this->roles()->where('name', $role)->exists();
    }

    // SECTION FRANCAISE : methode hasPermission — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function hasPermission(string $permission): bool
    {
        if ($this->hasRole('admin')) {
            return true;
        }

        return $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('name', $permission))
            ->exists();
    }

    // SECTION FRANCAISE : methode hasScope — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function hasScope(string $scopeType, int|string $scopeId): bool
    {
        return $this->hasRole('admin')
            || $this->scopeAssignments()
                ->where('scope_type', $scopeType)
                ->where('scope_id', $scopeId)
                ->exists();
    }

    // SECTION FRANCAISE : methode isAdmin — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    // SECTION FRANCAISE : methode isTeacher — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function isTeacher(): bool
    {
        return $this->hasRole('teacher');
    }

    // SECTION FRANCAISE : methode isStudent — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function isStudent(): bool
    {
        return $this->hasRole('student');
    }

    // SECTION FRANCAISE : methode isParent — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function isParent(): bool
    {
        return $this->hasRole('parent');
    }

    // Relation avec l'étudiant
    // SECTION FRANCAISE : methode student — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    // SECTION FRANCAISE : methode taughtSubjectAssignments — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function taughtSubjectAssignments(): HasMany
    {
        return $this->hasMany(SubjectTeacherAssignment::class, 'teacher_id');
    }

    // SECTION FRANCAISE : methode taughtSubjects — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function taughtSubjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_teacher_assignments', 'teacher_id', 'subject_id')
            ->withPivot('academic_year_id')->withTimestamps();
    }
}
