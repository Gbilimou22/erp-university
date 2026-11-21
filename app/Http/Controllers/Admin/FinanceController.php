<?php
// Rôle du fichier : app/Http/Controllers/Admin/FinanceController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Payment;
use App\Models\StudentFee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Rôle de la classe : FinanceController — encapsuler uniquement les responsabilités propres à ce domaine.
class FinanceController extends Controller
{
    // Rôle de la méthode : decimalToCents — effectue le traitement métier propre à decimalToCents.
    private function decimalToCents(string $amount): int
    {
        $parts = explode('.', rtrim(rtrim($amount, '0'), '.'), 2);
        $units = (int) ($parts[0] ?: '0');
        $fraction = isset($parts[1]) ? str_pad(substr($parts[1], 0, 2), 2, '0') : '00';

        return ($units * 100) + (int) $fraction;
    }

    // Rôle de la méthode : index — charge les données nécessaires à la vue avec les filtres et la pagination attendus.
    public function index(Request $request): Response
    {
        $query = StudentFee::query()->with([
            'enrollment.student:id,registration_number,first_name,last_name,email',
            'enrollment.academicYear:id,name',
            'payments:id,student_fee_id,reference_number,amount,payment_method,paid_at',
        ]);
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->whereHas('enrollment.student', fn ($q) => $q
                ->where('first_name', 'ilike', "%{$search}%")
                ->orWhere('last_name', 'ilike', "%{$search}%")
                ->orWhere('registration_number', 'ilike', "%{$search}%"));
        }
        $fees = $query->orderBy('due_date')->paginate(30)->withQueryString();
        $fees->getCollection()->transform(function (StudentFee $fee) {
            $paidAmountCents = $fee->payments->sum(fn (Payment $payment) => $this->decimalToCents((string) $payment->amount));
            $amountCents = $this->decimalToCents((string) $fee->amount);
            $fee->setAttribute('paid_amount', number_format($paidAmountCents / 100, 2, '.', ''));
            $fee->setAttribute('balance', number_format(max(0, $amountCents - $paidAmountCents) / 100, 2, '.', ''));
            $feePaidAmount = (float) $fee->paid_amount;
            $feeBalance = (float) $fee->balance;
            $fee->setAttribute('computed_status', $feeBalance <= 0 ? 'paid' : ($fee->due_date?->lt(today()) ? 'overdue' : ($feePaidAmount > 0 ? 'partial' : 'due')));

            return $fee;
        });

        return Inertia::render('Admin/Finance/Index', ['fees' => $fees, 'filters' => $request->only('search')]);
    }

    // Rôle de la méthode : recordPayment — effectue le traitement métier propre à recordPayment.
    public function recordPayment(Request $request, StudentFee $fee): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'regex:/^\d+(?:\.\d{1,2})?$/', 'not_regex:/^0+(?:\.0{1,2})?$/', 'max:9999999999.99'],
            'payment_method' => ['required', 'in:cash,bank_transfer,mobile_money,card,other'],
            'reference_number' => ['nullable', 'string', 'max:100', 'unique:payments,reference_number'],
        ]);

        DB::transaction(function () use ($request, $fee, $validated): void {
            $lockedFee = StudentFee::query()->lockForUpdate()->findOrFail($fee->id);
            $paidCents = $lockedFee->payments()->get(['amount'])->sum(fn (Payment $payment) => $this->decimalToCents((string) $payment->amount));
            $amountCents = $this->decimalToCents((string) $lockedFee->amount);
            $paymentCents = $this->decimalToCents((string) $validated['amount']);
            $balanceCents = max(0, $amountCents - $paidCents);
            if ($paymentCents > $balanceCents) {
                throw ValidationException::withMessages(['amount' => 'Le règlement dépasse le solde restant de cette échéance.']);
            }

            $payment = $lockedFee->payments()->create([
                'reference_number' => $validated['reference_number'] ?: 'PAY-'.strtoupper(Str::random(12)),
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'paid_at' => now(),
            ]);

            if ($lockedFee->fee_type === 'registration'
                && $lockedFee->payments()->get(['amount'])->sum(fn (Payment $payment) => $this->decimalToCents((string) $payment->amount)) >= $amountCents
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
                'after' => ['payment_id' => $payment->id, 'amount' => $payment->amount, 'reference_number' => $payment->reference_number],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', 'Règlement enregistré. Le solde de l’échéance a été mis à jour.');
    }
}
