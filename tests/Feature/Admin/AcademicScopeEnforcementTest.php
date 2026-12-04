<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\ClassGroup;
use App\Models\CourseUnit;
use App\Models\Curriculum;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Grade;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectTeacherAssignment;
use App\Models\User;
use App\Models\UserScopeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AcademicScopeEnforcementTest extends TestCase
{
    use RefreshDatabase;

    // Fournit le traitement interne utilisé par ce scénario.
    private function userWithPermissions(string $roleName, array $permissionNames): User
    {
        $role = Role::create(['name' => $roleName, 'label' => $roleName]);

        foreach ($permissionNames as $permissionName) {
            $permission = Permission::firstOrCreate(['name' => $permissionName], ['label' => $permissionName]);
            $role->permissions()->attach($permission);
        }

        $user = User::factory()->create([
            'role' => $roleName,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $user->roles()->attach($role);

        return $user;
    }

    // Fournit le traitement interne utilisé par ce scénario.
    private function department(Faculty $faculty, string $code): Department
    {
        return Department::create([
            'faculty_id' => $faculty->id,
            'code' => $code,
            'name' => 'Département '.$code,
        ]);
    }

    // Crée un programme académique associé à sa structure minimale.
    private function program(Department $department, string $code): Program
    {
        return Program::create([
            'department_id' => $department->id,
            'code' => $code,
            'name' => 'Licence '.$code,
            'degree_level' => 'LICENCE',
            'duration_years' => 3,
        ]);
    }

    // Fournit le traitement interne utilisé par ce scénario.
    private function group(Program $program, AcademicYear $year, string $code): ClassGroup
    {
        return ClassGroup::create([
            'program_id' => $program->id,
            'academic_year_id' => $year->id,
            'level_code' => 'L1',
            'code' => $code,
            'name' => 'Groupe '.$code,
            'level' => 1,
            'capacity' => 30,
        ]);
    }

    // Fournit le traitement interne utilisé par ce scénario.
    private function year(): AcademicYear
    {
        return AcademicYear::create([
            'name' => '2026-2027',
            'code' => 'AY-2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_current' => true,
        ]);
    }

    // Fournit le traitement interne utilisé par ce scénario.
    private function studentInDepartment(Department $department, Faculty $faculty, Program $program, AcademicYear $year, string $suffix): Student
    {
        $user = User::factory()->create(['role' => 'student']);
        $student = Student::create([
            'user_id' => $user->id,
            'department_id' => $department->id,
            'registration_number' => 'REG-'.$suffix,
            'first_name' => 'Awa',
            'last_name' => $suffix,
            'email' => $user->email,
            'gender' => 'F',
            'birth_date' => '2000-01-01',
            'status' => 'active',
        ]);
        Enrollment::create([
            'student_id' => $student->id,
            'faculty_id' => $faculty->id,
            'program_id' => $program->id,
            'academic_year_id' => $year->id,
            'level' => 'L1',
            'status' => 'active',
        ]);

        return $student;
    }

    // Vérifie que department head sees only assigned department and faculty head sees its faculty.
    public function test_department_head_sees_only_assigned_department_and_faculty_head_sees_its_faculty(): void
    {
        $campus = Campus::create(['code' => 'CAMP-01', 'name' => 'Campus principal']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'FAC-01', 'name' => 'Faculté 1']);
        $otherCampus = Campus::create(['code' => 'CAMP-02', 'name' => 'Campus secondaire']);
        $otherFaculty = Faculty::create(['campus_id' => $otherCampus->id, 'code' => 'FAC-02', 'name' => 'Faculté 2']);
        $departmentA = $this->department($faculty, 'DEP-A');
        $departmentB = $this->department($faculty, 'DEP-B');
        $departmentC = $this->department($otherFaculty, 'DEP-C');
        $year = $this->year();
        $groupA = $this->group($this->program($departmentA, 'PROG-A'), $year, 'GROUP-A');
        $groupB = $this->group($this->program($departmentB, 'PROG-B'), $year, 'GROUP-B');
        $groupC = $this->group($this->program($departmentC, 'PROG-C'), $year, 'GROUP-C');

        $departmentHead = $this->userWithPermissions('department_head', ['academic.manage']);
        UserScopeAssignment::create([
            'user_id' => $departmentHead->id,
            'scope_type' => 'department',
            'scope_id' => $departmentA->id,
        ]);

        $this->actingAs($departmentHead)
            ->get(route('admin.academic-groups.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AcademicGroups/Index')
                ->has('groups.data', 1)
                ->where('groups.data.0.id', $groupA->id)
                ->has('programs', 1));

        $this->get(route('admin.dashboard'))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('stats.total_programs', 1)
            ->where('stats.total_departments', 1));

        $this->get(route('admin.academic-groups.show', $groupC))->assertNotFound();

        $facultyHead = $this->userWithPermissions('faculty_head', ['academic.manage']);
        UserScopeAssignment::create([
            'user_id' => $facultyHead->id,
            'scope_type' => 'faculty',
            'scope_id' => $faculty->id,
        ]);

        $this->actingAs($facultyHead)
            ->get(route('admin.academic-groups.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AcademicGroups/Index')
                ->has('groups.data', 2)
                ->where('groups.total', 2));
        $this->get(route('admin.dashboard'))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('stats.total_programs', 2)
            ->where('stats.total_departments', 2));
    }

    // Vérifie que scoped head without assignments fails closed.
    public function test_scoped_head_without_assignments_fails_closed(): void
    {
        $campus = Campus::create(['code' => 'CAMP-01', 'name' => 'Campus principal']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'FAC-01', 'name' => 'Faculté 1']);
        $department = $this->department($faculty, 'DEP-A');
        $year = $this->year();
        $program = $this->program($department, 'PROG-A');

        $head = $this->userWithPermissions('department_head', ['academic.manage']);

        $this->actingAs($head)
            ->get(route('admin.academic-groups.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AcademicGroups/Index')
                ->has('groups.data', 0)
                ->where('groups.total', 0)
                ->has('programs', 0));

        $this->post(route('admin.academic-groups.store'), [
            'program_id' => $program->id,
            'academic_year_id' => $year->id,
            'level_code' => 'L1',
            'code' => 'GROUP-A',
            'name' => 'Groupe A',
            'capacity' => 30,
        ])->assertNotFound();

        $this->assertDatabaseCount('classes', 0);
    }

    // Vérifie que student list is scoped for heads and global for registrar.
    public function test_student_list_is_scoped_for_heads_and_global_for_registrar(): void
    {
        $campusA = Campus::create(['code' => 'CAMP-01', 'name' => 'Campus principal']);
        $facultyA = Faculty::create(['campus_id' => $campusA->id, 'code' => 'FAC-01', 'name' => 'Faculté 1']);
        $departmentA = $this->department($facultyA, 'DEP-A');
        $campusB = Campus::create(['code' => 'CAMP-02', 'name' => 'Campus secondaire']);
        $facultyB = Faculty::create(['campus_id' => $campusB->id, 'code' => 'FAC-02', 'name' => 'Faculté 2']);
        $departmentB = $this->department($facultyB, 'DEP-B');
        $year = $this->year();
        $studentA = $this->studentInDepartment($departmentA, $facultyA, $this->program($departmentA, 'PROG-A'), $year, 'A');
        $studentB = $this->studentInDepartment($departmentB, $facultyB, $this->program($departmentB, 'PROG-B'), $year, 'B');
        $head = $this->userWithPermissions('department_head', ['students.view']);
        UserScopeAssignment::create([
            'user_id' => $head->id,
            'scope_type' => 'department',
            'scope_id' => $departmentA->id,
        ]);

        $this->actingAs($head)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Students/Index')
                ->has('students.data', 1)
                ->where('students.data.0.registration_number', $studentA->registration_number));
        $this->get(route('admin.students.show', $studentB))->assertForbidden();

        $registrar = $this->userWithPermissions('registrar', ['students.view']);
        $this->actingAs($registrar)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Students/Index')
                ->has('students.data', 2));
    }

    // Vérifie que head cannot move a student into an unassigned department.
    public function test_head_cannot_move_a_student_into_an_unassigned_department(): void
    {
        $campusA = Campus::create(['code' => 'CAMP-01', 'name' => 'Campus principal']);
        $facultyA = Faculty::create(['campus_id' => $campusA->id, 'code' => 'FAC-01', 'name' => 'Faculté 1']);
        $departmentA = $this->department($facultyA, 'DEP-A');
        $campusB = Campus::create(['code' => 'CAMP-02', 'name' => 'Campus secondaire']);
        $facultyB = Faculty::create(['campus_id' => $campusB->id, 'code' => 'FAC-02', 'name' => 'Faculté 2']);
        $departmentB = $this->department($facultyB, 'DEP-B');
        $programA = $this->program($departmentA, 'PROG-A');
        $programB = $this->program($departmentB, 'PROG-B');
        $year = $this->year();
        $student = $this->studentInDepartment($departmentA, $facultyA, $programA, $year, 'A');
        $enrollment = Enrollment::query()->where('student_id', $student->id)->firstOrFail();
        $head = $this->userWithPermissions('department_head', ['students.view', 'students.manage']);
        UserScopeAssignment::create([
            'user_id' => $head->id,
            'scope_type' => 'department',
            'scope_id' => $departmentA->id,
        ]);

        $this->actingAs($head)->put(route('admin.students.update', $student), [
            'first_name' => 'Awa',
            'last_name' => 'A',
            'email' => $student->email,
            'birth_date' => '2000-01-01',
            'gender' => 'F',
            'department_id' => $departmentB->id,
            'program_id' => $programB->id,
            'academic_year_id' => $year->id,
            'level' => 'L1',
        ])->assertNotFound();

        $this->post(route('admin.students.change-program', $student), [
            'enrollment_id' => $enrollment->id,
            'program_id' => $programB->id,
            'reason' => 'Changement demandé',
        ])->assertNotFound();

        $this->assertDatabaseHas('students', ['id' => $student->id, 'department_id' => $departmentA->id]);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'program_id' => $programA->id]);
    }

    // Vérifie que department head sees only scoped curricula subjects and teachers.
    public function test_department_head_sees_only_scoped_curricula_subjects_and_teachers(): void
    {
        $campus = Campus::create(['code' => 'CAMP-01', 'name' => 'Campus principal']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'FAC-01', 'name' => 'Faculté 1']);
        $departmentA = $this->department($faculty, 'DEP-A');
        $departmentB = $this->department($faculty, 'DEP-B');
        $programA = $this->program($departmentA, 'PROG-A');
        $programB = $this->program($departmentB, 'PROG-B');
        $year = $this->year();
        $curriculumA = Curriculum::create(['program_id' => $programA->id, 'academic_year_id' => $year->id, 'name' => 'Maquette A', 'version' => 1]);
        Curriculum::create(['program_id' => $programB->id, 'academic_year_id' => $year->id, 'name' => 'Maquette B', 'version' => 1]);
        $unit = CourseUnit::create(['faculty_id' => $faculty->id, 'code' => 'UNIT-A', 'name' => 'UE commune', 'credits' => 3]);
        $subjectA = Subject::create(['course_unit_id' => $unit->id, 'department_id' => $departmentA->id, 'code' => 'SUB-A', 'name' => 'Matière A', 'coefficient' => 1]);
        Subject::create(['course_unit_id' => $unit->id, 'department_id' => $departmentB->id, 'code' => 'SUB-B', 'name' => 'Matière B', 'coefficient' => 1]);
        $teacherA = User::factory()->create(['role' => 'teacher']);
        $teacherB = User::factory()->create(['role' => 'teacher']);
        SubjectTeacherAssignment::create(['subject_id' => $subjectA->id, 'teacher_id' => $teacherA->id, 'academic_year_id' => $year->id]);
        SubjectTeacherAssignment::create(['subject_id' => Subject::where('code', 'SUB-B')->value('id'), 'teacher_id' => $teacherB->id, 'academic_year_id' => $year->id]);
        $head = $this->userWithPermissions('department_head', ['academic.manage', 'teachers.view']);
        UserScopeAssignment::create([
            'user_id' => $head->id,
            'scope_type' => 'department',
            'scope_id' => $departmentA->id,
        ]);

        $this->actingAs($head)
            ->get(route('admin.curricula.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Curricula/Index')
                ->has('curricula', 1)
                ->where('curricula.0.id', $curriculumA->id));
        $this->get(route('admin.teaching.subjects.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Teaching/Subjects')
                ->has('subjects.data', 1)
                ->where('subjects.data.0.code', 'SUB-A'));
        $this->get(route('admin.teachers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Teachers/Index')
                ->has('teachers.data', 1)
                ->where('teachers.data.0.id', $teacherA->id));
        $this->get(route('admin.teachers.show', $teacherB))->assertNotFound();
    }

    // Vérifie que only admin can assign head scopes.
    public function test_only_admin_can_assign_head_scopes(): void
    {
        $campus = Campus::create(['code' => 'CAMP-01', 'name' => 'Campus principal']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'FAC-01', 'name' => 'Faculté 1']);
        $department = $this->department($faculty, 'DEP-A');
        $head = User::factory()->create(['role' => 'department_head']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);

        $this->actingAs($head)->get(route('admin.scopes.index'))->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.scopes.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Scopes/Index')
                ->has('users', 1));

        $this->put(route('admin.scopes.update', $head), ['scope_ids' => [$department->id]])
            ->assertRedirect();

        $this->assertDatabaseHas('user_scope_assignments', [
            'user_id' => $head->id,
            'scope_type' => 'department',
            'scope_id' => $department->id,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'actor_id' => $admin->id,
            'auditable_type' => User::class,
            'auditable_id' => $head->id,
            'action' => 'user.academic_scope_updated',
        ]);
    }

    // Vérifie que faculty head cannot publish grades outside assigned faculty.
    public function test_faculty_head_cannot_publish_grades_outside_assigned_faculty(): void
    {
        $campusA = Campus::create(['code' => 'CAMP-01', 'name' => 'Campus principal']);
        $facultyA = Faculty::create(['campus_id' => $campusA->id, 'code' => 'FAC-01', 'name' => 'Faculté 1']);
        $departmentA = $this->department($facultyA, 'DEP-A');
        $campusB = Campus::create(['code' => 'CAMP-02', 'name' => 'Campus secondaire']);
        $facultyB = Faculty::create(['campus_id' => $campusB->id, 'code' => 'FAC-02', 'name' => 'Faculté 2']);
        $departmentB = $this->department($facultyB, 'DEP-B');
        $programA = $this->program($departmentA, 'PROG-A');
        $programB = $this->program($departmentB, 'PROG-B');
        $year = $this->year();
        $unitA = \App\Models\CourseUnit::create(['faculty_id' => $facultyA->id, 'code' => 'UNIT-A', 'name' => 'UE A', 'credits' => 3]);
        $unitB = \App\Models\CourseUnit::create(['faculty_id' => $facultyB->id, 'code' => 'UNIT-B', 'name' => 'UE B', 'credits' => 3]);
        $subjectA = Subject::create(['course_unit_id' => $unitA->id, 'department_id' => $departmentA->id, 'code' => 'SUB-A', 'name' => 'Matière A', 'coefficient' => 1]);
        $subjectB = Subject::create(['course_unit_id' => $unitB->id, 'department_id' => $departmentB->id, 'code' => 'SUB-B', 'name' => 'Matière B', 'coefficient' => 1]);

        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'department_id' => $departmentB->id,
            'registration_number' => 'REG-B-01',
            'first_name' => 'Awa',
            'last_name' => 'Diallo',
            'email' => $studentUser->email,
            'gender' => 'F',
            'birth_date' => '2000-01-01',
            'status' => 'active',
        ]);
        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'faculty_id' => $facultyB->id,
            'program_id' => $programB->id,
            'academic_year_id' => $year->id,
            'level' => 'L1',
            'status' => 'active',
            'administrative_status' => 'active',
            'pedagogical_status' => 'active',
        ]);
        Grade::create([
            'enrollment_id' => $enrollment->id,
            'subject_id' => $subjectB->id,
            'score' => 8,
            'type' => 'cc',
            'status' => 'draft',
        ]);

        $head = $this->userWithPermissions('faculty_head', ['grades.view', 'grades.publish']);
        UserScopeAssignment::create([
            'user_id' => $head->id,
            'scope_type' => 'faculty',
            'scope_id' => $facultyA->id,
        ]);

        $this->actingAs($head)
            ->get(route('admin.grades.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Grades/Index')
                ->has('assessments.data', 0));

        $this->post(route('admin.grades.publish'), [
            'subject_id' => $subjectB->id,
            'academic_year_id' => $year->id,
            'type' => 'cc',
        ])->assertNotFound();

        $this->assertDatabaseHas('grades', ['subject_id' => $subjectB->id, 'status' => 'draft']);
    }
}
