<?php
// FICHIER MAINTENABLE : tests/Feature/Admin/TeacherManagementAccessTest.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// SECTION FRANCAISE : classe TeacherManagementAccessTest — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class TeacherManagementAccessTest extends TestCase
{
    use RefreshDatabase;

    // SECTION FRANCAISE : test test_admin_can_render_teacher_list — verifie explicitement un comportement attendu sans masquer les erreurs.
    public function test_admin_can_render_teacher_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);

        $this->actingAs($admin)
            ->get(route('admin.teachers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Teachers/Index'));
    }

    // SECTION FRANCAISE : test test_admin_can_open_teacher_dossier — verifie explicitement un comportement attendu sans masquer les erreurs.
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
