<?php
// Rôle du fichier : tests/Feature/Admin/FinanceAccessTest.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Rôle de la classe : FinanceAccessTest — encapsuler uniquement les responsabilités propres à ce domaine.
class FinanceAccessTest extends TestCase
{
    use RefreshDatabase;

    // Rôle de la méthode : test_active_admin_can_access_the_school_finance_page — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_active_admin_can_access_the_school_finance_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.finance.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Finance/Index')
                ->has('fees.data', 0));
    }

    // Rôle de la méthode : test_non_admin_cannot_access_the_school_finance_page — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_non_admin_cannot_access_the_school_finance_page(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($student)
            ->get(route('admin.finance.index'))
            ->assertForbidden();
    }
}