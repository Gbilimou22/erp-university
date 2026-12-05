<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Department;
use App\Models\DepartmentFeeSchedule;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use App\Notifications\WorkflowNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{User, Student, Enrollment, Program, AcademicYear, AcademicYear} */
    // Fournit le traitement interne utilisé par ce scénario.
    private function context(): array
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $campus = Campus::create(['code' => 'CAMP-LIFE', 'name' => 'Campus parcours']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'F-LIFE', 'name' => 'Faculté parcours']);
        $department = Department::create(['faculty_id' => $faculty->id, 'code' => 'D-LIFE', 'name' => 'Département parcours']);
        $program = Program::create(['department_id' => $department->id, 'code' => 'LIC-LIFE', 'name' => 'Licence parcours', 'degree_level' => 'LICENCE', 'duration_years' => 3]);
        $oldYear = AcademicYear::create(['name' => '2026-2027', 'code' => 'AY-LIFE-1', 'start_date' => '2026-09-01', 'end_date' => '2027-07-31', 'is_current' => true]);
        $newYear = AcademicYear::create(['name' => '2027-2028', 'code' => 'AY-LIFE-2', 'start_date' => '2027-09-01', 'end_date' => '2028-07-31', 'is_current' => false]);
        DepartmentFeeSchedule::create(['department_id' => $department->id, 'academic_year_id' => $newYear->id, 'registration_amount' => 100, 'registration_due_date' => '2027-09-10', 'tuition_installment_1_amount' => 300, 'tuition_installment_1_due_date' => '2027-10-10', 'tuition_installment_2_amount' => 300, 'tuition_installment_2_due_date' => '2028-01-10', 'tuition_installment_3_amount' => 300, 'tuition_installment_3_due_date' => '2028-04-10']);
        $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
        $student = Student::create(['user_id' => $studentUser->id, 'department_id' => $department->id, 'registration_number' => 'LIFE-001', 'first_name' => 'Mariam', 'last_name' => 'Diallo', 'email' => $studentUser->email, 'gender' => 'F', 'birth_date' => '2004-01-01', 'status' => 'active']);
        $enrollment = Enrollment::create(['student_id' => $student->id, 'faculty_id' => $faculty->id, 'program_id' => $program->id, 'academic_year_id' => $oldYear->id, 'level' => 'L1', 'status' => 'active', 'administrative_status' => 'active', 'pedagogical_status' => 'active']);

        return [$admin, $student, $enrollment, $program, $oldYear, $newYear];
    }

    // Vérifie que registrar can reenroll student and generate all fees.
    public function test_registrar_can_reenroll_student_and_generate_all_fees(): void
    {
        Notification::fake();
        [$admin, $student, , $program, , $newYear] = $this->context();
        $registrar = User::factory()->create(['role' => 'registrar', 'is_active' => true, 'must_change_password' => false]);
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs($registrar)->post(route('admin.students.re-enroll', $student), [
            'academic_year_id' => $newYear->id,
            'program_id' => $program->id,
            'level' => 'L2',
            'reason' => 'Passage en deuxième année.',
        ])->assertSessionHasNoErrors();

        $newEnrollment = Enrollment::query()->where('student_id', $student->id)->where('academic_year_id', $newYear->id)->firstOrFail();
        $this->assertSame('pending', $newEnrollment->status);
        $this->assertSame(4, $newEnrollment->fees()->count());
        $this->assertDatabaseHas('student_status_events', ['student_id' => $student->id, 'enrollment_id' => $newEnrollment->id, 'event_type' => 're_enrollment']);
        Notification::assertSentTo(
            $student->user,
            WorkflowNotification::class,
            fn (WorkflowNotification $notification) => $notification->toArray($student->user)['kind'] === 'student.re_enrolled',
        );
    }

    // Vérifie que abandon cancels current enrollment and preserves event.
    public function test_abandon_cancels_current_enrollment_and_preserves_event(): void
    {
        [$admin, $student, $enrollment] = $this->context();

        $this->actingAs($admin)->post(route('admin.students.change-status', $student), [
            'enrollment_id' => $enrollment->id,
            'status' => 'abandoned',
            'reason' => 'Demande écrite de l’étudiante.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', ['id' => $student->id, 'status' => 'abandoned']);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'status' => 'cancelled', 'cancellation_reason' => 'Demande écrite de l’étudiante.']);
        $this->assertDatabaseHas('student_status_events', ['student_id' => $student->id, 'enrollment_id' => $enrollment->id, 'event_type' => 'status_change', 'to_value' => 'abandoned']);
        $this->assertFalse((bool) $student->user()->value('is_active'));
    }

    // Vérifie que admin can change program and view the event in history.
    public function test_admin_can_change_program_and_view_the_event_in_history(): void
    {
        [$admin, $student, $enrollment] = $this->context();
        $faculty = Faculty::query()->firstOrFail();
        $targetDepartment = Department::create(['faculty_id' => $faculty->id, 'code' => 'D-TARGET', 'name' => 'Département cible']);
        $targetProgram = Program::create(['department_id' => $targetDepartment->id, 'code' => 'LIC-TARGET', 'name' => 'Licence cible', 'degree_level' => 'LICENCE', 'duration_years' => 3]);

        $this->actingAs($admin)->post(route('admin.students.change-program', $student), [
            'enrollment_id' => $enrollment->id,
            'program_id' => $targetProgram->id,
            'reason' => 'Transfert approuvé par la scolarité.',
            'is_transfer' => true,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'program_id' => $targetProgram->id]);
        $this->assertDatabaseHas('students', ['id' => $student->id, 'department_id' => $targetDepartment->id]);
        $this->assertDatabaseHas('student_status_events', ['student_id' => $student->id, 'enrollment_id' => $enrollment->id, 'event_type' => 'transfer', 'to_value' => 'LIC-TARGET']);
    }

    // Vérifie que student file exposes lifecycle actions data.
    public function test_student_file_exposes_lifecycle_actions_data(): void
    {
        [$admin, $student] = $this->context();

        $this->actingAs($admin)->get(route('admin.students.show', $student))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Students/Show')
                ->has('student.enrollments.0.id')
                ->has('academicYears')
                ->has('programs')
                ->has('groups'));
    }
}
