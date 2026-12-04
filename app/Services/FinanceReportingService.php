<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Agrège les mouvements financiers par période, mode de paiement et périmètre académique. */
class FinanceReportingService
{
    /**
     * Construit les totaux d’encaissement, de remboursement, d’annulation et de remise pour une période.
     *
     * @param  array{from: string, to: string, program_id?: string|null, academic_year_id?: int|null}  $filters
     * @return array<string, mixed>
     */
    public function build(array $filters): array
    {
        $collectedByMethod = $this->sumPayments($filters, 'paid_at', ['confirmed', 'refunded'], 'method');
        $refundsByMethod = $this->sumPayments($filters, 'refunded_at', ['refunded'], 'method');
        $collectedByProgram = $this->sumPayments($filters, 'paid_at', ['confirmed', 'refunded'], 'program');
        $refundsByProgram = $this->sumPayments($filters, 'refunded_at', ['refunded'], 'program');
        $collectedByYear = $this->sumPayments($filters, 'paid_at', ['confirmed', 'refunded'], 'year');
        $refundsByYear = $this->sumPayments($filters, 'refunded_at', ['refunded'], 'year');
        $discounts = $this->sumDiscounts($filters);

        $collectedCents = array_sum(array_map(
            fn (object $row): int => $this->toCents($row->amount),
            $collectedByMethod,
        ));
        $refundCents = array_sum(array_map(
            fn (object $row): int => $this->toCents($row->amount),
            $refundsByMethod,
        ));
        $discountCents = array_sum(array_map(
            fn (object $row): int => $this->toCents($row->amount),
            $discounts,
        ));

        return [
            'summary' => [
                'collected' => $this->fromCents($collectedCents),
                'refunds' => $this->fromCents($refundCents),
                'net' => $this->fromCents($collectedCents - $refundCents),
                'discounts' => $this->fromCents($discountCents),
                'cancelled' => $this->sumCancelled($filters),
            ],
            'byMethod' => $this->mergeMovements($collectedByMethod, $refundsByMethod),
            'byProgram' => $this->mergeMovements($collectedByProgram, $refundsByProgram),
            'byAcademicYear' => $this->mergeMovements($collectedByYear, $refundsByYear),
            'discountsByType' => $discounts,
        ];
    }

    /**
     * Agrège les paiements ou remboursements par une dimension autorisée.
     *
     * @param  array{from: string, to: string, program_id?: string|null, academic_year_id?: int|null}  $filters
     * @param  array<int, string>  $statuses
     * @return array<int, object>
     */
    private function sumPayments(array $filters, string $dateColumn, array $statuses, string $grouping): array
    {
        $query = $this->paymentBaseQuery($filters)
            ->whereIn('payments.status', $statuses)
            ->whereBetween("payments.{$dateColumn}", [
                $filters['from'].' 00:00:00',
                $filters['to'].' 23:59:59',
            ]);

        match ($grouping) {
            'method' => $query
                ->selectRaw('payments.payment_method as group_key, payments.payment_method as label, SUM(payments.amount) as amount, COUNT(*) as count')
                ->groupBy('payments.payment_method'),
            'program' => $query
                ->selectRaw("programs.id as group_key, COALESCE(programs.code, '—') as code, COALESCE(programs.name, 'Filière non définie') as label, SUM(payments.amount) as amount, COUNT(*) as count")
                ->groupBy('programs.id', 'programs.code', 'programs.name'),
            'year' => $query
                ->selectRaw('academic_years.id as group_key, academic_years.name as label, SUM(payments.amount) as amount, COUNT(*) as count')
                ->groupBy('academic_years.id', 'academic_years.name'),
            default => throw new \InvalidArgumentException('Dimension de rapport financier invalide.'),
        };

        return $query->orderBy('label')->get()->all();
    }

    /**
     * Construit la requête commune qui applique les périmètres académiques demandés.
     *
     * @param  array{from: string, to: string, program_id?: string|null, academic_year_id?: int|null}  $filters
     */
    private function paymentBaseQuery(array $filters): Builder
    {
        $query = DB::table('payments')
            ->join('student_fees', 'payments.student_fee_id', '=', 'student_fees.id')
            ->join('enrollments', 'student_fees.enrollment_id', '=', 'enrollments.id')
            ->leftJoin('programs', 'enrollments.program_id', '=', 'programs.id')
            ->join('academic_years', 'enrollments.academic_year_id', '=', 'academic_years.id');

        if (! empty($filters['program_id'])) {
            $query->where('enrollments.program_id', $filters['program_id']);
        }

        if (! empty($filters['academic_year_id'])) {
            $query->where('enrollments.academic_year_id', $filters['academic_year_id']);
        }

        return $query;
    }

