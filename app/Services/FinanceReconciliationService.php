<?php

namespace App\Services;

use App\Models\FinanceReconciliation;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SplFileObject;

/** Compare un relevé importé au registre ERP et conserve les écarts sans modifier les paiements. */
class FinanceReconciliationService
{
    private const MAX_ROWS = 10000;

    public function __construct(private StudentFeeLedger $ledger) {}

    public function reconcile(
        UploadedFile $statement,
        string $periodStart,
        string $periodEnd,
        ?int $performerId,
    ): FinanceReconciliation {
        $rows = $this->parseStatement($statement, $periodStart, $periodEnd);
        $references = array_column($rows, 'reference_number');
        $referenceCounts = array_count_values($references);
        $duplicateReferences = array_fill_keys(
            array_keys(array_filter($referenceCounts, fn (int $count) => $count > 1)),
            true,
        );
        $presentReferences = array_fill_keys($references, true);
        $paymentsByReference = Payment::query()
            ->whereIn('reference_number', array_unique($references))
            ->get(['id', 'reference_number', 'amount', 'status', 'paid_at'])
            ->keyBy('reference_number');
        $periodPayments = Payment::query()
            ->where('status', 'confirmed')
            ->whereDate('paid_at', '>=', $periodStart)
            ->whereDate('paid_at', '<=', $periodEnd)
            ->orderBy('id')
            ->get(['id', 'reference_number', 'amount']);

        $counts = [
            'matched_rows' => 0,
            'amount_mismatch_rows' => 0,
            'unknown_reference_rows' => 0,
            'duplicate_reference_rows' => 0,
            'reversed_payment_rows' => 0,
            'date_mismatch_rows' => 0,
            'missing_in_statement_rows' => 0,
        ];
        $statementTotalCents = 0;
        $lines = [];

        foreach ($rows as $row) {
            $statementTotalCents += $row['amount_cents'];
            $payment = $paymentsByReference->get($row['reference_number']);

            if (isset($duplicateReferences[$row['reference_number']])) {
                $status = 'duplicate_reference';
                $counts['duplicate_reference_rows']++;
            } elseif ($payment === null) {
                $status = 'unknown_reference';
                $counts['unknown_reference_rows']++;
            } elseif ($payment->status !== 'confirmed') {
                $status = 'reversed_payment';
                $counts['reversed_payment_rows']++;
            } else {
                $amountMatches = $this->ledger->decimalToCents((string) $payment->amount) === $row['amount_cents'];
                $dateMatches = $payment->paid_at?->toDateString() === $row['statement_date'];

                if (! $amountMatches) {
                    $counts['amount_mismatch_rows']++;
                }
                if (! $dateMatches) {
                    $counts['date_mismatch_rows']++;
                }

                $status = match (true) {
                    ! $amountMatches && ! $dateMatches => 'amount_date_mismatch',
                    ! $amountMatches => 'amount_mismatch',
                    ! $dateMatches => 'date_mismatch',
                    default => 'matched',
                };
                if ($status === 'matched') {
                    $counts['matched_rows']++;
                }
            }

            $lines[] = [
                'line_number' => $row['line_number'],
                'reference_number' => $row['reference_number'],
                'statement_date' => $row['statement_date'],
                'system_date' => $payment?->paid_at?->toDateString(),
                'statement_amount' => $this->ledger->formatCents($row['amount_cents']),
                'payment_id' => $payment?->id,
                'system_amount' => $payment?->amount,
                'status' => $status,
            ];
        }

        foreach ($periodPayments as $payment) {
            if (isset($presentReferences[$payment->reference_number])) {
                continue;
            }

            $counts['missing_in_statement_rows']++;
            $lines[] = [
                'line_number' => null,
                'reference_number' => $payment->reference_number,
                'statement_date' => null,
                'system_date' => $payment->paid_at?->toDateString(),
                'statement_amount' => null,
                'payment_id' => $payment->id,
                'system_amount' => $payment->amount,
                'status' => 'missing_in_statement',
            ];
        }

        $filePath = $statement->getRealPath();
        $hash = $filePath ? hash_file('sha256', $filePath) : false;
        if ($hash === false) {
            throw ValidationException::withMessages(['statement' => 'Le fichier importé ne peut pas être lu.']);
        }

        $filename = basename(str_replace('\\', '/', $statement->getClientOriginalName()));
        $filename = preg_replace('/[\x00-\x1F\x7F]/', '_', $filename) ?? 'statement.csv';
        $filename = mb_substr($filename, 0, 255);
        $filename = trim($filename) !== '' ? $filename : 'statement.csv';

        return DB::transaction(function () use (
            $performerId,
            $filename,
            $hash,
            $periodStart,
            $periodEnd,
            $rows,
            $counts,
            $statementTotalCents,
            $periodPayments,
            $lines,
        ): FinanceReconciliation {
            $systemTotalCents = $periodPayments->sum(
                fn (Payment $payment) => $this->ledger->decimalToCents((string) $payment->amount),
            );
            $reconciliation = FinanceReconciliation::query()->create([
                'performed_by' => $performerId,
                'statement_filename' => $filename,
                'statement_sha256' => $hash,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'statement_rows' => count($rows),
                ...$counts,
                'statement_total' => $this->ledger->formatCents($statementTotalCents),
                'system_total' => $this->ledger->formatCents($systemTotalCents),
            ]);

            foreach ($lines as $line) {
                $reconciliation->lines()->create($line);
            }

            return $reconciliation;
        });
    }

