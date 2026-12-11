<?php

namespace Tests\Feature\Guardian;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use App\Models\CourseUnit;
use App\Models\Grade;
use App\Models\Subject;
use App\Models\Payment;
use App\Models\StudentFee;
use App\Models\AuditEvent;

class GuardianPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;
    private Department $department;
    private Faculty $faculty;
    private Program $program;
    private AcademicYear $year;

    // Prépare un agent de scolarité et une structure académique minimale.
    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $campus = Campus::create(['code' => 'CAMP-PRT', 'name' => 'Campus portail parent']);
        $this->faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'F-PRT', 'name' => 'Faculté portail parent']);
        $this->department = Department::create(['faculty_id' => $this->faculty->id, 'code' => 'D-PRT', 'name' => 'Département portail parent']);
        $this->program = Program::create(['department_id' => $this->department->id, 'code' => 'LIC-PRT', 'name' => 'Licence portail parent', 'degree_level' => 'LICENCE', 'duration_years' => 3]);
        $this->year = AcademicYear::create(['name' => '2026-2027', 'code' => 'AY-PRT', 'start_date' => '2026-09-01', 'end_date' => '2027-07-31', 'is_current' => true]);
    }

    // Crée un étudiant complet, majeur par défaut.
    private function makeStudent(string $suffix, ?string $birthDate = null): Student
    {
        $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'department_id' => $this->department->id,
            'registration_number' => 'PRT-'.$suffix,
            'first_name' => 'Étudiant',
            'last_name' => $suffix,
            'email' => $studentUser->email,
            'phone' => '620000000',
            'gender' => 'F',
            'birth_date' => $birthDate ?? now()->subYears(25)->toDateString(),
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

    private function makeParent(string $email = 'parent.portail@demo-univ.test'): User
    {
        return User::factory()->create(['role' => 'parent', 'email' => $email, 'is_active' => true, 'must_change_password' => false]);
    }

    // Crée un lien; avec consentement, il est enregistré comme le fait l'application.
    private function link(User $parent, Student $student, bool $consent = true, array $rights = []): StudentGuardian
    {
        $link = StudentGuardian::create(array_merge([
            'guardian_user_id' => $parent->id,
            'student_id' => $student->id,
            'relationship' => 'mother',
        ], $rights));

        if ($consent) {
            $link->setRelation('student', $student);
            $link->recordConsent($this->agent, 'REF-PORTAIL');
        }

        return $link;
    }

    // Crée une note pour l'étudiant; publiée, elle porte le statut et la date de publication.
    private function makeGrade(Student $student, string $label, float $score, bool $published): Grade
    {
        $unit = CourseUnit::firstOrCreate(
            ['code' => 'UE-PRT'],
            ['faculty_id' => $this->faculty->id, 'name' => 'UE portail', 'credits' => 3]
        );
        $subject = Subject::firstOrCreate(
            ['code' => 'ECUE-PRT'],
            ['course_unit_id' => $unit->id, 'department_id' => $this->department->id, 'name' => 'Matière portail', 'coefficient' => 1]
        );

        $grade = Grade::create([
            'enrollment_id' => $student->enrollments()->firstOrFail()->id,
            'subject_id' => $subject->id,
            'assessment_id' => null,
            'assessment_label' => $label,
            'score' => $score,
            'type' => 'cc',
            'entered_by' => $this->agent->id,
        ]);

        if ($published) {
            $grade->forceFill(['status' => 'published', 'published_at' => now()])->save();
        }

        return $grade;
    }

    // Crée un frais de scolarité pour l'étudiant, avec une échéance future.
    private function makeFee(Student $student, float $amount, string $title = 'Frais de scolarité'): StudentFee
    {
        return StudentFee::create([
            'enrollment_id' => $student->enrollments()->firstOrFail()->id,
            'title' => $title,
            'fee_type' => 'tuition',
            'amount' => $amount,
            'due_date' => today()->addDays(30)->toDateString(),
        ]);
    }

    // Crée un paiement avec le statut voulu, en renseignant les champs d'annulation ou de remboursement comme le fait la finance.
    private function makePayment(StudentFee $fee, string $reference, float $amount, string $status): Payment
    {
        $attributes = [
            'student_fee_id' => $fee->id,
            'reference_number' => $reference,
            'amount' => $amount,
            'payment_method' => 'cash',
            'paid_at' => now(),
            'recorded_by' => $this->agent->id,
            'status' => $status,
        ];

        if ($status === 'cancelled') {
            $attributes += ['cancelled_at' => now(), 'cancelled_by' => $this->agent->id, 'cancellation_reason' => 'Erreur de caisse'];
        }
        if ($status === 'refunded') {
            $attributes += ['refunded_at' => now(), 'refunded_by' => $this->agent->id, 'refund_reason' => 'Désistement', 'refund_reference' => 'REF-SECRET'];
        }

        return Payment::create($attributes);
    }

    // Vérifie que le tableau de bord ne liste que les étudiants avec consentement valide, signale les accès en attente et masque les liens révoqués.
    public function test_dashboard_lists_only_students_with_a_valid_consent(): void
    {
        $parent = $this->makeParent();
        $valid = $this->makeStudent('VALIDE');
        $waiting = $this->makeStudent('ATTENTE');
        $revoked = $this->makeStudent('REVOQUE');
        $this->makeStudent('INCONNU');

        $this->link($parent, $valid);
        $this->link($parent, $waiting, false);
        $this->link($parent, $revoked)->revoke($this->agent);

        $this->actingAs($parent)->get(route('parent.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Parent/Dashboard')
                ->has('students', 1)
                ->where('students.0.id', $valid->id)
                ->has('pending', 1)
                ->where('pending.0.status', 'pending'));
    }

    // Vérifie qu'un parent ne peut pas ouvrir un étudiant sans lien avec lui, et que la réponse ne révèle pas son existence.
    public function test_parent_cannot_open_an_unlinked_student(): void
    {
        $parent = $this->makeParent();
        $other = $this->makeStudent('AUTRE');

        $this->actingAs($parent)->get(route('parent.children.show', $other))->assertNotFound();
        $this->actingAs($parent)->get(route('parent.children.show', 999999))->assertNotFound();
    }

    // Vérifie qu'un parent d'un autre étudiant ne voit pas le dossier d'une autre famille.
    public function test_parent_cannot_open_the_student_of_another_family(): void
    {
        $parentA = $this->makeParent('parent.a@demo-univ.test');
        $parentB = $this->makeParent('parent.b@demo-univ.test');
        $studentA = $this->makeStudent('FAMILLEA');
        $studentB = $this->makeStudent('FAMILLEB');
        $this->link($parentA, $studentA, true, ['can_view_grades' => true]);
        $this->link($parentB, $studentB, true, ['can_view_grades' => true]);

        $this->actingAs($parentA)->get(route('parent.children.show', $studentB))->assertNotFound();
    }

    // Vérifie qu'un lien sans consentement, caduc ou révoqué est refusé en 403.
    public function test_pending_expired_or_revoked_links_are_forbidden(): void
    {
        $parent = $this->makeParent();

        $pending = $this->makeStudent('PENDING');
        $this->link($parent, $pending, false, ['can_view_grades' => true]);
        $this->actingAs($parent)->get(route('parent.children.show', $pending))->assertForbidden();

        $adult = $this->makeStudent('MAJEUR');
        StudentGuardian::create([
            'guardian_user_id' => $parent->id, 'student_id' => $adult->id, 'relationship' => 'father',
            'can_view_grades' => true, 'consent_given_by' => 'guardian', 'consent_recorded_at' => now(),
        ]);
        $this->actingAs($parent)->get(route('parent.children.show', $adult))->assertForbidden();

        $revoked = $this->makeStudent('REVOQUE');
        $this->link($parent, $revoked, true, ['can_view_grades' => true])->revoke($this->agent);
        $this->actingAs($parent)->get(route('parent.children.show', $revoked))->assertForbidden();
    }

    // Vérifie que sans aucun droit, rien n'est envoyé hormis l'identité de base, sans e-mail, téléphone ni date de naissance.
    public function test_valid_consent_without_rights_exposes_only_basic_identity(): void
    {
        $parent = $this->makeParent();
        $student = $this->makeStudent('BASE');
        $this->link($parent, $student);

        $this->actingAs($parent)->get(route('parent.children.show', $student))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Parent/Child/Show')
                ->where('child.id', $student->id)
                ->where('grades', null)
                ->where('finance', null)
                ->where('certificates', null)
                ->where('child.rights.grades', false)
                ->missing('child.email')
                ->missing('child.phone')
                ->missing('child.birth_date'));
    }

    // Vérifie que chaque droit n'ouvre que sa propre section.
    public function test_each_right_unlocks_only_its_own_section(): void
    {
        $parent = $this->makeParent();
        $student = $this->makeStudent('DROITS');
        $this->link($parent, $student, true, ['can_view_grades' => true]);

        $this->actingAs($parent)->get(route('parent.children.show', $student))
            ->assertInertia(fn (Assert $page) => $page
                ->has('grades', 0)
                ->where('finance', null)
                ->where('certificates', null));

        StudentGuardian::query()->update(['can_view_grades' => false, 'can_view_payments' => true, 'can_view_documents' => true]);

        $this->actingAs($parent)->get(route('parent.children.show', $student))
            ->assertInertia(fn (Assert $page) => $page
                ->where('grades', null)
                ->has('finance.fees', 0)
                ->has('certificates', 0));
    }

    // Vérifie que les autres rôles et les visiteurs n'ont pas accès au portail parent.
    public function test_only_parent_accounts_can_use_the_parent_portal(): void
    {
        $student = $this->makeStudent('ROLE');

        $this->actingAs($student->user)->get(route('parent.dashboard'))->assertForbidden();
        $this->actingAs($this->agent)->get(route('parent.dashboard'))->assertForbidden();

        auth()->logout();
        $this->get(route('parent.dashboard'))->assertRedirect(route('login'));
    }

    // Vérifie qu'un parent ne voit que les notes publiées de son étudiant, ni les brouillons ni les notes d'un autre étudiant.
    public function test_parent_sees_only_published_grades_of_the_linked_student(): void
    {
        $parent = $this->makeParent();
        $student = $this->makeStudent('NOTES');
        $other = $this->makeStudent('VOISIN');
        $this->link($parent, $student, true, ['can_view_grades' => true]);

        $this->makeGrade($student, 'Examen publié', 8, true);
        $this->makeGrade($student, 'Brouillon invisible', 7, false);
        $this->makeGrade($other, 'Note du voisin', 9, true);

        $this->actingAs($parent)->get(route('parent.children.show', $student))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('grades', 1)
                ->where('grades.0.assessment_label', 'Examen publié'));
    }

    // Vérifie que le parent ne voit que les paiements confirmés, que les soldes les ignorent les annulés et remboursés, et qu'aucun détail interne ne fuit.
    public function test_parent_finance_ignores_cancelled_and_refunded_payments_and_hides_internal_details(): void
    {
        $parent = $this->makeParent();
        $student = $this->makeStudent('PAIEMENTS');
        $this->link($parent, $student, true, ['can_view_payments' => true]);

        $fee = $this->makeFee($student, 100);
        $this->makePayment($fee, 'PRT-OK', 40, 'confirmed');
        $this->makePayment($fee, 'PRT-CANCELLED', 30, 'cancelled');
        $this->makePayment($fee, 'PRT-REFUNDED', 20, 'refunded');

        $this->actingAs($parent)->get(route('parent.children.show', $student))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('finance.fees', 1)
                ->has('finance.fees.0.payments', 1)
                ->where('finance.fees.0.payments.0.amount', fn ($amount) => (float) $amount === 40.0)
                ->missing('finance.fees.0.payments.0.refund_reference')
                ->missing('finance.fees.0.payments.0.cancellation_reason')
                ->missing('finance.fees.0.payments.0.recorded_by')
                ->where('finance.summary.total_paid', fn ($value) => (float) $value === 40.0)
                ->where('finance.summary.balance', fn ($value) => (float) $value === 60.0));
    }

    // Vérifie que si tous les paiements sont annulés ou remboursés, le parent voit zéro paiement et le solde complet.
    public function test_parent_sees_full_balance_when_every_payment_was_cancelled_or_refunded(): void
    {
        $parent = $this->makeParent();
        $student = $this->makeStudent('ANNULES');
        $this->link($parent, $student, true, ['can_view_payments' => true]);

        $fee = $this->makeFee($student, 100);
        $this->makePayment($fee, 'PRT-C', 100, 'cancelled');
        $this->makePayment($fee, 'PRT-R', 50, 'refunded');

        $this->actingAs($parent)->get(route('parent.children.show', $student))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('finance.fees.0.payments', 0)
                ->where('finance.summary.total_paid', fn ($value) => (float) $value === 0.0)
                ->where('finance.summary.balance', fn ($value) => (float) $value === 100.0));
    }

    // Vérifie que les frais et paiements d'un autre étudiant n'apparaissent jamais chez le parent.
    public function test_parent_finance_never_includes_the_fees_of_other_students(): void
    {
        $parent = $this->makeParent();
        $student = $this->makeStudent('PROPRE');
        $other = $this->makeStudent('VOISIN2');
        $this->link($parent, $student, true, ['can_view_payments' => true]);

        $this->makeFee($student, 100, 'Frais propres');
        $otherFee = $this->makeFee($other, 500, 'Frais du voisin');
        $this->makePayment($otherFee, 'PRT-OTHER', 500, 'confirmed');

        $this->actingAs($parent)->get(route('parent.children.show', $student))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('finance.fees', 1)
                ->where('finance.fees.0.title', 'Frais propres')
                ->where('finance.summary.total_paid', fn ($value) => (float) $value === 0.0)
                ->where('finance.summary.balance', fn ($value) => (float) $value === 100.0));
    }

    // Vérifie qu'une consultation est journalisée une seule fois par fenêtre de 30 minutes, avec les sections réellement accessibles.
    public function test_consultation_is_audited_once_in_a_thirty_minute_window(): void
    {
        $parent = $this->makeParent();
        $student = $this->makeStudent('JOURNAL');
        $this->link($parent, $student, true, ['can_view_grades' => true]);

        $this->actingAs($parent)->get(route('parent.children.show', $student))->assertOk();
        $this->actingAs($parent)->get(route('parent.children.show', $student))->assertOk();

        $events = AuditEvent::query()->where('action', 'student.guardian_consulted')->where('actor_id', $parent->id)->where('auditable_id', $student->id)->get();
        $this->assertCount(1, $events);
        $this->assertSame(['grades'], $events->first()->after['sections']);
    }

    // Vérifie qu'un accès refusé n'est pas enregistré comme une consultation.
    public function test_refused_access_is_not_recorded_as_a_consultation(): void
    {
        $parent = $this->makeParent();
        $student = $this->makeStudent('REFUSE');
        $this->link($parent, $student, false, ['can_view_grades' => true]);

        $this->actingAs($parent)->get(route('parent.children.show', $student))->assertForbidden();

        $this->assertDatabaseMissing('audit_events', ['action' => 'student.guardian_consulted']);
    }

    // Vérifie que la page Documents ne liste que les étudiants pour lesquels le droit « Documents » est accordé.
    public function test_documents_page_lists_only_students_with_the_documents_right(): void
    {
        $parent = $this->makeParent();
        $allowed = $this->makeStudent('DOCOK');
        $denied = $this->makeStudent('DOCKO');
        $this->link($parent, $allowed, true, ['can_view_documents' => true]);
        $this->link($parent, $denied, true, ['can_view_grades' => true]);

        $this->actingAs($parent)->get(route('parent.documents'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Parent/Documents')
                ->has('groups', 1)
                ->where('groups.0.student.id', $allowed->id));
    }
}
