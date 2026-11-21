<?php
// FICHIER MAINTENABLE : tests/Feature/Auth/AuthenticationTest.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SECTION FRANCAISE : classe AuthenticationTest — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    // SECTION FRANCAISE : test test_login_screen_can_be_rendered — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    // SECTION FRANCAISE : test test_users_can_authenticate_using_the_login_screen — verifie explicitement un comportement attendu sans masquer les erreurs.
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

    // SECTION FRANCAISE : test test_users_can_not_authenticate_with_invalid_password — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    // SECTION FRANCAISE : test test_users_can_logout — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
