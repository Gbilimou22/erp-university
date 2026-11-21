<?php
// FICHIER MAINTENABLE : app/Models/SubjectTeacherAssignment.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// SECTION FRANCAISE : classe SubjectTeacherAssignment — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class SubjectTeacherAssignment extends Model
{
    protected $table = 'subject_teacher_assignments';
    protected $fillable = ['subject_id', 'teacher_id', 'academic_year_id', 'planned_hours'];

    // SECTION FRANCAISE : methode subject — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    // SECTION FRANCAISE : methode teacher — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function teacher(): BelongsTo { return $this->belongsTo(User::class, 'teacher_id'); }
    // SECTION FRANCAISE : methode academicYear — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    // SECTION FRANCAISE : methode timetableEntries — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function timetableEntries(): HasMany { return $this->hasMany(TimetableEntry::class); }
    // SECTION FRANCAISE : methode teachingSessions — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function teachingSessions(): HasMany { return $this->hasMany(TeachingSession::class); }
}
