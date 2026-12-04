<?php

// Rôle du fichier : app/Services/StudentFeeLedger.php — centraliser les calculs en centimes, statuts et synthèses financières des frais étudiants.

namespace App\Services;

use App\Models\DepartmentFeeSchedule;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\StudentFee;
use Illuminate\Support\Collection;

/** Centralise les calculs des frais étudiants en centimes, les soldes, les statuts et les devis de règlement intégral. */
class StudentFeeLedger
{
    /**
     * Convertit un montant décimal en centimes entiers afin d’éviter les erreurs d’arrondi dans les calculs financiers.
     */
    public function decimalToCents(string|int|float|null $amount): int
    {
        $normalized = trim((string) ($amount ?? '0'));
        if ($normalized === '') {
            return 0;
        }

        $negative = str_starts_with($normalized, '-');
        $unsigned = ltrim($normalized, '+-');
        if (str_contains($unsigned, '.')) {
            [$unitsPart, $fractionPart] = explode('.', $unsigned, 2);
        } else {
            $unitsPart = $unsigned;
            $fractionPart = '00';
        }

        $units = (int) ($unitsPart !== '' ? $unitsPart : '0');
        $fraction = str_pad(substr($fractionPart, 0, 2), 2, '0');
        $cents = ($units * 100) + (int) $fraction;

        return $negative ? -$cents : $cents;
    }

    /**
     * Formate un nombre entier de centimes en montant décimal à deux chiffres.
     */
    public function formatCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * N’inclut dans le total payé que les paiements confirmés; un statut absent conserve la compatibilité des anciennes lignes.
     */
    public function isConfirmedPayment(Payment $payment): bool
    {
        return ($payment->status ?? 'confirmed') === 'confirmed';
    }

    /**
     * Calcule en centimes le montant brut, la réduction, le net, le payé, le solde et le statut dérivé d’une échéance.
     * @return array{
     * gross_cents: int,
     * discount_cents: int,
     * net_cents: int,
     * paid_cents: int,
     * balance_cents: int,
     * gross_amount: string,
     * discount_amount: string,
     * net_amount: string,
     * paid_amount: string,
     * balance: string,
     * computed_status: 'paid'|'overdue'|'partial'|'due'
     * }
     */
    public function metricsForFee(StudentFee $fee): array
    {
        $grossCents = max(0, $this->decimalToCents((string) $fee->amount));
        $discountCents = min($grossCents, max(0, $this->decimalToCents((string) ($fee->discount_amount ?? '0'))));
        $netCents = max(0, $grossCents - $discountCents);

        $payments = $fee->relationLoaded('payments')
            ? $fee->payments
            : $fee->payments()->get(['id', 'student_fee_id', 'amount', 'status']);

        $paidCents = $payments
            ->filter(fn (Payment $payment) => $this->isConfirmedPayment($payment))
            ->sum(fn (Payment $payment) => $this->decimalToCents((string) $payment->amount));

        $balanceCents = max(0, $netCents - $paidCents);

        $computedStatus = match (true) {
            $balanceCents <= 0 => 'paid',
            $fee->due_date?->lt(today()) ?? false => 'overdue',
            $paidCents > 0 => 'partial',
            default => 'due',
        };

        return [
            'gross_cents' => $grossCents,
            'discount_cents' => $discountCents,
            'net_cents' => $netCents,
            'paid_cents' => $paidCents,
            'balance_cents' => $balanceCents,
            'gross_amount' => $this->formatCents($grossCents),
            'discount_amount' => $this->formatCents($discountCents),
            'net_amount' => $this->formatCents($netCents),
            'paid_amount' => $this->formatCents($paidCents),
            'balance' => $this->formatCents($balanceCents),
            'computed_status' => $computedStatus,
        ];
    }

    /**
     * Ajoute au modèle du frais les montants calculés et son statut sans modifier ses données persistées.
     */
    public function decorateFee(StudentFee $fee): StudentFee
    {
        $metrics = $this->metricsForFee($fee);
        $fee->setAttribute('discount_amount', $metrics['discount_amount']);
        $fee->setAttribute('net_amount', $metrics['net_amount']);
        $fee->setAttribute('paid_amount', $metrics['paid_amount']);
        $fee->setAttribute('balance', $metrics['balance']);
        $fee->setAttribute('computed_status', $metrics['computed_status']);

        return $fee;
    }

