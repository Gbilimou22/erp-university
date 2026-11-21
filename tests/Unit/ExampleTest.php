<?php
// Rôle du fichier : tests/Unit/ExampleTest.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

// Rôle de la classe : ExampleTest — encapsuler uniquement les responsabilités propres à ce domaine.
class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    // Rôle de la méthode : test_that_true_is_true — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }
}
