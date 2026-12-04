<?php

// Rôle du fichier : AdmissionManagementTest.php — configuration ou comportement maintenu.

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\AuditEvent;
use App\Models\Campus;
use App\Models\Department;
use App\Models\DepartmentFeeSchedule;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use App\Services\AdmissionDocumentRequirements;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// AdmissionManagementTest encapsule les responsabilités propres à ce composant.
class AdmissionManagementTest extends TestCase
{
    use RefreshDatabase;

    // Crée un utilisateur administrateur actif pour le scénario.
    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    // Crée un programme académique associé à sa structure minimale.
    private function program(string $suffix = ''): Program
    {
        $campus = Campus::create(['code' => 'CAMP-01'.$suffix, 'name' => 'Campus principal'.$suffix]);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'FST'.$suffix, 'name' => 'Sciences'.$suffix]);
        $department = Department::create(['faculty_id' => $faculty->id, 'code' => 'INFO'.$suffix, 'name' => 'Informatique'.$suffix]);

        return Program::create([
            'department_id' => $department->id,
            'code' => 'L1-INFO'.$suffix,
            'name' => 'Licence Informatique'.$suffix,
            'degree_level' => 'LICENCE',
            'duration_years' => 3,
        ]);
    }

    // Enregistre la consultation du dossier et de ses pièces.
    private function markAdmissionViewed(User $user, Admission $admission): void
    {
        AuditEvent::create([
            'actor_id' => $user->id,
            'action' => 'admission.dossier_viewed',
            'auditable_type' => Admission::class,
            'auditable_id' => $admission->id,
        ]);

        foreach ($admission->documents as $document) {
            $this->markDocumentViewed($user, $document);
        }
    }

    // Enregistre la consultation individuelle d'une pièce.
    private function markDocumentViewed(User $user, AdmissionDocument $document): void
    {
        AuditEvent::create([
            'actor_id' => $user->id,
            'action' => 'admission.document_viewed',
            'auditable_type' => AdmissionDocument::class,
            'auditable_id' => $document->id,
        ]);
    }

    // Vérifie que admin can register and decide an admission.
    public function test_admin_can_register_and_decide_an_admission(): void
    {
        $admin = $this->admin();
        $program = $this->program();
        Storage::fake('local');

        $this->actingAs($admin)
            ->get(route('admin.admissions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Admissions/Index'));

        $this->actingAs($admin)->post(route('admin.admissions.store'), [
            'candidate_first_name' => 'Mariam',
            'candidate_last_name' => 'Diallo',
            'email' => 'mariam@example.test',
            'phone' => '+224620000000',
            'birth_date' => '2005-01-15',
            'birth_place' => 'Conakry',
            'desired_program_id' => $program->id,
            'desired_level' => 'L1',
            'documents' => [
                ['document_type' => 'Diplôme/relevé', 'is_required' => false, 'file' => UploadedFile::fake()->create('diplome.pdf', 100, 'application/pdf')],
                ['document_type' => 'Acte de naissance', 'is_required' => false, 'file' => UploadedFile::fake()->create('acte.pdf', 100, 'application/pdf')],
            ],
        ])->assertSessionHasNoErrors();

        $admission = Admission::query()->where('email', 'mariam@example.test')->firstOrFail();
        $this->assertSame(2, $admission->documents()->where('is_required', true)->count());
        $this->markAdmissionViewed($admin, $admission);

        foreach ($admission->documents as $document) {
            $this->actingAs($admin)->patch(route('admin.admissions.documents.verify', $document), [
                'verification_status' => 'verified',
            ])->assertSessionHasNoErrors();
        }

        $this->actingAs($admin)->patch(route('admin.admissions.department-review', $admission), [
            'decision' => 'approved',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('admin.admissions.decide', $admission), [
            'decision' => 'accepted',
            'decision_reason' => 'Dossier complet et conditions remplies.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('admissions', [
            'id' => $admission->id,
            'status' => 'admitted',
            'decision' => 'accepted',
            'decided_by' => $admin->id,
            'department_review_status' => 'approved',
            'department_reviewed_by' => $admin->id,
        ]);
    }

    // Vérifie que admitted candidate can be converted to one student enrollment.
    public function test_admitted_candidate_can_be_converted_to_one_student_enrollment(): void
    {
        $registrar = User::factory()->create([
            'role' => 'registrar',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);
        $program = $this->program();
        $department = $program->department()->firstOrFail();

        $year = AcademicYear::create([
            'name' => '2026-2027',
            'code' => 'AY-2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_current' => true,
        ]);

        DepartmentFeeSchedule::create([
            'department_id' => $department->id,
            'academic_year_id' => $year->id,
            'registration_amount' => 100,
            'registration_due_date' => '2026-09-10',
            'tuition_installment_1_amount' => 300,
            'tuition_installment_1_due_date' => '2026-10-10',
            'tuition_installment_2_amount' => 300,
            'tuition_installment_2_due_date' => '2027-01-10',
            'tuition_installment_3_amount' => 300,
            'tuition_installment_3_due_date' => '2027-04-10',
        ]);

        $admission = Admission::create([
            'candidate_first_name' => 'Mariam',
            'candidate_last_name' => 'Diallo',
            'email' => 'mariam-conversion@example.test',
            'phone' => '+224620000001',
            'birth_date' => '2005-01-15',
            'birth_place' => 'Conakry',
            'desired_program_id' => $program->id,
            'desired_level' => 'L1',
            'status' => 'admitted',
            'decision' => 'accepted',
            'decided_by' => $registrar->id,
            'decided_at' => now(),
            'department_review_status' => 'approved',
            'department_reviewed_by' => $registrar->id,
            'department_reviewed_at' => now(),
        ]);
        foreach (AdmissionDocumentRequirements::DEFAULTS as $documentType) {
            AdmissionDocument::create([
                'admission_id' => $admission->id,
                'document_type' => $documentType,
                'storage_path' => 'private/admissions/'.str_replace('/', '-', $documentType).'.pdf',
                'original_name' => 'document.pdf',
                'is_required' => true,
                'verification_status' => 'verified',
            ]);
        }
        app(AdmissionDocumentRequirements::class)->save([
            ...AdmissionDocumentRequirements::DEFAULTS,
            'Photo d’identité',
        ]);

        $this->actingAs($registrar)
            ->get(route('admin.students.create', ['admission' => $admission->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Students/Create')
                ->where('admission.id', $admission->id)
                ->where('admission.candidate_first_name', 'Mariam'));

        $this->actingAs($registrar)->post(route('admin.students.store'), [
            'admission_id' => $admission->id,
            'first_name' => 'Mariam',
            'last_name' => 'Diallo',
            'email' => 'mariam-conversion@example.test',
            'birth_date' => '2005-01-15',
            'gender' => 'F',
            'department_id' => $department->id,
            'program_id' => $program->id,
            'academic_year_id' => $year->id,
            'level' => 'L1',
        ])->assertSessionHasErrors(['admission_id']);

        Storage::fake('local');
        $this->actingAs($registrar)->post(route('admin.admissions.documents.store', $admission), [
            'document_type' => 'Photo d’identité',
            'file' => UploadedFile::fake()->create('photo.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $photoDocument = $admission->documents()->where('document_type', 'Photo d’identité')->firstOrFail();
        $this->markDocumentViewed($registrar, $photoDocument);
        $this->actingAs($registrar)->patch(route('admin.admissions.documents.verify', $photoDocument), [
            'verification_status' => 'verified',
        ])->assertSessionHasNoErrors();

        $this->actingAs($registrar)->post(route('admin.students.store'), [
            'admission_id' => $admission->id,
            'first_name' => 'Mariam',
            'last_name' => 'Diallo',
            'email' => 'mariam-conversion@example.test',
            'phone' => '+224620000001',
            'birth_date' => '2005-01-15',
            'birth_place' => 'Conakry',
            'nationality' => 'Guinéenne',
            'address' => 'Conakry',
            'gender' => 'F',
            'department_id' => $department->id,
            'program_id' => $program->id,
            'academic_year_id' => $year->id,
            'level' => 'L1',
        ])->assertSessionHasNoErrors();

        $student = Student::query()->where('email', 'mariam-conversion@example.test')->firstOrFail();
        $this->assertDatabaseHas('admissions', ['id' => $admission->id, 'student_id' => $student->id]);
        $this->assertDatabaseHas('enrollments', ['student_id' => $student->id, 'admission_id' => $admission->id]);

        $this->actingAs($registrar)->post(route('admin.students.store'), [
            'admission_id' => $admission->id,
            'first_name' => 'Mariam',
            'last_name' => 'Diallo',
            'email' => 'mariam-second@example.test',
            'birth_date' => '2005-01-15',
            'gender' => 'F',
            'department_id' => $department->id,
            'program_id' => $program->id,
            'academic_year_id' => $year->id,
            'level' => 'L1',
        ])->assertSessionHasErrors(['admission_id']);

        $this->assertSame(1, Enrollment::where('admission_id', $admission->id)->count());
    }

    // Vérifie que acceptance requires all required documents to be verified.
    public function test_acceptance_requires_all_required_documents_to_be_verified(): void
    {
        $admin = $this->admin();
        $program = $this->program();

        $this->actingAs($admin)->post(route('admin.admissions.store'), [
            'candidate_first_name' => 'Fatou',
            'candidate_last_name' => 'Camara',
            'email' => 'fatou@example.test',
            'desired_program_id' => $program->id,
            'desired_level' => 'L1',
        ])->assertSessionHasNoErrors();
        $admission = Admission::query()->where('email', 'fatou@example.test')->firstOrFail();
        $this->markAdmissionViewed($admin, $admission);

        $this->actingAs($admin)->patch(route('admin.admissions.department-review', $admission), [
            'decision' => 'approved',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post(route('admin.admissions.decide', $admission), [
                'decision' => 'accepted',
                'decision_reason' => 'Acceptation demandée.',
            ])
            ->assertSessionHasErrors(['decision']);

        $this->assertDatabaseHas('admissions', [
            'id' => $admission->id,
            'status' => 'processing',
            'decision' => null,
        ]);
    }

    // Vérifie que incomplete admission can receive required documents before acceptance.
    public function test_incomplete_admission_can_receive_required_documents_before_acceptance(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $program = $this->program();
        $admission = Admission::create([
            'candidate_first_name' => 'Aïssatou',
            'candidate_last_name' => 'Bah',
            'email' => 'aissatou@example.test',
            'desired_program_id' => $program->id,
            'desired_level' => 'L1',
            'status' => 'pending',
        ]);
        $requiredDocuments = [...AdmissionDocumentRequirements::DEFAULTS, 'Photo d’identité'];
        app(AdmissionDocumentRequirements::class)->save($requiredDocuments);
        $this->markAdmissionViewed($admin, $admission);

        $this->actingAs($admin)->patch(route('admin.admissions.department-review', $admission), [
            'decision' => 'approved',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post(route('admin.admissions.decide', $admission), ['decision' => 'accepted'])
            ->assertSessionHasErrors('decision');

        foreach ($requiredDocuments as $index => $documentType) {
            $response = $this->actingAs($admin)->post(route('admin.admissions.documents.store', $admission), [
                'document_type' => $documentType,
                'file' => UploadedFile::fake()->create("piece-{$index}.pdf", 100, 'application/pdf'),
            ]);
            $response->assertSessionHasNoErrors();

            $document = $admission->documents()->where('document_type', $documentType)->firstOrFail();
            $this->assertTrue($document->is_required);
            $this->assertSame('pending', $document->verification_status);
            Storage::disk('local')->assertExists($document->storage_path);

            $this->markDocumentViewed($admin, $document);
            $this->actingAs($admin)->patch(route('admin.admissions.documents.verify', $document), [
                'verification_status' => 'verified',
            ])->assertSessionHasNoErrors();

            $signedUrl = URL::temporarySignedRoute(
                'admin.admissions.documents.file',
                now()->addMinute(),
                ['document' => $document->id],
                false,
            );
            $this->actingAs($admin)
                ->get(route('admin.admissions.documents.file', $document))
                ->assertForbidden();
            $this->actingAs($admin)->get($signedUrl)->assertOk();
        }

        $this->markAdmissionViewed($admin, $admission);
        $this->actingAs($admin)
            ->post(route('admin.admissions.decide', $admission), ['decision' => 'accepted'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('admissions', ['id' => $admission->id, 'status' => 'admitted']);
    }

    // Vérifie que each responsible must view the dossier and every document before deciding.
    public function test_each_responsible_must_view_the_dossier_and_every_document_before_deciding(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $registrar = User::factory()->create([
            'role' => 'registrar',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);
        $program = $this->program();
        $admission = Admission::create([
            'candidate_first_name' => 'Kadiatou',
            'candidate_last_name' => 'Diallo',
            'email' => 'kadiatou-review@example.test',
            'desired_program_id' => $program->id,
            'desired_level' => 'L1',
            'status' => 'pending',
        ]);

        foreach (AdmissionDocumentRequirements::DEFAULTS as $documentType) {
            $path = 'private/admissions/'.str_replace('/', '-', $documentType).'.pdf';
            Storage::disk('local')->put($path, 'document-content');
            AdmissionDocument::create([
                'admission_id' => $admission->id,
                'document_type' => $documentType,
                'storage_path' => $path,
                'original_name' => 'document.pdf',
                'is_required' => true,
                'verification_status' => 'verified',
            ]);
        }

        $documents = $admission->documents()->get();
        $firstDocument = $documents->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.admissions.documents.verify', $firstDocument), ['verification_status' => 'rejected'])
            ->assertSessionHasErrors('verification_status');

        $this->actingAs($admin)
            ->patch(route('admin.admissions.department-review', $admission), ['decision' => 'approved'])
            ->assertSessionHasErrors('decision');

        $this->actingAs($admin)
            ->post(route('admin.admissions.viewed', $admission))
            ->assertRedirect();
        $firstDocumentUrl = URL::temporarySignedRoute(
            'admin.admissions.documents.file',
            now()->addMinute(),
            ['document' => $firstDocument->id],
            false,
        );
        $this->actingAs($admin)->get($firstDocumentUrl)->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.admissions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('admissions.data.0.review_complete_by_user', false));
        $this->assertDatabaseHas('audit_events', [
            'action' => 'admission.document_viewed',
            'actor_id' => $admin->id,
            'auditable_id' => $firstDocument->id,
        ]);
        $this->actingAs($admin)
            ->patch(route('admin.admissions.department-review', $admission), ['decision' => 'approved'])
            ->assertSessionHasErrors('decision');

        foreach ($documents->skip(1) as $document) {
            $signedUrl = URL::temporarySignedRoute(
                'admin.admissions.documents.file',
                now()->addMinute(),
                ['document' => $document->id],
                false,
            );
            $this->actingAs($admin)->get($signedUrl)->assertOk();
        }

        $this->actingAs($admin)
            ->patch(route('admin.admissions.department-review', $admission), ['decision' => 'approved'])
            ->assertSessionHasNoErrors();

        $this->actingAs($registrar)
            ->post(route('admin.admissions.viewed', $admission))
            ->assertRedirect();
        $this->actingAs($registrar)
            ->post(route('admin.admissions.decide', $admission), ['decision' => 'accepted'])
            ->assertSessionHasErrors('decision');

        foreach ($documents as $document) {
            $signedUrl = URL::temporarySignedRoute(
                'admin.admissions.documents.file',
                now()->addMinute(),
                ['document' => $document->id],
                false,
            );
            $this->actingAs($registrar)->get($signedUrl)->assertOk();
        }

        $this->actingAs($registrar)
            ->get(route('admin.admissions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('admissions.data.0.review_complete_by_user', true));
        $this->actingAs($registrar)
            ->post(route('admin.admissions.decide', $admission), ['decision' => 'accepted'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('admissions', ['id' => $admission->id, 'status' => 'admitted']);
    }

    // Vérifie que department head reviews only its department before registrar final decision.
    public function test_department_head_reviews_only_its_department_before_registrar_final_decision(): void
    {
        $departmentProgram = $this->program('-A');
        $otherProgram = $this->program('-B');
        $departmentHead = User::factory()->create([
            'role' => 'department_head',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $registrar = User::factory()->create([
            'role' => 'registrar',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);
        $departmentHead->scopeAssignments()->create([
            'scope_type' => 'department',
            'scope_id' => $departmentProgram->department_id,
        ]);
        $admission = Admission::create([
            'candidate_first_name' => 'Aminata',
            'candidate_last_name' => 'Barry',
            'email' => 'aminata-review@example.test',
            'desired_program_id' => $departmentProgram->id,
            'desired_level' => 'L1',
            'status' => 'pending',
        ]);
        $outsideAdmission = Admission::create([
            'candidate_first_name' => 'Mamadou',
            'candidate_last_name' => 'Diallo',
            'email' => 'mamadou-outside@example.test',
            'desired_program_id' => $otherProgram->id,
            'desired_level' => 'L1',
            'status' => 'pending',
        ]);
        foreach (AdmissionDocumentRequirements::DEFAULTS as $documentType) {
            AdmissionDocument::create([
                'admission_id' => $admission->id,
                'document_type' => $documentType,
                'storage_path' => 'private/admissions/'.str_replace('/', '-', $documentType).'.pdf',
                'original_name' => 'document.pdf',
                'is_required' => true,
                'verification_status' => 'verified',
            ]);
        }
        $this->markAdmissionViewed($departmentHead, $admission);

        $this->actingAs($departmentHead)
            ->get(route('admin.admissions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('admissions.data', 1)
                ->where('admissions.data.0.id', $admission->id)
                ->where('canReviewDepartment', true)
                ->where('canManageAdmissions', false));

        $this->actingAs($registrar)
            ->patch(route('admin.admissions.department-review', $admission), ['decision' => 'approved'])
            ->assertForbidden();
        $this->actingAs($departmentHead)
            ->patch(route('admin.admissions.department-review', $outsideAdmission), ['decision' => 'approved'])
            ->assertForbidden();
        $this->actingAs($departmentHead)
            ->post(route('admin.admissions.decide', $admission), ['decision' => 'accepted'])
            ->assertForbidden();
        $this->actingAs($registrar)
            ->post(route('admin.admissions.decide', $admission), ['decision' => 'accepted'])
            ->assertSessionHasErrors('decision');

        $this->actingAs($departmentHead)
            ->patch(route('admin.admissions.department-review', $admission), ['decision' => 'approved'])
            ->assertSessionHasNoErrors();
        $this->markAdmissionViewed($registrar, $admission);
        $this->actingAs($registrar)
            ->post(route('admin.admissions.decide', $admission), [
                'decision' => 'accepted',
                'decision_reason' => 'Dossier validé par les deux niveaux.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('admissions', [
            'id' => $admission->id,
            'status' => 'admitted',
            'department_review_status' => 'approved',
            'department_reviewed_by' => $departmentHead->id,
            'decision' => 'accepted',
            'decided_by' => $registrar->id,
        ]);
    }

    // Vérifie que department rejection requires a reason and is final.
    public function test_department_rejection_requires_a_reason_and_is_final(): void
    {
        $program = $this->program();
        $departmentHead = User::factory()->create([
            'role' => 'department_head',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $registrar = User::factory()->create([
            'role' => 'registrar',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);
        $departmentHead->scopeAssignments()->create([
            'scope_type' => 'department',
            'scope_id' => $program->department_id,
        ]);
        $admission = Admission::create([
            'candidate_first_name' => 'Mariam',
            'candidate_last_name' => 'Camara',
            'email' => 'mariam-rejected@example.test',
            'desired_program_id' => $program->id,
            'desired_level' => 'L1',
            'status' => 'pending',
        ]);
        $this->markAdmissionViewed($departmentHead, $admission);

        $this->actingAs($departmentHead)
            ->patch(route('admin.admissions.department-review', $admission), ['decision' => 'rejected'])
            ->assertSessionHasErrors('decision_reason');
        $this->actingAs($departmentHead)
            ->patch(route('admin.admissions.department-review', $admission), [
                'decision' => 'rejected',
                'decision_reason' => 'Les conditions académiques ne sont pas remplies.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('admissions', [
            'id' => $admission->id,
            'status' => 'rejected',
            'decision' => 'rejected',
            'decision_reason' => 'Les conditions académiques ne sont pas remplies.',
            'department_review_status' => 'rejected',
        ]);
        $this->actingAs($registrar)
            ->post(route('admin.admissions.decide', $admission), [
                'decision' => 'accepted',
                'decision_reason' => 'Nouvelle décision.',
            ])
            ->assertSessionHasErrors('decision');
    }

    // Vérifie que new admission requires a program for department routing.
    public function test_new_admission_requires_a_program_for_department_routing(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.admissions.store'), [
                'candidate_first_name' => 'Binta',
                'candidate_last_name' => 'Diallo',
                'email' => 'binta-no-program@example.test',
            ])
            ->assertSessionHasErrors('desired_program_id');
    }

    // Vérifie que non admin cannot access admissions.
    public function test_non_admin_cannot_access_admissions(): void
    {
        $student = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
        $admission = Admission::create([
            'candidate_first_name' => 'Mamadou',
            'candidate_last_name' => 'Bah',
            'email' => 'mamadou-protected@example.test',
            'desired_program_id' => $this->program()->id,
            'status' => 'pending',
        ]);

        $this->actingAs($student)
            ->get(route('admin.admissions.index'))
            ->assertForbidden();
        $this->actingAs($student)
            ->post(route('admin.admissions.viewed', $admission))
            ->assertForbidden();
    }
}
