<?php
// FICHIER MAINTENABLE : app/Models/TimetableEntry.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// SECTION FRANCAISE : classe TimetableEntry — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class TimetableEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject_teacher_assignment_id',
        'class_id',
        'program_id',
        'subject_id',
        'teacher_id',
        'room_id',
        'level',
        'academic_year_id',
        'weekday', // ou day_of_week selon votre migration
        'start_time',
        'end_time',
        'type',
    ];

    // SECTION FRANCAISE : methode assignment — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(SubjectTeacherAssignment::class, 'subject_teacher_assignment_id');
    }

    // SECTION FRANCAISE : methode classGroup — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_id');
    }

    // SECTION FRANCAISE : methode subject — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    // SECTION FRANCAISE : methode teacher — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    // SECTION FRANCAISE : methode room — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    // SECTION FRANCAISE : methode program — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
