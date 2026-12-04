<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    // Vérifie que admin dashboard uses real academic counts and labeled student trend.
    public function test_admin_dashboard_uses_real_academic_counts_and_labeled_student_trend(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        User::factory()->create(['role' => 'teacher', 'is_active' => true]);

        $campus = Campus::create(['code' => 'CAMP-01', 'name' => 'Campus principal']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'FST', 'name' => 'Sciences']);
        $department = Department::create(['faculty_id' => $faculty->id, 'code' => 'INFO', 'name' => 'Informatique']);
        $program = Program::create([
            'department_id' => $department->id,
            'code' => 'LIC-INFO',
            'name' => 'Licence Informatique',
            'degree_level' => 'LICENCE',
            'duration_years' => 3,
        ]);
        $academicYear = AcademicYear::create([
            'name' => '2026-2027',
            'code' => 'AY-2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_current' => true,
        ]);
        $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'department_id' => $department->id,
            'registration_number' => 'UNIV-2026-000001',
            'first_name' => 'Aminata',
            'last_name' => 'Diallo',
            'email' => 'aminata@example.test',
            'gender' => 'F',
            'birth_date' => '2005-04-10',
            'status' => 'active',
        ]);
        Enrollment::create([
            'student_id' => $student->id,
            'faculty_id' => $faculty->id,
            'program_id' => $program->id,
            'academic_year_id' => $academicYear->id,
            'level' => 'L1',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('stats.total_students', 1)
                ->where('stats.active_students', 1)
                ->where('stats.total_teachers', 1)
                ->where('stats.total_programs', 1)
                ->where('stats.total_enrollments', 1)
                ->where('stats.total_faculties', 1)
                ->where('stats.total_departments', 1)
                ->where('enrollmentsByFaculty.0.name', 'Sciences')
                ->where('enrollmentsByFaculty.0.count', 1)
                ->has('monthlyNewStudents', 6)
                ->where('monthlyNewStudents.5.count', 1)
                ->where('recentStudents.0.registration_number', 'UNIV-2026-000001')
                ->has('today'));
    }
}
