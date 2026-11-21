<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Admin/TeacherController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TeacherController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Admin/Teachers/Create');
    }

    public function show(User $teacher): Response
    {
        abort_unless($teacher->role === 'teacher', 404);

        $teacher->load(['taughtSubjectAssignments.subject', 'taughtSubjectAssignments.academicYear']);

        return Inertia::render('Admin/Teachers/Show', [
            'teacher' => $teacher,
        ]);
    }

    public function index(): Response
    {
        return Inertia::render('Admin/Teachers/Index', [
            'teachers' => User::query()->where('role', 'teacher')->withCount('taughtSubjects')
                ->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);
        $temporaryPassword = Str::password(16, true, true, false);

        $teacher = DB::transaction(fn () => User::create([
            'name' => trim($data['name']),
            'email' => strtolower($data['email']),
            'password' => $temporaryPassword,
            'role' => 'teacher',
            'is_active' => true,
            'must_change_password' => true,
            // The administrator provisions this account and delivers its credentials directly.
            'email_verified_at' => now(),
        ]));

        return redirect()->route('admin.teachers.index')
            ->with('success', 'Compte enseignant créé. Remettez les identifiants temporaires à son titulaire.')
            ->with('temporaryCredentials', ['email' => $teacher->email, 'password' => $temporaryPassword]);
    }
}
