<?php

// Rôle du fichier : PermissionRouteAccessTest.php — configuration ou comportement maintenu.

namespace Tests\Feature\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// PermissionRouteAccessTest encapsule les responsabilités propres à ce composant.
class PermissionRouteAccessTest extends TestCase
{
    use RefreshDatabase;

    // Vérifie que admin can access permission protected admissions route.
    public function test_admin_can_access_permission_protected_admissions_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);

        $this->actingAs($admin)
            ->get(route('admin.admissions.index'))
            ->assertOk();
    }

    // Vérifie que admin can render teacher management page.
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

    // Vérifie que department head without admission permission is forbidden.
    public function test_department_head_without_admission_permission_is_forbidden(): void
    {
        $head = User::factory()->create(['role' => 'department_head', 'is_active' => true, 'must_change_password' => false]);

        $this->actingAs($head)
            ->get(route('admin.admissions.index'))
            ->assertForbidden();
    }

    // Vérifie que user with permission can access admissions route.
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

    // Vérifie que authenticated user permissions are shared for sidebar filtering.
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

    // Vérifie que department head can view grades but cannot publish them.
    public function test_department_head_can_view_grades_but_cannot_publish_them(): void
    {
        $head = User::factory()->create([
            'role' => 'department_head',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs($head)
            ->get(route('admin.grades.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canPublish', false));

        $this->actingAs($head)->post(route('admin.grades.publish'))->assertForbidden();
    }
}
