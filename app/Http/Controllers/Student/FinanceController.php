<?php


namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\StudentFee;
use App\Services\StudentFeeLedger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Présente à l’étudiant ses frais, paiements et soldes calculés. */
class FinanceController extends Controller
{
    /**
     * Initialise les propriétés à partir des dépendances ou valeurs fournies au constructeur.
     */
    public function __construct(private StudentFeeLedger $ledger) {}

    /**
     * Prépare le registre des frais, les soldes calculés et les choix de filtre pour l’écran Finance.
     */
    public function index(Request $request): Response
    {
        $student = $request->user()->student()->first();
        $fees = $student
            ? StudentFee::query()
                ->with([
                    'enrollment.academicYear:id,name',
                    'payments:id,student_fee_id,receipt_number,reference_number,amount,payment_method,paid_at,status',
                ])
                ->whereHas('enrollment', fn ($query) => $query->where('student_id', $student->id))
                ->orderByDesc('due_date')
                ->get()
            : collect();

        $summary = $this->ledger->summarizeFees($fees);

        $items = $fees->map(function (StudentFee $fee) {
            $metrics = $this->ledger->metricsForFee($fee);

            return [
                'id' => $fee->id,
                'title' => $fee->title,
                'amount' => round($metrics['net_cents'] / 100, 2),
                'gross_amount' => round($metrics['gross_cents'] / 100, 2),
                'discount_amount' => round($metrics['discount_cents'] / 100, 2),
                'paid_amount' => round($metrics['paid_cents'] / 100, 2),
                'balance' => round($metrics['balance_cents'] / 100, 2),
                'due_date' => $fee->due_date?->toDateString(),
                'status' => $metrics['computed_status'],
                'academic_year' => $fee->enrollment->academicYear?->name,
                'payments' => $fee->payments
                    ->filter(fn (Payment $payment) => $this->ledger->isConfirmedPayment($payment))
                    ->sortByDesc('paid_at')
                    ->map(fn (Payment $payment) => [
                        'receipt_number' => $payment->receipt_number,
                        'reference_number' => $payment->reference_number,
                        'amount' => (float) $payment->amount,
                        'payment_method' => $payment->payment_method,
                        'paid_at' => $payment->paid_at?->toIso8601String(),
                    ])->values(),
            ];
        })->values();

        return Inertia::render('Student/Finance/Index', [
            'fees' => $items,
            'summary' => [
                'total_amount' => $summary['total_net_amount'],
                'total_paid' => $summary['total_paid_amount'],
                'balance' => $summary['total_balance'],
            ],
        ]);
    }
}
