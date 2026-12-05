<?php

namespace Tests\Feature\Student;

use App\Models\AcademicYear;
use App\Models\Admission;
use App\Models\Campus;
use App\Models\ClassGroup;
use App\Models\CourseUnit;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Role;
use App\Models\Room;
use App\Models\Student;
use App\Models\StudentCertificate;
use App\Models\StudentDocument;
use App\Models\StudentDocumentRequest;
use App\Models\StudentStatusEvent;
use App\Models\Subject;
use App\Models\SubjectTeacherAssignment;
use App\Models\TeachingAttendanceRecord;
use App\Models\TeachingAttendanceSession;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Notifications\StudentDocumentRequestNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentPortalSelfServiceTest extends TestCase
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
        $subject = Subject::create([
            'course_unit_id' => $unit->id,
            'code' => 'ALGO-101',
            'name' => 'Algorithmique',
            'coefficient' => 2,
        ]);
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true, 'must_change_password' => false]);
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
        $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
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

    public function test_student_attendance_shows_only_own_records_from_closed_sessions(): void
    {
        $fixture = $this->fixture();
        $otherUser = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
        $otherStudent = Student::create([
            'user_id' => $otherUser->id,
            'department_id' => $fixture['department']->id,
            'registration_number' => 'UNIV-'.now()->year.'-000002',
            'first_name' => 'Mamadou',
            'last_name' => 'Bah',
            'email' => 'mamadou@example.test',
            'gender' => 'M',
            'birth_date' => '2004-01-01',
            'status' => 'active',
        ]);
        $otherEnrollment = Enrollment::create([
            'student_id' => $otherStudent->id,
            'faculty_id' => $fixture['faculty']->id,
            'program_id' => $fixture['program']->id,
            'class_id' => $fixture['class']->id,
            'academic_year_id' => $fixture['year']->id,
            'level' => 'L1',
            'status' => 'active',
        ]);
        $closed = TeachingAttendanceSession::create([
            'timetable_entry_id' => $fixture['entry']->id,
            'session_date' => now()->subDays(7)->toDateString(),
            'created_by' => $fixture['teacher']->id,
            'closed_by' => $fixture['teacher']->id,
            'closed_at' => now()->subDays(6),
        ]);
        TeachingAttendanceRecord::create([
            'teaching_attendance_session_id' => $closed->id,
            'enrollment_id' => $fixture['enrollment']->id,
            'status' => 'present',
            'recorded_by' => $fixture['teacher']->id,
        ]);
        TeachingAttendanceRecord::create([
            'teaching_attendance_session_id' => $closed->id,
            'enrollment_id' => $otherEnrollment->id,
            'status' => 'absent',
            'recorded_by' => $fixture['teacher']->id,
        ]);
        $open = TeachingAttendanceSession::create([
            'timetable_entry_id' => $fixture['entry']->id,
            'session_date' => now()->subDays(14)->toDateString(),
            'created_by' => $fixture['teacher']->id,
        ]);
        TeachingAttendanceRecord::create([
            'teaching_attendance_session_id' => $open->id,
            'enrollment_id' => $fixture['enrollment']->id,
            'status' => 'absent',
            'recorded_by' => $fixture['teacher']->id,
        ]);

        $this->actingAs($fixture['studentUser'])
            ->get(route('student.attendance.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Attendance/Index')
                ->where('summary.total', 1)
                ->where('summary.present', 1)
                ->where('summary.absent', 0)
                ->has('records.data', 1)
                ->where('records.data.0.subject.code', 'ALGO-101')
                ->where('records.data.0.status', 'present')
            );
    }

    public function test_student_can_review_own_history_documents_and_issued_certificates_only(): void
    {
        Storage::fake('local');
        $fixture = $this->fixture();
        $documentPath = 'student-documents/own-id.pdf';
        $certificatePath = 'student-certificates/own-certificate.pdf';
        Storage::disk('local')->put($documentPath, 'own document');
        Storage::disk('local')->put($certificatePath, 'own certificate');
        $document = StudentDocument::create([
            'student_id' => $fixture['student']->id,
            'document_type' => 'identity',
            'title' => 'Pièce d’identité',
            'storage_path' => $documentPath,
            'original_name' => 'piece-identite.pdf',
            'verification_status' => 'verified',
        ]);
        $certificate = StudentCertificate::create([
            'student_id' => $fixture['student']->id,
            'certificate_type' => 'Attestation de scolarité',
            'reference_number' => 'ATT-2026-000001',
            'document_path' => $certificatePath,
            'issued_at' => now()->toDateString(),
            'issued_by' => $fixture['teacher']->id,
        ]);
        StudentStatusEvent::create([
            'student_id' => $fixture['student']->id,
            'enrollment_id' => $fixture['enrollment']->id,
            'event_type' => 're_enrollment',
            'from_value' => '2025-2026',
            'to_value' => $fixture['year']->name,
            'reason' => 'Motif interne non affiché',
            'effective_at' => now(),
            'actor_id' => $fixture['teacher']->id,
        ]);
        $otherUser = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
        $otherStudent = Student::create([
            'user_id' => $otherUser->id,
            'department_id' => $fixture['department']->id,
            'registration_number' => 'UNIV-'.now()->year.'-000003',
            'first_name' => 'Saliou',
            'last_name' => 'Barry',
            'email' => 'saliou@example.test',
            'gender' => 'M',
            'birth_date' => '2004-02-01',
            'status' => 'active',
        ]);
        $otherDocument = StudentDocument::create([
            'student_id' => $otherStudent->id,
            'document_type' => 'identity',
            'title' => 'Document privé',
            'storage_path' => 'student-documents/other.pdf',
            'original_name' => 'other.pdf',
            'verification_status' => 'verified',
        ]);

        $this->actingAs($fixture['studentUser'])
            ->get(route('student.history.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/History/Index')
                ->has('enrollments', 1)
                ->has('events', 1)
                ->missing('events.0.reason')
            );

        $this->get(route('student.documents.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Documents/Index')
                ->has('documents', 1)
                ->where('documents.0.title', 'Pièce d’identité')
                ->has('certificates', 1)
                ->where('certificates.0.reference_number', $certificate->reference_number)
            );

        $this->get(route('student.documents.download', $document))->assertOk();
        $this->get(route('student.certificates.download', $certificate))->assertOk();
        $this->get(route('student.documents.download', $otherDocument))->assertNotFound();
    }

    public function test_non_student_cannot_open_student_self_service_routes(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true, 'must_change_password' => false]);

        $this->actingAs($teacher)->get(route('student.attendance.index'))->assertForbidden();
    }

    public function test_student_can_track_admission_and_request_an_act_without_internal_review_notes(): void
    {
        $fixture = $this->fixture();
        $otherUser = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
        $otherStudent = Student::create([
            'user_id' => $otherUser->id,
            'department_id' => $fixture['department']->id,
            'registration_number' => 'UNIV-'.now()->year.'-000004',
            'first_name' => 'Mariam',
            'last_name' => 'Sow',
            'email' => 'mariam@example.test',
            'gender' => 'F',
            'birth_date' => '2005-03-01',
            'status' => 'active',
        ]);
        StudentDocumentRequest::create([
            'student_id' => $otherStudent->id,
            'request_type' => 'Certificat de scolarité',
        ]);
        Admission::create([
            'candidate_first_name' => $fixture['student']->first_name,
            'candidate_last_name' => $fixture['student']->last_name,
            'email' => $fixture['student']->email,
            'desired_program_id' => $fixture['program']->id,
            'desired_level' => 'L1',
            'status' => 'processing',
            'decision_reason' => 'Note de décision privée',
            'department_review_status' => 'rejected',
            'department_review_reason' => 'Note interne privée',
            'student_id' => $fixture['student']->id,
        ]);

        $this->actingAs($fixture['studentUser'])
            ->get(route('student.history.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('admissions.0.status', 'processing')
                ->where('admissions.0.program.name', 'Licence Informatique')
                ->missing('admissions.0.decision_reason')
                ->missing('admissions.0.department_review_reason')
            );

        $payload = ['request_type' => 'Certificat de scolarité'];
        $this->post(route('student.document-requests.store'), $payload)
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->post(route('student.document-requests.store'), $payload)
            ->assertSessionHasErrors('request_type');

        $this->assertDatabaseCount('student_document_requests', 2);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'student_document_request.requested',
            'auditable_type' => StudentDocumentRequest::class,
        ]);
        $this->get(route('student.documents.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('requests', 1)
                ->where('requests.0.status', 'pending')
                ->where('requests.0.type', 'Certificat de scolarité')
                ->where('requests.0.decision_note', null)
            );
    }

    public function test_admin_can_issue_or_refuse_requests_with_audit_and_private_student_download(): void
    {
        Storage::fake('local');
        $fixture = $this->fixture();
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $request = StudentDocumentRequest::create([
            'student_id' => $fixture['student']->id,
            'request_type' => 'Relevé de notes',
        ]);
        $refusalRequest = StudentDocumentRequest::create([
            'student_id' => $fixture['student']->id,
            'request_type' => 'Attestation de réussite',
        ]);
        $otherUser = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
        $otherStudent = Student::create([
            'user_id' => $otherUser->id,
            'department_id' => $fixture['department']->id,
            'registration_number' => 'UNIV-'.now()->year.'-000005',
            'first_name' => 'Ibrahima',
            'last_name' => 'Kane',
            'email' => 'ibrahima@example.test',
            'gender' => 'M',
            'birth_date' => '2004-04-01',
            'status' => 'active',
        ]);
        $otherCertificatePath = 'student-certificates/other-certificate.pdf';
        Storage::disk('local')->put($otherCertificatePath, 'other certificate');
        $otherCertificate = StudentCertificate::create([
            'student_id' => $otherStudent->id,
            'certificate_type' => 'Certificat de scolarité',
            'reference_number' => 'CERT-2026-OTHER',
            'document_path' => $otherCertificatePath,
            'issued_at' => now()->toDateString(),
            'issued_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.student-document-requests.issue', $request), [
                'reference_number' => 'REL-2026-000001',
                'certificate' => UploadedFile::fake()->create('releve.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $issuedRequest = $request->fresh();
        $this->assertSame('issued', $issuedRequest->status);
        $this->assertSame('REL-2026-000001', $issuedRequest->certificate->reference_number);
        Storage::disk('local')->assertExists($issuedRequest->certificate->document_path);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'student_document_request.issued',
            'auditable_id' => $request->id,
        ]);

        $this->actingAs($fixture['studentUser'])
            ->get(route('student.certificates.download', $issuedRequest->certificate))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get(route('student.certificates.download', $otherCertificate))->assertNotFound();
        $this->get(route('student.documents.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.unread_count', 1)
                ->where('notifications.items.0.title', 'Votre acte est disponible')
            );

        $this->actingAs($admin)
            ->post(route('admin.student-document-requests.refuse', $refusalRequest), [
                'decision_note' => '',
            ])
            ->assertSessionHasErrors('decision_note');
        $this->post(route('admin.student-document-requests.refuse', $refusalRequest), [
            'decision_note' => 'Le dossier doit être complété.',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('audit_events', [
            'action' => 'student_document_request.refused',
            'auditable_id' => $refusalRequest->id,
        ]);

        $this->actingAs($fixture['studentUser'])
            ->get(route('student.documents.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('requests.0.status', 'refused')
                ->where('requests.0.decision_note', 'Le dossier doit être complété.')
                ->where('notifications.unread_count', 2)
            );

        $notifications = $fixture['studentUser']->unreadNotifications()->get();
        $this->actingAs($otherUser)
            ->patch(route('notifications.read', $notifications[0]->id))
            ->assertNotFound();
        $this->actingAs($fixture['studentUser'])
            ->patch(route('notifications.read', $notifications[0]->id))
            ->assertRedirect();
        $this->assertNotNull($notifications[0]->fresh()->read_at);
    }

    public function test_only_authorized_scolarite_accounts_can_process_act_requests(): void
    {
        $fixture = $this->fixture();
        $documentRequest = StudentDocumentRequest::create([
            'student_id' => $fixture['student']->id,
            'request_type' => 'Certificat de scolarité',
        ]);
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($teacher)
            ->get(route('admin.student-document-requests.index'))
            ->assertForbidden();
        $this->post(route('admin.student-document-requests.refuse', $documentRequest), [
            'decision_note' => 'Refus non autorisé',
        ])->assertForbidden();
        $this->assertSame('pending', $documentRequest->fresh()->status);
    }

    public function test_new_requests_notify_the_team_and_only_the_assignee_can_process_them(): void
    {
        Notification::fake();
        $fixture = $this->fixture();
        $permission = Permission::query()->firstOrCreate(
            ['name' => 'student_documents.manage'],
            ['label' => 'Gestion des actes étudiants'],
        );
        $registrarRole = Role::query()->firstOrCreate(
            ['name' => 'registrar'],
            ['label' => 'Responsable du service scolarité'],
        );
        $registrarRole->permissions()->syncWithoutDetaching([$permission->id]);
        $firstRegistrar = User::factory()->create([
            'role' => 'registrar',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $firstRegistrar->roles()->attach($registrarRole);
        $secondRegistrar = User::factory()->create([
            'role' => 'registrar',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $secondRegistrar->roles()->attach($registrarRole);
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($fixture['studentUser'])
            ->post(route('student.document-requests.store'), ['request_type' => 'Certificat de scolarité'])
            ->assertRedirect();
        $documentRequest = StudentDocumentRequest::query()->firstOrFail();
        Notification::assertSentTo($firstRegistrar, StudentDocumentRequestNotification::class, fn ($notification) => $notification->toArray($firstRegistrar)['kind'] === 'student_document_request.requested');
        Notification::assertSentTo($secondRegistrar, StudentDocumentRequestNotification::class, fn ($notification) => $notification->toArray($secondRegistrar)['kind'] === 'student_document_request.requested');
        Notification::assertSentTo($admin, StudentDocumentRequestNotification::class, fn ($notification) => $notification->toArray($admin)['kind'] === 'student_document_request.requested');

        $this->actingAs($admin)
            ->post(route('admin.student-document-requests.assign', $documentRequest), ['assigned_to' => $firstRegistrar->id])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame($firstRegistrar->id, $documentRequest->fresh()->assigned_to);
        Notification::assertSentTo($firstRegistrar, StudentDocumentRequestNotification::class, fn ($notification) => $notification->toArray($firstRegistrar)['kind'] === 'student_document_request.assigned');
        $this->assertDatabaseHas('audit_events', [
            'action' => 'student_document_request.assigned',
            'auditable_id' => $documentRequest->id,
        ]);

        $this->actingAs($secondRegistrar)
            ->post(route('admin.student-document-requests.refuse', $documentRequest), ['decision_note' => 'Refus non autorisé'])
            ->assertForbidden();
        $this->assertSame('pending', $documentRequest->fresh()->status);

        $this->actingAs($firstRegistrar)
            ->post(route('admin.student-document-requests.refuse', $documentRequest), ['decision_note' => 'Dossier incomplet'])
            ->assertRedirect();
        Notification::assertSentTo($fixture['studentUser'], StudentDocumentRequestNotification::class, fn ($notification) => $notification->toArray($fixture['studentUser'])['kind'] === 'student_document_request.refused');
    }
}
