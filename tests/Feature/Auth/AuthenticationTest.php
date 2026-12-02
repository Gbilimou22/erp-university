<?php
// Rôle du fichier : tests/Feature/Auth/AuthenticationTest.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Rôle de la classe : AuthenticationTest — encapsuler uniquement les responsabilités propres à ce domaine.
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    // Rôle de la méthode : test_login_screen_can_be_rendered — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    // Rôle de la méthode : test_users_can_authenticate_using_the_login_screen — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('student.dashboard', absolute: false));
    }

    // Rôle de la méthode : test_users_can_not_authenticate_with_invalid_password — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    // Rôle de la méthode : test_users_can_logout — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
