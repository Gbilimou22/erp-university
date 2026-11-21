<?php
// Rôle du fichier : tests/Feature/Auth/PasswordConfirmationTest.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Rôle de la classe : PasswordConfirmationTest — encapsuler uniquement les responsabilités propres à ce domaine.
class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    // Rôle de la méthode : test_confirm_password_screen_can_be_rendered — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_confirm_password_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/confirm-password');

        $response->assertStatus(200);
    }

    // Rôle de la méthode : test_password_can_be_confirmed — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_password_can_be_confirmed(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/confirm-password', [
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
    }

    // Rôle de la méthode : test_password_is_not_confirmed_with_invalid_password — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_password_is_not_confirmed_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/confirm-password', [
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors();
    }
}
