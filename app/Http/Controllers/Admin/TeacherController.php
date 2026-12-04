<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AcademicScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Gère la création et la consultation des comptes enseignants dans leur périmètre académique. */
class TeacherController extends Controller
{
    /**
     * Initialise les propriétés à partir des dépendances ou valeurs fournies au constructeur.
     */
    public function __construct(private AcademicScope $academicScope)
    {
    }

    /**
     * Prépare les données et le formulaire nécessaires à la saisie ou à la modification autorisée.
     */
    public function create(): Response
    {
        return Inertia::render('Admin/Teachers/Create');
    }

    /**
     * Charge et présente le détail de la ressource après vérification des droits d’accès.
     */
    public function show(User $teacher): Response
    {
        abort_unless($teacher->role === 'teacher', 404);
        $this->ensureTeacherAccess($teacher);

        $teacher->load([
            'taughtSubjectAssignments' => function ($query) {
                if ($this->academicScope->isRestricted(request()->user())) {
                    $query->whereHas('subject', fn ($subjects) => $subjects->whereIn(
                        'department_id',
                        $this->academicScope->departmentIds(request()->user())
                    ));
                }
            },
            'taughtSubjectAssignments.subject',
            'taughtSubjectAssignments.academicYear',
        ]);

        return Inertia::render('Admin/Teachers/Show', [
            'teacher' => $teacher,
        ]);
    }

    /**
     * Charge les informations nécessaires à cette page en respectant les droits du compte courant.
     */
    public function index(): Response
    {
        $teachers = User::query()->where('role', 'teacher');
        if ($this->academicScope->isRestricted(request()->user())) {
            $departmentIds = $this->academicScope->departmentIds(request()->user());
            $teachers->whereHas('taughtSubjectAssignments.subject', fn ($subjects) => $subjects->whereIn('department_id', $departmentIds));
        }

        return Inertia::render('Admin/Teachers/Index', [
            'teachers' => $this->academicScope->isRestricted(request()->user())
                ? $teachers->withCount(['taughtSubjects as taught_subjects_count' => fn ($subjects) => $subjects->whereIn(
                    'department_id',
                    $this->academicScope->departmentIds(request()->user())
                )])->orderBy('name')->paginate(20)->withQueryString()
                : $teachers->withCount('taughtSubjects')->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    /**
     * Refuse le traitement lorsque les données ou le périmètre ne satisfont pas les règles métier attendues.
     */
    private function ensureTeacherAccess(User $teacher): void
    {
        if ($this->academicScope->isRestricted(request()->user())) {
            abort_unless(
                $teacher->taughtSubjectAssignments()
                    ->whereHas('subject', fn ($subjects) => $subjects->whereIn(
                        'department_id',
                        $this->academicScope->departmentIds(request()->user())
                    ))
                    ->exists(),
                404
            );
        }
    }

    /**
     * Valide la requête puis crée les données métier associées à cette opération.
     */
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
        ]));

        $teacher->sendPasswordResetNotification(Password::broker()->createToken($teacher));

        return redirect()->route('admin.teachers.index')
            ->with('success', "Compte enseignant créé. Un lien pour définir son mot de passe a été envoyé à {$teacher->email}.");
    }
}