    /**
     * Lit un CSV strictement formé avec les colonnes reference_number, amount et paid_at.
     *
     * @return array<int, array{line_number: int, reference_number: string, amount_cents: int, statement_date: string}>
     */
    private function parseStatement(UploadedFile $statement, string $periodStart, string $periodEnd): array
    {
        $path = $statement->getRealPath();
        if (! $path) {
            throw ValidationException::withMessages(['statement' => 'Le fichier importé ne peut pas être lu.']);
        }

        $file = new SplFileObject($path, 'r');
        $headerLine = $file->fgets();
        if (! is_string($headerLine) || trim($headerLine) === '') {
            throw ValidationException::withMessages(['statement' => 'Le fichier CSV est vide ou ne contient pas d’en-tête.']);
        }
        $headerLine = preg_replace('/^\xEF\xBB\xBF/', '', $headerLine) ?? $headerLine;

        $delimiter = null;
        $headers = [];
        foreach ([',', ';', "\t"] as $candidate) {
            $candidateHeaders = str_getcsv($headerLine, $candidate, '"', '');
            $normalized = array_map(fn (string $header) => strtolower(trim($header)), $candidateHeaders);
            if (count(array_intersect(['reference_number', 'amount', 'paid_at'], $normalized)) === 3) {
                $delimiter = $candidate;
                $headers = $normalized;
                break;
            }
        }

        if ($delimiter === null) {
            throw ValidationException::withMessages([
                'statement' => 'L’en-tête doit contenir exactement les colonnes reference_number, amount et paid_at (séparateur virgule, point-virgule ou tabulation).',
            ]);
        }

        $columns = [
            'reference_number' => array_search('reference_number', $headers, true),
            'amount' => array_search('amount', $headers, true),
            'paid_at' => array_search('paid_at', $headers, true),
        ];
        $rows = [];
        $lineNumber = 1;

        while (! $file->eof()) {
            $values = $file->fgetcsv($delimiter, '"', '');
            $lineNumber++;
            if (! is_array($values) || $values === [null] || count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                throw ValidationException::withMessages(['statement' => 'Un relevé ne peut pas dépasser 10 000 lignes de transactions.']);
            }

            $reference = trim((string) ($values[$columns['reference_number']] ?? ''));
            if ($reference === '' || mb_strlen($reference) > 150) {
                throw ValidationException::withMessages([
                    'statement' => "La référence de la ligne {$lineNumber} est vide ou dépasse 150 caractères.",
                ]);
            }

            $amountCents = $this->parseAmountToCents((string) ($values[$columns['amount']] ?? ''), $lineNumber);
            $statementDate = $this->parseDate((string) ($values[$columns['paid_at']] ?? ''), $lineNumber);
            if ($statementDate < $periodStart || $statementDate > $periodEnd) {
                throw ValidationException::withMessages([
                    'statement' => "La date de la ligne {$lineNumber} est hors de la période choisie.",
                ]);
            }

            $rows[] = [
                'line_number' => $lineNumber,
                'reference_number' => $reference,
                'amount_cents' => $amountCents,
                'statement_date' => $statementDate,
            ];
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['statement' => 'Le relevé ne contient aucune transaction à rapprocher.']);
        }

        return $rows;
    }

    private function parseAmountToCents(string $value, int $lineNumber): int
    {
        $normalized = str_replace([' ', "\u{00A0}"], '', trim($value));
        if (preg_match('/^\d+(?:[.,]\d{1,2})?$/', $normalized) !== 1) {
            throw ValidationException::withMessages([
                'statement' => "Le montant de la ligne {$lineNumber} doit être positif et comporter au plus deux décimales.",
            ]);
        }

        $cents = $this->ledger->decimalToCents(str_replace(',', '.', $normalized));
        if ($cents <= 0) {
            throw ValidationException::withMessages([
                'statement' => "Le montant de la ligne {$lineNumber} doit être supérieur à zéro.",
            ]);
        }

        return $cents;
    }

    private function parseDate(string $value, int $lineNumber): string
    {
        $value = trim($value);
        foreach (['!Y-m-d', '!d/m/Y'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat($format, $value);
            } catch (InvalidFormatException) {
                continue;
            }
            $expected = $format === '!Y-m-d' ? 'Y-m-d' : 'd/m/Y';
            if ($date && $date->format($expected) === $value) {
                return $date->toDateString();
            }
        }

        throw ValidationException::withMessages([
            'statement' => "La date de la ligne {$lineNumber} doit respecter AAAA-MM-JJ ou JJ/MM/AAAA.",
        ]);
    }
}
