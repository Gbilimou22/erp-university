<?php
// Rôle du fichier : ExampleTest.php — configuration ou comportement maintenu.

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// ExampleTest encapsule les responsabilités propres à ce composant.
class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    // Vérifie que the application returns a successful response.
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
