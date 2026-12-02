<?php
// Rôle du fichier : tests/Feature/ExampleTest.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Rôle de la classe : ExampleTest — encapsuler uniquement les responsabilités propres à ce domaine.
class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    // Rôle de la méthode : test_the_application_returns_a_successful_response — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
