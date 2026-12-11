<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Notifications\AccountPasswordResetNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentGuardianTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Department $department;
    private Faculty $faculty;
    private Program $program;
    private AcademicYear $year;

    // Prépare un administrateur et une structure académique minimale.
    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $campus = Campus::create(['code' => 'CAMP-GRD', 'name' => 'Campus parents']);
        $this->faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'F-GRD', 'name' => 'Faculté parents']);
        $this->department = Department::create(['faculty_id' => $this->faculty->id, 'code' => 'D-GRD', 'name' => 'Département parents']);
        $this->program = Program::create(['department_id' => $this->department->id, 'code' => 'LIC-GRD', 'name' => 'Licence parents', 'degree_level' => 'LICENCE', 'duration_years' => 3]);
        $this->year = AcademicYear::create(['name' => '2026-2027', 'code' => 'AY-GRD', 'start_date' => '2026-09-01', 'end_date' => '2027-07-31', 'is_current' => true]);
    }

    // Date de naissance d'un étudiant majeur / mineur, relative à aujourd'hui.
    private function adultBirthDate(): string
    {
        return now()->subYears(25)->toDateString();
    }

    private function minorBirthDate(): string
    {
        return now()->subYears(16)->toDateString();
    }

    // Crée un étudiant complet (compte, dossier, inscription) avec la date de naissance voulue.
    private function makeStudent(string $birthDate, string $suffix): Student
    {
        $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'department_id' => $this->department->id,
            'registration_number' => 'GRD-'.$suffix,
            'first_name' => 'Étudiant',
            'last_name' => $suffix,
            'email' => $studentUser->email,
            'gender' => 'F',
            'birth_date' => $birthDate,
            'status' => 'active',
        ]);
        Enrollment::create([
            'student_id' => $student->id,
            'faculty_id' => $this->faculty->id,
            'program_id' => $this->program->id,
            'academic_year_id' => $this->year->id,
            'level' => 'L1',
            'status' => 'active',
            'administrative_status' => 'active',
            'pedagogical_status' => 'active',
        ]);

        return $student;
    }

    // Données valides pour rattacher un parent, modifiables selon le scénario.
    private function linkPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aissatou Barry',
            'email' => 'aissatou.barry@demo-univ.test',
            'relationship' => 'mother',
        ], $overrides);
    }

    private function makeGuardianUser(string $email = 'parent.modele@demo-univ.test'): User
    {
        return User::factory()->create(['role' => 'parent', 'email' => $email, 'is_active' => true, 'must_change_password' => false]);
    }

     // Crée un chef de département dans le périmètre indiqué, par la route d'administration comme le fait l'application.
    private function makeDepartmentHead(Department $department, string $email = 'chef.dept@demo-univ.test'): User
    {
        $this->seed(RolePermissionSeeder::class);
        Notification::fake();

        $this->actingAs($this->admin)->post(route('admin.scopes.store'), [
            'name' => 'Chef de département',
            'email' => $email,
            'department_id' => $department->id,
        ])->assertSessionHasNoErrors();

        $head = User::where('email', $email)->firstOrFail();
        $head->forceFill(['must_change_password' => false, 'email_verified_at' => now()])->save();

        return $head;
    }

    // Vérifie qu'un étudiant majeur donne lui-même son consentement et que seuls les droits accordés sont actifs.
    public function test_adult_student_consent_is_recorded_as_given_by_the_student(): void
    {
        Notification::fake();
        $student = $this->makeStudent($this->adultBirthDate(), 'ADULTE');

        $this->actingAs($this->admin)->post(route('admin.students.guardians.store', $student), $this->linkPayload([
            'can_view_grades' => true,
            'consent_received' => true,
            'consent_reference' => 'FORM-001',
        ]))->assertSessionHasNoErrors();

        $guardian = User::where('email', 'aissatou.barry@demo-univ.test')->firstOrFail();
        $this->assertSame('parent', $guardian->role);
        $this->assertTrue((bool) $guardian->must_change_password);
        Notification::assertSentTo($guardian, AccountPasswordResetNotification::class);

        $link = StudentGuardian::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertSame('student', $link->consent_given_by);
        $this->assertSame($this->admin->id, (int) $link->consent_recorded_by);
        $this->assertSame('FORM-001', $link->consent_reference);
        $this->assertTrue($link->allows('grades'));
        $this->assertFalse($link->allows('payments'));
        $this->assertFalse($link->allows('documents'));
        $this->assertDatabaseHas('audit_events', ['action' => 'student.guardian_linked', 'auditable_id' => $student->id]);
    }

    // Vérifie qu'un étudiant mineur voit son consentement donné par le parent.
    public function test_minor_student_consent_is_recorded_as_given_by_the_guardian(): void
    {
        Notification::fake();
        $student = $this->makeStudent($this->minorBirthDate(), 'MINEUR');

        $this->actingAs($this->admin)->post(route('admin.students.guardians.store', $student), $this->linkPayload([
            'can_view_payments' => true,
            'consent_received' => true,
            'consent_reference' => 'FORM-002',
        ]))->assertSessionHasNoErrors();

        $link = StudentGuardian::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertSame('guardian', $link->consent_given_by);
        $this->assertTrue($link->allows('payments'));
    }

    // Vérifie que sans consentement aucun droit n'est effectif, même coché.
    public function test_rights_have_no_effect_without_consent(): void
    {
        Notification::fake();
        $student = $this->makeStudent($this->adultBirthDate(), 'SANSCONS');

        $this->actingAs($this->admin)->post(route('admin.students.guardians.store', $student), $this->linkPayload([
            'can_view_grades' => true,
            'can_view_payments' => true,
            'can_view_documents' => true,
        ]))->assertSessionHasNoErrors();

        $link = StudentGuardian::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertSame('pending', $link->consentStatus());
        foreach (StudentGuardian::RIGHTS as $right) {
            $this->assertFalse($link->allows($right), "Le droit {$right} ne doit pas être actif sans consentement.");
        }
    }

    // Vérifie que tous les droits sont désactivés quand on n'en coche aucun.
    public function test_all_rights_are_off_by_default(): void
    {
        Notification::fake();
        $student = $this->makeStudent($this->adultBirthDate(), 'DEFAUT');

        $this->actingAs($this->admin)->post(route('admin.students.guardians.store', $student), $this->linkPayload([
            'consent_received' => true,
            'consent_reference' => 'FORM-003',
        ]))->assertSessionHasNoErrors();

        $link = StudentGuardian::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertFalse($link->can_view_grades);
        $this->assertFalse($link->can_view_payments);
        $this->assertFalse($link->can_view_documents);
    }

    // Vérifie que le consentement donné par un parent devient caduc quand l'étudiant est majeur.
    public function test_guardian_consent_expires_when_the_student_is_an_adult(): void
    {
        $adult = $this->makeStudent($this->adultBirthDate(), 'DEVENU');
        $minor = $this->makeStudent($this->minorBirthDate(), 'ENCORE');
        $guardian = $this->makeGuardianUser();

        $attributes = ['guardian_user_id' => $guardian->id, 'relationship' => 'father', 'can_view_grades' => true, 'consent_given_by' => 'guardian', 'consent_recorded_at' => now()];
        $adultLink = StudentGuardian::create($attributes + ['student_id' => $adult->id]);
        $minorLink = StudentGuardian::create($attributes + ['student_id' => $minor->id]);

        $this->assertSame('expired', $adultLink->consentStatus());
        $this->assertFalse($adultLink->allows('grades'));
        $this->assertSame('valid', $minorLink->consentStatus());
        $this->assertTrue($minorLink->allows('grades'));
    }

    // Vérifie qu'une adresse appartenant à un compte non parent est refusée.
    public function test_email_of_a_non_parent_account_is_rejected(): void
    {
        Notification::fake();
        $student = $this->makeStudent($this->adultBirthDate(), 'AUTRE');
        User::factory()->create(['role' => 'teacher', 'email' => 'prof@demo-univ.test', 'is_active' => true, 'must_change_password' => false]);

        $this->actingAs($this->admin)->post(route('admin.students.guardians.store', $student), $this->linkPayload(['email' => 'prof@demo-univ.test']))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('student_guardians', 0);
    }

    // Vérifie qu'un même parent ne peut pas être rattaché deux fois au même étudiant.
    public function test_same_guardian_cannot_be_linked_twice(): void
    {
        Notification::fake();
        $student = $this->makeStudent($this->adultBirthDate(), 'DOUBLON');

        $this->actingAs($this->admin)->post(route('admin.students.guardians.store', $student), $this->linkPayload())->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.students.guardians.store', $student), $this->linkPayload())->assertSessionHasErrors('email');

        $this->assertDatabaseCount('student_guardians', 1);
    }

    // Vérifie qu'un consentement annoncé sans référence est refusé et ne crée aucun compte.
    public function test_consent_without_reference_is_rejected_and_creates_nothing(): void
    {
        Notification::fake();
        $student = $this->makeStudent($this->adultBirthDate(), 'SANSREF');

        $this->actingAs($this->admin)->post(route('admin.students.guardians.store', $student), $this->linkPayload(['consent_received' => true]))
            ->assertSessionHasErrors('consent_reference');

        $this->assertDatabaseCount('student_guardians', 0);
        $this->assertFalse(User::where('email', 'aissatou.barry@demo-univ.test')->exists());
    }

    // Vérifie que la révocation coupe les droits et qu'un nouveau rattachement repart sans ancien consentement.
    public function test_revoked_link_can_be_relinked_without_keeping_the_old_consent(): void
    {
        Notification::fake();
        $student = $this->makeStudent($this->adultBirthDate(), 'REVOQUE');

        $this->actingAs($this->admin)->post(route('admin.students.guardians.store', $student), $this->linkPayload([
            'can_view_grades' => true,
            'consent_received' => true,
            'consent_reference' => 'FORM-010',
        ]))->assertSessionHasNoErrors();
        $link = StudentGuardian::firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.students.guardians.revoke', [$student, $link]))->assertSessionHasNoErrors();
        $this->assertNotNull($link->fresh()->revoked_at);
        $this->assertFalse($link->fresh()->allows('grades'));

        $this->actingAs($this->admin)->post(route('admin.students.guardians.store', $student), $this->linkPayload(['relationship' => 'father']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('student_guardians', 1);
        $relinked = $link->fresh();
        $this->assertNull($relinked->revoked_at);
        $this->assertNull($relinked->consent_recorded_at);
        $this->assertSame('father', $relinked->relationship);
        $this->assertFalse($relinked->can_view_grades);
        $this->assertSame('pending', $relinked->consentStatus());
    }

    // Vérifie qu'on enregistre le consentement d'un lien en attente et que la référence est obligatoire.
    public function test_consent_can_be_recorded_later_and_requires_a_reference(): void
    {
        $student = $this->makeStudent($this->minorBirthDate(), 'PLUSTARD');
        $link = StudentGuardian::create(['guardian_user_id' => $this->makeGuardianUser()->id, 'student_id' => $student->id, 'relationship' => 'mother']);

        $this->actingAs($this->admin)->post(route('admin.students.guardians.consent', [$student, $link]), [])
            ->assertSessionHasErrors('consent_reference');
        $this->assertNull($link->fresh()->consent_recorded_at);

        $this->actingAs($this->admin)->post(route('admin.students.guardians.consent', [$student, $link]), ['consent_reference' => 'FORM-020'])
            ->assertSessionHasNoErrors();
        $this->assertSame('guardian', $link->fresh()->consent_given_by);
        $this->assertSame('valid', $link->fresh()->consentStatus());
    }

    // Vérifie la modification des droits d'un lien existant.
    public function test_rights_of_an_existing_link_can_be_updated(): void
    {
        $student = $this->makeStudent($this->adultBirthDate(), 'DROITS');
        $link = StudentGuardian::create(['guardian_user_id' => $this->makeGuardianUser()->id, 'student_id' => $student->id, 'relationship' => 'mother']);

        $this->actingAs($this->admin)->patch(route('admin.students.guardians.update', [$student, $link]), [
            'can_view_grades' => 1,
            'can_view_payments' => 0,
            'can_view_documents' => 1,
        ])->assertSessionHasNoErrors();

        $link->refresh();
        $this->assertTrue($link->can_view_grades);
        $this->assertFalse($link->can_view_payments);
        $this->assertTrue($link->can_view_documents);
        $this->assertDatabaseHas('audit_events', ['action' => 'student.guardian_rights_changed', 'auditable_id' => $student->id]);
    }

    // Vérifie qu'un lien d'un autre étudiant ne peut pas être manipulé via l'URL d'un étudiant différent.
    public function test_link_of_another_student_cannot_be_revoked_through_a_different_student_url(): void
    {
        $studentA = $this->makeStudent($this->adultBirthDate(), 'A');
        $studentB = $this->makeStudent($this->adultBirthDate(), 'B');
        $link = StudentGuardian::create(['guardian_user_id' => $this->makeGuardianUser()->id, 'student_id' => $studentA->id, 'relationship' => 'mother']);

        $this->actingAs($this->admin)->post(route('admin.students.guardians.revoke', [$studentB, $link]))->assertNotFound();

        $this->assertNull($link->fresh()->revoked_at);
    }

    // Vérifie qu'un compte sans la permission de gérer les étudiants est refusé.
    public function test_user_without_students_manage_permission_is_forbidden(): void
    {
        Notification::fake();
        $student = $this->makeStudent($this->adultBirthDate(), 'INTERDIT');
        $finance = User::factory()->create(['role' => 'finance', 'is_active' => true, 'must_change_password' => false]);
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs($finance)->post(route('admin.students.guardians.store', $student), $this->linkPayload())->assertForbidden();

        $this->assertDatabaseCount('student_guardians', 0);
        $this->assertFalse(User::where('email', 'aissatou.barry@demo-univ.test')->exists());
    }

    // Vérifie que la fiche expose les parents à un administrateur, mais pas aux comptes qui ne peuvent pas les gérer.
    public function test_student_file_exposes_guardians_only_to_accounts_that_can_manage_them(): void
    {
        $student = $this->makeStudent($this->adultBirthDate(), 'FICHE');
        StudentGuardian::create(['guardian_user_id' => $this->makeGuardianUser()->id, 'student_id' => $student->id, 'relationship' => 'father']);
        $finance = User::factory()->create(['role' => 'finance', 'is_active' => true, 'must_change_password' => false]);
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs($this->admin)->get(route('admin.students.show', $student))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Students/Show')
                ->where('canManageGuardians', true)
                ->where('studentIsMinor', false)
                ->has('guardianLinks', 1)
                ->where('guardianLinks.0.consent_status', 'pending'));

        $this->actingAs($finance)->get(route('admin.students.show', $student))
            ->assertInertia(fn (Assert $page) => $page
                ->where('canManageGuardians', false)
                ->has('guardianLinks', 0));
    }

    // Vérifie qu'un chef de département de la filière voit la fiche, mais ni les parents ni la possibilité d'en rattacher.
    public function test_department_head_in_scope_can_view_the_file_but_not_manage_guardians(): void
    {
        $student = $this->makeStudent($this->adultBirthDate(), 'CHEFDEPT');
        StudentGuardian::create(['guardian_user_id' => $this->makeGuardianUser()->id, 'student_id' => $student->id, 'relationship' => 'mother']);
        $head = $this->makeDepartmentHead($this->department);

        $this->actingAs($head)->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Students/Show')
                ->where('canManageGuardians', false)
                ->has('guardianLinks', 0));

        $this->actingAs($head)->post(route('admin.students.guardians.store', $student), $this->linkPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('student_guardians', 1);
        $this->assertFalse(User::where('email', 'aissatou.barry@demo-univ.test')->exists());
    }

    // Vérifie qu'un chef d'un autre département n'accède même pas à la fiche de l'étudiant.
    public function test_department_head_of_another_department_cannot_open_the_file(): void
    {
        $student = $this->makeStudent($this->adultBirthDate(), 'AUTREDEPT');
        $otherDepartment = Department::create(['faculty_id' => $this->faculty->id, 'code' => 'D-GRD2', 'name' => 'Autre département']);
        $otherHead = $this->makeDepartmentHead($otherDepartment, 'autre.chef@demo-univ.test');
        
        $this->assertTrue($otherHead->hasPermission('students.view'), 'Le refus doit venir du périmètre, pas de la permission.');
        $this->actingAs($otherHead)->get(route('admin.students.show', $student))->assertForbidden();
        $this->actingAs($otherHead)->post(route('admin.students.guardians.store', $student), $this->linkPayload())->assertForbidden();
    }
}

