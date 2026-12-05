<?php

namespace Tests\Feature\Teacher;

use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Campus;
use App\Models\ClassGroup;
use App\Models\CourseAnnouncement;
use App\Models\CourseResource;
use App\Models\CourseUnit;
use App\Models\Curriculum;
use App\Models\CurriculumSemester;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Room;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectTeacherAssignment;
use App\Models\TeachingAttendanceRecord;
use App\Models\TeachingAttendanceSession;
use App\Models\TeachingEvaluationCampaign;
use App\Models\TeacherTimetableProposal;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Models\UserScopeAssignment;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TeacherPortalCompletionTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function fixture(): array
    {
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
        $year = AcademicYear::create([
            'name' => now()->year.'-'.(now()->year + 1),
            'code' => 'AY-'.now()->year,
            'start_date' => now()->subYear()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'is_current' => true,
        ]);
        $class = ClassGroup::create([
            'program_id' => $program->id,
            'academic_year_id' => $year->id,
            'level_code' => 'L1',
            'code' => 'L1-A',
            'name' => 'Licence 1 A',
            'level' => 1,
            'capacity' => 40,
        ]);
        $unit = CourseUnit::create(['faculty_id' => $faculty->id, 'code' => 'INFO-101', 'name' => 'Informatique', 'credits' => 5]);
        $curriculum = Curriculum::create([
            'program_id' => $program->id,
            'academic_year_id' => $year->id,
            'name' => 'Maquette Licence Informatique',
            'version' => 1,
        ]);
        $semester = CurriculumSemester::create(['curriculum_id' => $curriculum->id, 'code' => 'S1', 'name' => 'Semestre 1', 'position' => 1]);
        $semester->courseUnits()->attach($unit->id, ['is_required' => true]);
        $subject = Subject::create([
            'course_unit_id' => $unit->id,
            'code' => 'ALGO-101',
            'name' => 'Algorithmique',
            'coefficient' => 2,
        ]);
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $assignment = SubjectTeacherAssignment::create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'academic_year_id' => $year->id,
        ]);
        $room = Room::create([
            'campus_id' => $campus->id,
            'code' => 'S-101',
            'name' => 'Salle 101',
            'capacity' => 40,
            'type' => 'classroom',
            'is_active' => true,
        ]);
        $entry = TimetableEntry::create([
            'subject_teacher_assignment_id' => $assignment->id,
            'class_id' => $class->id,
            'room_id' => $room->id,
            'weekday' => now()->dayOfWeekIso,
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);
        $studentUser = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'department_id' => $department->id,
            'registration_number' => 'UNIV-'.now()->year.'-000001',
            'first_name' => 'Aminata',
            'last_name' => 'Diallo',
            'email' => 'aminata@example.test',
            'gender' => 'F',
            'birth_date' => '2005-01-01',
            'status' => 'active',
        ]);
        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'faculty_id' => $faculty->id,
            'program_id' => $program->id,
            'class_id' => $class->id,
            'academic_year_id' => $year->id,
            'level' => 'L1',
            'status' => 'active',
        ]);

        return compact('campus', 'faculty', 'department', 'program', 'year', 'class', 'unit', 'subject', 'teacher', 'assignment', 'room', 'entry', 'studentUser', 'student', 'enrollment');
    }

    public function test_teacher_portal_pages_are_reachable_with_the_teacher_role_alone(): void
    {
        $data = $this->fixture();

        $this->actingAs($data['teacher'])
            ->get(route('teacher.attendance.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Teacher/Attendance/Index')->has('students', 1));
        $this->actingAs($data['teacher'])
            ->get(route('teacher.course-content.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Teacher/CourseContent/Index')->has('assignments', 1)->has('assignments.0.groups', 1));
        $this->actingAs($data['teacher'])
            ->get(route('teacher.timetable-proposals.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Teacher/TimetableProposals/Index')->has('assignments', 1)->has('assignments.0.groups', 1));
        $this->actingAs($data['teacher'])
            ->get(route('teacher.statistics.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Teacher/Statistics/Index')->where('subjects.0.active_students', 1));
        $this->actingAs($data['teacher'])
            ->get(route('teacher.teaching-evaluations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Teacher/TeachingEvaluations/Index')->has('campaigns', 0));
    }

    public function test_teacher_attendance_closes_and_department_head_correction_is_scoped_and_audited(): void
    {
        $data = $this->fixture();
        $head = User::factory()->create(['role' => 'department_head', 'is_active' => true, 'must_change_password' => false]);
        $otherHead = User::factory()->create(['role' => 'department_head', 'is_active' => true, 'must_change_password' => false]);
        $unrelatedTeacher = User::factory()->create(['role' => 'teacher', 'is_active' => true, 'must_change_password' => false]);
        $this->seed(RolePermissionSeeder::class);
        UserScopeAssignment::create(['user_id' => $head->id, 'scope_type' => 'department', 'scope_id' => $data['department']->id]);
        UserScopeAssignment::create(['user_id' => $otherHead->id, 'scope_type' => 'department', 'scope_id' => 999999]);

        $this->actingAs($unrelatedTeacher)
            ->post(route('teacher.attendance.store', $data['entry']), [
                'session_date' => now()->toDateString(),
                'records' => [['enrollment_id' => $data['enrollment']->id, 'status' => 'present']],
            ])
            ->assertNotFound();
        $this->actingAs($data['teacher'])
            ->post(route('teacher.attendance.store', $data['entry']), [
                'session_date' => now()->toDateString(),
                'records' => [[
                    'enrollment_id' => $data['enrollment']->id,
                    'status' => 'absent',
                    'justification' => '',
                ]],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $session = TeachingAttendanceSession::query()->firstOrFail();
        $record = TeachingAttendanceRecord::query()->firstOrFail();
        $this->actingAs($data['teacher'])
            ->post(route('teacher.attendance.close', $session))
            ->assertRedirect();
        $this->actingAs($data['teacher'])
            ->post(route('teacher.attendance.store', $data['entry']), [
                'session_date' => now()->toDateString(),
                'records' => [['enrollment_id' => $data['enrollment']->id, 'status' => 'present']],
            ])
            ->assertSessionHasErrors('session_date');
        $this->actingAs($data['teacher'])
            ->get(route('admin.attendance.corrections.index'))
            ->assertForbidden();

        $this->actingAs($otherHead)
            ->patch(route('admin.attendance.records.correct', $record), ['status' => 'present', 'reason' => 'Mauvais périmètre'])
            ->assertNotFound();

        $this->actingAs($head)
            ->patch(route('admin.attendance.records.correct', $record), ['status' => 'late', 'reason' => 'Retard confirmé'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('teaching_attendance_records', [
            'id' => $record->id,
            'status' => 'late',
            'corrected_by' => $head->id,
            'correction_reason' => 'Retard confirmé',
        ]);
        $this->assertDatabaseHas('audit_events', [
            'actor_id' => $head->id,
            'action' => 'attendance.corrected',
            'auditable_id' => $record->id,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'attendance.corrected',
            'before->status' => 'absent',
            'after->status' => 'late',
        ]);
    }

    public function test_course_resources_and_announcements_are_limited_to_enrolled_students(): void
    {
        Storage::fake('local');
        $data = $this->fixture();
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs($data['teacher'])
            ->post(route('teacher.course-content.resources.store'), [
                'assignment_id' => $data['assignment']->id,
                'class_id' => $data['class']->id,
                'title' => 'Notes de cours',
                'file' => UploadedFile::fake()->create('notes.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $resource = CourseResource::query()->firstOrFail();
        $this->assertSame('pdf', $resource->type);
        Storage::disk('local')->assertExists($resource->file_path);

        $this->actingAs($data['teacher'])
            ->post(route('teacher.course-content.announcements.store'), [
                'assignment_id' => $data['assignment']->id,
                'class_id' => $data['class']->id,
                'title' => 'Cours déplacé',
                'body' => 'La salle a changé.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('course_announcements', ['title' => 'Cours déplacé']);

        $this->actingAs($data['studentUser'])
            ->get(route('student.courses.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Courses/Index')
                ->has('resources', 1)
                ->where('resources.0.title', 'Notes de cours')
                ->has('announcements', 1));
        $this->actingAs($data['studentUser'])
            ->get(route('student.courses.resources.download', $resource))
            ->assertOk();

        $otherClass = ClassGroup::create([
            'program_id' => $data['program']->id,
            'academic_year_id' => $data['year']->id,
            'level_code' => 'L1',
            'code' => 'L1-B',
            'name' => 'Licence 1 B',
            'level' => 1,
            'capacity' => 40,
        ]);
        $otherStudentUser = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
        $otherStudent = Student::create([
            'user_id' => $otherStudentUser->id,
            'department_id' => $data['department']->id,
            'registration_number' => 'UNIV-'.now()->year.'-000002',
            'first_name' => 'Mamadou',
            'last_name' => 'Bah',
            'email' => 'mamadou@example.test',
            'gender' => 'M',
            'birth_date' => '2005-01-01',
            'status' => 'active',
        ]);
        Enrollment::create([
            'student_id' => $otherStudent->id,
            'faculty_id' => $data['faculty']->id,
            'program_id' => $data['program']->id,
            'class_id' => $otherClass->id,
            'academic_year_id' => $data['year']->id,
            'level' => 'L1',
            'status' => 'active',
        ]);

        $this->actingAs($data['teacher'])
            ->post(route('teacher.course-content.resources.store'), [
                'assignment_id' => $data['assignment']->id,
                'class_id' => $otherClass->id,
                'title' => 'Support non affecté',
                'url' => 'https://example.test/notes',
            ])
            ->assertNotFound();
        $this->actingAs($otherStudentUser)
            ->get(route('student.courses.resources.download', $resource))
            ->assertNotFound();
        $this->actingAs($otherStudentUser)
            ->get(route('student.courses.index'))
            ->assertInertia(fn (Assert $page) => $page->has('resources', 0)->has('announcements', 0));
    }

    public function test_evaluations_are_single_submission_and_only_aggregated_after_closure(): void
    {
        $data = $this->fixture();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $head = User::factory()->create(['role' => 'department_head', 'is_active' => true, 'must_change_password' => false]);
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs($head)->get(route('admin.teaching-evaluations.index'))->assertForbidden();
        $this->actingAs($admin)
            ->post(route('admin.teaching-evaluations.store'), [
                'title' => 'Évaluation du premier semestre',
                'academic_year_id' => $data['year']->id,
                'opens_at' => now()->subMinute()->format('Y-m-d\TH:i'),
                'closes_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'assignment_ids' => [$data['assignment']->id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $campaign = TeachingEvaluationCampaign::query()->firstOrFail();

        $this->actingAs($data['studentUser'])
            ->get(route('student.teaching-evaluations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/TeachingEvaluations/Index')
                ->has('campaigns.0.assignments', 1));
        $submission = [
            'rating' => 4,
        ];
        $this->actingAs($data['studentUser'])
            ->post(route('student.teaching-evaluations.store', [$campaign->id, $data['assignment']->id]), $submission)
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->actingAs($data['studentUser'])
            ->post(route('student.teaching-evaluations.store', [$campaign->id, $data['assignment']->id]), $submission)
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('teaching_evaluation_responses', 1);
        $this->assertDatabaseCount('teaching_evaluation_participations', 1);
        $this->assertNotContains('enrollment_id', Schema::getColumnListing('teaching_evaluation_responses'));
        $this->assertNotContains('student_id', Schema::getColumnListing('teaching_evaluation_responses'));

        $this->actingAs($data['teacher'])
            ->get(route('teacher.teaching-evaluations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('campaigns', 0));
        $this->actingAs($admin)
            ->post(route('admin.teaching-evaluations.close', $campaign))
            ->assertRedirect();
        $this->actingAs($data['teacher'])
            ->get(route('teacher.teaching-evaluations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Teacher/TeachingEvaluations/Index')
                ->where('campaigns.0.assignments.0.aggregate.average', 4)
                ->where('campaigns.0.assignments.0.aggregate.responses', 1));
    }

    public function test_teacher_can_propose_weekly_schedule_and_admin_approval_rechecks_conflicts(): void
    {
        $data = $this->fixture();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $this->seed(RolePermissionSeeder::class);
        $weekday = now()->dayOfWeekIso === 7 ? 1 : now()->dayOfWeekIso + 1;

        $this->actingAs($data['teacher'])
            ->post(route('teacher.timetable-proposals.store'), [
                'assignment_id' => $data['assignment']->id,
                'class_id' => $data['class']->id,
                'room_id' => $data['room']->id,
                'weekday' => $weekday,
                'start_time' => '08:00',
                'end_time' => '10:00',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $proposal = TeacherTimetableProposal::query()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.timetable-proposals.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/TimetableProposals/Index')
                ->has('proposals', 1));
        $this->actingAs($admin)
            ->patch(route('admin.timetable-proposals.decide', $proposal), ['decision' => 'approved'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('teacher_timetable_proposals', ['id' => $proposal->id, 'status' => 'approved']);
        $this->assertDatabaseCount('timetable_entries', 2);
    }
}
