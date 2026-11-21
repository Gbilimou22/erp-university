<?php
// FICHIER MAINTENABLE : app/Notifications/GradesPublishedNotification.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// SECTION FRANCAISE : classe GradesPublishedNotification — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class GradesPublishedNotification extends Notification
{
    use Queueable;

    // SECTION FRANCAISE : methode __construct — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function __construct(
        private readonly int $subjectId,
        private readonly string $subjectName,
        private readonly string $academicYear,
        private readonly string $assessmentType,
        private readonly ?string $assessmentLabel,
        private readonly int $gradeCount,
    ) {}

    // SECTION FRANCAISE : methode via — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // SECTION FRANCAISE : methode toArray — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function toArray(object $notifiable): array
    {
        $type = match ($this->assessmentType) {
            'exam' => 'Examen',
            'rattrapage' => 'Rattrapage',
            default => 'Contrôle continu',
        };

        return [
            'kind' => 'grades_published',
            'title' => 'Notes publiées',
            'message' => sprintf(
                '%s notes de %s%s (%s) sont publiées.',
                $this->gradeCount,
                $this->subjectName,
                $this->assessmentLabel ? ' — '.$this->assessmentLabel : '',
                $type,
            ),
            'subject_id' => $this->subjectId,
            'academic_year' => $this->academicYear,
            'assessment_type' => $this->assessmentType,
            'assessment_label' => $this->assessmentLabel,
            'grade_count' => $this->gradeCount,
            'url' => route('teacher.grades.index', ['subject_id' => $this->subjectId]),
        ];
    }
}
