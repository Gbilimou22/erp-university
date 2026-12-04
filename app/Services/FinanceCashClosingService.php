<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Calcule les mouvements espèces attribués à un agent avant leur clôture immuable. */
class FinanceCashClosingService
{
    /**
     * Calcule les entrées, remboursements et paiements espèces d’un agent pour une date donnée.
     *
     * @return array{cash_collected: string, cash_refunded: string, expected_cash: string, payment_count: int, refund_count: int}
     */
    public function calculate(int $cashierId, string $date): array
    {
        $collected = DB::table('payments')
            ->where('recorded_by', $cashierId)
            ->where('payment_method', 'cash')
            ->whereIn('status', ['confirmed', 'refunded'])
            ->whereDate('paid_at', $date)
            ->selectRaw('COALESCE(SUM(amount), 0) as amount, COUNT(*) as count')
            ->first();

        $refunded = DB::table('payments')
            ->where('refunded_by', $cashierId)
            ->where('payment_method', 'cash')
            ->where('status', 'refunded')
            ->whereDate('refunded_at', $date)
            ->selectRaw('COALESCE(SUM(amount), 0) as amount, COUNT(*) as count')
            ->first();

        $collectedCents = $this->toCents($collected->amount);
        $refundedCents = $this->toCents($refunded->amount);

        return [
            'cash_collected' => $this->fromCents($collectedCents),
            'cash_refunded' => $this->fromCents($refundedCents),
            'expected_cash' => $this->fromCents($collectedCents - $refundedCents),
            'payment_count' => (int) $collected->count,
            'refund_count' => (int) $refunded->count,
        ];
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
