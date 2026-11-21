<?php
// FICHIER MAINTENABLE : tests/Feature/Auth/RegistrationTest.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SECTION FRANCAISE : classe RegistrationTest — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    // SECTION FRANCAISE : test test_registration_information_screen_can_be_rendered — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_registration_information_screen_can_be_rendered(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Register'));
    }

    // SECTION FRANCAISE : test test_guests_cannot_create_accounts_through_public_registration — verifie explicitement un comportement attendu sans masquer les erreurs.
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
