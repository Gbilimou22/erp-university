<?php
// Rôle du fichier : tests/Feature/ProfileTest.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Rôle de la classe : ProfileTest — encapsuler uniquement les responsabilités propres à ce domaine.
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    // Rôle de la méthode : test_profile_page_is_displayed — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    // Rôle de la méthode : test_profile_information_can_be_updated — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    // Rôle de la méthode : test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    // Rôle de la méthode : test_user_can_delete_their_account — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    // Rôle de la méthode : test_correct_password_must_be_provided_to_delete_account — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_student_account_cannot_be_deleted_with_its_academic_history(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $campus = Campus::create(['code' => 'PROFILE-CAMPUS', 'name' => 'Campus profil']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'PROFILE-FAC', 'name' => 'Faculté profil']);
        $department = Department::create(['faculty_id' => $faculty->id, 'code' => 'PROFILE-DEPT', 'name' => 'Département profil']);
        $year = AcademicYear::create([
            'name' => '2026-2027',
            'code' => 'PROFILE-AY',
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_current' => true,
        ]);
        $student = Student::create([
            'user_id' => $user->id,
            'department_id' => $department->id,
            'registration_number' => 'PROFILE-001',
            'first_name' => 'Awa',
            'last_name' => 'Diallo',
            'email' => $user->email,
            'gender' => 'F',
            'birth_date' => '2004-01-15',
            'status' => 'active',
        ]);
        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'faculty_id' => $faculty->id,
            'academic_year_id' => $year->id,
            'level' => 'L1',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->from('/profile')
            ->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrors('account')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
        $this->assertDatabaseHas('students', ['id' => $student->id]);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);
    }
}
