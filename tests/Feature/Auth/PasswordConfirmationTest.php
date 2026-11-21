<?php
// FICHIER MAINTENABLE : tests/Feature/Auth/PasswordConfirmationTest.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SECTION FRANCAISE : classe PasswordConfirmationTest — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    // SECTION FRANCAISE : test test_confirm_password_screen_can_be_rendered — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_confirm_password_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/confirm-password');

        $response->assertStatus(200);
    }

    // SECTION FRANCAISE : test test_password_can_be_confirmed — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_password_can_be_confirmed(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/confirm-password', [
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
    }

    // SECTION FRANCAISE : test test_password_is_not_confirmed_with_invalid_password — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_password_is_not_confirmed_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/confirm-password', [
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors();
    }
}
