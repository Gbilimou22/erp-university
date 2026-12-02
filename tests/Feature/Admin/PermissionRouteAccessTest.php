<?php
// Rôle du fichier : tests/Feature/Admin/PermissionRouteAccessTest.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace Tests\Feature\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Rôle de la classe : PermissionRouteAccessTest — encapsuler uniquement les responsabilités propres à ce domaine.
class PermissionRouteAccessTest extends TestCase
{
    use RefreshDatabase;

    // Rôle de la méthode : test_admin_can_access_permission_protected_admissions_route — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_admin_can_access_permission_protected_admissions_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);

        $this->actingAs($admin)
            ->get(route('admin.admissions.index'))
            ->assertOk();
    }

    // Rôle de la méthode : test_admin_can_render_teacher_management_page — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_admin_can_render_teacher_management_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);

        $this->actingAs($admin)
            ->get(route('admin.teachers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Teachers/Index')
                ->has('teachers.data'));
    }

    // Rôle de la méthode : test_department_head_without_admission_permission_is_forbidden — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_department_head_without_admission_permission_is_forbidden(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'is_active' => true, 'must_change_password' => false]);

        $this->actingAs($head)
            ->get(route('admin.admissions.index'))
            ->assertForbidden();
    }

    // Rôle de la méthode : test_user_with_permission_can_access_admissions_route — vérifie un comportement métier précis sans masquer les erreurs.
    public function test_user_with_permission_can_access_admissions_route(): void
    {
        $permission = Permission::create(['name' => 'admissions.view', 'label' => 'Voir les admissions']);
        $role = Role::create(['name' => 'registrar', 'label' => 'Scolarité']);
        $role->permissions()->attach($permission);

        $registrar = User::factory()->create(['role' => 'registrar', 'is_active' => true, 'must_change_password' => false]);
        $registrar->roles()->attach($role);

        $this->actingAs($registrar)
            ->get(route('admin.admissions.index'))
            ->assertOk();
    }

    public function test_authenticated_user_permissions_are_shared_for_sidebar_filtering(): void
    {
        $role = Role::create(['name' => 'department_head', 'label' => 'Responsable de département']);
        $role->permissions()->attach(collect([
            ['name' => 'admissions.review', 'label' => 'Examiner les admissions'],
            ['name' => 'admissions.view', 'label' => 'Voir les admissions'],
        ])->map(fn (array $attributes) => Permission::firstOrCreate(
            ['name' => $attributes['name']],
            ['label' => $attributes['label']],
        )->id));
        $head = User::factory()->create([
            'role' => 'department_head',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $head->roles()->attach($role);

        $this->actingAs($head)
            ->get(route('admin.admissions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.permissions', ['admissions.review', 'admissions.view']));
    }
}