    /**
     * Agrège les totaux, les soldes et les retards d’une collection de frais en conservant les calculs en centimes.
     * @param  Collection<int, StudentFee>  $fees
     * @return array{
     * fees_count: int,
     * overdue_count: int,
     * total_gross_amount: float,
     * total_discount_amount: float,
     * total_net_amount: float,
     * total_paid_amount: float,
     * total_balance: float,
     * overdue_balance: float
     * }
     */
    public function summarizeFees(Collection $fees): array
    {
        $gross = 0;
        $discount = 0;
        $net = 0;
        $paid = 0;
        $balance = 0;
        $overdueCount = 0;
        $overdueBalance = 0;

        foreach ($fees as $fee) {
            $metrics = $this->metricsForFee($fee);
            $gross += $metrics['gross_cents'];
            $discount += $metrics['discount_cents'];
            $net += $metrics['net_cents'];
            $paid += $metrics['paid_cents'];
            $balance += $metrics['balance_cents'];

            if ($metrics['computed_status'] === 'overdue') {
                $overdueCount++;
                $overdueBalance += $metrics['balance_cents'];
            }
        }

        return [
            'fees_count' => $fees->count(),
            'overdue_count' => $overdueCount,
            'total_gross_amount' => round($gross / 100, 2),
            'total_discount_amount' => round($discount / 100, 2),
            'total_net_amount' => round($net / 100, 2),
            'total_paid_amount' => round($paid / 100, 2),
            'total_balance' => round($balance / 100, 2),
            'overdue_balance' => round($overdueBalance / 100, 2),
        ];
    }

    /**
     * Indique si au moins une échéance de scolarité existe et si toutes ces échéances sont soldées.
     * @param  Collection<int, StudentFee>  $fees
     */
    public function isTuitionSettled(Collection $fees): bool
    {
        $tuitionFees = $fees->where('fee_type', 'tuition');

        return $tuitionFees->isNotEmpty()
            && $tuitionFees->every(fn (StudentFee $fee) => $this->metricsForFee($fee)['balance_cents'] === 0);
    }

    /**
     * Écarte les frais soldés puis ordonne les échéances restantes pour leur règlement.
     * @return Collection<int, StudentFee>
     */
    public function prioritizedUnpaidFees(Collection $fees): Collection
    {
        return $fees
            ->filter(fn (StudentFee $fee) => $this->metricsForFee($fee)['balance_cents'] > 0)
            ->sortBy(function (StudentFee $fee): array {
                $group = match ($fee->fee_type) {
                    'tuition' => 0,
                    'other' => 1,
                    default => 2,
                };
                $installmentOrder = $fee->fee_type === 'tuition'
                    ? -((int) ($fee->installment_number ?? 0))
                    : 0;

                return [$group, $installmentOrder, $fee->id];
            })
            ->values();
    }

