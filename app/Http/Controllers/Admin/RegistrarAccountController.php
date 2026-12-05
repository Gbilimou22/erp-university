<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Gère les comptes du service de scolarité et leur accès initial par lien de définition du mot de passe. */
class RegistrarAccountController extends Controller
{
    private const PERMISSIONS = [
        'institution.view',
        'admissions.view',
        'admissions.manage',
        'students.view',
        'students.manage',
        'academic.view',
        'scheduling.view',
        'grades.view',
        'grades.publish',
        'finance.view',
        'communication.view',
        'student_documents.manage',
    ];

    /**
     * Charge les informations nécessaires à cette page en respectant les droits du compte courant.
     */
    public function index(): Response
    {
        return Inertia::render('Admin/Registrars/Index', [
            'registrars' => User::query()
                ->where('role', 'registrar')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'is_active', 'email_verified_at', 'must_change_password']),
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
        ]);
        $registrar = DB::transaction(function () use ($request, $validated): User {
            $role = Role::query()->firstOrCreate(
                ['name' => 'registrar'],
                ['label' => 'Responsable du service scolarité'],
            );
            $permissions = collect(self::PERMISSIONS)->map(fn (string $name) => Permission::query()->firstOrCreate(
                ['name' => $name],
                ['label' => $name],
            )->id);
            $role->permissions()->sync($permissions);

            $registrar = User::query()->create([
                'name' => trim($validated['name']),
                'email' => $validated['email'],
                'password' => Str::password(64),
                'role' => 'registrar',
                'is_active' => true,
                'must_change_password' => true,
            ]);
            $registrar->roles()->syncWithoutDetaching([$role->id]);

            AuditEvent::query()->create([
                'actor_id' => $request->user()->id,
                'action' => 'user.registrar_created',
                'auditable_type' => User::class,
                'auditable_id' => $registrar->id,
                'after' => [
                    'name' => $registrar->name,
                    'email' => $registrar->email,
                    'role' => $registrar->role,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $registrar;
        });

        $status = Password::sendResetLink(['email' => $registrar->email]);
        if ($status !== Password::RESET_LINK_SENT) {
            return to_route('admin.registrars.index')
                ->with('error', 'Compte créé, mais le lien de définition du mot de passe n’a pas pu être envoyé. Le responsable peut demander un nouveau lien depuis « Mot de passe oublié ».');
        }

        return to_route('admin.registrars.index')
            ->with('success', 'Compte du service scolarité créé. Un lien sécurisé pour vérifier l’adresse et définir le mot de passe a été envoyé à '.$registrar->email.'.');
    }
}
