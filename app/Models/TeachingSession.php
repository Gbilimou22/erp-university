<?php
// FICHIER MAINTENABLE : app/Models/TeachingSession.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// SECTION FRANCAISE : classe TeachingSession — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class TeachingSession extends Model
{
    protected $fillable = [
        'subject_teacher_assignment_id',
        'recorded_by',
        'delivered_on',
        'hours',
        'topic',
    ];

    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array
    {
        return [
            'delivered_on' => 'date',
            'hours' => 'decimal:2',
        ];
    }

    // SECTION FRANCAISE : methode assignment — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(SubjectTeacherAssignment::class, 'subject_teacher_assignment_id');
    }

    // SECTION FRANCAISE : methode recorder — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
