<?php

// Rôle du fichier : FinanceAccessTest.php — configuration ou comportement maintenu.

namespace Tests\Feature\Admin;

use App\Mail\FinanceOverdueFeeReminder;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Department;
use App\Models\DepartmentFeeSchedule;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\FinanceCashClosing;
use App\Models\FinanceFollowUp;
use App\Models\FinanceOperationApproval;
use App\Models\FinanceReconciliation;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use App\Notifications\WorkflowNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// FinanceAccessTest encapsule les responsabilités propres à ce composant.
class FinanceAccessTest extends TestCase
{
    use RefreshDatabase;

    private function idempotencyKey(): string
    {
        return (string) Str::uuid();
    }

    // Fournit le traitement interne utilisé par ce scénario.
    private function createAcademicFixtures(): array
    {
        $campus = Campus::create(['code' => 'CAMP-REG-FIN', 'name' => 'Campus finance']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'F-REG-FIN', 'name' => 'Faculté finance']);
        $department = Department::create(['faculty_id' => $faculty->id, 'code' => 'D-REG-FIN', 'name' => 'Département finance']);
        $program = Program::create([
            'department_id' => $department->id,
            'code' => 'P-REG-FIN',
            'name' => 'Programme finance',
            'degree_level' => 'LICENCE',
            'duration_years' => 3,
        ]);
        $year = AcademicYear::create([
            'name' => '2026-2027',
            'code' => 'AY-REG-FIN',
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_current' => true,
        ]);
        $studentUser = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'department_id' => $department->id,
            'registration_number' => 'REG-FIN-001',
            'first_name' => 'Aminata',
            'last_name' => 'Diallo',
            'email' => $studentUser->email,
            'gender' => 'F',
            'birth_date' => '2005-01-01',
            'status' => 'active',
        ]);
        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'faculty_id' => $faculty->id,
            'program_id' => $program->id,
            'academic_year_id' => $year->id,
            'level' => 'L1',
            'status' => 'pending',
        ]);

        return compact('campus', 'faculty', 'department', 'program', 'year', 'studentUser', 'student', 'enrollment');
    }

    // Vérifie que active admin can access the school finance page.
    public function test_active_admin_can_access_the_school_finance_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.finance.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Finance/Index')
                ->has('fees.data', 0)
                ->where('canManagePayments', true));
    }

    // Vérifie que non admin cannot access the school finance page.
    public function test_non_admin_cannot_access_the_school_finance_page(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($student)
            ->get(route('admin.finance.index'))
            ->assertForbidden();
    }

    public function test_auditor_can_reconcile_csv_and_review_variances_without_changing_payments(): void
    {
        $auditor = User::factory()->create([
            'role' => 'auditor',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);
        $fixtures = $this->createAcademicFixtures();
        $fee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais de scolarité',
            'fee_type' => 'tuition',
            'amount' => 1000,
            'due_date' => '2026-12-31',
        ]);

        foreach ([
            ['REF-MATCH', 30, '2026-12-01 10:00:00'],
            ['REF-DIFF', 40, '2026-12-02 10:00:00'],
            ['REF-DATE', 20, '2026-12-10 10:00:00'],
            ['REF-MISSING', 50, '2026-12-03 10:00:00'],
            ['REF-OUTSIDE', 70, '2026-11-30 10:00:00'],
        ] as [$reference, $amount, $paidAt]) {
            Payment::create([
                'student_fee_id' => $fee->id,
                'reference_number' => $reference,
                'amount' => $amount,
                'payment_method' => 'bank_transfer',
                'paid_at' => $paidAt,
                'status' => 'confirmed',
            ]);
        }

        $csv = implode("\n", [
            'reference_number,amount,paid_at',
            'REF-MATCH,30.00,2026-12-01',
            'REF-DIFF,45.00,02/12/2026',
            'REF-DATE,20.00,2026-12-03',
            'REF-UNKNOWN,10.00,2026-12-03',
            'REF-DUP,5.00,2026-12-03',
            'REF-DUP,6.00,2026-12-03',
        ]);
        $reconcileResponse = $this->actingAs($auditor)
            ->post(route('admin.finance.reconciliations.store'), [
                'statement' => UploadedFile::fake()->createWithContent('statement.csv', $csv),
                'period_start' => '2026-12-01',
                'period_end' => '2026-12-31',
            ]);

        $report = FinanceReconciliation::query()->firstOrFail();
        $reconcileResponse->assertRedirect(route('admin.finance.reconciliations.index', ['reconciliation' => $report->id]));
        $this->assertSame(6, $report->statement_rows);
        $this->assertSame(1, $report->matched_rows);
        $this->assertSame(1, $report->amount_mismatch_rows);
        $this->assertSame(1, $report->unknown_reference_rows);
        $this->assertSame(2, $report->duplicate_reference_rows);
        $this->assertSame(1, $report->date_mismatch_rows);
        $this->assertSame(1, $report->missing_in_statement_rows);
        $this->assertSame('116.00', $report->statement_total);
        $this->assertSame('140.00', $report->system_total);
        $this->assertSame(5, Payment::query()->count());
        $this->assertDatabaseHas('payments', ['reference_number' => 'REF-DIFF', 'amount' => 40, 'status' => 'confirmed']);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'finance.statement_reconciled',
            'auditable_type' => FinanceReconciliation::class,
            'auditable_id' => $report->id,
        ]);

        $this->actingAs($auditor)
            ->get(route('admin.finance.reconciliations.index', ['reconciliation' => $report->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Finance/Reconciliations')
                ->where('activeReconciliation.id', $report->id)
                ->has('activeReconciliation.lines.data', 7));

        $export = $this->actingAs($auditor)
            ->get(route('admin.finance.reconciliations.export', $report));
        $export->assertOk();
        $this->assertStringContainsString('REF-UNKNOWN', $export->streamedContent());
    }

    public function test_reconciliation_rejects_invalid_csv_and_users_without_finance_view(): void
    {
        $auditor = User::factory()->create([
            'role' => 'auditor',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs($auditor)
            ->from(route('admin.finance.reconciliations.index'))
            ->post(route('admin.finance.reconciliations.store'), [
                'statement' => UploadedFile::fake()->createWithContent('invalid.csv', "reference,amount,date\nR-1,12,2026-12-01"),
                'period_start' => '2026-12-01',
                'period_end' => '2026-12-31',
            ])
            ->assertRedirect(route('admin.finance.reconciliations.index'))
            ->assertSessionHasErrors('statement');
        $this->assertDatabaseCount('finance_reconciliations', 0);

        $student = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->actingAs($student)
            ->post(route('admin.finance.reconciliations.store'), [])
            ->assertForbidden();
    }

    public function test_repeated_payment_request_returns_the_original_result_without_adding_a_payment(): void
    {
        $registrar = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);
        $fixtures = $this->createAcademicFixtures();
        $fee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais d’inscription',
            'fee_type' => 'registration',
            'amount' => 100,
            'due_date' => '2026-09-10',
        ]);
        $payload = [
            'amount' => '100',
            'payment_method' => 'cash',
            'idempotency_key' => $this->idempotencyKey(),
        ];

        $this->actingAs($registrar)
            ->post(route('admin.finance.payments.store', $fee), $payload)
            ->assertRedirect();
        $firstPayment = Payment::query()->firstOrFail();

        $this->actingAs($registrar)
            ->post(route('admin.finance.payments.store', $fee), $payload)
            ->assertRedirect();

        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(1, PaymentRequest::query()->count());
        $this->assertSame($firstPayment->id, Payment::query()->firstOrFail()->id);
        $this->assertSame(1, $firstPayment->paymentRequest()->count());

        $this->actingAs($registrar)
            ->from(route('admin.finance.index'))
            ->post(route('admin.finance.payments.store', $fee), [
                ...$payload,
                'amount' => '99',
            ])
            ->assertRedirect(route('admin.finance.index'))
            ->assertSessionHasErrors('idempotency_key');
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_repeated_full_settlement_request_does_not_duplicate_payments_or_audit(): void
    {
        $registrar = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);
        $fixtures = $this->createAcademicFixtures();
        StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais d’inscription',
            'fee_type' => 'registration',
            'amount' => 100,
            'due_date' => '2026-09-10',
        ]);
        $payload = [
            'payment_method' => 'cash',
            'apply_schedule_discount' => false,
            'idempotency_key' => $this->idempotencyKey(),
        ];

        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), $payload)
            ->assertRedirect();
        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), $payload)
            ->assertRedirect();

        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(1, PaymentRequest::query()->count());
        $this->assertSame(1, PaymentRequest::query()->firstOrFail()->payments()->count());
        $this->assertDatabaseCount('audit_events', 2);
    }

    // Vérifie qu’un agent finance autorisé peut encaisser et activer une inscription.
    public function test_finance_user_can_record_payments_generate_numbered_receipt_and_activate_enrollment(): void
    {
        $registrar = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);

        $fixtures = $this->createAcademicFixtures();
        $fee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais d’inscription',
            'fee_type' => 'registration',
            'amount' => 100,
            'due_date' => '2026-09-10',
        ]);

        $this->actingAs($registrar)
            ->get(route('admin.finance.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Finance/Index')
                ->has('fees.data', 1)
                ->where('canManagePayments', true));

        $this->actingAs($registrar)->post(route('admin.finance.payments.store', $fee), [
            'amount' => '100',
            'payment_method' => 'cash',
            'idempotency_key' => $this->idempotencyKey(),
        ])->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('confirmed', $payment->status);
        $this->assertSame($registrar->id, $payment->recorded_by);
        $this->assertStringStartsWith('REC-', (string) $payment->receipt_number);
        $this->assertSame('active', $fixtures['enrollment']->fresh()->status);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'student_fee.payment_recorded',
            'auditable_id' => $fee->id,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'student.enrollment_activated_after_registration_payment',
            'auditable_id' => $fixtures['enrollment']->id,
        ]);

        $this->actingAs($registrar)
            ->get(route('admin.finance.payments.receipt', $payment))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Finance/Receipt')
                ->where('payment.receipt_number', $payment->receipt_number)
                ->where('student.registration_number', 'REG-FIN-001'));
    }

    // Vérifie que auditor can view and export finance but cannot mutate payments or discounts.
    public function test_auditor_can_view_and_export_finance_but_cannot_mutate_payments_or_discounts(): void
    {
        $auditor = User::factory()->create([
            'role' => 'auditor',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);

        $fixtures = $this->createAcademicFixtures();
        $fee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais d’inscription',
            'fee_type' => 'registration',
            'amount' => 100,
            'due_date' => '2026-09-10',
        ]);
        $payment = Payment::create([
            'student_fee_id' => $fee->id,
            'reference_number' => 'PAY-AUDIT-001',
            'receipt_number' => 'REC-2026-000999',
            'amount' => 50,
            'payment_method' => 'cash',
            'paid_at' => now(),
            'status' => 'confirmed',
        ]);

        $this->actingAs($auditor)
            ->get(route('admin.finance.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canManagePayments', false));

        $this->actingAs($auditor)->get(route('admin.finance.export'))->assertOk();
        $this->actingAs($auditor)->get(route('admin.finance.payments.receipt', $payment))->assertOk();

        $this->actingAs($auditor)->post(route('admin.finance.payments.store', $fee), [
            'amount' => '50',
            'payment_method' => 'cash',
        ])->assertForbidden();
        $this->actingAs($auditor)->patch(route('admin.finance.fees.discount', $fee), [
            'discount_amount' => '10',
            'discount_type' => 'discount',
            'discount_reason' => 'Test',
        ])->assertForbidden();
        $this->actingAs($auditor)->post(route('admin.finance.payments.cancel', $payment), [
            'reason' => 'Erreur',
        ])->assertForbidden();
        $this->actingAs($auditor)->post(route('admin.finance.payments.refund', $payment), [
            'reason' => 'Trop perçu',
        ])->assertForbidden();
    }

    // Vérifie que registrar can filter compute summary and export csv.
    public function test_registrar_can_filter_compute_summary_and_export_csv(): void
    {
        $registrar = User::factory()->create([
            'role' => 'registrar',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);

        $fixtures = $this->createAcademicFixtures();
        $paidFee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais d’inscription',
            'fee_type' => 'registration',
            'amount' => 100,
            'due_date' => now()->addDays(10)->toDateString(),
        ]);
        Payment::create([
            'student_fee_id' => $paidFee->id,
            'reference_number' => 'PAY-PAID-001',
            'receipt_number' => 'REC-2026-000101',
            'amount' => 100,
            'payment_method' => 'bank_transfer',
            'paid_at' => now(),
            'status' => 'confirmed',
        ]);

        StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais de scolarité — Tranche 1',
            'fee_type' => 'tuition',
            'installment_number' => 1,
            'amount' => 250,
            'due_date' => now()->subDays(5)->toDateString(),
        ]);

        $this->actingAs($registrar)
            ->get(route('admin.finance.index', ['status' => 'overdue']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('fees.data', 1)
                ->where('fees.data.0.computed_status', 'overdue')
                ->where('canManagePayments', false)
                ->where('summary.overdue_count', 1)
                ->where('summary.total_balance', 250));

        $this->actingAs($registrar)
            ->post(route('admin.finance.payments.store', $paidFee), [
                'amount' => '1',
                'payment_method' => 'cash',
            ])
            ->assertForbidden();

        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [])
            ->assertForbidden();

        $export = $this->actingAs($registrar)
            ->get(route('admin.finance.export', ['fee_type' => 'tuition']));

        $export->assertOk();
        $csv = $export->streamedContent();
        $this->assertStringContainsString('REG-FIN-001', $csv);
        $this->assertStringContainsString('Tranche 1', $csv);
        $this->assertStringNotContainsString('Frais d’inscription', $csv);
        $this->assertDatabaseHas('audit_events', ['action' => 'finance.csv_exported']);
    }

    // Vérifie que les ajustements manuels nécessitent une approbation avant le règlement intégral.
    public function test_finance_user_can_apply_manual_adjustments_only_with_full_enrollment_settlement(): void
    {
        $registrar = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $approver = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $unauthorizedApprover = User::factory()->create([
            'role' => 'registrar',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);

        $fixtures = $this->createAcademicFixtures();
        DepartmentFeeSchedule::create([
            'department_id' => $fixtures['department']->id,
            'academic_year_id' => $fixtures['year']->id,
            'registration_amount' => 100,
            'registration_due_date' => '2026-09-10',
            'tuition_installment_1_amount' => 300,
            'tuition_installment_1_due_date' => '2026-10-10',
            'tuition_installment_2_amount' => 300,
            'tuition_installment_2_due_date' => '2027-01-10',
            'tuition_installment_3_amount' => 300,
            'tuition_installment_3_due_date' => '2027-04-10',
            'full_payment_discount_type' => 'percentage',
            'full_payment_discount_value' => 10,
        ]);
        $regFee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais d’inscription',
            'fee_type' => 'registration',
            'amount' => 100,
            'due_date' => now()->addDays(10)->toDateString(),
        ]);
        $tuitionFee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais de scolarité — Tranche 1',
            'fee_type' => 'tuition',
            'installment_number' => 1,
            'amount' => 300,
            'due_date' => now()->addDays(20)->toDateString(),
        ]);

        $this->actingAs($registrar)->patch(route('admin.finance.fees.discount', $tuitionFee), [
            'discount_amount' => '100',
            'discount_type' => 'scholarship',
            'discount_reason' => 'Bourse mérite 2026',
        ])->assertForbidden();

        $this->actingAs($registrar)->patch(route('admin.finance.fees.discount', $regFee), [
            'discount_amount' => '100',
            'discount_type' => 'exemption',
            'discount_reason' => 'Exonération sociale validée',
        ])->assertForbidden();

        $this->assertSame('0.00', (string) $tuitionFee->fresh()->discount_amount);
        $this->assertSame('0.00', (string) $regFee->fresh()->discount_amount);

        $manualAdjustments = [
            [
                'student_fee_id' => $tuitionFee->id,
                'discount_amount' => '100',
                'discount_type' => 'scholarship',
                'discount_reason' => 'Bourse mérite 2026',
            ],
            [
                'student_fee_id' => $regFee->id,
                'discount_amount' => '100',
                'discount_type' => 'exemption',
                'discount_reason' => 'Exonération sociale validée',
            ],
        ];

        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
                'payment_method' => 'cash',
                'idempotency_key' => $this->idempotencyKey(),
                'apply_schedule_discount' => true,
                'manual_discounts' => $manualAdjustments,
            ])
            ->assertSessionHasErrors('manual_discounts');

        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
                'payment_method' => 'cash',
                'idempotency_key' => $this->idempotencyKey(),
                'apply_schedule_discount' => false,
                'manual_discounts' => [
                    ...$manualAdjustments,
                    [
                        'student_fee_id' => $tuitionFee->id,
                        'discount_amount' => '50',
                        'discount_type' => 'discount',
                        'discount_reason' => 'Doublon impossible',
                    ],
                ],
            ])
            ->assertSessionHasErrors('manual_discounts.2.student_fee_id');

        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
                'payment_method' => 'cash',
                'idempotency_key' => $this->idempotencyKey(),
                'apply_schedule_discount' => false,
                'manual_discounts' => [
                    [
                        'student_fee_id' => $tuitionFee->id,
                        'discount_amount' => '400',
                        'discount_type' => 'scholarship',
                        'discount_reason' => 'Dépassement du montant brut',
                    ],
                ],
            ])
            ->assertSessionHasErrors('manual_discounts.0.discount_amount');

        $this->assertSame(0, Payment::query()->count());
        $this->assertSame('0.00', (string) $tuitionFee->fresh()->discount_amount);

        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
                'payment_method' => 'cash',
                'idempotency_key' => $this->idempotencyKey(),
                'apply_schedule_discount' => false,
                'manual_discounts' => $manualAdjustments,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $approval = FinanceOperationApproval::query()
            ->where('operation_type', 'manual_discount')
            ->where('target_id', $fixtures['enrollment']->id)
            ->firstOrFail();
        $this->assertSame('pending', $approval->status);
        $this->assertSame('0.00', (string) $tuitionFee->fresh()->discount_amount);
        $this->assertSame('0.00', (string) $regFee->fresh()->discount_amount);
        $this->assertSame(0, Payment::query()->count());

        $this->actingAs($unauthorizedApprover)
            ->post(route('admin.finance.approvals.approve', $approval), [
                'decision_note' => 'Droits insuffisants.',
            ])
            ->assertForbidden();

        $unsupportedApproval = FinanceOperationApproval::create([
            'operation_type' => 'unsupported_operation',
            'status' => 'pending',
            'requested_by' => $registrar->id,
            'payload' => [],
            'payload_hash' => hash('sha256', '{}'),
        ]);
        $this->actingAs($approver)
            ->post(route('admin.finance.approvals.approve', $unsupportedApproval), [])
            ->assertSessionHasErrors('approval');
        $this->assertSame('pending', $unsupportedApproval->fresh()->status);

        $this->actingAs($registrar)
            ->post(route('admin.finance.approvals.approve', $approval), [
                'decision_note' => 'Auto-approbation interdite.',
            ])
            ->assertSessionHasErrors('approval');

        $this->actingAs($approver)
            ->post(route('admin.finance.approvals.approve', $approval), [
                'decision_note' => 'Pièces justificatives vérifiées.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
                'payment_method' => 'cash',
                'idempotency_key' => $this->idempotencyKey(),
                'apply_schedule_discount' => false,
                'manual_discounts' => $manualAdjustments,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('100.00', (string) $tuitionFee->fresh()->discount_amount);
        $this->assertSame('scholarship', $tuitionFee->fresh()->discount_type);
        $this->assertSame('100.00', (string) $regFee->fresh()->discount_amount);
        $this->assertSame('exemption', $regFee->fresh()->discount_type);
        $this->assertSame('active', $fixtures['enrollment']->fresh()->status);
        $this->assertSame(1, Payment::query()->where('status', 'confirmed')->count());
        $this->assertSame(200.0, (float) Payment::query()->sum('amount'));
        $this->assertDatabaseHas('audit_events', [
            'action' => 'student_fee.discount_updated',
            'auditable_id' => $tuitionFee->id,
        ]);

        // Student portal reflects the manually adjusted, fully paid tuition
        $this->actingAs($fixtures['studentUser'])
            ->get(route('student.finance.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total_amount', 200)
                ->where('summary.total_paid', 200)
                ->where('summary.balance', 0));
    }

    // Vérifie que l’annulation et le remboursement attendent l’approbation d’un autre agent.
    public function test_finance_user_can_cancel_and_refund_payments_without_deleting_history(): void
    {
        Notification::fake();
        $registrar = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $approver = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);

        $fixtures = $this->createAcademicFixtures();
        $regFee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais d’inscription',
            'fee_type' => 'registration',
            'amount' => 100,
            'due_date' => now()->addDays(10)->toDateString(),
        ]);

        $this->actingAs($registrar)->post(route('admin.finance.payments.store', $regFee), [
            'amount' => '100',
            'payment_method' => 'cash',
            'idempotency_key' => $this->idempotencyKey(),
        ])->assertRedirect();

        $firstPayment = Payment::query()->latest('id')->firstOrFail();
        $this->assertSame('active', $fixtures['enrollment']->fresh()->status);
        Notification::assertSentTo(
            $fixtures['studentUser'],
            WorkflowNotification::class,
            fn (WorkflowNotification $notification) => $notification->toArray($fixtures['studentUser'])['kind'] === 'student.enrollment_activated',
        );

        $this->actingAs($registrar)->post(route('admin.finance.payments.cancel', $firstPayment), [
            'reason' => 'Erreur de caisse sur le dossier',
        ])->assertRedirect()->assertSessionHas('success');

        $cancelApproval = FinanceOperationApproval::query()
            ->where('operation_type', 'payment_cancel')
            ->where('target_id', $firstPayment->id)
            ->firstOrFail();
        $this->assertSame('pending', $cancelApproval->status);
        $this->assertSame('confirmed', $firstPayment->fresh()->status);
        $this->assertSame('active', $fixtures['enrollment']->fresh()->status);
        Notification::assertSentTo(
            $approver,
            WorkflowNotification::class,
            fn (WorkflowNotification $notification) => $notification->toArray($approver)['kind'] === 'finance.operation_requested',
        );
        Notification::assertNotSentTo($registrar, WorkflowNotification::class);

        // Cannot cancel twice
        $this->actingAs($registrar)->post(route('admin.finance.payments.cancel', $firstPayment), [
            'reason' => 'Deuxième tentative',
        ])->assertSessionHasErrors('reason');

        $this->actingAs($approver)
            ->post(route('admin.finance.approvals.approve', $cancelApproval), [
                'decision_note' => 'Correction de caisse vérifiée.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $firstPayment->fresh()->status);
        $this->assertSame($approver->id, $firstPayment->fresh()->cancelled_by);
        $this->assertSame('pending', $fixtures['enrollment']->fresh()->status);
        Notification::assertSentTo(
            $registrar,
            WorkflowNotification::class,
            fn (WorkflowNotification $notification) => $notification->toArray($registrar)['kind'] === 'finance.operation_approved',
        );
        Notification::assertSentTo(
            $fixtures['studentUser'],
            WorkflowNotification::class,
            fn (WorkflowNotification $notification) => $notification->toArray($fixtures['studentUser'])['kind'] === 'finance.payment_reversed',
        );

        // Re-record and refund
        $this->actingAs($registrar)->post(route('admin.finance.payments.store', $regFee), [
            'amount' => '100',
            'payment_method' => 'bank_transfer',
            'idempotency_key' => $this->idempotencyKey(),
        ])->assertRedirect();

        $secondPayment = Payment::query()->latest('id')->firstOrFail();
        $this->actingAs($registrar)->post(route('admin.finance.payments.refund', $secondPayment), [
            'reason' => 'Désistement étudiant validé',
            'refund_reference' => 'VIR-REF-2026',
        ])->assertRedirect()->assertSessionHas('success');

        $refundApproval = FinanceOperationApproval::query()
            ->where('operation_type', 'payment_refund')
            ->where('target_id', $secondPayment->id)
            ->firstOrFail();
        $this->assertSame('pending', $refundApproval->status);
        $this->assertSame('confirmed', $secondPayment->fresh()->status);

        $this->actingAs($approver)
            ->post(route('admin.finance.approvals.approve', $refundApproval), [
                'decision_note' => 'Remboursement confirmé.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('refunded', $secondPayment->fresh()->status);
        $this->assertSame('VIR-REF-2026', $secondPayment->fresh()->refund_reference);
        $this->assertSame('pending', $fixtures['enrollment']->fresh()->status);
        $this->assertDatabaseCount('payments', 2);

        // Student portal does not count cancelled/refunded payments as paid
        $this->actingAs($fixtures['studentUser'])
            ->get(route('student.finance.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total_paid', 0)
                ->where('summary.balance', 100));
    }

    // Vérifie que student dossier displays financial summary only with finance permission.
    public function test_student_dossier_displays_financial_summary_only_with_finance_permission(): void
    {
        $registrar = User::factory()->create([
            'role' => 'registrar',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $head = User::factory()->create([
            'role' => 'department_head',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);

        $fixtures = $this->createAcademicFixtures();
        $head->scopeAssignments()->create([
            'scope_type' => 'department',
            'scope_id' => $fixtures['department']->id,
        ]);

        StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais d’inscription',
            'fee_type' => 'registration',
            'amount' => 150,
            'due_date' => now()->addDays(10)->toDateString(),
        ]);

        $this->actingAs($registrar)
            ->get(route('admin.students.show', $fixtures['student']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Students/Show')
                ->where('canViewFinance', true)
                ->where('canManagePayments', false)
                ->has('studentFees', 1)
                ->where('financialSummary.total_balance', 150));

        $this->actingAs($head)
            ->get(route('admin.students.show', $fixtures['student']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Students/Show')
                ->where('canViewFinance', false)
                ->where('canManagePayments', false)
                ->has('studentFees', 0)
                ->where('financialSummary', null));
    }

    // Vérifie qu’un agent finance peut solder l’inscription avec la remise prévue au barème.
    public function test_finance_user_can_pay_full_enrollment_balance_with_configured_schedule_discount(): void
    {
        $registrar = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $auditor = User::factory()->create([
            'role' => 'auditor',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);

        $fixtures = $this->createAcademicFixtures();
        DepartmentFeeSchedule::create([
            'department_id' => $fixtures['department']->id,
            'academic_year_id' => $fixtures['year']->id,
            'registration_amount' => 100,
            'registration_due_date' => '2026-09-10',
            'tuition_installment_1_amount' => 300,
            'tuition_installment_1_due_date' => '2026-10-10',
            'tuition_installment_2_amount' => 300,
            'tuition_installment_2_due_date' => '2027-01-10',
            'tuition_installment_3_amount' => 300,
            'tuition_installment_3_due_date' => '2027-04-10',
            'full_payment_discount_type' => 'percentage',
            'full_payment_discount_value' => 10,
        ]);

        StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais d’inscription',
            'fee_type' => 'registration',
            'amount' => 100,
            'due_date' => '2026-09-10',
        ]);
        foreach ([1, 2, 3] as $number) {
            StudentFee::create([
                'enrollment_id' => $fixtures['enrollment']->id,
                'title' => "Frais de scolarité — Tranche {$number}",
                'fee_type' => 'tuition',
                'installment_number' => $number,
                'amount' => 300,
                'due_date' => "2027-0{$number}-10",
            ]);
        }

        // Auditor without finance.manage cannot execute full balance settlement
        $this->actingAs($auditor)->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
            'payment_method' => 'cash',
            'apply_schedule_discount' => true,
        ])->assertForbidden();

        // Student dossier and finance index expose the 10% schedule quote on tuition only (900 tuition -> 90 discount -> 910 net)
        $this->actingAs($registrar)
            ->get(route('admin.students.show', $fixtures['student']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tuitionSettled', false)
                ->where('enrollmentSettlements.0.total_remaining_amount', '1000.00')
                ->where('enrollmentSettlements.0.tuition_remaining_amount', '900.00')
                ->where('enrollmentSettlements.0.discount_available', true)
                ->where('enrollmentSettlements.0.discount_amount', '90.00')
                ->where('enrollmentSettlements.0.net_payable_amount', '910.00'));

        $this->actingAs($fixtures['studentUser'])
            ->get(route('student.finance.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.tuitionSettled', false));

        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
                'payment_method' => 'bank_transfer',
                'reference_number' => 'FULL-2026',
                'idempotency_key' => $this->idempotencyKey(),
                'apply_schedule_discount' => true,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('active', $fixtures['enrollment']->fresh()->status);
        $this->assertSame(4, Payment::query()->where('status', 'confirmed')->count());
        $this->assertSame(910.0, (float) Payment::query()->sum('amount'));
        $this->assertSame(90.0, (float) StudentFee::query()->where('enrollment_id', $fixtures['enrollment']->id)->sum('discount_amount'));
        $this->assertSame(0.0, (float) StudentFee::query()->where('enrollment_id', $fixtures['enrollment']->id)->where('fee_type', 'registration')->value('discount_amount'));
        $this->assertDatabaseHas('payments', ['reference_number' => 'FULL-2026-1']);
        $this->assertDatabaseHas('payments', ['reference_number' => 'FULL-2026-4']);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'enrollment.full_balance_paid',
            'auditable_id' => $fixtures['enrollment']->id,
        ]);

        $this->actingAs($registrar)
            ->get(route('admin.finance.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total_balance', 0)
                ->where('fees.data.0.enrollment_settlement.all_paid', true));

        $this->actingAs($registrar)
            ->get(route('admin.students.show', $fixtures['student']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tuitionSettled', true)
                ->where('financialSummary.total_balance', 0)
                ->where('enrollmentSettlements.0.all_paid', true));

        $this->actingAs($registrar)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('students.data.0.tuition_settled', true));

        $paidFee = StudentFee::query()
            ->where('enrollment_id', $fixtures['enrollment']->id)
            ->firstOrFail();
        $this->actingAs($registrar)
            ->post(route('admin.finance.payments.store', $paidFee), [
                'amount' => '1',
                'payment_method' => 'cash',
                'idempotency_key' => $this->idempotencyKey(),
            ])
            ->assertSessionHasErrors('amount');
        $this->assertSame(4, Payment::query()->where('status', 'confirmed')->count());

        // Student portal shows zero remaining balance after full settlement
        $this->actingAs($fixtures['studentUser'])
            ->get(route('student.finance.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total_amount', 910)
                ->where('summary.total_paid', 910)
                ->where('summary.balance', 0)
                ->where('auth.tuitionSettled', true));
    }

    // Vérifie que schedule full payment discount does not apply after installment payment.
    public function test_schedule_full_payment_discount_does_not_apply_after_installment_payment(): void
    {
        $registrar = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);

        $fixtures = $this->createAcademicFixtures();
        DepartmentFeeSchedule::create([
            'department_id' => $fixtures['department']->id,
            'academic_year_id' => $fixtures['year']->id,
            'registration_amount' => 100,
            'registration_due_date' => '2026-09-10',
            'tuition_installment_1_amount' => 300,
            'tuition_installment_1_due_date' => '2026-10-10',
            'tuition_installment_2_amount' => 300,
            'tuition_installment_2_due_date' => '2027-01-10',
            'tuition_installment_3_amount' => 300,
            'tuition_installment_3_due_date' => '2027-04-10',
            'full_payment_discount_type' => 'percentage',
            'full_payment_discount_value' => 10,
        ]);

        $tranche1 = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais de scolarité — Tranche 1',
            'fee_type' => 'tuition',
            'installment_number' => 1,
            'amount' => 300,
            'due_date' => '2026-10-10',
        ]);
        $tranche2 = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais de scolarité — Tranche 2',
            'fee_type' => 'tuition',
            'installment_number' => 2,
            'amount' => 300,
            'due_date' => '2027-01-10',
        ]);
        StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais de scolarité — Tranche 3',
            'fee_type' => 'tuition',
            'installment_number' => 3,
            'amount' => 300,
            'due_date' => '2027-04-10',
        ]);

        // Paying part of an installment disqualifies the schedule full-payment discount
        $this->actingAs($registrar)->post(route('admin.finance.payments.store', $tranche1), [
            'amount' => '100',
            'payment_method' => 'cash',
            'idempotency_key' => $this->idempotencyKey(),
        ])->assertRedirect();

        $this->actingAs($registrar)
            ->get(route('admin.students.show', $fixtures['student']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tuitionSettled', false)
                ->where('enrollmentSettlements.0.total_remaining_amount', '800.00')
                ->where('enrollmentSettlements.0.discount_available', false)
                ->where('enrollmentSettlements.0.discount_amount', '0.00')
                ->where('enrollmentSettlements.0.net_payable_amount', '800.00'));

        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
                'payment_method' => 'cash',
                'idempotency_key' => $this->idempotencyKey(),
                'apply_schedule_discount' => true,
            ])
            ->assertSessionHasErrors('apply_schedule_discount');

        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
                'payment_method' => 'cash',
                'idempotency_key' => $this->idempotencyKey(),
                'apply_schedule_discount' => false,
                'manual_discounts' => [
                    [
                        'student_fee_id' => $tranche2->id,
                        'discount_amount' => '50',
                        'discount_type' => 'scholarship',
                        'discount_reason' => 'Bourse après premier versement',
                    ],
                ],
            ])
            ->assertSessionHasErrors('manual_discounts');

        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(0.0, (float) StudentFee::query()->sum('discount_amount'));

        // Settling remaining balance without discount works cleanly
        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
                'payment_method' => 'cash',
                'idempotency_key' => $this->idempotencyKey(),
                'apply_schedule_discount' => false,
            ])
            ->assertRedirect();

        $this->assertSame(0.0, (float) StudentFee::query()->sum('discount_amount'));
        $this->assertSame(900.0, (float) Payment::query()->sum('amount'));
    }

    // Vérifie qu’un agent finance peut solder l’inscription sans remise au barème.
    public function test_finance_user_can_pay_full_balance_without_applying_schedule_discount(): void
    {
        $registrar = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);

        $fixtures = $this->createAcademicFixtures();
        DepartmentFeeSchedule::create([
            'department_id' => $fixtures['department']->id,
            'academic_year_id' => $fixtures['year']->id,
            'registration_amount' => 100,
            'registration_due_date' => '2026-09-10',
            'tuition_installment_1_amount' => 200,
            'tuition_installment_1_due_date' => '2026-10-10',
            'tuition_installment_2_amount' => 200,
            'tuition_installment_2_due_date' => '2027-01-10',
            'tuition_installment_3_amount' => 200,
            'tuition_installment_3_due_date' => '2027-04-10',
            'full_payment_discount_type' => 'fixed',
            'full_payment_discount_value' => 50,
        ]);

        StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais de scolarité — Tranche 1',
            'fee_type' => 'tuition',
            'installment_number' => 1,
            'amount' => 200,
            'due_date' => '2026-10-10',
        ]);

        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
                'payment_method' => 'cash',
                'reference_number' => 'NO-DISC-01',
                'idempotency_key' => $this->idempotencyKey(),
                'apply_schedule_discount' => false,
            ])
            ->assertRedirect();

        $this->assertSame(0.0, (float) StudentFee::query()->sum('discount_amount'));
        $this->assertSame(200.0, (float) Payment::query()->sum('amount'));
        $this->assertDatabaseHas('payments', ['reference_number' => 'NO-DISC-01']);

        // Cannot pay full balance a second time when already settled
        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
                'payment_method' => 'cash',
                'idempotency_key' => $this->idempotencyKey(),
                'apply_schedule_discount' => false,
            ])
            ->assertSessionHasErrors('payment_method');
    }

    public function test_finance_reports_separate_collections_refunds_cancellations_and_discounts(): void
    {
        $financeUser = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $registrar = User::factory()->create([
            'role' => 'registrar',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);
        $fixtures = $this->createAcademicFixtures();
        $paidAt = today()->setTime(10, 0);

        $collectedFee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais encaissés',
            'fee_type' => 'tuition',
            'amount' => 120,
            'discount_amount' => 5,
            'discount_type' => 'scholarship',
            'discount_applied_at' => $paidAt,
            'due_date' => today(),
        ]);
        Payment::create([
            'student_fee_id' => $collectedFee->id,
            'reference_number' => 'REPORT-COLLECTED',
            'amount' => 120,
            'payment_method' => 'cash',
            'paid_at' => $paidAt,
            'recorded_by' => $financeUser->id,
            'status' => 'confirmed',
        ]);

        $refundedFee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais remboursés',
            'fee_type' => 'registration',
            'amount' => 80,
            'due_date' => today(),
        ]);
        Payment::create([
            'student_fee_id' => $refundedFee->id,
            'reference_number' => 'REPORT-REFUNDED',
            'amount' => 80,
            'payment_method' => 'bank_transfer',
            'paid_at' => $paidAt,
            'recorded_by' => $financeUser->id,
            'status' => 'refunded',
            'refunded_at' => $paidAt,
            'refunded_by' => $financeUser->id,
            'refund_reason' => 'Test de rapport',
            'refund_reference' => 'REF-REPORT-80',
        ]);

        $cancelledFee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Frais annulés',
            'fee_type' => 'other',
            'amount' => 40,
            'due_date' => today(),
        ]);
        Payment::create([
            'student_fee_id' => $cancelledFee->id,
            'reference_number' => 'REPORT-CANCELLED',
            'amount' => 40,
            'payment_method' => 'cash',
            'paid_at' => $paidAt,
            'recorded_by' => $financeUser->id,
            'status' => 'cancelled',
            'cancelled_at' => $paidAt,
            'cancelled_by' => $financeUser->id,
            'cancellation_reason' => 'Test de rapport',
        ]);

        $this->actingAs($registrar)
            ->get(route('admin.finance.reports', [
                'from' => today()->toDateString(),
                'to' => today()->toDateString(),
            ]))
            ->assertOk();

        $this->actingAs($financeUser)
            ->get(route('admin.finance.reports', [
                'from' => today()->toDateString(),
                'to' => today()->toDateString(),
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.summary.collected', '200.00')
                ->where('report.summary.refunds', '80.00')
                ->where('report.summary.net', '120.00')
                ->where('report.summary.discounts', '5.00')
                ->where('report.summary.cancelled', '40.00'));

        $export = $this->actingAs($financeUser)
            ->get(route('admin.finance.reports.export', [
                'from' => today()->toDateString(),
                'to' => today()->toDateString(),
            ]));
        $export->assertOk();
        $this->assertStringContainsString('200.00', $export->streamedContent());
    }

    public function test_cash_closing_is_agent_scoped_immutable_and_blocks_later_cash_payments(): void
    {
        $cashier = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $registrar = User::factory()->create([
            'role' => 'registrar',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);
        $fixtures = $this->createAcademicFixtures();
        $paidAt = today()->setTime(10, 0);

        $cashCollectedFee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Encaissement espèces',
            'fee_type' => 'registration',
            'amount' => 120,
            'due_date' => today(),
        ]);
        Payment::create([
            'student_fee_id' => $cashCollectedFee->id,
            'reference_number' => 'CLOSING-CASH-120',
            'amount' => 120,
            'payment_method' => 'cash',
            'paid_at' => $paidAt,
            'recorded_by' => $cashier->id,
            'status' => 'confirmed',
        ]);

        $cashRefundFee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Remboursement espèces',
            'fee_type' => 'tuition',
            'amount' => 30,
            'due_date' => today(),
        ]);
        Payment::create([
            'student_fee_id' => $cashRefundFee->id,
            'reference_number' => 'CLOSING-CASH-30',
            'amount' => 30,
            'payment_method' => 'cash',
            'paid_at' => $paidAt,
            'recorded_by' => $cashier->id,
            'status' => 'refunded',
            'refunded_at' => $paidAt,
            'refunded_by' => $cashier->id,
            'refund_reason' => 'Test de clôture',
            'refund_reference' => 'REF-CLOSING-30',
        ]);

        $bankFee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Virement exclu de la caisse',
            'fee_type' => 'other',
            'amount' => 70,
            'due_date' => today(),
        ]);
        Payment::create([
            'student_fee_id' => $bankFee->id,
            'reference_number' => 'CLOSING-BANK-70',
            'amount' => 70,
            'payment_method' => 'bank_transfer',
            'paid_at' => $paidAt,
            'recorded_by' => $cashier->id,
            'status' => 'confirmed',
        ]);

        $this->actingAs($registrar)
            ->get(route('admin.finance.cash-closings'))
            ->assertForbidden();

        $this->actingAs($cashier)
            ->get(route('admin.finance.cash-closings', ['business_date' => today()->toDateString()]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('expected.cash_collected', '150.00')
                ->where('expected.cash_refunded', '30.00')
                ->where('expected.expected_cash', '120.00')
                ->where('expected.payment_count', 2)
                ->where('expected.refund_count', 1));

        $this->actingAs($cashier)
            ->post(route('admin.finance.cash-closings.store'), [
                'business_date' => today()->toDateString(),
                'counted_cash' => '110.00',
                'notes' => 'Écart constaté au comptage.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $closing = FinanceCashClosing::query()->firstOrFail();
        $this->assertSame('120.00', (string) $closing->expected_cash);
        $this->assertSame('-10.00', (string) $closing->variance);
        $this->assertSame($cashier->id, $closing->cashier_id);

        $this->actingAs($cashier)
            ->post(route('admin.finance.cash-closings.store'), [
                'business_date' => today()->toDateString(),
                'counted_cash' => '120.00',
            ])
            ->assertSessionHasErrors('business_date');

        $laterFee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Paiement après clôture',
            'fee_type' => 'other',
            'amount' => 200,
            'due_date' => today(),
        ]);
        $this->actingAs($cashier)
            ->post(route('admin.finance.payments.store', $laterFee), [
                'amount' => '20.00',
                'payment_method' => 'cash',
                'idempotency_key' => $this->idempotencyKey(),
            ])
            ->assertSessionHasErrors('payment_method');
    }

    public function test_finance_users_can_track_manual_follow_ups_for_overdue_balances(): void
    {
        $financeUser = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $registrar = User::factory()->create([
            'role' => 'registrar',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);
        $fixtures = $this->createAcademicFixtures();
        $fee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Échéance en retard',
            'fee_type' => 'tuition',
            'amount' => 1000,
            'due_date' => today()->subDay(),
        ]);
        Payment::create([
            'student_fee_id' => $fee->id,
            'reference_number' => 'FOLLOW-UP-PARTIAL',
            'amount' => 250,
            'payment_method' => 'cash',
            'paid_at' => now(),
            'recorded_by' => $financeUser->id,
            'status' => 'confirmed',
        ]);

        $this->actingAs($financeUser)
            ->get(route('admin.finance.follow-ups'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Finance/FollowUps')
                ->where('overdueFees.data.0.id', $fee->id)
                ->where('overdueFees.data.0.overdue_days', 1)
                ->where('overdueFees.data.0.balance', '750.00'));

        $this->actingAs($financeUser)
            ->post(route('admin.finance.follow-ups.store', $fee), [
                'channel' => 'phone',
                'outcome' => 'promised_payment',
                'notes' => 'Paiement prévu en fin de semaine.',
                'next_follow_up_at' => today()->addDays(3)->toDateString(),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('finance_follow_ups', [
            'student_fee_id' => $fee->id,
            'recorded_by' => $financeUser->id,
            'channel' => 'phone',
            'outcome' => 'promised_payment',
        ]);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'finance.follow_up_recorded',
            'auditable_type' => FinanceFollowUp::class,
        ]);

        $this->actingAs($registrar)
            ->post(route('admin.finance.follow-ups.store', $fee), [
                'channel' => 'phone',
                'outcome' => 'no_answer',
            ])
            ->assertForbidden();
        $this->assertSame(1, FinanceFollowUp::query()->count());
    }

    public function test_automatic_follow_up_emails_are_sent_once_on_business_day_milestones(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 09:00:00'));
        Mail::fake();
        config([
            'finance.overdue_reminders.enabled' => true,
            'mail.default' => 'array',
        ]);
        $fixtures = $this->createAcademicFixtures();

        foreach ([
            ['title' => 'Relance J+1', 'due_date' => '2026-12-03'],
            ['title' => 'Relance J+7', 'due_date' => '2026-11-25'],
            ['title' => 'Relance J+14', 'due_date' => '2026-11-16'],
        ] as $feeData) {
            StudentFee::create([
                'enrollment_id' => $fixtures['enrollment']->id,
                'title' => $feeData['title'],
                'fee_type' => 'tuition',
                'amount' => 1000,
                'due_date' => $feeData['due_date'],
            ]);
        }

        $financeRecorder = User::factory()->create(['role' => 'finance']);
        $paidFee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Échéance déjà réglée',
            'fee_type' => 'tuition',
            'amount' => 1000,
            'due_date' => '2026-12-03',
        ]);
        Payment::create([
            'student_fee_id' => $paidFee->id,
            'reference_number' => 'REMINDER-ALREADY-PAID',
            'amount' => 1000,
            'payment_method' => 'cash',
            'paid_at' => now(),
            'recorded_by' => $financeRecorder->id,
            'status' => 'confirmed',
        ]);
        $cancelledStudentUser = User::factory()->create(['role' => 'student']);
        $cancelledStudent = Student::create([
            'user_id' => $cancelledStudentUser->id,
            'department_id' => $fixtures['department']->id,
            'registration_number' => 'REG-FIN-CANCELLED',
            'first_name' => 'Mamadou',
            'last_name' => 'Diallo',
            'email' => $cancelledStudentUser->email,
            'gender' => 'M',
            'birth_date' => '2005-01-01',
            'status' => 'active',
        ]);
        $cancelledEnrollment = Enrollment::create([
            'student_id' => $cancelledStudent->id,
            'faculty_id' => $fixtures['faculty']->id,
            'program_id' => $fixtures['program']->id,
            'academic_year_id' => $fixtures['year']->id,
            'level' => 'L1',
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => 'Test relance désactivée',
        ]);
        StudentFee::create([
            'enrollment_id' => $cancelledEnrollment->id,
            'title' => 'Échéance inscription annulée',
            'fee_type' => 'tuition',
            'amount' => 1000,
            'due_date' => '2026-12-03',
        ]);

        $this->artisan('finance:send-overdue-reminders')->assertSuccessful();
        $this->artisan('finance:send-overdue-reminders')->assertSuccessful();

        $this->assertDatabaseCount('finance_follow_up_deliveries', 3);
        $this->assertDatabaseHas('finance_follow_up_deliveries', [
            'reminder_number' => 1,
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('finance_follow_up_deliveries', [
            'reminder_number' => 2,
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('finance_follow_up_deliveries', [
            'reminder_number' => 3,
            'status' => 'sent',
        ]);
        Mail::assertSentTimes(FinanceOverdueFeeReminder::class, 3);
        $sentReminder = Mail::sent(FinanceOverdueFeeReminder::class)->first();
        $this->assertNotNull($sentReminder);
        $this->assertTrue($sentReminder->hasTo($fixtures['studentUser']->email));
        $this->assertStringContainsString('Bonjour Madame Aminata', $sentReminder->render());
        $this->assertStringContainsString('1000.00', $sentReminder->render());
    }

    public function test_dispute_pauses_automatic_reminders_until_finance_resumes_them(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 09:00:00'));
        Mail::fake();
        config([
            'finance.overdue_reminders.enabled' => true,
            'mail.default' => 'array',
        ]);
        $financeUser = User::factory()->create([
            'role' => 'finance',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $registrar = User::factory()->create([
            'role' => 'registrar',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);
        $fixtures = $this->createAcademicFixtures();
        $fee = StudentFee::create([
            'enrollment_id' => $fixtures['enrollment']->id,
            'title' => 'Échéance contestée',
            'fee_type' => 'tuition',
            'amount' => 1000,
            'due_date' => '2026-12-03',
        ]);

        $this->actingAs($financeUser)
            ->post(route('admin.finance.follow-ups.store', $fee), [
                'channel' => 'email',
                'outcome' => 'dispute',
            ])
            ->assertRedirect();
        $this->assertNotNull($fee->fresh()->follow_ups_paused_at);

        $this->artisan('finance:send-overdue-reminders')->assertSuccessful();
        Mail::assertNothingSent();

        $this->actingAs($registrar)
            ->post(route('admin.finance.follow-ups.resume', $fee))
            ->assertForbidden();
        $this->assertNotNull($fee->fresh()->follow_ups_paused_at);

        $this->actingAs($financeUser)
            ->post(route('admin.finance.follow-ups.resume', $fee))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNull($fee->fresh()->follow_ups_paused_at);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'finance.follow_up_resumed',
            'auditable_type' => StudentFee::class,
            'auditable_id' => $fee->id,
        ]);

        $this->artisan('finance:send-overdue-reminders')->assertSuccessful();
        Mail::assertSent(FinanceOverdueFeeReminder::class, 1);
        $this->assertDatabaseHas('finance_follow_up_deliveries', [
            'student_fee_id' => $fee->id,
            'reminder_number' => 1,
            'status' => 'sent',
        ]);
    }

    public function test_finance_reminders_refuse_the_log_mailer_to_protect_student_financial_data(): void
    {
        Mail::fake();
        config([
            'finance.overdue_reminders.enabled' => true,
            'mail.default' => 'log',
        ]);

        $this->artisan('finance:send-overdue-reminders')->assertFailed();

        Mail::assertNothingSent();
        $this->assertDatabaseCount('finance_follow_up_deliveries', 0);
    }
}