    /**
     * Agrège les réductions enregistrées au moment de leur application, par type.
     *
     * @param  array{from: string, to: string, program_id?: string|null, academic_year_id?: int|null}  $filters
     * @return array<int, object>
     */
    private function sumDiscounts(array $filters): array
    {
        $query = DB::table('student_fees')
            ->join('enrollments', 'student_fees.enrollment_id', '=', 'enrollments.id')
            ->leftJoin('programs', 'enrollments.program_id', '=', 'programs.id')
            ->join('academic_years', 'enrollments.academic_year_id', '=', 'academic_years.id')
            ->whereNotNull('student_fees.discount_applied_at')
            ->whereBetween('student_fees.discount_applied_at', [
                $filters['from'].' 00:00:00',
                $filters['to'].' 23:59:59',
            ])
            ->where('student_fees.discount_amount', '>', 0);

        if (! empty($filters['program_id'])) {
            $query->where('enrollments.program_id', $filters['program_id']);
        }

        if (! empty($filters['academic_year_id'])) {
            $query->where('enrollments.academic_year_id', $filters['academic_year_id']);
        }

        return $query
            ->selectRaw("COALESCE(student_fees.discount_type, 'discount') as discount_type, SUM(student_fees.discount_amount) as amount, COUNT(*) as count")
            ->groupBy('student_fees.discount_type')
            ->orderBy('discount_type')
            ->get()
            ->all();
    }

    /**
     * Totalise les annulations intervenues pendant la période.
     *
     * @param  array{from: string, to: string, program_id?: string|null, academic_year_id?: int|null}  $filters
     */
    private function sumCancelled(array $filters): string
    {
        $amount = $this->paymentBaseQuery($filters)
            ->where('payments.status', 'cancelled')
            ->whereBetween('payments.cancelled_at', [
                $filters['from'].' 00:00:00',
                $filters['to'].' 23:59:59',
            ])
            ->sum('payments.amount');

        return $this->fromCents($this->toCents($amount));
    }

    /**
     * Combine les montants encaissés et remboursés en gardant les dimensions de regroupement.
     *
     * @param  array<int, object>  $collected
     * @param  array<int, object>  $refunds
     * @return array<int, array<string, mixed>>
     */
    private function mergeMovements(array $collected, array $refunds): array
    {
        $groups = [];

        foreach ([['rows' => $collected, 'movement' => 'collected'], ['rows' => $refunds, 'movement' => 'refunds']] as $set) {
            foreach ($set['rows'] as $row) {
                $key = (string) ($row->group_key ?? 'undefined');
                $groups[$key] ??= [
                    'key' => $key,
                    'label' => $row->label,
                    'code' => $row->code ?? null,
                    'collected_cents' => 0,
                    'refunds_cents' => 0,
                    'payment_count' => 0,
                    'refund_count' => 0,
                ];
                $amountKey = $set['movement'].'_cents';
                $countKey = $set['movement'] === 'collected' ? 'payment_count' : 'refund_count';
                $groups[$key][$amountKey] += $this->toCents($row->amount);
                $groups[$key][$countKey] += (int) $row->count;
            }
        }

        return array_values(array_map(function (array $group): array {
            return [
                'key' => $group['key'],
                'label' => $group['label'],
                'code' => $group['code'],
                'collected' => $this->fromCents($group['collected_cents']),
                'refunds' => $this->fromCents($group['refunds_cents']),
                'net' => $this->fromCents($group['collected_cents'] - $group['refunds_cents']),
                'payment_count' => $group['payment_count'],
                'refund_count' => $group['refund_count'],
            ];
        }, $groups));
    }

    private function toCents(mixed $value): int
    {
        $amount = (string) $value;
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function fromCents(int $cents): string
    {
        $absoluteCents = abs($cents);
        $sign = $cents < 0 ? '-' : '';

        return sprintf('%s%d.%02d', $sign, intdiv($absoluteCents, 100), $absoluteCents % 100);
    }
}
