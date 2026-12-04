<?php

// Rôle du fichier : EnrollmentIntegrityTest.php — configuration ou comportement maintenu.
// Suppose l’existence des factories User, Student, Faculty et AcademicYear.

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Student;
use App\Models\StudentStatusEvent;
use App\Models\User;
use App\Services\RegistrationNumberGenerator;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EnrollmentIntegrityTest extends TestCase
{
    use RefreshDatabase;

    // Fournit le traitement interne utilisé par ce scénario.
    private function enrollmentRow(): array
    {
        $campus = Campus::create([
            'code' => 'CAMP-ENR',
            'name' => 'Campus intégrité',
        ]);
        $faculty = Faculty::create([
            'campus_id' => $campus->id,
            'code' => 'F-ENR',
            'name' => 'Faculté intégrité',
        ]);
        $department = Department::create([
            'faculty_id' => $faculty->id,
            'code' => 'ENR',
            'name' => 'Département intégrité',
        ]);
        $academicYear = AcademicYear::create([
            'name' => '2026-2027',
            'code' => 'AY-ENR',
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_current' => true,
        ]);
        $user = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $student = Student::create([
            'user_id' => $user->id,
            'department_id' => $department->id,
            'registration_number' => 'ENR-'.uniqid(),
            'first_name' => 'Awa',
            'last_name' => 'Diallo',
            'email' => $user->email,
            'gender' => 'F',
            'birth_date' => '2004-01-15',
            'status' => 'active',
        ]);

        return [
            'student_id' => $student->id,
            'faculty_id' => $faculty->id,
            'academic_year_id' => $academicYear->id,
            'level' => 'L1',
            'status' => 'active',
        ];
    }

    // Vérifie que registration number uses identity birth year and department format.
    public function test_registration_number_uses_identity_birth_year_and_department_format(): void
    {
        $g = app(RegistrationNumberGenerator::class);
        $campus = Campus::create(['code' => 'CAMP-MAT', 'name' => 'Campus matricule']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'F-MAT', 'name' => 'Faculté matricule']);
        $department = Department::create([
            'faculty_id' => $faculty->id,
            'code' => 'INF',
            'name' => 'Informatique',
        ]);

        $this->assertSame(
            'MFD010426INFO',
            $g->generate(
                'Mariam Fatou',
                'Diallo',
                '2004-01-15',
                $department,
                Carbon::parse('2026-09-01'),
            ),
        );
    }

    // Vérifie que registration number adds a safe suffix for a duplicate identity.
    public function test_registration_number_adds_a_safe_suffix_for_a_duplicate_identity(): void
    {
        $g = app(RegistrationNumberGenerator::class);
        $campus = Campus::create(['code' => 'CAMP-MAT-DUP', 'name' => 'Campus matricule doublon']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'F-MAT-DUP', 'name' => 'Faculté matricule doublon']);
        $department = Department::create([
            'faculty_id' => $faculty->id,
            'code' => 'INF',
            'name' => 'Informatique',
        ]);
        $base = 'MFD010426INFO';
        $user = User::factory()->create(['role' => 'student', 'is_active' => true]);
        Student::create([
            'user_id' => $user->id,
            'department_id' => $department->id,
            'registration_number' => $base,
            'first_name' => 'Mariam',
            'last_name' => 'Diallo',
            'email' => $user->email,
            'gender' => 'F',
            'birth_date' => '2004-01-15',
            'status' => 'active',
        ]);

        $this->assertSame(
            $base.'-01',
            $g->generate(
                'Mariam Fatou',
                'Diallo',
                '2004-01-15',
                $department,
                Carbon::parse('2026-09-01'),
            ),
        );
    }

    // Vérifie que database rejects a second enrollment in the same year.
    public function test_database_rejects_a_second_enrollment_in_the_same_year(): void
    {
        $row = $this->enrollmentRow();
        Enrollment::create($row);

        $this->expectException(QueryException::class);
        // Insertion directe : simule une course qui aurait passé les contrôles applicatifs.
        DB::table('enrollments')->insert($row + ['created_at' => now(), 'updated_at' => now()]);
    }

    // Vérifie que database prevents deleting a user with a student record.
    public function test_database_prevents_deleting_a_user_with_a_student_record(): void
    {
        $row = $this->enrollmentRow();
        $userId = Student::query()->whereKey($row['student_id'])->value('user_id');

        $this->expectException(QueryException::class);
        DB::table('users')->where('id', $userId)->delete();
    }

    // Vérifie que cancelled status is accepted.
    public function test_cancelled_status_is_accepted(): void
    {
        $enrollment = Enrollment::create(['status' => 'cancelled'] + $this->enrollmentRow());

        $this->assertSame('cancelled', $enrollment->fresh()->status);
    }

    // Vérifie que status events cannot be modified in database.
    public function test_status_events_cannot_be_modified_in_database(): void
    {
        $row = $this->enrollmentRow();
        $event = StudentStatusEvent::create([
            'student_id' => $row['student_id'],
            'event_type' => 'status_change',
            'from_value' => 'active',
            'to_value' => 'suspended',
            'reason' => 'Test',
            'effective_at' => now(),
            'actor_id' => User::factory()->create()->id,
        ]);

        $this->expectException(QueryException::class);
        DB::table('student_status_events')->where('id', $event->id)->update(['reason' => 'Modifié']);
    }
}
