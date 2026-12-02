<?php
// Rôle du fichier : tests/Feature/Auth/EmailVerificationTest.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

// Rôle de la classe : EmailVerificationTest — encapsuler uniquement les responsabilités propres à ce domaine.
class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    // Rôle de la méthode : test_email_verification_screen_can_be_rendered — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
    }

    // Rôle de la méthode : test_email_can_be_verified — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->unverified()->create();

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    }

    // Rôle de la méthode : test_email_is_not_verified_with_invalid_hash — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
