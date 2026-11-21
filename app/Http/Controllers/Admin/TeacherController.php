<?php
// Rôle du fichier : app/Http/Controllers/Admin/TeacherController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

// Rôle de la classe : TeacherController — encapsuler uniquement les responsabilités propres à ce domaine.
class TeacherController extends Controller
{
    // Rôle de la méthode : create — autorise la création d’une ressource selon les rôles et permissions.
    public function create(): Response
    {
        return Inertia::render('Admin/Teachers/Create');
    }

    // Rôle de la méthode : show — charge une ressource précise avec ses relations utiles.
    public function show(User $teacher): Response
    {
        abort_unless($teacher->role === 'teacher', 404);

        $teacher->load(['taughtSubjectAssignments.subject', 'taughtSubjectAssignments.academicYear']);

        return Inertia::render('Admin/Teachers/Show', [
            'teacher' => $teacher,
        ]);
    }

    // Rôle de la méthode : index — charge les données nécessaires à la vue avec les filtres et la pagination attendus.
    public function index(): Response
    {
        return Inertia::render('Admin/Teachers/Index', [
            'teachers' => User::query()->where('role', 'teacher')->withCount('taughtSubjects')
                ->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    // Rôle de la méthode : store — valide puis enregistre une nouvelle ressource.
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
