<?php


namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Program;
use App\Models\StudentFee;
use App\Services\StudentFeeLedger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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
    public function __construct(private StudentFeeLedger $ledger) {}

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
        ]);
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
    public function recordPayment(Request $request, StudentFee $fee): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'regex:/^\d+(?:\.\d{1,2})?$/', 'not_regex:/^0+(?:\.0{1,2})?$/', 'max:9999999999.99'],
            'payment_method' => ['required', 'in:cash,bank_transfer,mobile_money,card,other'],
            'reference_number' => ['nullable', 'string', 'max:100', 'unique:payments,reference_number'],
        ]);

        $receiptNumber = '';

        DB::transaction(function () use ($request, $fee, $validated, &$receiptNumber): void {
            $lockedFee = StudentFee::query()->lockForUpdate()->findOrFail($fee->id);
            $metrics = $this->ledger->metricsForFee($lockedFee);
            $paymentCents = $this->ledger->decimalToCents((string) $validated['amount']);

            if ($metrics['balance_cents'] <= 0) {
                throw ValidationException::withMessages(['amount' => 'Cette échéance est déjà entièrement soldée. Aucun nouveau paiement ne peut être ajouté.']);
            }

            if ($paymentCents > $metrics['balance_cents']) {
                throw ValidationException::withMessages(['amount' => 'Le règlement dépasse le solde restant de cette échéance.']);
            }

            $paidAt = now();
            $payment = $lockedFee->payments()->create([
                'reference_number' => ! empty($validated['reference_number']) ? $validated['reference_number'] : 'PAY-'.strtoupper(Str::random(12)),
                'receipt_number' => 'TMP-'.Str::uuid(),
                'amount' => $validated['amount'],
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
        });

        return back()->with('success', "Règlement enregistré (reçu {$receiptNumber}). Le solde de l’échéance a été mis à jour.");
    }

    /**
     * Verrouille l’inscription et ses frais, applique soit la remise du barème soit les ajustements manuels, puis enregistre le règlement et l’audit dans une transaction.
     */
    public function payEnrollmentInFull(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,bank_transfer,mobile_money,card,other'],
            'reference_number' => ['nullable', 'string', 'max:100'],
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

        DB::transaction(function () use ($request, $enrollment, $validated, $applyDiscount, $manualAdjustments, $baseReference, &$receiptNumbers, &$summaryResult): void {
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
        });

        if ($summaryResult['net_cents'] <= 0) {
            return back()->with('success', 'Solde de l’inscription réglé intégralement par les ajustements validés.');
        }

        $receiptsText = implode(', ', $receiptNumbers);

        return back()->with('success', "Paiement intégral enregistré (reçu(s) : {$receiptsText}).");
    }

    /**
     * Refuse les réductions autonomes : une remise, bourse ou exonération doit être saisie dans le règlement intégral de l’inscription.
     */
    public function applyDiscount(Request $request, StudentFee $fee): RedirectResponse
    {
        abort(403, 'Les remises, bourses et exonérations doivent être appliquées dans le règlement intégral de l’inscription.');
    }

    /**
     * Annule un paiement confirmé après vérification des droits et recalcule les soldes dans la transaction.
     */
    public function cancelPayment(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $this->reversePayment($request, $payment, 'cancelled', trim($validated['reason']), null);

        return back()->with('success', 'Règlement annulé avec traçabilité complète.');
    }

    /**
     * Rembourse un paiement selon les règles financières et conserve l’auteur et la trace de l’opération.
     */
    public function refundPayment(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'refund_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $refundReference = trim((string) ($validated['refund_reference'] ?? ''));

        $this->reversePayment(
            $request,
            $payment,
            'refunded',
            trim($validated['reason']),
            $refundReference !== '' ? $refundReference : 'REF-'.strtoupper(Str::random(10)),
        );

        return back()->with('success', 'Remboursement enregistré avec traçabilité complète.');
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
