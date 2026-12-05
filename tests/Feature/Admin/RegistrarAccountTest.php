<?php

namespace Tests\Feature\Admin;

use App\Models\AuditEvent;
use App\Models\User;
use App\Notifications\AccountPasswordResetNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RegistrarAccountTest extends TestCase
{
    use RefreshDatabase;

    // Vérifie que admin can create a restricted registrar account.
    public function test_admin_can_create_a_restricted_registrar_account(): void
    {
        Notification::fake();
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.registrars.store'), [
            'name' => 'Aminata Diallo',
            'email' => ' Aminata@Example.Test ',
        ]);

        $response->assertRedirect(route('admin.registrars.index'));
        $response->assertSessionHas('success');
        $response->assertSessionMissing('temporaryCredentials');

        $registrar = User::query()->where('email', 'aminata@example.test')->firstOrFail();
        $this->assertSame('registrar', $registrar->role);
        $this->assertTrue($registrar->is_active);
        $this->assertTrue($registrar->must_change_password);
        $this->assertNull($registrar->email_verified_at);
        $this->assertTrue($registrar->hasPermission('admissions.manage'));
        $this->assertTrue($registrar->hasPermission('students.manage'));
        $this->assertTrue($registrar->hasPermission('grades.publish'));
        $this->assertTrue($registrar->hasPermission('finance.view'));
        $this->assertTrue($registrar->hasPermission('student_documents.manage'));
        $this->assertFalse($registrar->hasPermission('finance.manage'));
        $this->assertFalse($registrar->hasPermission('settings.manage'));
        $this->assertDatabaseHas('audit_events', [
            'action' => 'user.registrar_created',
            'auditable_id' => $registrar->id,
        ]);
        $this->assertArrayNotHasKey('password', AuditEvent::query()->where('action', 'user.registrar_created')->firstOrFail()->after);
        Notification::assertSentTo($registrar, AccountPasswordResetNotification::class);

        $this->get(route('admin.registrars.index'))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Registrars/Index')
            ->has('registrars', 1)
            ->where('registrars.0.email', 'aminata@example.test'));
    }

    // Vérifie que non admin cannot create or list registrar accounts.
    public function test_non_admin_cannot_create_or_list_registrar_accounts(): void
    {
        $user = User::factory()->create([
            'role' => 'department_head',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($user)->post(route('admin.registrars.store'), [
            'name' => 'Aminata Diallo',
            'email' => 'aminata@example.test',
        ])->assertForbidden();

        $this->actingAs($user)->get(route('admin.registrars.index'))->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'aminata@example.test']);
    }

    // Vérifie que registrar defines password through email link before accessing its workspace.
    public function test_registrar_defines_password_through_email_link_before_accessing_its_workspace(): void
    {
        Notification::fake();
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->actingAs($admin)->post(route('admin.registrars.store'), [
            'name' => 'Aminata Diallo',
            'email' => 'aminata@example.test',
        ])->assertRedirect(route('admin.registrars.index'));

        $registrar = User::query()->where('email', 'aminata@example.test')->firstOrFail();
        $this->actingAs($registrar)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        $token = Password::broker()->createToken($registrar);
        $this->post(route('logout'));
        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $registrar->email,
            'password' => 'NouveauPassphrase2026!',
            'password_confirmation' => 'NouveauPassphrase2026!',
        ])->assertRedirect(route('login'));
        $this->assertNotNull($registrar->fresh()->email_verified_at);
        $this->assertFalse($registrar->fresh()->must_change_password);
        $this->post(route('login'), [
            'email' => $registrar->email,
            'password' => 'NouveauPassphrase2026!',
        ])->assertRedirect(route('admin.dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.admissions.index'))->assertOk();
        $this->get(route('admin.students.index'))->assertOk();
        $this->get(route('admin.grades.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canPublish', true));
        $this->get(route('admin.finance.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canManagePayments', false));
        $this->get(route('admin.student-document-requests.index'))->assertOk();
        $this->get(route('admin.settings.index'))->assertForbidden();
        $this->get(route('admin.registrars.index'))->assertForbidden();
        $this->get(route('admin.scopes.index'))->assertForbidden();
    }
}
