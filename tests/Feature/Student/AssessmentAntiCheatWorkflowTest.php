<?php

namespace Tests\Feature\Student;

use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\Campus;
use App\Models\CourseUnit;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Grade;
use App\Models\Program;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Models\UserScopeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AssessmentAntiCheatWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_department_head_can_review_and_exempt_only_attempts_in_scope(): void
    {
        $campus = Campus::create(['code' => 'CAMP-ANTI', 'name' => 'Campus anti-triche']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'FAC-ANTI', 'name' => 'Faculté anti-triche']);
        $department = Department::create(['faculty_id' => $faculty->id, 'code' => 'DEP-ANTI', 'name' => 'Département anti-triche']);
        $otherDepartment = Department::create(['faculty_id' => $faculty->id, 'code' => 'DEP-OTHER', 'name' => 'Autre département']);
        $program = Program::create(['department_id' => $department->id, 'code' => 'LIC-ANTI', 'name' => 'Licence anti-triche', 'degree_level' => 'LICENCE', 'duration_years' => 3]);
        $year = AcademicYear::create(['name' => '2026-2027', 'code' => 'AY-ANTI', 'start_date' => '2026-09-01', 'end_date' => '2027-07-31', 'is_current' => true]);
        $unit = CourseUnit::create(['faculty_id' => $faculty->id, 'code' => 'UE-ANTI', 'name' => 'UE anti-triche', 'credits' => 3]);
        $subject = Subject::create(['course_unit_id' => $unit->id, 'department_id' => $department->id, 'code' => 'ECUE-ANTI', 'name' => 'Évaluation anti-triche', 'coefficient' => 1]);
        $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
        $student = Student::create(['user_id' => $studentUser->id, 'department_id' => $department->id, 'registration_number' => 'UNI-ANTI', 'first_name' => 'Mariam', 'last_name' => 'Bah', 'email' => $studentUser->email, 'gender' => 'F', 'birth_date' => '2000-01-01', 'status' => 'active']);
        $enrollment = Enrollment::create(['student_id' => $student->id, 'faculty_id' => $faculty->id, 'program_id' => $program->id, 'academic_year_id' => $year->id, 'level' => 'L1', 'status' => 'active', 'administrative_status' => 'active', 'pedagogical_status' => 'active']);
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true, 'must_change_password' => false]);
        $assessment = Assessment::create([
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'department_id' => $department->id,
            'academic_year_id' => $year->id,
            'title' => 'Épreuve avec aménagement',
            'type' => 'qcm',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
            'duration_minutes' => 60,
            'anti_cheat_enabled' => true,
            'status' => 'launched',
        ]);
        $attempt = AssessmentAttempt::create([
            'assessment_id' => $assessment->id,
            'enrollment_id' => $enrollment->id,
            'started_at' => now(),
            'status' => 'in_progress',
            'anti_cheat_notice_accepted_at' => now(),
        ]);

        $head = User::factory()->create(['role' => 'department_head', 'is_active' => true, 'must_change_password' => false]);
        UserScopeAssignment::create(['user_id' => $head->id, 'scope_type' => 'department', 'scope_id' => $department->id]);
        $outOfScopeHead = User::factory()->create(['role' => 'department_head', 'is_active' => true, 'must_change_password' => false]);
        UserScopeAssignment::create(['user_id' => $outOfScopeHead->id, 'scope_type' => 'department', 'scope_id' => $otherDepartment->id]);

        $this->actingAs($head)
            ->get(route('admin.assessment-attempts.anti-cheat.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AssessmentAttempts/AntiCheat')
                ->has('attempts.data', 1)
                ->where('attempts.data.0.id', $attempt->id));

        $this->actingAs($outOfScopeHead)
            ->post(route('admin.assessment-attempts.anti-cheat.exempt', $attempt), ['reason' => 'Aménagement pédagogique validé'])
            ->assertNotFound();

        $otherTeacher = User::factory()->create(['role' => 'teacher', 'is_active' => true, 'must_change_password' => false]);
        $this->actingAs($otherTeacher)
            ->post(route('teacher.assessments.anti-cheat.exempt', $attempt), ['reason' => 'Aménagement pédagogique validé'])
            ->assertNotFound();

        $this->actingAs($head)
            ->from(route('admin.assessment-attempts.anti-cheat.index'))
            ->post(route('admin.assessment-attempts.anti-cheat.exempt', $attempt), ['reason' => 'Aménagement pédagogique validé'])
            ->assertRedirect(route('admin.assessment-attempts.anti-cheat.index'));

        $attempt->refresh();
        $this->assertSame($head->id, $attempt->anti_cheat_exempted_by);
        $this->assertSame('Aménagement pédagogique validé', $attempt->anti_cheat_exemption_reason);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'assessment.anti_cheat_exemption_granted',
            'auditable_type' => AssessmentAttempt::class,
            'auditable_id' => $attempt->id,
            'actor_id' => $head->id,
        ]);

        $secondStudentUser = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
        $secondStudent = Student::create(['user_id' => $secondStudentUser->id, 'department_id' => $department->id, 'registration_number' => 'UNI-ANTI-2', 'first_name' => 'Aissatou', 'last_name' => 'Bah', 'email' => $secondStudentUser->email, 'gender' => 'F', 'birth_date' => '2000-01-01', 'status' => 'active']);
        $secondEnrollment = Enrollment::create(['student_id' => $secondStudent->id, 'faculty_id' => $faculty->id, 'program_id' => $program->id, 'academic_year_id' => $year->id, 'level' => 'L1', 'status' => 'active', 'administrative_status' => 'active', 'pedagogical_status' => 'active']);
        $teacherAttempt = AssessmentAttempt::create([
            'assessment_id' => $assessment->id,
            'enrollment_id' => $secondEnrollment->id,
            'started_at' => now(),
            'status' => 'in_progress',
            'anti_cheat_notice_accepted_at' => now(),
        ]);
        $teacherAttempt->violations()->create(['signal' => 'tab_hidden']);
        $teacherAttempt->forceFill(['focus_violations' => 1])->save();
        $this->actingAs($teacher)
            ->from(route('teacher.assessments.results', $assessment))
            ->post(route('teacher.assessments.anti-cheat.review', $teacherAttempt))
            ->assertRedirect(route('teacher.assessments.results', $assessment));
        $this->assertSame($teacher->id, $teacherAttempt->fresh()->anti_cheat_reviewed_by);
        $this->actingAs($teacher)
            ->from(route('teacher.assessments.results', $assessment))
            ->post(route('teacher.assessments.anti-cheat.exempt', $teacherAttempt), ['reason' => 'Aménagement pédagogique validé'])
            ->assertRedirect(route('teacher.assessments.results', $assessment));
        $this->assertSame($teacher->id, $teacherAttempt->fresh()->anti_cheat_exempted_by);

        $this->actingAs($studentUser)
            ->postJson(route('student.assessments.signals', $assessment), ['signal' => 'tab_hidden'])
            ->assertOk()
            ->assertJson(['count' => 0, 'submitted' => false, 'exempted' => true]);
        $this->assertDatabaseMissing('assessment_attempt_violations', ['attempt_id' => $attempt->id]);
        $this->assertDatabaseHas('assessment_attempt_violations', ['attempt_id' => $teacherAttempt->id, 'signal' => 'tab_hidden']);

        $attempt->forceFill([
            'status' => 'corrected',
            'score' => 8,
            'submitted_at' => now()->subDays(31),
            'submission_reason' => 'anti_cheat_limit',
            'focus_violations' => 2,
            'anti_cheat_reviewed_at' => now()->subDays(31),
            'anti_cheat_reviewed_by' => $head->id,
        ])->save();
        $attempt->violations()->createMany([
            ['signal' => 'tab_hidden'],
            ['signal' => 'clipboard_copy'],
        ]);
        Grade::create([
            'enrollment_id' => $enrollment->id,
            'subject_id' => $subject->id,
            'score' => 8,
            'type' => 'cc',
            'assessment_label' => $assessment->title,
            'assessment_id' => $assessment->id,
            'entered_by' => $teacher->id,
            'status' => 'published',
            'published_by' => $head->id,
            'published_at' => now()->subDays(31),
        ]);

        $this->artisan('assessments:purge-anticheat-signals')->assertExitCode(0);
        $this->assertDatabaseMissing('assessment_attempt_violations', ['attempt_id' => $attempt->id]);
        $this->assertDatabaseHas('assessment_attempt_violations', ['attempt_id' => $teacherAttempt->id, 'signal' => 'tab_hidden']);
        $this->assertDatabaseHas('assessment_attempts', [
            'id' => $attempt->id,
            'focus_violations' => 0,
            'submission_reason' => 'student',
            'anti_cheat_reviewed_at' => null,
            'anti_cheat_reviewed_by' => null,
        ]);
    }
}
