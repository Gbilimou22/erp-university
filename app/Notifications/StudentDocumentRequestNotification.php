<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StudentDocumentRequestNotification extends Notification
{
    use Queueable;

    public const REQUESTED = 'requested';

    public const ASSIGNED = 'assigned';

    public const UNASSIGNED = 'unassigned';

    public const ISSUED = 'issued';

    public const REFUSED = 'refused';

    public function __construct(
        private readonly string $event,
        private readonly int $requestId,
        private readonly string $requestType,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $staffUrl = route('admin.student-document-requests.index', ['status' => 'pending']).'#request-'.$this->requestId;

        return match ($this->event) {
            self::REQUESTED => [
                'kind' => 'student_document_request.requested',
                'title' => 'Nouvelle demande d’acte',
                'message' => 'Une demande de '.$this->requestType.' attend un traitement.',
                'request_id' => $this->requestId,
                'url' => $staffUrl,
            ],
            self::ASSIGNED => [
                'kind' => 'student_document_request.assigned',
                'title' => 'Demande attribuée',
                'message' => 'Une demande de '.$this->requestType.' vous a été attribuée.',
                'request_id' => $this->requestId,
                'url' => $staffUrl,
            ],
            self::UNASSIGNED => [
                'kind' => 'student_document_request.unassigned',
                'title' => 'Demande réattribuée',
                'message' => 'La demande de '.$this->requestType.' ne vous est plus attribuée.',
                'request_id' => $this->requestId,
                'url' => $staffUrl,
            ],
            self::ISSUED => [
                'kind' => 'student_document_request.issued',
                'title' => 'Votre acte est disponible',
                'message' => 'Votre demande de '.$this->requestType.' a été délivrée. Consultez vos documents.',
                'request_id' => $this->requestId,
                'url' => route('student.documents.index').'#document-requests',
            ],
            self::REFUSED => [
                'kind' => 'student_document_request.refused',
                'title' => 'Mise à jour de votre demande',
                'message' => 'Votre demande de '.$this->requestType.' a été refusée. Consultez le motif dans vos documents.',
                'request_id' => $this->requestId,
                'url' => route('student.documents.index').'#document-requests',
            ],
            default => throw new \LogicException('Événement de notification de demande d’acte inconnu.'),
        };
    }
}
