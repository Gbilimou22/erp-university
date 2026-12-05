<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Enrollment;
use App\Models\FinanceCashClosing;
use App\Models\FinanceFollowUp;
use App\Models\FinanceOperationApproval;
use App\Models\FinanceReconciliation;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Models\Program;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\FinanceCashClosingService;
use App\Services\FinanceReconciliationService;
use App\Services\FinanceReportingService;
use App\Services\StudentFeeLedger;
use App\Services\WorkflowNotifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Gère la consultation, l’export, les paiements, les réductions et les opérations de correction financière. */
class FinanceController extends Controller
{
    /**
     * Initialise les propriétés à partir des dépendances ou valeurs fournies au constructeur.
     */
    public function __construct(
        private StudentFeeLedger $ledger,
        private FinanceReconciliationService $reconciliationService,
        private FinanceReportingService $reportingService,
        private FinanceCashClosingService $cashClosingService,
    ) {}

    /**
     * Construit la requête des frais avec les relations de paiement et les filtres de recherche transmis.
     */
    private function filteredQuery(Request $request): Builder
    {
        $query = StudentFee::query()->with([
            'enrollment.student:id,department_id,registration_number,first_name,last_name,email',
            'enrollment.academicYear:id,name',
            'enrollment.program:id,department_id,code,name',
            'discountApplier:id,name',
            'payments' => fn ($payments) => $payments
                ->with(['recorder:id,name', 'canceller:id,name', 'refunder:id,name'])
                ->orderByDesc('paid_at')
                ->orderByDesc('id'),
        ]);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function (Builder $sub) use ($search): void {
                $sub->whereHas('enrollment.student', fn (Builder $studentQuery) => $studentQuery
                    ->where('first_name', 'ilike', "%{$search}%")
                    ->orWhere('last_name', 'ilike', "%{$search}%")
                    ->orWhere('registration_number', 'ilike', "%{$search}%"))
                    ->orWhereHas('payments', fn (Builder $paymentQuery) => $paymentQuery
                        ->where('reference_number', 'ilike', "%{$search}%")
                        ->orWhere('receipt_number', 'ilike', "%{$search}%"));
            });
        }

        if ($request->filled('academic_year_id')) {
            $academicYearId = $request->integer('academic_year_id');
            if ($academicYearId > 0) {
                $query->whereHas('enrollment', fn (Builder $enrollmentQuery) => $enrollmentQuery->where('academic_year_id', $academicYearId));
            }
        }

        if ($request->filled('program_id')) {
            $programId = trim($request->string('program_id')->toString());
            if ($programId !== '') {
                $query->whereHas('enrollment', fn (Builder $enrollmentQuery) => $enrollmentQuery->where('program_id', $programId));
            }
        }

        $feeType = $request->string('fee_type')->toString();
        if (in_array($feeType, ['registration', 'tuition', 'other'], true)) {
            $query->where('fee_type', $feeType);
        }

        $status = $request->string('status')->toString();
        if (in_array($status, ['paid', 'overdue', 'partial', 'due'], true)) {
            $confirmedSumSql = "COALESCE((SELECT SUM(amount) FROM payments WHERE payments.student_fee_id = student_fees.id AND payments.status = 'confirmed'), 0)";
            $netSql = 'GREATEST(0, student_fees.amount - COALESCE(student_fees.discount_amount, 0))';
            $today = today()->toDateString();

            match ($status) {
                'paid' => $query->whereRaw("({$netSql} - {$confirmedSumSql}) <= 0"),
                'overdue' => $query
                    ->whereRaw("({$netSql} - {$confirmedSumSql}) > 0")
                    ->whereDate('due_date', '<', $today),
                'partial' => $query
                    ->whereRaw("({$netSql} - {$confirmedSumSql}) > 0")
                    ->whereRaw("{$confirmedSumSql} > 0")
                    ->where(fn (Builder $q) => $q->whereNull('due_date')->orWhereDate('due_date', '>=', $today)),
                'due' => $query
                    ->whereRaw("({$netSql} - {$confirmedSumSql}) > 0")
                    ->whereRaw("{$confirmedSumSql} <= 0")
                    ->where(fn (Builder $q) => $q->whereNull('due_date')->orWhereDate('due_date', '>=', $today)),
            };
        }

        return $query;
    }

    /**
     * Prépare le registre des frais, les soldes calculés et les choix de filtre pour l’écran Finance.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $canApproveFinanceOperations = $user?->hasPermission('finance.approve') ?? false;
        $filteredQuery = $this->filteredQuery($request);
        $summaryFees = (clone $filteredQuery)
            ->with('payments:id,student_fee_id,amount,status')
            ->get(['id', 'amount', 'discount_amount', 'due_date']);

        $fees = $filteredQuery->orderByDesc('enrollment_id')->orderBy('due_date')->orderBy('id')->paginate(30)->withQueryString();
        $enrollments = EloquentCollection::make(
            $fees->getCollection()
                ->pluck('enrollment')
                ->filter()
                ->unique('id')
                ->values()
                ->all(),
        );
        $enrollments->loadMissing(['fees.payments']);
        $quotesByEnrollment = $this->ledger->quotesByEnrollment($enrollments);

        $fees->getCollection()->transform(function (StudentFee $fee) use ($quotesByEnrollment) {
            $decorated = $this->ledger->decorateFee($fee);
            $decorated->setAttribute('enrollment_settlement', $quotesByEnrollment->get($fee->enrollment_id));

            return $decorated;
        });

        return Inertia::render('Admin/Finance/Index', [
            'fees' => $fees,
            'summary' => $this->ledger->summarizeFees($summaryFees),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
                'academic_year_id' => $request->string('academic_year_id')->toString(),
                'fee_type' => $request->string('fee_type')->toString(),
                'program_id' => $request->string('program_id')->toString(),
            ],
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name', 'is_current']),
            'programs' => Program::query()->orderBy('code')->get(['id', 'code', 'name']),
            'canManagePayments' => $request->user()?->hasPermission('finance.manage') ?? false,
            'operationApprovals' => FinanceOperationApproval::query()
                ->where(function ($query) use ($user, $canApproveFinanceOperations): void {
                    if ($canApproveFinanceOperations) {
                        $query->where('status', 'pending');
                    }

                    $query->orWhere('requested_by', $user?->id);
                })
                ->with([
                    'requester:id,name',
                    'reviewer:id,name',
                    'target' => function (MorphTo $morphTo): void {
                        $morphTo->morphWith([
                            Payment::class => ['studentFee.enrollment.student'],
                            Enrollment::class => ['student'],
                        ]);
                    },
                ])
                ->latest('id')
                ->limit(50)
                ->get()
                ->map(function (FinanceOperationApproval $approval) use ($canApproveFinanceOperations, $user): FinanceOperationApproval {
                    $approval->setAttribute(
                        'can_approve',
                        $canApproveFinanceOperations
                            && $approval->status === 'pending'
                            && (int) $approval->requested_by !== (int) $user?->id,
                    );

                    return $approval;
                }),
        ]);
    }

    /**
     * Affiche les échéances en retard et leur historique de relances dans un espace dédié.
     */
    public function followUps(Request $request): Response
    {
        $overdueFees = StudentFee::query()
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->whereRaw(
                'GREATEST(0, student_fees.amount - COALESCE(student_fees.discount_amount, 0)) > COALESCE((SELECT SUM(amount) FROM payments WHERE payments.student_fee_id = student_fees.id AND payments.status = ?), 0)',
                ['confirmed'],
            )
            ->with([
                'enrollment.student:id,registration_number,first_name,last_name',
                'enrollment.academicYear:id,name',
                'enrollment.program:id,code,name',
                'payments' => fn ($payments) => $payments->where('status', 'confirmed'),
                'financeFollowUps' => fn ($followUps) => $followUps
                    ->with('recorder:id,name')
                    ->orderByDesc('contacted_at')
                    ->orderByDesc('id'),
                'financeFollowUpDeliveries' => fn ($deliveries) => $deliveries
                    ->orderBy('reminder_number'),
            ])
            ->withCount('financeFollowUps')
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate(20, ['*'], 'overdue_page')
            ->withQueryString();

        $overdueFees->getCollection()->transform(function (StudentFee $fee): StudentFee {
            $decorated = $this->ledger->decorateFee($fee);
            $decorated->setAttribute('overdue_days', $fee->due_date->diffInDays(today()));

            return $decorated;
        });

        return Inertia::render('Admin/Finance/FollowUps', [
            'overdueFees' => $overdueFees,
            'canManagePayments' => $request->user()?->hasPermission('finance.manage') ?? false,
        ]);
    }

    /**
     * Présente l’import CSV et les rapprochements déjà réalisés dans un écran séparé.
     */
    public function reconciliations(Request $request): Response
    {
        return Inertia::render('Admin/Finance/Reconciliations', [
            'reconciliations' => FinanceReconciliation::query()
                ->latest('id')
                ->limit(10)
                ->get([
                    'id',
                    'statement_filename',
                    'period_start',
                    'period_end',
                    'statement_rows',
                    'matched_rows',
                    'amount_mismatch_rows',
                    'unknown_reference_rows',
                    'duplicate_reference_rows',
                    'reversed_payment_rows',
                    'date_mismatch_rows',
                    'missing_in_statement_rows',
                    'created_at',
                ]),
            'activeReconciliation' => $this->activeReconciliation($request),
        ]);
    }

    /**
     * Enregistre une tentative manuelle de relance seulement si l’échéance a toujours un solde en retard.
     */
    public function recordFollowUp(Request $request, StudentFee $fee): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => ['required', 'in:phone,email,in_person,other'],
            'outcome' => ['required', 'in:reached,no_answer,promised_payment,dispute,other'],
            'notes' => ['nullable', 'string', 'max:500'],
            'next_follow_up_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        DB::transaction(function () use ($request, $fee, $validated): void {
            $lockedFee = StudentFee::query()
                ->with('payments')
                ->lockForUpdate()
                ->findOrFail($fee->id);
            $metrics = $this->ledger->metricsForFee($lockedFee);

            if ($lockedFee->due_date === null
                || $lockedFee->due_date->isToday()
                || $lockedFee->due_date->isFuture()
                || $metrics['balance_cents'] <= 0) {
                throw ValidationException::withMessages([
                    'channel' => 'Le suivi de relance est réservé aux échéances en retard avec un solde restant.',
                ]);
            }

            $followUp = FinanceFollowUp::query()->create([
                'student_fee_id' => $lockedFee->id,
                'recorded_by' => $request->user()->id,
                'channel' => $validated['channel'],
                'outcome' => $validated['outcome'],
                'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                'contacted_at' => now(),
                'next_follow_up_at' => $validated['next_follow_up_at'] ?? null,
            ]);

            if ($followUp->outcome === 'dispute' && $lockedFee->follow_ups_paused_at === null) {
                $lockedFee->forceFill(['follow_ups_paused_at' => now()])->save();
            }

            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => 'finance.follow_up_recorded',
                'auditable_type' => FinanceFollowUp::class,
                'auditable_id' => $followUp->id,
                'before' => null,
                'after' => [
                    'student_fee_id' => $lockedFee->id,
                    'channel' => $followUp->channel,
                    'outcome' => $followUp->outcome,
                    'next_follow_up_at' => $followUp->next_follow_up_at?->toDateString(),
                    'automatic_follow_ups_paused' => $lockedFee->fresh()->follow_ups_paused_at !== null,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', 'Le suivi de relance a été enregistré.');
    }

    public function resumeFollowUps(Request $request, StudentFee $fee): RedirectResponse
    {
        DB::transaction(function () use ($request, $fee): void {
            $lockedFee = StudentFee::query()->lockForUpdate()->findOrFail($fee->id);

            if ($lockedFee->follow_ups_paused_at === null) {
                throw ValidationException::withMessages([
                    'follow_up' => 'Les relances automatiques de cette échéance ne sont pas suspendues.',
                ]);
            }

            $pausedAt = $lockedFee->follow_ups_paused_at->toIso8601String();
            $lockedFee->forceFill(['follow_ups_paused_at' => null])->save();

            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => 'finance.follow_up_resumed',
                'auditable_type' => StudentFee::class,
                'auditable_id' => $lockedFee->id,
                'before' => ['follow_ups_paused_at' => $pausedAt],
                'after' => ['follow_ups_paused_at' => null],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', 'Les relances automatiques ont été réactivées.');
    }

    /**
     * Affiche les mouvements financiers par période, mode de paiement et périmètre académique.
     */
    public function reports(Request $request): Response
    {
        $filters = $this->validatedReportFilters($request);

        return Inertia::render('Admin/Finance/Reports', [
            'filters' => $filters,
            'report' => $this->reportingService->build($filters),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name']),
            'programs' => Program::query()->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    /**
     * Exporte les synthèses du rapport avec protection contre l’interprétation des cellules comme formules.
     */
    public function exportReportCsv(Request $request): StreamedResponse
    {
        $filters = $this->validatedReportFilters($request);
        $report = $this->reportingService->build($filters);

        AuditEvent::create([
            'actor_id' => $request->user()?->id,
            'action' => 'finance.report_exported',
            'auditable_type' => Payment::class,
            'auditable_id' => null,
            'after' => ['filters' => $filters],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->streamDownload(function () use ($report): void {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                throw new \RuntimeException('Impossible d’ouvrir le flux du rapport financier.');
            }

            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Section', 'Dimension', 'Encaissements', 'Remboursements', 'Net', 'Remises', 'Annulations', 'Paiements', 'Remboursements'], ';', '"', '');
            fputcsv($stream, [
                'Synthèse',
                'Période',
                $report['summary']['collected'],
                $report['summary']['refunds'],
                $report['summary']['net'],
                $report['summary']['discounts'],
                $report['summary']['cancelled'],
                '',
                '',
            ], ';', '"', '');

            foreach ([
                'Mode de paiement' => $report['byMethod'],
                'Filière' => $report['byProgram'],
                'Année universitaire' => $report['byAcademicYear'],
            ] as $section => $rows) {
                foreach ($rows as $row) {
                    $label = $row['code'] ? $row['code'].' — '.$row['label'] : $row['label'];
                    fputcsv($stream, [
                        $section,
                        $this->spreadsheetSafeValue($label),
                        $row['collected'],
                        $row['refunds'],
                        $row['net'],
                        '',
                        '',
                        $row['payment_count'],
                        $row['refund_count'],
                    ], ';', '"', '');
                }
            }

            foreach ($report['discountsByType'] as $discount) {
                fputcsv($stream, [
                    'Remises',
                    $this->spreadsheetSafeValue($discount->discount_type),
                    '',
                    '',
                    '',
                    $discount->amount,
                    '',
                    $discount->count,
                    '',
                ], ';', '"', '');
            }

            fclose($stream);
        }, "rapport-financier-{$filters['from']}-{$filters['to']}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Valide les filtres de période et ajoute les valeurs par défaut pour l’intervalle courant.
     *
     * @return array{from: string, to: string, program_id: string|null, academic_year_id: int|null}
     */
    private function validatedReportFilters(Request $request): array
    {
        $request->mergeIfMissing([
            'from' => now()->startOfMonth()->toDateString(),
            'to' => today()->toDateString(),
        ]);
        $validated = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'program_id' => ['nullable', 'string', 'exists:programs,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
        ]);

        return [
            'from' => $validated['from'],
            'to' => $validated['to'],
            'program_id' => $validated['program_id'] ?? null,
            'academic_year_id' => isset($validated['academic_year_id']) ? (int) $validated['academic_year_id'] : null,
        ];
    }

    /**
     * Affiche le montant attendu et les clôtures espèces immuables par agent.
     */
    public function cashClosings(Request $request): Response
    {
        $request->mergeIfMissing(['business_date' => today()->toDateString()]);
        $validated = $request->validate([
            'business_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $businessDate = $validated['business_date'];
        $cashier = $request->user();
        $closing = FinanceCashClosing::query()
            ->where('cashier_id', $cashier->id)
            ->whereDate('business_date', $businessDate)
            ->first();
        $expected = $closing ? [
            'cash_collected' => $closing->cash_collected,
            'cash_refunded' => $closing->cash_refunded,
            'expected_cash' => $closing->expected_cash,
            'payment_count' => $closing->payment_count,
            'refund_count' => $closing->refund_count,
        ] : $this->cashClosingService->calculate($cashier->id, $businessDate);

        return Inertia::render('Admin/Finance/CashClosings', [
            'businessDate' => $businessDate,
            'expected' => $expected,
            'closing' => $closing,
            'closings' => FinanceCashClosing::query()
                ->with('cashier:id,name')
                ->latest('business_date')
                ->latest('id')
                ->limit(50)
                ->get(),
        ]);
    }

    /**
     * Enregistre une clôture espèces définitive pour l’agent connecté et la date choisie.
     */
    public function closeCashRegister(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'counted_cash' => ['required', 'regex:/^\d+(?:\.\d{1,2})?$/', 'max:9999999999.99'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $cashier = $request->user();

        DB::transaction(function () use ($request, $validated, $cashier): void {
            User::query()->lockForUpdate()->findOrFail($cashier->id);
            $existing = FinanceCashClosing::query()
                ->where('cashier_id', $cashier->id)
                ->whereDate('business_date', $validated['business_date'])
                ->lockForUpdate()
                ->exists();
            if ($existing) {
                throw ValidationException::withMessages([
                    'business_date' => 'Cette journée est déjà clôturée et ne peut pas être modifiée.',
                ]);
            }

            $expected = $this->cashClosingService->calculate($cashier->id, $validated['business_date']);
            $countedCents = $this->ledger->decimalToCents((string) $validated['counted_cash']);
            $expectedCents = $this->ledger->decimalToCents($expected['expected_cash']);
            $closing = FinanceCashClosing::query()->create([
                'cashier_id' => $cashier->id,
                'business_date' => $validated['business_date'],
                'cash_collected' => $expected['cash_collected'],
                'cash_refunded' => $expected['cash_refunded'],
                'expected_cash' => $expected['expected_cash'],
                'counted_cash' => $this->ledger->formatCents($countedCents),
                'variance' => $this->ledger->formatCents($countedCents - $expectedCents),
                'payment_count' => $expected['payment_count'],
                'refund_count' => $expected['refund_count'],
                'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                'closed_at' => now(),
            ]);

            AuditEvent::create([
                'actor_id' => $cashier->id,
                'action' => 'finance.cash_register_closed',
                'auditable_type' => FinanceCashClosing::class,
                'auditable_id' => $closing->id,
                'before' => null,
                'after' => [
                    'business_date' => $closing->business_date->toDateString(),
                    'cash_collected' => $closing->cash_collected,
                    'cash_refunded' => $closing->cash_refunded,
                    'expected_cash' => $closing->expected_cash,
                    'counted_cash' => $closing->counted_cash,
                    'variance' => $closing->variance,
                    'payment_count' => $closing->payment_count,
                    'refund_count' => $closing->refund_count,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()
            ->route('admin.finance.cash-closings', ['business_date' => $validated['business_date']])
            ->with('success', 'La clôture espèces a été enregistrée. Elle est définitive.');
    }

    /**
     * Compare un relevé CSV au registre confirmé et audite l’opération sans toucher aux paiements.
     */
    public function reconcileStatement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'statement' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'period_start' => ['required', 'date_format:Y-m-d'],
            'period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_start'],
        ]);

        $reconciliation = DB::transaction(function () use ($request, $validated): FinanceReconciliation {
            $run = $this->reconciliationService->reconcile(
                $validated['statement'],
                $validated['period_start'],
                $validated['period_end'],
                $request->user()->id,
            );

            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => 'finance.statement_reconciled',
                'auditable_type' => FinanceReconciliation::class,
                'auditable_id' => $run->id,
                'before' => null,
                'after' => [
                    'statement_filename' => $run->statement_filename,
                    'statement_sha256' => $run->statement_sha256,
                    'period_start' => $run->period_start->toDateString(),
                    'period_end' => $run->period_end->toDateString(),
                    'statement_rows' => $run->statement_rows,
                    'matched_rows' => $run->matched_rows,
                    'amount_mismatch_rows' => $run->amount_mismatch_rows,
                    'unknown_reference_rows' => $run->unknown_reference_rows,
                    'duplicate_reference_rows' => $run->duplicate_reference_rows,
                    'reversed_payment_rows' => $run->reversed_payment_rows,
                    'date_mismatch_rows' => $run->date_mismatch_rows,
                    'missing_in_statement_rows' => $run->missing_in_statement_rows,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $run;
        });

        return redirect()
            ->route('admin.finance.reconciliations.index', ['reconciliation' => $reconciliation->id])
            ->with('success', 'Le rapprochement est terminé. Aucun paiement n’a été modifié.');
    }

    /**
     * Exporte les écarts et correspondances d’un rapprochement sous forme de CSV sûr pour tableur.
     */
    public function exportReconciliation(FinanceReconciliation $reconciliation): StreamedResponse
    {
        return response()->streamDownload(function () use ($reconciliation): void {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                throw new \RuntimeException('Impossible d’ouvrir le flux d’export du rapprochement.');
            }

            fputcsv($stream, ['Ligne', 'Référence', 'Date relevé', 'Date ERP', 'Montant relevé', 'Montant ERP', 'État'], ';', '"', '');
            $reconciliation->lines()->orderBy('id')->chunk(500, function ($lines) use ($stream): void {
                foreach ($lines as $line) {
                    $values = [
                        $line->line_number,
                        $line->reference_number,
                        $line->statement_date?->toDateString(),
                        $line->system_date?->toDateString(),
                        $line->statement_amount,
                        $line->system_amount,
                        $line->status,
                    ];
                    fputcsv($stream, array_map(
                        fn ($value) => $this->spreadsheetSafeValue($value),
                        $values,
                    ), ';', '"', '');
                }
            });
            fclose($stream);
        }, "finance-reconciliation-{$reconciliation->id}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Crée ou verrouille la demande afin qu’une clé rejouée retourne le résultat initial sans recréer de paiements.
     */
    private function beginPaymentRequest(string $key, int $userId, string $scope, array $payload): PaymentRequest
    {
        $requestHash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
        $now = now();

        PaymentRequest::query()->insertOrIgnore([
            'idempotency_key' => $key,
            'user_id' => $userId,
            'request_scope' => $scope,
            'request_hash' => $requestHash,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $paymentRequest = PaymentRequest::query()
            ->where('idempotency_key', $key)
            ->lockForUpdate()
            ->firstOrFail();

        if ((int) $paymentRequest->user_id !== $userId
            || $paymentRequest->request_scope !== $scope
            || ! hash_equals($paymentRequest->request_hash, $requestHash)) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Cette clé a déjà été utilisée pour une autre opération ou des données différentes.',
            ]);
        }

        return $paymentRequest;
    }

    /**
     * Charge un rapport choisi et sa page de lignes, sans sérialiser tout l’historique d’un coup.
     */
    private function activeReconciliation(Request $request): ?FinanceReconciliation
    {
        if (! $request->filled('reconciliation')) {
            return null;
        }

        $reconciliation = FinanceReconciliation::query()
            ->with('performer:id,name')
            ->findOrFail($request->integer('reconciliation'));
        $reconciliation->setRelation(
            'lines',
            $reconciliation->lines()->orderBy('line_number')->orderBy('id')->paginate(100)->withQueryString(),
        );

        return $reconciliation;
    }

    /**
     * Neutralise les préfixes interprétés comme des formules par les tableurs.
     */
    private function spreadsheetSafeValue(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return preg_match('/^[\s]*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
    }

    /**
     * Exporte en CSV les frais correspondant aux mêmes filtres et périmètres que le registre.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $fees = $this->filteredQuery($request)->orderBy('due_date')->orderBy('id')->get();

        AuditEvent::create([
            'actor_id' => $request->user()?->id,
            'action' => 'finance.csv_exported',
            'auditable_type' => StudentFee::class,
            'auditable_id' => null,
            'after' => [
                'filters' => $request->only(['search', 'status', 'academic_year_id', 'fee_type', 'program_id']),
                'exported_count' => $fees->count(),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $statusLabels = [
            'paid' => 'Soldé',
            'overdue' => 'En retard',
            'partial' => 'Partiel',
            'due' => 'À payer',
        ];
        $typeLabels = [
            'registration' => 'Inscription',
            'tuition' => 'Scolarité',
            'other' => 'Autre',
        ];

        $sanitize = static function (?string $value): string {
            $text = (string) ($value ?? '');
            if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'".$text;
            }

            return $text;
        };

        $filename = 'frais-scolarite-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($fees, $statusLabels, $typeLabels, $sanitize): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Matricule',
                'Étudiant',
                'Année universitaire',
                'Filière',
                'Libellé frais',
                'Type',
                'Date limite',
                'Montant brut',
                'Remise / bourse',
                'Montant net',
                'Total payé',
                'Solde restant',
                'Statut',
                'Reçus confirmés',
            ], ';');

            foreach ($fees as $fee) {
                $metrics = $this->ledger->metricsForFee($fee);
                $student = $fee->enrollment?->student;
                $receipts = $fee->payments
                    ->filter(fn (Payment $payment) => $this->ledger->isConfirmedPayment($payment))
                    ->map(fn (Payment $payment) => $payment->receipt_number ?: $payment->reference_number)
                    ->implode(' | ');

                fputcsv($handle, [
                    $sanitize($student?->registration_number),
                    $sanitize(trim(($student?->first_name ?? '').' '.($student?->last_name ?? ''))),
                    $sanitize($fee->enrollment?->academicYear?->name),
                    $sanitize($fee->enrollment?->program?->code),
                    $sanitize($fee->title),
                    $typeLabels[$fee->fee_type] ?? $fee->fee_type,
                    $fee->due_date?->format('d/m/Y') ?? '',
                    $metrics['gross_amount'],
                    $metrics['discount_amount'],
                    $metrics['net_amount'],
                    $metrics['paid_amount'],
                    $metrics['balance'],
                    $statusLabels[$metrics['computed_status']] ?? $metrics['computed_status'],
                    $sanitize($receipts),
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Présente le reçu d’un paiement avec les informations de l’étudiant, du frais et des comptes responsables.
     */
    public function receipt(Payment $payment): Response
    {
        $payment->load([
            'recorder:id,name',
            'canceller:id,name',
            'refunder:id,name',
            'studentFee.enrollment.student.department.faculty',
            'studentFee.enrollment.program',
            'studentFee.enrollment.academicYear',
            'studentFee.payments',
        ]);

        $fee = $payment->studentFee;
        $metrics = $this->ledger->metricsForFee($fee);

        return Inertia::render('Admin/Finance/Receipt', [
            'payment' => [
                'id' => $payment->id,
                'receipt_number' => $payment->receipt_number ?: sprintf('REC-%s-%06d', ($payment->paid_at ?? now())->format('Y'), $payment->id),
                'reference_number' => $payment->reference_number,
                'amount' => (string) $payment->amount,
                'payment_method' => $payment->payment_method,
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'status' => $payment->status ?? 'confirmed',
                'recorder_name' => $payment->recorder?->name,
                'cancelled_at' => $payment->cancelled_at?->toIso8601String(),
                'canceller_name' => $payment->canceller?->name,
                'cancellation_reason' => $payment->cancellation_reason,
                'refunded_at' => $payment->refunded_at?->toIso8601String(),
                'refunder_name' => $payment->refunder?->name,
                'refund_reason' => $payment->refund_reason,
                'refund_reference' => $payment->refund_reference,
            ],
            'fee' => [
                'id' => $fee->id,
                'title' => $fee->title,
                'fee_type' => $fee->fee_type,
                'installment_number' => $fee->installment_number,
                'due_date' => $fee->due_date?->toDateString(),
                'gross_amount' => $metrics['gross_amount'],
                'discount_amount' => $metrics['discount_amount'],
                'discount_type' => $fee->discount_type,
                'discount_reason' => $fee->discount_reason,
                'net_amount' => $metrics['net_amount'],
                'paid_amount' => $metrics['paid_amount'],
                'balance' => $metrics['balance'],
                'computed_status' => $metrics['computed_status'],
            ],
            'student' => [
                'id' => $fee->enrollment->student->id,
                'registration_number' => $fee->enrollment->student->registration_number,
                'first_name' => $fee->enrollment->student->first_name,
                'last_name' => $fee->enrollment->student->last_name,
                'email' => $fee->enrollment->student->email,
                'department' => $fee->enrollment->student->department?->name,
                'faculty' => $fee->enrollment->student->department?->faculty?->name,
                'program' => $fee->enrollment->program?->name,
                'program_code' => $fee->enrollment->program?->code,
                'academic_year' => $fee->enrollment->academicYear?->name,
                'level' => $fee->enrollment->level,
            ],
        ]);
    }

    /**
     * Enregistre un paiement d’échéance après verrouillage du frais, en refusant tout montant supérieur au solde restant.
     */
    public function recordPayment(Request $request, StudentFee $fee, WorkflowNotifier $notifier): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'regex:/^\d+(?:\.\d{1,2})?$/', 'not_regex:/^0+(?:\.0{1,2})?$/', 'max:9999999999.99'],
            'payment_method' => ['required', 'in:cash,bank_transfer,mobile_money,card,other'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        $receiptNumber = '';
        $paymentCents = $this->ledger->decimalToCents((string) $validated['amount']);
        $referenceNumber = trim((string) ($validated['reference_number'] ?? ''));
        $idempotencyPayload = [
            'fee_id' => $fee->id,
            'amount' => $this->ledger->formatCents($paymentCents),
            'payment_method' => $validated['payment_method'],
            'reference_number' => $referenceNumber,
        ];

        DB::transaction(function () use ($request, $fee, $validated, $paymentCents, $referenceNumber, $idempotencyPayload, &$receiptNumber, $notifier): void {
            $enrollmentActivated = false;
            $paymentRequest = $this->beginPaymentRequest(
                $validated['idempotency_key'],
                $request->user()->id,
                'fee:'.$fee->id,
                $idempotencyPayload,
            );
            if ($paymentRequest->completed_at !== null) {
                $receiptNumber = (string) ($paymentRequest->result['receipt_number'] ?? '');

                return;
            }

            $this->assertCashRegisterOpen($request->user()->id, $validated['payment_method']);
            $lockedFee = StudentFee::query()->lockForUpdate()->findOrFail($fee->id);
            $metrics = $this->ledger->metricsForFee($lockedFee);

            if ($metrics['balance_cents'] <= 0) {
                throw ValidationException::withMessages(['amount' => 'Cette échéance est déjà entièrement soldée. Aucun nouveau paiement ne peut être ajouté.']);
            }

            if ($paymentCents > $metrics['balance_cents']) {
                throw ValidationException::withMessages(['amount' => 'Le règlement dépasse le solde restant de cette échéance.']);
            }

            if ($referenceNumber !== '' && Payment::query()->where('reference_number', $referenceNumber)->exists()) {
                throw ValidationException::withMessages(['reference_number' => 'Cette référence de paiement est déjà utilisée.']);
            }

            $paidAt = now();
            $payment = $lockedFee->payments()->create([
                'payment_request_id' => $paymentRequest->id,
                'reference_number' => $referenceNumber !== '' ? $referenceNumber : 'PAY-'.strtoupper(Str::random(12)),
                'receipt_number' => 'TMP-'.Str::uuid(),
                'amount' => $this->ledger->formatCents($paymentCents),
                'payment_method' => $validated['payment_method'],
                'paid_at' => $paidAt,
                'recorded_by' => $request->user()->id,
                'status' => 'confirmed',
            ]);

            $receiptNumber = sprintf('REC-%s-%06d', $paidAt->format('Y'), $payment->id);
            $payment->update(['receipt_number' => $receiptNumber]);

            $newPaidCents = $metrics['paid_cents'] + $paymentCents;
            if ($lockedFee->fee_type === 'registration'
                && $newPaidCents >= $metrics['net_cents']
                && $lockedFee->enrollment()->where('status', 'pending')->exists()) {
                $enrollment = $lockedFee->enrollment()->firstOrFail();
                $enrollment->update(['status' => 'active']);
                $enrollmentActivated = true;
                AuditEvent::create([
                    'actor_id' => $request->user()->id,
                    'action' => 'student.enrollment_activated_after_registration_payment',
                    'auditable_type' => $enrollment::class,
                    'auditable_id' => $enrollment->id,
                    'before' => ['status' => 'pending'],
                    'after' => ['status' => 'active', 'student_fee_id' => $lockedFee->id],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }

            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => 'student_fee.payment_recorded',
                'auditable_type' => StudentFee::class,
                'auditable_id' => $lockedFee->id,
                'after' => [
                    'payment_id' => $payment->id,
                    'receipt_number' => $receiptNumber,
                    'amount' => $payment->amount,
                    'reference_number' => $payment->reference_number,
                    'payment_method' => $payment->payment_method,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $paymentRequest->update([
                'result' => [
                    'payment_id' => $payment->id,
                    'receipt_number' => $receiptNumber,
                ],
                'completed_at' => now(),
            ]);
            $lockedFee->loadMissing('enrollment.student.user');
            $notifier->toUser(
                $lockedFee->enrollment?->student?->user,
                $enrollmentActivated ? 'student.enrollment_activated' : 'finance.payment_recorded',
                $enrollmentActivated ? 'Inscription activée' : 'Paiement enregistré',
                $enrollmentActivated
                    ? 'Votre inscription est activée après le règlement des frais d’inscription.'
                    : 'Un paiement a été enregistré sur votre dossier. Consultez votre situation financière.',
                route('student.finance.index'),
            );
        });

        return back()->with('success', "Règlement enregistré (reçu {$receiptNumber}). Le solde de l’échéance a été mis à jour.");
    }

    /**
     * Verrouille l’inscription et ses frais, applique soit la remise du barème soit les ajustements manuels, puis enregistre le règlement et l’audit dans une transaction.
     */
    public function payEnrollmentInFull(
        Request $request,
        Enrollment $enrollment,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,bank_transfer,mobile_money,card,other'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['required', 'uuid'],
            'apply_schedule_discount' => ['nullable', 'boolean'],
            'manual_discounts' => ['nullable', 'array', 'max:20'],
            'manual_discounts.*.student_fee_id' => ['required', 'integer', 'distinct', 'exists:student_fees,id'],
            'manual_discounts.*.discount_amount' => ['required', 'regex:/^\d+(?:\.\d{1,2})?$/', 'not_regex:/^0+(?:\.0{1,2})?$/', 'max:9999999999.99'],
            'manual_discounts.*.discount_type' => ['required', 'in:discount,scholarship,exemption'],
            'manual_discounts.*.discount_reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $applyDiscount = $request->boolean('apply_schedule_discount');
        $manualAdjustments = $validated['manual_discounts'] ?? [];
        if ($applyDiscount && $manualAdjustments !== []) {
            throw ValidationException::withMessages([
                'manual_discounts' => 'Choisissez soit la remise du barème, soit des ajustements manuels ; ces réductions ne se cumulent pas.',
            ]);
        }

        $baseReference = trim((string) ($validated['reference_number'] ?? ''));
        $receiptNumbers = [];
        $summaryResult = ['discount_cents' => 0, 'net_cents' => 0];
        $approvalPending = false;
        $manualApprovalId = null;
        $idempotencyPayload = [
            'enrollment_id' => $enrollment->id,
            'payment_method' => $validated['payment_method'],
            'reference_number' => $baseReference,
            'apply_schedule_discount' => $applyDiscount,
            'manual_discounts' => array_map(static fn (array $adjustment): array => [
                'student_fee_id' => (int) $adjustment['student_fee_id'],
                'discount_amount' => (string) $adjustment['discount_amount'],
                'discount_type' => $adjustment['discount_type'],
                'discount_reason' => trim($adjustment['discount_reason']),
            ], $manualAdjustments),
        ];

        DB::transaction(function () use ($request, $enrollment, $validated, $applyDiscount, $manualAdjustments, $baseReference, $idempotencyPayload, &$receiptNumbers, &$summaryResult, &$approvalPending, &$manualApprovalId, $notifier): void {
            $enrollmentActivated = false;
            $paymentRequest = $this->beginPaymentRequest(
                $validated['idempotency_key'],
                $request->user()->id,
                'enrollment:'.$enrollment->id,
                $idempotencyPayload,
            );
            if ($paymentRequest->completed_at !== null) {
                $result = $paymentRequest->result ?? [];
                $approvalPending = (bool) ($result['approval_pending'] ?? false);
                $receiptNumbers = $result['receipt_numbers'] ?? [];
                $summaryResult = [
                    'discount_cents' => (int) ($result['discount_cents'] ?? 0),
                    'net_cents' => (int) ($result['net_cents'] ?? 0),
                ];

                return;
            }

            $this->assertCashRegisterOpen($request->user()->id, $validated['payment_method']);
            $lockedEnrollment = Enrollment::query()
                ->with(['program:id,department_id', 'student:id,department_id'])
                ->lockForUpdate()
                ->findOrFail($enrollment->id);

            $lockedFees = StudentFee::query()
                ->where('enrollment_id', $lockedEnrollment->id)
                ->lockForUpdate()
                ->with('payments')
                ->get();

            $lockedEnrollment->setRelation('fees', $lockedFees);
            $schedule = $this->ledger->scheduleForEnrollment($lockedEnrollment);
            $quote = $this->ledger->fullPaymentQuote($lockedEnrollment, $schedule);

            if ($quote['total_remaining_cents'] <= 0) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Toutes les échéances de cette inscription sont déjà soldées.',
                ]);
            }

            $initialQuote = $quote;
            $manualDiscountAppliedCents = 0;
            $manualDiscountAudit = [];

            if ($manualAdjustments !== [] && $quote['tuition_payment_exists']) {
                throw ValidationException::withMessages([
                    'manual_discounts' => 'Aucune remise, bourse ou exonération ne peut être appliquée après le début du paiement de la scolarité par tranches.',
                ]);
            }

            if ($manualAdjustments !== []) {
                $approvalPayload = ['manual_discounts' => $idempotencyPayload['manual_discounts']];
                $approvalHash = hash('sha256', json_encode($approvalPayload, JSON_THROW_ON_ERROR));
                $manualApproval = FinanceOperationApproval::query()
                    ->where('operation_type', 'manual_discount')
                    ->where('target_type', Enrollment::class)
                    ->where('target_id', $lockedEnrollment->id)
                    ->where('requested_by', $request->user()->id)
                    ->where('payload_hash', $approvalHash)
                    ->where('status', 'approved')
                    ->whereNull('executed_at')
                    ->lockForUpdate()
                    ->first();

                if ($manualApproval === null) {
                    $this->validateManualDiscountAdjustments($lockedFees, $manualAdjustments);
                    $manualApproval = FinanceOperationApproval::query()
                        ->where('operation_type', 'manual_discount')
                        ->where('target_type', Enrollment::class)
                        ->where('target_id', $lockedEnrollment->id)
                        ->where('requested_by', $request->user()->id)
                        ->where('payload_hash', $approvalHash)
                        ->where('status', 'pending')
                        ->first();

                    if ($manualApproval === null) {
                        $manualApproval = FinanceOperationApproval::query()->create([
                            'operation_type' => 'manual_discount',
                            'status' => 'pending',
                            'target_type' => Enrollment::class,
                            'target_id' => $lockedEnrollment->id,
                            'requested_by' => $request->user()->id,
                            'reason' => 'Demande d’ajustement manuel avant règlement intégral.',
                            'payload' => $approvalPayload,
                            'payload_hash' => $approvalHash,
                        ]);
                        AuditEvent::create([
                            'actor_id' => $request->user()->id,
                            'action' => 'finance.operation_requested',
                            'auditable_type' => FinanceOperationApproval::class,
                            'auditable_id' => $manualApproval->id,
                            'before' => null,
                            'after' => [
                                'operation_type' => 'manual_discount',
                                'enrollment_id' => $lockedEnrollment->id,
                                'manual_discounts' => $approvalPayload['manual_discounts'],
                            ],
                            'ip_address' => $request->ip(),
                            'user_agent' => $request->userAgent(),
                        ]);
                        $notifier->toPermission(
                            'finance.approve',
                            'finance.operation_requested',
                            'Ajustement financier à approuver',
                            'Une demande d’ajustement manuel attend une validation.',
                            route('admin.finance.index'),
                            null,
                            $request->user()->id,
                        );
                    }

                    $paymentRequest->update([
                        'result' => [
                            'approval_pending' => true,
                            'approval_id' => $manualApproval->id,
                        ],
                        'completed_at' => now(),
                    ]);
                    $approvalPending = true;

                    return;
                }

                $manualApprovalId = $manualApproval->id;
            }

            foreach ($manualAdjustments as $index => $adjustment) {
                /** @var StudentFee|null $lockedFee */
                $lockedFee = $lockedFees->firstWhere('id', (int) $adjustment['student_fee_id']);
                if ($lockedFee === null) {
                    throw ValidationException::withMessages([
                        "manual_discounts.{$index}.student_fee_id" => 'Ce frais ne fait pas partie de cette inscription.',
                    ]);
                }

                $metrics = $this->ledger->metricsForFee($lockedFee);
                $newDiscountCents = $this->ledger->decimalToCents((string) $adjustment['discount_amount']);
                $existingDiscountCents = $metrics['discount_cents'];
                $maximumDiscountCents = max(0, $metrics['gross_cents'] - $metrics['paid_cents']);

                if ($newDiscountCents > $maximumDiscountCents) {
                    throw ValidationException::withMessages([
                        "manual_discounts.{$index}.discount_amount" => 'Le montant de l’ajustement dépasse le montant brut restant après les paiements déjà confirmés.',
                    ]);
                }

                if ($newDiscountCents < $existingDiscountCents) {
                    throw ValidationException::withMessages([
                        "manual_discounts.{$index}.discount_amount" => 'Le montant final ne peut pas réduire une remise, bourse ou exonération déjà enregistrée.',
                    ]);
                }

                $before = [
                    'discount_amount' => $this->ledger->formatCents($existingDiscountCents),
                    'discount_type' => $lockedFee->discount_type,
                    'discount_reason' => $lockedFee->discount_reason,
                ];
                $reason = trim($adjustment['discount_reason']);
                $lockedFee->update([
                    'discount_amount' => $this->ledger->formatCents($newDiscountCents),
                    'discount_type' => $adjustment['discount_type'],
                    'discount_reason' => $reason,
                    'discount_applied_by' => $request->user()->id,
                    'discount_applied_at' => now(),
                ]);

                $manualDiscountAppliedCents += $newDiscountCents - $existingDiscountCents;
                $manualDiscountAudit[] = [
                    'student_fee_id' => $lockedFee->id,
                    'discount_amount' => $this->ledger->formatCents($newDiscountCents),
                    'discount_type' => $adjustment['discount_type'],
                    'discount_reason' => $reason,
                ];

                AuditEvent::create([
                    'actor_id' => $request->user()->id,
                    'action' => 'student_fee.discount_updated',
                    'auditable_type' => StudentFee::class,
                    'auditable_id' => $lockedFee->id,
                    'before' => $before,
                    'after' => [
                        'discount_amount' => (string) $lockedFee->discount_amount,
                        'discount_type' => $lockedFee->discount_type,
                        'discount_reason' => $lockedFee->discount_reason,
                        'applied_with_full_enrollment_settlement' => true,
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }

            $quote = $this->ledger->fullPaymentQuote($lockedEnrollment, $schedule);

            if ($applyDiscount && ! $quote['discount_available']) {
                throw ValidationException::withMessages([
                    'apply_schedule_discount' => $quote['discount_ineligible_reason']
                        ?: 'Aucune remise paiement intégral n’est configurée dans le barème de ce département pour cette année.',
                ]);
            }

            $unpaidFees = $this->ledger->prioritizedUnpaidFees($lockedFees);
            $discountToAllocate = $applyDiscount ? $quote['discount_cents'] : 0;

            $allocations = [];
            $paymentRowsCount = 0;
            foreach ($unpaidFees as $fee) {
                $balanceCents = $this->ledger->metricsForFee($fee)['balance_cents'];
                $allocDiscount = $fee->fee_type === 'tuition'
                    ? min($balanceCents, $discountToAllocate)
                    : 0;
                $discountToAllocate -= $allocDiscount;
                $payCents = $balanceCents - $allocDiscount;
                if ($payCents > 0) {
                    $paymentRowsCount++;
                }
                $allocations[] = [
                    'fee' => $fee,
                    'discount_cents' => $allocDiscount,
                    'pay_cents' => $payCents,
                ];
            }

            if ($baseReference !== '' && $paymentRowsCount > 0) {
                $candidateRefs = $paymentRowsCount === 1
                    ? [$baseReference]
                    : array_map(fn (int $idx) => $baseReference.'-'.$idx, range(1, $paymentRowsCount));

                if (Payment::query()->whereIn('reference_number', $candidateRefs)->exists()) {
                    throw ValidationException::withMessages([
                        'reference_number' => 'Cette référence de paiement est déjà utilisée.',
                    ]);
                }
            }

            $paidAt = now();
            $paymentSequence = 0;
            $discountAppliedCents = $manualDiscountAppliedCents;
            $netPaidCents = 0;

            foreach ($allocations as $item) {
                /** @var StudentFee $lockedFee */
                $lockedFee = $item['fee'];
                $allocDiscount = $item['discount_cents'];
                $payCents = $item['pay_cents'];

                if ($allocDiscount > 0) {
                    $existingDiscountCents = $this->ledger->decimalToCents((string) ($lockedFee->discount_amount ?? '0'));
                    $newDiscountCents = $existingDiscountCents + $allocDiscount;
                    $reasonSuffix = 'Remise paiement intégral (barème)';
                    $newReason = $lockedFee->discount_reason
                        ? Str::limit($lockedFee->discount_reason.' · '.$reasonSuffix, 500, '')
                        : $reasonSuffix;

                    $lockedFee->update([
                        'discount_amount' => $this->ledger->formatCents($newDiscountCents),
                        'discount_type' => $lockedFee->discount_type ?: 'discount',
                        'discount_reason' => $newReason,
                        'discount_applied_by' => $request->user()->id,
                        'discount_applied_at' => $paidAt,
                    ]);
                    $discountAppliedCents += $allocDiscount;
                }

                if ($payCents > 0) {
                    $paymentSequence++;
                    $reference = $baseReference !== ''
                        ? ($paymentRowsCount === 1 ? $baseReference : $baseReference.'-'.$paymentSequence)
                        : 'PAY-'.strtoupper(Str::random(12));

                    $payment = $lockedFee->payments()->create([
                        'payment_request_id' => $paymentRequest->id,
                        'reference_number' => $reference,
                        'receipt_number' => 'TMP-'.Str::uuid(),
                        'amount' => $this->ledger->formatCents($payCents),
                        'payment_method' => $validated['payment_method'],
                        'paid_at' => $paidAt,
                        'recorded_by' => $request->user()->id,
                        'status' => 'confirmed',
                    ]);
                    $receiptNumber = sprintf('REC-%s-%06d', $paidAt->format('Y'), $payment->id);
                    $payment->update(['receipt_number' => $receiptNumber]);
                    $receiptNumbers[] = $receiptNumber;
                    $netPaidCents += $payCents;
                }
            }

            if ($lockedEnrollment->status === 'pending') {
                $registrationRemaining = $lockedEnrollment->fees()
                    ->with('payments')
                    ->where('fee_type', 'registration')
                    ->get()
                    ->sum(fn (StudentFee $fee) => $this->ledger->metricsForFee($fee)['balance_cents']);

                if ($registrationRemaining <= 0) {
                    $lockedEnrollment->update(['status' => 'active']);
                    $enrollmentActivated = true;
                    AuditEvent::create([
                        'actor_id' => $request->user()->id,
                        'action' => 'student.enrollment_activated_after_registration_payment',
                        'auditable_type' => $lockedEnrollment::class,
                        'auditable_id' => $lockedEnrollment->id,
                        'before' => ['status' => 'pending'],
                        'after' => ['status' => 'active', 'full_settlement' => true],
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                    ]);
                }
            }

            $summaryResult = [
                'discount_cents' => $discountAppliedCents,
                'net_cents' => $netPaidCents,
            ];

            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => 'enrollment.full_balance_paid',
                'auditable_type' => $lockedEnrollment::class,
                'auditable_id' => $lockedEnrollment->id,
                'after' => [
                    'total_remaining_before' => $initialQuote['total_remaining_amount'],
                    'discount_applied' => $this->ledger->formatCents($discountAppliedCents),
                    'manual_discounts' => $manualDiscountAudit,
                    'net_paid' => $this->ledger->formatCents($netPaidCents),
                    'payment_method' => $validated['payment_method'],
                    'receipt_numbers' => $receiptNumbers,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            if ($manualApprovalId !== null) {
                $lockedApproval = FinanceOperationApproval::query()->lockForUpdate()->findOrFail($manualApprovalId);
                if ($lockedApproval->status !== 'approved'
                    || $lockedApproval->executed_at !== null
                    || (int) $lockedApproval->requested_by !== (int) $request->user()->id) {
                    throw ValidationException::withMessages([
                        'manual_discounts' => 'L’approbation de cette remise n’est plus disponible.',
                    ]);
                }

                $lockedApproval->update(['executed_at' => now()]);
                AuditEvent::create([
                    'actor_id' => $request->user()->id,
                    'action' => 'finance.operation_executed',
                    'auditable_type' => FinanceOperationApproval::class,
                    'auditable_id' => $lockedApproval->id,
                    'before' => ['status' => 'approved'],
                    'after' => [
                        'operation_type' => 'manual_discount',
                        'enrollment_id' => $lockedEnrollment->id,
                        'payment_request_id' => $paymentRequest->id,
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }

            $paymentRequest->update([
                'result' => [
                    'discount_cents' => $discountAppliedCents,
                    'net_cents' => $netPaidCents,
                    'receipt_numbers' => $receiptNumbers,
                ],
                'completed_at' => now(),
            ]);
            $lockedEnrollment->loadMissing('student.user');
            $isFullySettledByAdjustments = $summaryResult['net_cents'] <= 0;
            $notifier->toUser(
                $lockedEnrollment->student?->user,
                $enrollmentActivated ? 'student.enrollment_activated' : 'finance.enrollment_settled',
                $enrollmentActivated
                    ? 'Inscription activée'
                    : ($isFullySettledByAdjustments ? 'Solde de scolarité réglé' : 'Règlement intégral enregistré'),
                $enrollmentActivated
                    ? 'Votre inscription est activée après le règlement des frais d’inscription.'
                    : ($isFullySettledByAdjustments
                        ? 'Le solde de votre inscription est réglé. Consultez votre situation financière.'
                        : 'Le règlement intégral de votre inscription a été enregistré. Consultez votre situation financière.'),
                route('student.finance.index'),
            );
        });

        if ($approvalPending) {
            return back()->with('success', 'La remise manuelle a été envoyée pour approbation. Après approbation, ressaisissez les mêmes ajustements pour effectuer le règlement intégral.');
        }

        if ($summaryResult['net_cents'] <= 0) {
            return back()->with('success', 'Solde de l’inscription réglé intégralement par les ajustements validés.');
        }

        $receiptsText = implode(', ', $receiptNumbers);

        return back()->with('success', "Paiement intégral enregistré (reçu(s) : {$receiptsText}).");
    }

    /**
     * Valide tous les ajustements manuels avant de les soumettre à approbation sans les appliquer.
     *
     * @param  array<int, array<string, mixed>>  $manualAdjustments
     */
    private function validateManualDiscountAdjustments(EloquentCollection $lockedFees, array $manualAdjustments): void
    {
        foreach ($manualAdjustments as $index => $adjustment) {
            /** @var StudentFee|null $fee */
            $fee = $lockedFees->firstWhere('id', (int) $adjustment['student_fee_id']);
            if ($fee === null) {
                throw ValidationException::withMessages([
                    "manual_discounts.{$index}.student_fee_id" => 'Ce frais ne fait pas partie de cette inscription.',
                ]);
            }

            $metrics = $this->ledger->metricsForFee($fee);
            $newDiscountCents = $this->ledger->decimalToCents((string) $adjustment['discount_amount']);
            $existingDiscountCents = $metrics['discount_cents'];
            $maximumDiscountCents = max(0, $metrics['gross_cents'] - $metrics['paid_cents']);

            if ($newDiscountCents > $maximumDiscountCents) {
                throw ValidationException::withMessages([
                    "manual_discounts.{$index}.discount_amount" => 'Le montant de l’ajustement dépasse le montant brut restant après les paiements déjà confirmés.',
                ]);
            }

            if ($newDiscountCents < $existingDiscountCents) {
                throw ValidationException::withMessages([
                    "manual_discounts.{$index}.discount_amount" => 'Le montant final ne peut pas réduire une remise, bourse ou exonération déjà enregistrée.',
                ]);
            }
        }
    }

    /**
     * Empêche d’ajouter un mouvement espèces à la journée déjà clôturée par le compte courant.
     */
    private function assertCashRegisterOpen(int $cashierId, string $paymentMethod): void
    {
        if ($paymentMethod !== 'cash') {
            return;
        }

        User::query()->lockForUpdate()->findOrFail($cashierId);

        if (FinanceCashClosing::query()
            ->where('cashier_id', $cashierId)
            ->whereDate('business_date', today())
            ->exists()) {
            throw ValidationException::withMessages([
                'payment_method' => 'Le registre espèces de cette journée est déjà clôturé.',
            ]);
        }
    }

    /**
     * Refuse les réductions autonomes : une remise, bourse ou exonération doit être saisie dans le règlement intégral de l’inscription.
     */
    public function applyDiscount(Request $request, StudentFee $fee): RedirectResponse
    {
        abort(403, 'Les remises, bourses et exonérations doivent être appliquées dans le règlement intégral de l’inscription.');
    }

    /**
     * Soumet l’annulation d’un paiement confirmé à un approbateur distinct.
     */
    public function cancelPayment(
        Request $request,
        Payment $payment,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        return $this->requestPaymentApproval(
            $request,
            $payment,
            'payment_cancel',
            ['reason' => trim($validated['reason'])],
            trim($validated['reason']),
            $notifier,
        );
    }

    /**
     * Soumet le remboursement d’un paiement confirmé à un approbateur distinct.
     */
    public function refundPayment(
        Request $request,
        Payment $payment,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'refund_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $reason = trim($validated['reason']);
        $refundReference = trim((string) ($validated['refund_reference'] ?? ''));

        return $this->requestPaymentApproval(
            $request,
            $payment,
            'payment_refund',
            [
                'reason' => $reason,
                'refund_reference' => $refundReference,
            ],
            $reason,
            $notifier,
        );
    }

    /**
     * Enregistre une demande de correction de paiement sans modifier celui-ci avant approbation.
     *
     * @param  array<string, string>  $payload
     */
    private function requestPaymentApproval(
        Request $request,
        Payment $payment,
        string $operationType,
        array $payload,
        string $reason,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $payment, $operationType, $payload, $reason, $notifier): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if (($lockedPayment->status ?? 'confirmed') !== 'confirmed') {
                throw ValidationException::withMessages([
                    'reason' => 'Seul un paiement confirmé peut faire l’objet d’une demande de correction.',
                ]);
            }

            $pendingExists = FinanceOperationApproval::query()
                ->where('target_type', Payment::class)
                ->where('target_id', $lockedPayment->id)
                ->whereIn('operation_type', ['payment_cancel', 'payment_refund'])
                ->where('status', 'pending')
                ->exists();
            if ($pendingExists) {
                throw ValidationException::withMessages([
                    'reason' => 'Une demande de correction est déjà en attente pour ce paiement.',
                ]);
            }

            $approval = FinanceOperationApproval::query()->create([
                'operation_type' => $operationType,
                'status' => 'pending',
                'target_type' => Payment::class,
                'target_id' => $lockedPayment->id,
                'requested_by' => $request->user()->id,
                'reason' => $reason,
                'payload' => $payload,
                'payload_hash' => hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR)),
            ]);

            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => 'finance.operation_requested',
                'auditable_type' => FinanceOperationApproval::class,
                'auditable_id' => $approval->id,
                'before' => null,
                'after' => [
                    'operation_type' => $operationType,
                    'payment_id' => $lockedPayment->id,
                    'reason' => $reason,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            $notifier->toPermission(
                'finance.approve',
                'finance.operation_requested',
                'Correction de paiement à approuver',
                'Une demande d’annulation ou de remboursement attend une validation.',
                route('admin.finance.index'),
                null,
                $request->user()->id,
            );
        });

        return back()->with('success', 'La demande a été envoyée pour approbation. Le paiement n’a pas encore été modifié.');
    }

    /**
     * Approuve et exécute les corrections de paiement, ou autorise un règlement intégral avec remise manuelle.
     */
    public function approveOperation(
        Request $request,
        FinanceOperationApproval $approval,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $validated = $request->validate([
            'decision_note' => ['nullable', 'string', 'max:500'],
        ]);
        $approver = $request->user();

        if (! in_array($approval->operation_type, ['manual_discount', 'payment_cancel', 'payment_refund'], true)) {
            throw ValidationException::withMessages([
                'approval' => 'Le type de demande ne peut pas être approuvé.',
            ]);
        }

        if ((int) $approval->requested_by === (int) $approver->id) {
            throw ValidationException::withMessages([
                'approval' => 'La personne ayant demandé l’opération ne peut pas l’approuver.',
            ]);
        }

        DB::transaction(function () use ($request, $approval, $validated, $approver, $notifier): void {
            $lockedApproval = FinanceOperationApproval::query()->lockForUpdate()->findOrFail($approval->id);
            if ($lockedApproval->status !== 'pending') {
                throw ValidationException::withMessages([
                    'approval' => 'Cette demande a déjà été traitée.',
                ]);
            }

            if (! in_array($lockedApproval->operation_type, ['manual_discount', 'payment_cancel', 'payment_refund'], true)) {
                throw ValidationException::withMessages([
                    'approval' => 'Le type de demande ne peut pas être approuvé.',
                ]);
            }

            if (in_array($lockedApproval->operation_type, ['payment_cancel', 'payment_refund'], true)) {
                $payment = Payment::query()->findOrFail($lockedApproval->target_id);
                $payload = $lockedApproval->payload;
                $targetStatus = $lockedApproval->operation_type === 'payment_cancel' ? 'cancelled' : 'refunded';
                $refundReference = trim((string) ($payload['refund_reference'] ?? ''));
                $this->reversePayment(
                    $request,
                    $payment,
                    $targetStatus,
                    (string) $payload['reason'],
                    $targetStatus === 'refunded'
                        ? ($refundReference !== '' ? $refundReference : 'REF-'.strtoupper(Str::random(10)))
                        : null,
                );
            }

            $lockedApproval->update([
                'status' => 'approved',
                'reviewed_by' => $approver->id,
                'reviewed_at' => now(),
                'decision_note' => trim((string) ($validated['decision_note'] ?? '')) ?: null,
            ]);

            AuditEvent::create([
                'actor_id' => $approver->id,
                'action' => 'finance.operation_approved',
                'auditable_type' => FinanceOperationApproval::class,
                'auditable_id' => $lockedApproval->id,
                'before' => ['status' => 'pending'],
                'after' => [
                    'status' => 'approved',
                    'operation_type' => $lockedApproval->operation_type,
                    'requested_by' => $lockedApproval->requested_by,
                    'decision_note' => $lockedApproval->decision_note,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            $notifier->toUser(
                User::query()->find($lockedApproval->requested_by),
                'finance.operation_approved',
                'Demande financière approuvée',
                in_array($lockedApproval->operation_type, ['payment_cancel', 'payment_refund'], true)
                    ? 'Votre demande de correction de paiement a été approuvée.'
                    : 'Votre demande d’ajustement a été approuvée. Reprenez le règlement intégral.',
                route('admin.finance.index'),
            );
            if (in_array($lockedApproval->operation_type, ['payment_cancel', 'payment_refund'], true)) {
                $feeId = Payment::query()->whereKey($lockedApproval->target_id)->value('student_fee_id');
                $fee = $feeId
                    ? StudentFee::query()->with('enrollment.student.user')->find($feeId)
                    : null;
                $notifier->toUser(
                    $fee?->enrollment?->student?->user,
                    'finance.payment_reversed',
                    'Mise à jour d’un paiement',
                    $lockedApproval->operation_type === 'payment_cancel'
                        ? 'Un paiement de votre dossier a été annulé. Consultez votre situation financière.'
                        : 'Un paiement de votre dossier a été remboursé. Consultez votre situation financière.',
                    route('student.finance.index'),
                );
            }
        });

        return back()->with('success', 'La demande a été approuvée.');
    }

    /**
     * Refuse une demande sensible avec motif et conserve la décision dans l’historique.
     */
    public function rejectOperation(
        Request $request,
        FinanceOperationApproval $approval,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $validated = $request->validate([
            'decision_note' => ['required', 'string', 'min:3', 'max:500'],
        ]);
        $approver = $request->user();

        if (! in_array($approval->operation_type, ['manual_discount', 'payment_cancel', 'payment_refund'], true)) {
            throw ValidationException::withMessages([
                'approval' => 'Le type de demande ne peut pas être refusé.',
            ]);
        }

        if ((int) $approval->requested_by === (int) $approver->id) {
            throw ValidationException::withMessages([
                'approval' => 'La personne ayant demandé l’opération ne peut pas la refuser elle-même.',
            ]);
        }

        DB::transaction(function () use ($request, $approval, $validated, $approver, $notifier): void {
            $lockedApproval = FinanceOperationApproval::query()->lockForUpdate()->findOrFail($approval->id);
            if ($lockedApproval->status !== 'pending') {
                throw ValidationException::withMessages([
                    'approval' => 'Cette demande a déjà été traitée.',
                ]);
            }

            if (! in_array($lockedApproval->operation_type, ['manual_discount', 'payment_cancel', 'payment_refund'], true)) {
                throw ValidationException::withMessages([
                    'approval' => 'Le type de demande ne peut pas être refusé.',
                ]);
            }

            $lockedApproval->update([
                'status' => 'rejected',
                'reviewed_by' => $approver->id,
                'reviewed_at' => now(),
                'decision_note' => trim($validated['decision_note']),
            ]);

            AuditEvent::create([
                'actor_id' => $approver->id,
                'action' => 'finance.operation_rejected',
                'auditable_type' => FinanceOperationApproval::class,
                'auditable_id' => $lockedApproval->id,
                'before' => ['status' => 'pending'],
                'after' => [
                    'status' => 'rejected',
                    'operation_type' => $lockedApproval->operation_type,
                    'requested_by' => $lockedApproval->requested_by,
                    'decision_note' => $lockedApproval->decision_note,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            $notifier->toUser(
                User::query()->find($lockedApproval->requested_by),
                'finance.operation_rejected',
                'Demande financière refusée',
                'Votre demande financière a été refusée. Consultez le suivi dans le service Finance.',
                route('admin.finance.index'),
            );
        });

        return back()->with('success', 'La demande a été refusée.');
    }

    /**
     * Inverse un paiement en enregistrant le statut de retour et le compte responsable.
     */
    private function reversePayment(
        Request $request,
        Payment $payment,
        string $targetStatus,
        string $reason,
        ?string $refundReference,
    ): void {
        DB::transaction(function () use ($request, $payment, $targetStatus, $reason, $refundReference): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $lockedFee = StudentFee::query()->lockForUpdate()->findOrFail($lockedPayment->student_fee_id);

            if (($lockedPayment->status ?? 'confirmed') !== 'confirmed') {
                throw ValidationException::withMessages([
                    'reason' => 'Ce règlement a déjà été annulé ou remboursé.',
                ]);
            }

            $before = [
                'status' => $lockedPayment->status ?? 'confirmed',
                'amount' => (string) $lockedPayment->amount,
                'receipt_number' => $lockedPayment->receipt_number,
            ];

            if ($targetStatus === 'cancelled') {
                $lockedPayment->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                    'cancelled_by' => $request->user()->id,
                    'cancellation_reason' => $reason,
                ]);
            } else {
                if ($lockedPayment->payment_method === 'cash') {
                    User::query()->lockForUpdate()->findOrFail($request->user()->id);
                    if (FinanceCashClosing::query()
                        ->where('cashier_id', $request->user()->id)
                        ->whereDate('business_date', today())
                        ->exists()) {
                        throw ValidationException::withMessages([
                            'reason' => 'Le registre espèces de cette journée est déjà clôturé.',
                        ]);
                    }
                }

                $lockedPayment->update([
                    'status' => 'refunded',
                    'refunded_at' => now(),
                    'refunded_by' => $request->user()->id,
                    'refund_reason' => $reason,
                    'refund_reference' => $refundReference,
                ]);
            }

            $metrics = $this->ledger->metricsForFee($lockedFee->fresh('payments'));
            if ($lockedFee->fee_type === 'registration'
                && $metrics['balance_cents'] > 0
                && $lockedFee->enrollment()->where('status', 'active')->exists()) {
                $enrollment = $lockedFee->enrollment()->firstOrFail();
                $enrollment->update(['status' => 'pending']);
                AuditEvent::create([
                    'actor_id' => $request->user()->id,
                    'action' => 'student.enrollment_reverted_after_payment_reversal',
                    'auditable_type' => $enrollment::class,
                    'auditable_id' => $enrollment->id,
                    'before' => ['status' => 'active'],
                    'after' => ['status' => 'pending', 'student_fee_id' => $lockedFee->id, 'payment_id' => $lockedPayment->id],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }

            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => $targetStatus === 'cancelled' ? 'payment.cancelled' : 'payment.refunded',
                'auditable_type' => Payment::class,
                'auditable_id' => $lockedPayment->id,
                'before' => $before,
                'after' => [
                    'status' => $targetStatus,
                    'reason' => $reason,
                    'refund_reference' => $lockedPayment->refund_reference,
                    'student_fee_id' => $lockedFee->id,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });
    }
}
