<?php
// FICHIER MAINTENABLE : tests/Feature/Auth/PasswordUpdateTest.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// SECTION FRANCAISE : classe PasswordUpdateTest — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    // SECTION FRANCAISE : test test_password_can_be_updated — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    // SECTION FRANCAISE : test test_correct_password_must_be_provided_to_update_password — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/profile');
    }
}
