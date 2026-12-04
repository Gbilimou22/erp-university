<?php
// Rôle du fichier : TeacherManagementAccessTest.php — configuration ou comportement maintenu.

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// TeacherManagementAccessTest encapsule les responsabilités propres à ce composant.
class TeacherManagementAccessTest extends TestCase
{
    use RefreshDatabase;

    // Vérifie que admin can render teacher list.
    public function test_admin_can_render_teacher_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);

        $this->actingAs($admin)
            ->get(route('admin.teachers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Teachers/Index'));
    }

    // Vérifie que admin can open teacher dossier.
    public function test_admin_can_open_teacher_dossier(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true, 'must_change_password' => false]);

        $this->actingAs($admin)
            ->get(route('admin.teachers.show', $teacher))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Teachers/Show')
                ->where('teacher.id', $teacher->id));
    }
}
