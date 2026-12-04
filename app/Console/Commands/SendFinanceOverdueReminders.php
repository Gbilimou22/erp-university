<?php

namespace App\Console\Commands;

use App\Mail\FinanceOverdueFeeReminder;
use App\Models\FinanceFollowUpDelivery;
use App\Models\StudentFee;
use App\Services\StudentFeeLedger;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/** Envoie aux étudiants les rappels dus selon le calendrier de relance Finance. */
class SendFinanceOverdueReminders extends Command
{
    protected $signature = 'finance:send-overdue-reminders';

    protected $description = 'Envoie les relances e-mail d’échéances financières en retard.';

    public function handle(StudentFeeLedger $ledger): int
    {
        if (! config('finance.overdue_reminders.enabled')) {
            $this->info('Les relances automatiques Finance sont désactivées.');

            return self::SUCCESS;
        }

        $defaultMailer = config('mail.default');
        $mailerConfig = config("mail.mailers.{$defaultMailer}", []);
        $usesLogTransport = $defaultMailer === 'log'
            || ($mailerConfig['transport'] ?? null) === 'log'
            || in_array('log', $mailerConfig['mailers'] ?? [], true)
            || (($mailerConfig['transport'] ?? null) === 'array' && app()->environment() !== 'testing');

        if ($usesLogTransport) {
            $this->error('Configurez un transport e-mail qui ne journalise pas le contenu avant d’activer les relances Finance.');
            Log::error('Finance reminders were not sent because the configured mailer is not a private delivery transport.');

            return self::FAILURE;
        }

        $today = CarbonImmutable::today(config('app.timezone'));
        $sent = 0;
        $failed = 0;

        StudentFee::query()
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today->toDateString())
            ->whereNull('follow_ups_paused_at')
            ->whereHas('enrollment', fn ($query) => $query
                ->whereNull('cancelled_at')
                ->where('status', '!=', 'cancelled'))
            ->with(['payments', 'enrollment.student.user'])
            ->orderBy('id')
            ->chunkById(100, function ($fees) use ($ledger, $today, &$sent, &$failed): void {
                foreach ($fees as $fee) {
                    $businessDaysOverdue = $this->businessDaysOverdue(
                        CarbonImmutable::parse($fee->due_date)->startOfDay(),
                        $today,
                    );
                    $reminderNumber = match ($businessDaysOverdue) {
                        1 => 1,
                        7 => 2,
                        14 => 3,
                        default => null,
                    };

                    if ($reminderNumber === null || $ledger->metricsForFee($fee)['balance_cents'] <= 0) {
                        continue;
                    }

                    $delivery = FinanceFollowUpDelivery::query()->firstOrCreate(
                        ['student_fee_id' => $fee->id, 'reminder_number' => $reminderNumber],
                        ['status' => 'pending'],
                    );

                    if ($delivery->status === 'sent' || $delivery->status === 'skipped') {
                        continue;
                    }

                    $currentFee = StudentFee::query()
                        ->with(['payments', 'enrollment.student.user'])
                        ->findOrFail($fee->id);
                    if ($currentFee->follow_ups_paused_at !== null
                        || $currentFee->enrollment?->cancelled_at !== null
                        || $currentFee->enrollment?->status === 'cancelled'
                        || $ledger->metricsForFee($currentFee)['balance_cents'] <= 0) {
                        $delivery->update([
                            'status' => 'skipped',
                            'error_code' => 'fee_no_longer_eligible',
                        ]);

                        continue;
                    }

                    $student = $currentFee->enrollment?->student;
                    $studentUser = $student?->user;
                    $recipient = trim((string) $studentUser?->email);
                    if ($student === null
                        || $studentUser === null
                        || ! $studentUser->is_active
                        || ! $studentUser->isStudent()
                        || ! $studentUser->hasVerifiedEmail()
                        || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
                        $delivery->update([
                            'status' => 'skipped',
                            'error_code' => 'student_account_not_verified_or_available',
                        ]);
                        Log::warning('A finance reminder was skipped because the student account is unavailable or unverified.', [
                            'student_fee_id' => $fee->id,
                            'reminder_number' => $reminderNumber,
                        ]);

                        continue;
                    }

                    $delivery->update([
                        'attempt_count' => $delivery->attempt_count + 1,
                        'attempted_at' => now(),
                        'error_code' => null,
                    ]);

                    try {
                        Mail::to($recipient)->send(new FinanceOverdueFeeReminder(
                            salutation: match ($student->gender) {
                                'M' => 'Monsieur',
                                'F' => 'Madame',
                                default => '',
                            },
                            firstName: $student->first_name,
                            remainingAmount: $ledger->formatCents($ledger->metricsForFee($currentFee)['balance_cents']),
                            dueDate: $currentFee->due_date->format('d/m/Y'),
                            studentFinanceUrl: route('student.finance.index'),
                            establishmentName: config('finance.overdue_reminders.establishment_name'),
                        ));
                    } catch (TransportExceptionInterface $exception) {
                        $delivery->update([
                            'status' => 'failed',
                            'error_code' => 'mail_transport_failure',
                        ]);
                        $failed++;
                        Log::error('A finance reminder could not be delivered.', [
                            'student_fee_id' => $fee->id,
                            'reminder_number' => $reminderNumber,
                            'exception' => $exception::class,
                        ]);

                        continue;
                    }

                    $delivery->update([
                        'status' => 'sent',
                        'sent_at' => now(),
                        'error_code' => null,
                    ]);
                    $sent++;
                }
            });

        $this->info("{$sent} relance(s) envoyée(s); {$failed} échec(s) de transport.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function businessDaysOverdue(CarbonImmutable $dueDate, CarbonImmutable $today): int
    {
        $days = 0;
        for ($date = $dueDate->addDay(); $date->lte($today); $date = $date->addDay()) {
            if ($date->isWeekday()) {
                $days++;
            }
        }

        return $days;
    }
}
