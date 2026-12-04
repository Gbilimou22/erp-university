<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Prépare le rappel par e-mail d’une échéance financière encore impayée. */
class FinanceOverdueFeeReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $salutation,
        public readonly string $firstName,
        public readonly string $remainingAmount,
        public readonly string $dueDate,
        public readonly string $studentFinanceUrl,
        public readonly string $establishmentName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Rappel — échéance de frais en retard');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.finance.overdue-reminder',
        );
    }
}
