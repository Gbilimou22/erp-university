<?php
// Rôle du fichier : ExampleTest.php — configuration ou comportement maintenu.

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

// ExampleTest encapsule les responsabilités propres à ce composant.
class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    // Vérifie que that true is true.
    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }
}
