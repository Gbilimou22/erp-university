<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Gère les affectations de périmètre académique des comptes et transmet leurs droits à l’interface. */
class UserScopeController extends Controller
{
    /**
     * Charge les informations nécessaires à cette page en respectant les droits du compte courant.
     */
    public function index(): Response
    {
        $users = User::query()
            ->whereIn('role', ['faculty_head', 'department_head'])
            ->with('scopeAssignments')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toISOString(),
                'role' => $user->role,
                'scope_ids' => $user->scopeAssignments
                    ->where('scope_type', $user->role === 'faculty_head' ? 'faculty' : 'department')
                    ->pluck('scope_id')
                    ->map(fn ($id) => (int) $id)
                    ->values(),
            ]);

        return Inertia::render('Admin/Scopes/Index', [
            'users' => $users,
            'faculties' => Faculty::query()->orderBy('name')->get(['id', 'name', 'code']),
            'departments' => Department::query()
                ->with('faculty:id,name')
                ->orderBy('name')
                ->get(['id', 'faculty_id', 'name', 'code']),
        ]);
    }

    /**
     * Valide la requête puis crée les données métier associées à cette opération.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
        ]);
        $temporaryPassword = Str::password(16, true, true, false);

        $user = DB::transaction(function () use ($request, $validated, $temporaryPassword): User {
            $role = Role::query()->firstOrCreate(
                ['name' => 'department_head'],
                ['label' => 'Responsable de département'],
            );
            $admissionPermissions = collect(['admissions.view', 'admissions.review'])
                ->map(fn (string $name) => Permission::query()->firstOrCreate(
                    ['name' => $name],
                    ['label' => $name],
                )->id);
            $role->permissions()->syncWithoutDetaching($admissionPermissions);
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => $validated['email'],
                'password' => $temporaryPassword,
                'role' => 'department_head',
                'is_active' => true,
                'must_change_password' => true,
            ]);
            $user->roles()->syncWithoutDetaching([$role->id]);
            $user->scopeAssignments()->create([
                'scope_type' => 'department',
                'scope_id' => $validated['department_id'],
            ]);

            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => 'user.department_head_created',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'after' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'department_id' => (int) $validated['department_id'],
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $user->sendEmailVerificationNotification();

            return $user;
        });

        return to_route('admin.scopes.index')
            ->with('success', 'Compte créé. Le lien de vérification a été envoyé à '.$user->email.'.')
            ->with('temporaryCredentials', [
                'email' => $user->email,
                'password' => $temporaryPassword,
            ]);
    }

    /**
     * Valide puis enregistre les changements autorisés sur les données concernées.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, ['faculty_head', 'department_head'], true), 404);

        $table = $user->role === 'faculty_head' ? 'faculties' : 'departments';
        $validated = $request->validate([
            'scope_ids' => ['present', 'array'],
            'scope_ids.*' => ['required', 'integer', 'distinct', Rule::exists($table, 'id')],
        ]);

        DB::transaction(function () use ($request, $user, $validated): void {
            $before = $user->scopeAssignments()
                ->get(['scope_type', 'scope_id'])
                ->map(fn ($assignment) => ['scope_type' => $assignment->scope_type, 'scope_id' => (int) $assignment->scope_id])
                ->sortBy(['scope_type', 'scope_id'])
                ->values()
                ->all();
            $user->scopeAssignments()->delete();

            $scopeType = $user->role === 'faculty_head' ? 'faculty' : 'department';
            foreach ($validated['scope_ids'] as $scopeId) {
                $user->scopeAssignments()->create([
                    'scope_type' => $scopeType,
                    'scope_id' => $scopeId,
                ]);
            }

            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => 'user.academic_scope_updated',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'before' => ['scopes' => $before],
                'after' => [
                    'scopes' => collect($validated['scope_ids'])
                        ->map(fn ($scopeId) => ['scope_type' => $scopeType, 'scope_id' => (int) $scopeId])
                        ->sortBy(['scope_type', 'scope_id'])
                        ->values()
                        ->all(),
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', 'Périmètre académique mis à jour.');
    }
}
