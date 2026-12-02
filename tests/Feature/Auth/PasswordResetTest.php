<?php
// Rôle du fichier : tests/Feature/Auth/PasswordResetTest.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace Tests\Feature\Auth;

use App\Notifications\AccountPasswordResetNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

// Rôle de la classe : PasswordResetTest — encapsuler uniquement les responsabilités propres à ce domaine.
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    // Rôle de la méthode : test_password_recovery_instructions_can_be_rendered — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_password_recovery_instructions_can_be_rendered(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/ForgotPassword'));
    }

    // Rôle de la méthode : test_guests_can_request_a_password_reset_without_disclosing_account_existence — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_guests_can_request_a_password_reset_without_disclosing_account_existence(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $response = $this->post('/forgot-password', ['email' => $user->email]);
        $response->assertRedirect()
            ->assertSessionHas('status', 'Si un compte est associé à cette adresse, un lien de réinitialisation lui a été envoyé.');
        Notification::assertSentTo($user, AccountPasswordResetNotification::class);

        $this->post('/forgot-password', ['email' => 'unknown@example.test'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Si un compte est associé à cette adresse, un lien de réinitialisation lui a été envoyé.');
    }

    // Rôle de la méthode : test_a_valid_reset_token_sets_password_and_verifies_email — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_a_valid_reset_token_sets_password_and_verifies_email(): void
    {
        $user = User::factory()->create([
            'role' => 'student',
            'email_verified_at' => null,
            'must_change_password' => true,
        ]);
        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Auth/ResetPassword')
                ->where('email', $user->email)
                ->where('token', $token));

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'New-password-123',
            'password_confirmation' => 'New-password-123',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('New-password-123', $user->password));
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->must_change_password);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'Another-password-123',
            'password_confirmation' => 'Another-password-123',
        ])->assertSessionHasErrors('email');
    }

    // Rôle de la méthode : test_an_administrator_can_issue_a_temporary_password_without_email — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_an_administrator_can_issue_a_temporary_password_without_email(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $oldPassword = $student->password;

        $response = $this->actingAs($admin)
            ->from(route('admin.account-recovery.index'))
            ->post(route('admin.account-recovery.reset', $student));

        $response->assertRedirect(route('admin.account-recovery.index'))
            ->assertSessionHas('temporary_password', fn ($password) => is_string($password) && strlen($password) >= 20);

        $temporaryPassword = $response->getSession()->get('temporary_password');
        $student->refresh();
        $this->assertNotSame($oldPassword, $student->password);
        $this->assertTrue(Hash::check($temporaryPassword, $student->password));
        $this->assertTrue($student->must_change_password);
        $this->assertDatabaseHas('audit_events', [
            'actor_id' => $admin->id,
            'action' => 'account.password_reset_by_admin',
            'auditable_id' => $student->id,
        ]);
        Notification::assertNothingSent();
    }
}