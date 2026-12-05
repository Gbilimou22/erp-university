<?php

// Rôle du fichier : GradeIntegrityTest.php — configuration ou comportement maintenu.

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\Assessment;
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
use App\Notifications\WorkflowNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

// GradeIntegrityTest encapsule les responsabilités propres à ce composant.
class GradeIntegrityTest extends TestCase
{
    use RefreshDatabase;

    // Vérifie que same title evaluations and manual note remain distinct.
    public function test_same_title_evaluations_and_manual_note_remain_distinct(): void
    {
        $data = $this->createData();
        $title = 'Contrôle commun';

        $assessmentOne = Assessment::create([
            'teacher_id' => $data['teacher']->id,
            'subject_id' => $data['subject']->id,
            'department_id' => $data['department']->id,
            'academic_year_id' => $data['year']->id,
            'title' => $title,
            'type' => 'qcm',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => 'launched',
        ]);
        $assessmentTwo = Assessment::create([
            'teacher_id' => $data['teacher']->id,
            'subject_id' => $data['subject']->id,
            'department_id' => $data['department']->id,
            'academic_year_id' => $data['year']->id,
            'title' => $title,
            'type' => 'qcm',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => 'launched',
        ]);

        $first = Grade::create([
            'enrollment_id' => $data['enrollment']->id,
            'subject_id' => $data['subject']->id,
            'assessment_id' => $assessmentOne->id,
            'assessment_label' => $title,
            'score' => 8,
            'type' => 'cc',
            'entered_by' => $data['teacher']->id,
        ]);
        $second = Grade::create([
            'enrollment_id' => $data['enrollment']->id,
            'subject_id' => $data['subject']->id,
            'assessment_id' => $assessmentTwo->id,
            'assessment_label' => $title,
            'score' => 9,
            'type' => 'cc',
            'entered_by' => $data['teacher']->id,
        ]);
        $manual = Grade::create([
            'enrollment_id' => $data['enrollment']->id,
            'subject_id' => $data['subject']->id,
            'assessment_id' => null,
            'assessment_label' => $title,
            'score' => 7,
            'type' => 'cc',
            'entered_by' => $data['teacher']->id,
        ]);

        $this->assertNotSame($first->id, $second->id);
        $this->assertNull($manual->assessment_id);
        $this->assertDatabaseCount('grades', 3);

        Grade::updateOrCreate([
            'assessment_id' => null,
            'enrollment_id' => $data['enrollment']->id,
            'subject_id' => $data['subject']->id,
            'type' => 'cc',
            'assessment_label' => $title,
        ], [
            'score' => 6.5,
            'entered_by' => $data['teacher']->id,
        ]);

        $this->assertDatabaseCount('grades', 3);
        $this->assertDatabaseHas('grades', ['id' => $manual->id, 'score' => 6.5]);
    }

    // Vérifie que publishing one evaluation does not publish same title evaluation or manual note.
    public function test_publishing_one_evaluation_does_not_publish_same_title_evaluation_or_manual_note(): void
    {
        Notification::fake();
        $data = $this->createData();
        $title = 'Contrôle commun';
        $assessment = Assessment::create([
            'teacher_id' => $data['teacher']->id,
            'subject_id' => $data['subject']->id,
            'department_id' => $data['department']->id,
            'academic_year_id' => $data['year']->id,
            'title' => $title,
            'type' => 'qcm',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => 'launched',
        ]);
        $otherAssessment = Assessment::create([
            'teacher_id' => $data['teacher']->id,
            'subject_id' => $data['subject']->id,
            'department_id' => $data['department']->id,
            'academic_year_id' => $data['year']->id,
            'title' => $title,
            'type' => 'qcm',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => 'launched',
        ]);
        $target = Grade::create([
            'enrollment_id' => $data['enrollment']->id,
            'subject_id' => $data['subject']->id,
            'assessment_id' => $assessment->id,
            'assessment_label' => $title,
            'score' => 8,
            'type' => 'cc',
            'entered_by' => $data['teacher']->id,
        ]);
        $other = Grade::create([
            'enrollment_id' => $data['enrollment']->id,
            'subject_id' => $data['subject']->id,
            'assessment_id' => $otherAssessment->id,
            'assessment_label' => $title,
            'score' => 9,
            'type' => 'cc',
            'entered_by' => $data['teacher']->id,
        ]);
        $manual = Grade::create([
            'enrollment_id' => $data['enrollment']->id,
            'subject_id' => $data['subject']->id,
            'assessment_id' => null,
            'assessment_label' => $title,
            'score' => 7,
            'type' => 'cc',
            'entered_by' => $data['teacher']->id,
        ]);
        $registrar = User::factory()->create(['role' => 'registrar', 'is_active' => true, 'must_change_password' => false]);
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs($registrar)->post(route('admin.grades.publish'), [
            'subject_id' => $data['subject']->id,
            'academic_year_id' => $data['year']->id,
            'type' => 'cc',
            'assessment_label' => $title,
            'assessment_id' => $assessment->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('grades', ['id' => $target->id, 'status' => 'published']);
        $this->assertDatabaseHas('grades', ['id' => $other->id, 'status' => 'draft']);
        $this->assertDatabaseHas('grades', ['id' => $manual->id, 'status' => 'draft']);
        Notification::assertSentTo(
            $data['studentUser'],
            WorkflowNotification::class,
            fn (WorkflowNotification $notification) => $notification->toArray($data['studentUser'])['kind'] === 'grades.published',
        );
    }

    // Fournit le traitement interne utilisé par ce scénario.
    private function createData(): array
    {
        $campus = Campus::create(['code' => 'CAMP-GRADE', 'name' => 'Campus grade']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'F-GRADE', 'name' => 'Faculté grade']);
        $department = Department::create(['faculty_id' => $faculty->id, 'code' => 'D-GRADE', 'name' => 'Département grade']);
        $program = Program::create([
            'department_id' => $department->id,
            'code' => 'LIC-GRADE',
            'name' => 'Licence grade',
            'degree_level' => 'LICENCE',
            'duration_years' => 3,
        ]);
        $year = AcademicYear::create([
            'name' => '2026-2027',
            'code' => 'AY-GRADE',
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_current' => true,
        ]);
        $unit = CourseUnit::create(['faculty_id' => $faculty->id, 'code' => 'UE-GRADE', 'name' => 'UE grade', 'credits' => 3]);
        $subject = Subject::create(['course_unit_id' => $unit->id, 'department_id' => $department->id, 'code' => 'ECUE-GRADE', 'name' => 'Matière grade', 'coefficient' => 1]);
        $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'department_id' => $department->id,
            'registration_number' => 'UNI-GRADE',
            'first_name' => 'Awa',
            'last_name' => 'Diallo',
            'email' => $studentUser->email,
            'gender' => 'F',
            'birth_date' => '2000-01-01',
            'status' => 'active',
        ]);
        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'faculty_id' => $faculty->id,
            'program_id' => $program->id,
            'academic_year_id' => $year->id,
            'level' => 'L1',
            'status' => 'active',
            'administrative_status' => 'active',
            'pedagogical_status' => 'active',
        ]);
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true, 'must_change_password' => false]);

        return compact('department', 'subject', 'year', 'enrollment', 'teacher', 'studentUser');
    }
}
