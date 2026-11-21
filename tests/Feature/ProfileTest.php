<?php
// FICHIER MAINTENABLE : tests/Feature/ProfileTest.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SECTION FRANCAISE : classe ProfileTest — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    // SECTION FRANCAISE : test test_profile_page_is_displayed — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    // SECTION FRANCAISE : test test_profile_information_can_be_updated — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    // SECTION FRANCAISE : test test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    // SECTION FRANCAISE : test test_user_can_delete_their_account — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    // SECTION FRANCAISE : test test_correct_password_must_be_provided_to_delete_account — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
