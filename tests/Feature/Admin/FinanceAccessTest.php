<?php

// Rôle du fichier : FinanceAccessTest.php — configuration ou comportement maintenu.

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Department;
use App\Models\DepartmentFeeSchedule;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Payment;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// FinanceAccessTest encapsule les responsabilités propres à ce composant.
class FinanceAccessTest extends TestCase
{
    use RefreshDatabase;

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

    // Vérifie que registrar can record payments generate numbered receipt and activate enrollment.
    public function test_registrar_can_record_payments_generate_numbered_receipt_and_activate_enrollment(): void
    {
        $registrar = User::factory()->create([
            'role' => 'registrar',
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
                ->where('summary.overdue_count', 1)
                ->where('summary.total_balance', 250));

        $export = $this->actingAs($registrar)
            ->get(route('admin.finance.export', ['fee_type' => 'tuition']));

        $export->assertOk();
        $csv = $export->streamedContent();
        $this->assertStringContainsString('REG-FIN-001', $csv);
        $this->assertStringContainsString('Tranche 1', $csv);
        $this->assertStringNotContainsString('Frais d’inscription', $csv);
        $this->assertDatabaseHas('audit_events', ['action' => 'finance.csv_exported']);
    }

    // Vérifie que registrar can apply manual adjustments only with full enrollment settlement.
    public function test_registrar_can_apply_manual_adjustments_only_with_full_enrollment_settlement(): void
    {
        $registrar = User::factory()->create([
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
                'apply_schedule_discount' => true,
                'manual_discounts' => $manualAdjustments,
            ])
            ->assertSessionHasErrors('manual_discounts');

        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
                'payment_method' => 'cash',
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

    // Vérifie que registrar can cancel and refund payments without deleting history.
    public function test_registrar_can_cancel_and_refund_payments_without_deleting_history(): void
    {
        $registrar = User::factory()->create([
            'role' => 'registrar',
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
        ])->assertRedirect();

        $firstPayment = Payment::query()->latest('id')->firstOrFail();
        $this->assertSame('active', $fixtures['enrollment']->fresh()->status);

        $this->actingAs($registrar)->post(route('admin.finance.payments.cancel', $firstPayment), [
            'reason' => 'Erreur de caisse sur le dossier',
        ])->assertRedirect();

        $this->assertSame('cancelled', $firstPayment->fresh()->status);
        $this->assertSame($registrar->id, $firstPayment->fresh()->cancelled_by);
        $this->assertSame('pending', $fixtures['enrollment']->fresh()->status);

        // Cannot cancel twice
        $this->actingAs($registrar)->post(route('admin.finance.payments.cancel', $firstPayment), [
            'reason' => 'Deuxième tentative',
        ])->assertSessionHasErrors('reason');

        // Re-record and refund
        $this->actingAs($registrar)->post(route('admin.finance.payments.store', $regFee), [
            'amount' => '100',
            'payment_method' => 'bank_transfer',
        ])->assertRedirect();

        $secondPayment = Payment::query()->latest('id')->firstOrFail();
        $this->actingAs($registrar)->post(route('admin.finance.payments.refund', $secondPayment), [
            'reason' => 'Désistement étudiant validé',
            'refund_reference' => 'VIR-REF-2026',
        ])->assertRedirect();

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
                ->where('canManagePayments', true)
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

    // Vérifie que registrar can pay full enrollment balance with configured schedule discount.
    public function test_registrar_can_pay_full_enrollment_balance_with_configured_schedule_discount(): void
    {
        $registrar = User::factory()->create([
            'role' => 'registrar',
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
                'apply_schedule_discount' => true,
            ])
            ->assertSessionHasErrors('apply_schedule_discount');

        $this->actingAs($registrar)
            ->post(route('admin.finance.enrollments.pay-full', $fixtures['enrollment']), [
                'payment_method' => 'cash',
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
                'apply_schedule_discount' => false,
            ])
            ->assertRedirect();

        $this->assertSame(0.0, (float) StudentFee::query()->sum('discount_amount'));
        $this->assertSame(900.0, (float) Payment::query()->sum('amount'));
    }

    // Vérifie que registrar can pay full balance without applying schedule discount.
    public function test_registrar_can_pay_full_balance_without_applying_schedule_discount(): void
    {
        $registrar = User::factory()->create([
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
                'apply_schedule_discount' => false,
            ])
            ->assertSessionHasErrors('payment_method');
    }
}
