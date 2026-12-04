<?php

namespace Tests\Feature\Admin;

use App\Models\AuditEvent;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DepartmentHeadAccountTest extends TestCase
{
    use RefreshDatabase;

    // Fournit le traitement interne utilisé par ce scénario.
    private function department(): Department
    {
        $campus = Campus::create(['code' => 'CAMP-01', 'name' => 'Campus principal']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'FAC-01', 'name' => 'Faculté des sciences']);

        return Department::create(['faculty_id' => $faculty->id, 'code' => 'INFO', 'name' => 'Informatique']);
    }

    // Vérifie que admin can create department head with scope and temporary credentials.
    public function test_admin_can_create_department_head_with_scope_and_temporary_credentials(): void
    {
        Notification::fake();
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $department = $this->department();

        $response = $this->actingAs($admin)->post(route('admin.scopes.store'), [
            'name' => 'Aminata Diallo',
            'email' => ' Aminata@Example.Test ',
            'department_id' => $department->id,
        ]);

        $response->assertRedirect(route('admin.scopes.index'));
        $response->assertSessionHas('temporaryCredentials', function (array $credentials): bool {
            return $credentials['email'] === 'aminata@example.test'
                && strlen($credentials['password']) === 16;
        });

        $user = User::where('email', 'aminata@example.test')->firstOrFail();
        $this->assertSame('department_head', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->must_change_password);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check(session('temporaryCredentials.password'), $user->password));
        $this->assertDatabaseHas('user_scope_assignments', [
            'user_id' => $user->id,
            'scope_type' => 'department',
            'scope_id' => $department->id,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'user.department_head_created',
            'auditable_id' => $user->id,
        ]);
        $audit = AuditEvent::where('action', 'user.department_head_created')->firstOrFail();
        $this->assertArrayNotHasKey('password', $audit->after);
        $this->assertArrayNotHasKey('temporary_password', $audit->after);

        $role = Role::where('name', 'department_head')->firstOrFail();
        $this->assertTrue($user->roles()->whereKey($role->id)->exists());
        $this->assertTrue($user->hasPermission('admissions.view'));
        $this->assertTrue($user->hasPermission('admissions.review'));
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get(route('admin.scopes.index'))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Scopes/Index')
            ->has('users', 1)
            ->where('users.0.email', 'aminata@example.test')
            ->where('flash.temporaryCredentials.email', 'aminata@example.test'));
    }

    // Vérifie que non admin cannot create a department head.
    public function test_non_admin_cannot_create_a_department_head(): void
    {
        $department = $this->department();
        $user = User::factory()->create(['role' => 'faculty_head']);

        $this->actingAs($user)->post(route('admin.scopes.store'), [
            'name' => 'Aminata Diallo',
            'email' => 'aminata@example.test',
            'department_id' => $department->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'aminata@example.test']);
    }

    // Vérifie que department head creation validates email and department.
    public function test_department_head_creation_validates_email_and_department(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.scopes.store'), [
            'name' => 'Aminata Diallo',
            'email' => 'invalid-email',
            'department_id' => 99999,
        ])->assertSessionHasErrors(['email', 'department_id']);

        $this->assertDatabaseMissing('users', ['name' => 'Aminata Diallo']);
    }
}
