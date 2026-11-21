<?php
// Rôle du fichier : tests/Feature/Auth/RegistrationTest.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Rôle de la classe : RegistrationTest — encapsuler uniquement les responsabilités propres à ce domaine.
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    // Rôle de la méthode : test_registration_information_screen_can_be_rendered — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_registration_information_screen_can_be_rendered(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Register'));
    }

    // Rôle de la méthode : test_guests_cannot_create_accounts_through_public_registration — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_guests_cannot_create_accounts_through_public_registration(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.test',
            'password' => 'New-password-123',
            'password_confirmation' => 'New-password-123',
        ]);

        $response->assertStatus(405);
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.test']);
    }
}
