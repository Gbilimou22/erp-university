<?php
// FICHIER MAINTENABLE : app/Models/Assessment.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// SECTION FRANCAISE : classe Assessment — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Assessment extends Model
{
    protected $fillable = [
        'teacher_id', 'subject_id', 'department_id', 'academic_year_id', 'title', 'instructions',
        'type', 'starts_at', 'ends_at', 'duration_minutes', 'anti_cheat_enabled', 'status', 'launched_at',
    ];

    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'launched_at' => 'datetime', 'anti_cheat_enabled' => 'boolean'];
    }

    // SECTION FRANCAISE : methode teacher — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function teacher(): BelongsTo { return $this->belongsTo(User::class, 'teacher_id'); }
    // SECTION FRANCAISE : methode subject — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    // SECTION FRANCAISE : methode department — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    // SECTION FRANCAISE : methode academicYear — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    // SECTION FRANCAISE : methode questions — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function questions(): HasMany { return $this->hasMany(AssessmentQuestion::class)->orderBy('position'); }
    // SECTION FRANCAISE : methode attempts — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function attempts(): HasMany { return $this->hasMany(AssessmentAttempt::class); }
}
