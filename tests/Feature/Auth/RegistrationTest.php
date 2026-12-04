<?php
// Rôle du fichier : RegistrationTest.php — configuration ou comportement maintenu.

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// RegistrationTest encapsule les responsabilités propres à ce composant.
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    // Vérifie que registration information screen can be rendered.
    public function test_registration_information_screen_can_be_rendered(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Register'));
    }

    // Vérifie que guests cannot create accounts through public registration.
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
