<?php
// FICHIER MAINTENABLE : tests/Feature/ExampleTest.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// SECTION FRANCAISE : classe ExampleTest — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    // SECTION FRANCAISE : test test_the_application_returns_a_successful_response — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