    /**
     * Calcule le solde global et la remise de barème; la remise de règlement intégral est exclue dès qu’une tranche de scolarité a déjà été payée.
     * @return array{
     * enrollment_id: int,
     * academic_year: string|null,
     * program_code: string|null,
     * total_fees_count: int,
     * unpaid_fees_count: int,
     * all_paid: bool,
     * manual_discount_fees: array<int, array{id: int, title: string, fee_type: string, balance_amount: string, current_discount_amount: string, max_discount_amount: string, discount_type: string|null, discount_reason: string|null}>,
     * tuition_payment_exists: bool,
     * enrollment_net_amount: string,
     * enrollment_paid_amount: string,
     * total_remaining_cents: int,
     * total_remaining_amount: string,
     * tuition_remaining_cents: int,
     * tuition_remaining_amount: string,
     * discount_available: bool,
     * discount_ineligible_reason: string|null,
     * discount_type: string,
     * discount_value: string,
     * discount_cents: int,
     * discount_amount: string,
     * net_payable_cents: int,
     * net_payable_amount: string
     * }
     */
    public function fullPaymentQuote(Enrollment $enrollment, ?DepartmentFeeSchedule $schedule): array
    {
        $fees = $enrollment->relationLoaded('fees')
            ? $enrollment->fees
            : $enrollment->fees()->with('payments')->get();

        $unpaidFees = $this->prioritizedUnpaidFees($fees);
        $totalRemainingCents = $unpaidFees->sum(fn (StudentFee $fee) => $this->metricsForFee($fee)['balance_cents']);
        $enrollmentNetCents = $fees->sum(fn (StudentFee $fee) => $this->metricsForFee($fee)['net_cents']);
        $enrollmentPaidCents = $fees->sum(fn (StudentFee $fee) => $this->metricsForFee($fee)['paid_cents']);

        $tuitionFees = $fees->where('fee_type', 'tuition');
        $tuitionPaidCents = $tuitionFees->sum(fn (StudentFee $fee) => $this->metricsForFee($fee)['paid_cents']);
        $tuitionRemainingCents = $tuitionFees->sum(fn (StudentFee $fee) => $this->metricsForFee($fee)['balance_cents']);

        $discountType = $schedule?->full_payment_discount_type ?? 'percentage';
        $discountValue = max(0.0, (float) ($schedule?->full_payment_discount_value ?? 0));
        $discountCents = 0;
        $ineligibleReason = null;

        if ($schedule !== null && $discountValue > 0 && $tuitionRemainingCents > 0) {
            if ($tuitionPaidCents > 0) {
                $ineligibleReason = 'La remise paiement intégral ne s’applique pas aux paiements par tranches (un règlement de scolarité existe déjà).';
            } else {
                if ($discountType === 'percentage') {
                    $discountCents = min(
                        $tuitionRemainingCents,
                        (int) round($tuitionRemainingCents * min(100.0, $discountValue) / 100),
                    );
                } else {
                    $discountCents = min(
                        $tuitionRemainingCents,
                        $this->decimalToCents((string) $schedule->full_payment_discount_value),
                    );
                }
            }
        }

        $netPayableCents = max(0, $totalRemainingCents - $discountCents);

        return [
            'enrollment_id' => $enrollment->id,
            'academic_year' => $enrollment->relationLoaded('academicYear') ? $enrollment->academicYear?->name : null,
            'program_code' => $enrollment->relationLoaded('program') ? $enrollment->program?->code : null,
            'total_fees_count' => $fees->count(),
            'unpaid_fees_count' => $unpaidFees->count(),
            'all_paid' => $fees->isNotEmpty() && $unpaidFees->isEmpty(),
            'manual_discount_fees' => $unpaidFees
                ->map(function (StudentFee $fee): array {
                    $metrics = $this->metricsForFee($fee);

                    return [
                        'id' => $fee->id,
                        'title' => $fee->title,
                        'fee_type' => $fee->fee_type,
                        'balance_amount' => $metrics['balance'],
                        'current_discount_amount' => $metrics['discount_amount'],
                        'max_discount_amount' => $this->formatCents(max(0, $metrics['gross_cents'] - $metrics['paid_cents'])),
                        'discount_type' => $fee->discount_type,
                        'discount_reason' => $fee->discount_reason,
                    ];
                })
                ->all(),
            'tuition_payment_exists' => $tuitionPaidCents > 0,
            'enrollment_net_amount' => $this->formatCents($enrollmentNetCents),
            'enrollment_paid_amount' => $this->formatCents($enrollmentPaidCents),
            'total_remaining_cents' => $totalRemainingCents,
            'total_remaining_amount' => $this->formatCents($totalRemainingCents),
            'tuition_remaining_cents' => $tuitionRemainingCents,
            'tuition_remaining_amount' => $this->formatCents($tuitionRemainingCents),
            'discount_available' => $discountCents > 0,
            'discount_ineligible_reason' => $ineligibleReason,
            'discount_type' => $discountType,
            'discount_value' => number_format($discountValue, 2, '.', ''),
            'discount_cents' => $discountCents,
            'discount_amount' => $this->formatCents($discountCents),
            'net_payable_cents' => $netPayableCents,
            'net_payable_amount' => $this->formatCents($netPayableCents),
        ];
    }

    /**
     * Recherche le barème correspondant au département du programme et à l’année de l’inscription.
     */
    public function scheduleForEnrollment(Enrollment $enrollment): ?DepartmentFeeSchedule
    {
        $departmentId = $enrollment->program?->department_id ?? $enrollment->student?->department_id;
        if (! $departmentId || ! $enrollment->academic_year_id) {
            return null;
        }

        return DepartmentFeeSchedule::query()
            ->where('department_id', $departmentId)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->first();
    }

    /**
     * Calcule les devis de paiement global de plusieurs inscriptions en chargeant leurs barèmes sans requêtes répétées.
     * @param  Collection<int, Enrollment>  $enrollments
     * @return Collection<int, array<string, mixed>>
     */
    public function quotesByEnrollment(Collection $enrollments): Collection
    {
        $uniqueEnrollments = $enrollments->unique('id')->values();
        if ($uniqueEnrollments->isEmpty()) {
            return collect();
        }

        $departmentIds = $uniqueEnrollments
            ->map(fn (Enrollment $enrollment) => $enrollment->program?->department_id ?? $enrollment->student?->department_id)
            ->filter()
            ->unique()
            ->values();
        $yearIds = $uniqueEnrollments
            ->pluck('academic_year_id')
            ->filter()
            ->unique()
            ->values();

        $schedules = ($departmentIds->isNotEmpty() && $yearIds->isNotEmpty())
            ? DepartmentFeeSchedule::query()
                ->whereIn('department_id', $departmentIds)
                ->whereIn('academic_year_id', $yearIds)
                ->get()
                ->keyBy(fn (DepartmentFeeSchedule $schedule) => $schedule->department_id.'-'.$schedule->academic_year_id)
            : collect();

        return $uniqueEnrollments->mapWithKeys(function (Enrollment $enrollment) use ($schedules): array {
            $departmentId = $enrollment->program?->department_id ?? $enrollment->student?->department_id;
            $schedule = $departmentId
                ? $schedules->get($departmentId.'-'.$enrollment->academic_year_id)
                : null;

            return [$enrollment->id => $this->fullPaymentQuote($enrollment, $schedule)];
        });
    }
}
