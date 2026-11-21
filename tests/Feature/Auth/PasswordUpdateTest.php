<?php
// Rôle du fichier : tests/Feature/Auth/PasswordUpdateTest.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Rôle de la classe : PasswordUpdateTest — encapsuler uniquement les responsabilités propres à ce domaine.
class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    // Rôle de la méthode : test_password_can_be_updated — vérifie un comportement métier précis sans masquer les erreurs.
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

    // Rôle de la méthode : test_correct_password_must_be_provided_to_update_password — vérifie un comportement métier précis sans masquer les erreurs.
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
