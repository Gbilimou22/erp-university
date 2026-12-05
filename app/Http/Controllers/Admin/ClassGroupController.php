<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\Student;
use App\Models\TimetableEntry;
use App\Services\AcademicScope;
use App\Services\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Gère les groupes de classe et les affectations d’étudiants dans le périmètre autorisé. */
class ClassGroupController extends Controller
{
    /**
     * Injecte le service utilisé pour restreindre les groupes au périmètre académique du compte.
     */
    public function __construct(private AcademicScope $academicScope) {}

    /**
     * Liste les programmes et groupes paginés accessibles, avec leurs années et effectifs.
     */
    public function index(): Response
    {
        return Inertia::render('Admin/AcademicGroups/Index', [
            'programs' => $this->academicScope->applyToDepartmentRelation(
                Program::query(),
                request()->user(),
                'department'
            )->orderBy('name')->get(['id', 'department_id', 'code', 'name', 'degree_level', 'duration_years']),
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name', 'is_current']),
            'groups' => $this->academicScope->applyToDepartmentRelation(ClassGroup::query(), request()->user(), 'program.department')
                ->with(['program:id,code,name', 'academicYear:id,name'])
                ->withCount('enrollments')
                ->orderByDesc('academic_year_id')
                ->orderBy('level_code')
                ->orderBy('code')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    /**
     * Présente les étudiants du groupe, les groupes compatibles, les étudiants non affectés et les créneaux de salle.
     */
    public function show(ClassGroup $classGroup): Response
    {
        $classGroup->load(['program:id,department_id,code,name', 'program.department:id', 'academicYear:id,name']);
        abort_unless($this->academicScope->allowsDepartment(request()->user(), $classGroup->program?->department_id), 404);

        $students = $classGroup->enrollments()
            ->with(['student.user'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Enrollment $enrollment) {
                $student = $enrollment->student;

                return [
                    'id' => $student?->id,
                    'name' => trim(($student?->first_name ?? '').' '.($student?->last_name ?? '')),
                    'registration_number' => $student?->registration_number,
                    'email' => $student?->email,
                ];
            })
            ->values();

        $matchingGroups = ClassGroup::query()
            ->where('program_id', $classGroup->program_id)
            ->where('academic_year_id', $classGroup->academic_year_id)
            ->where('level_code', $classGroup->level_code)
            ->whereKeyNot($classGroup->id)
            ->withCount('enrollments')
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'capacity', 'level_code']);

        $availableStudents = Enrollment::query()
            ->with('student:id,registration_number,first_name,last_name,email')
            ->where('program_id', $classGroup->program_id)
            ->where('academic_year_id', $classGroup->academic_year_id)
            ->where('level', $classGroup->level_code)
            ->where('status', 'active')
            ->whereNull('class_id')
            ->orderBy('id')
            ->get(['id', 'student_id'])
            ->map(fn (Enrollment $enrollment) => [
                'id' => $enrollment->student?->id,
                'registration_number' => $enrollment->student?->registration_number,
                'name' => trim(($enrollment->student?->first_name ?? '').' '.($enrollment->student?->last_name ?? '')),
                'email' => $enrollment->student?->email,
            ])
            ->filter(fn (array $student) => $student['id'] !== null)
            ->values();

        $roomAssignments = TimetableEntry::query()
            ->with(['room:id,campus_id,code,name', 'room.campus:id,name', 'assignment.subject:id,code,name', 'assignment.teacher:id,name'])
            ->where('class_id', $classGroup->id)
            ->whereHas('assignment', fn ($query) => $query->where('academic_year_id', $classGroup->academic_year_id))
            ->orderBy('weekday')
            ->orderBy('start_time')
            ->get();

        return Inertia::render('Admin/AcademicGroups/Show', [
            'group' => $classGroup,
            'students' => $students,
            'matchingGroups' => $matchingGroups,
            'availableStudents' => $availableStudents,
            'roomAssignments' => $roomAssignments,
        ]);
    }

    /**
     * Affecte un étudiant au groupe après vérification de son inscription et de la compatibilité du programme.
     */
    public function assignStudent(
        Request $request,
        ClassGroup $classGroup,
        Student $student,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $this->ensureGroupAccess($classGroup);
        abort_unless($this->academicScope->allowsDepartment($request->user(), $student->department_id), 404);

        DB::transaction(function () use ($classGroup, $student) {
            $group = ClassGroup::query()->whereKey($classGroup->id)->lockForUpdate()->firstOrFail();
            $enrollment = Enrollment::query()
                ->where('student_id', $student->id)
                ->where('program_id', $group->program_id)
                ->where('academic_year_id', $group->academic_year_id)
                ->where('level', $group->level_code)
                ->where('status', 'active')
                ->whereNull('class_id')
                ->lockForUpdate()
                ->first();

            if (! $enrollment) {
                throw ValidationException::withMessages([
                    'student_id' => 'Aucune inscription active sans groupe ne correspond à cette filière, année et niveau.',
                ]);
            }

            if ($group->enrollments()->count() >= $group->capacity) {
                throw ValidationException::withMessages([
                    'student_id' => 'Ce groupe a atteint sa capacité maximale.',
                ]);
            }

            $enrollment->update(['class_id' => $group->id]);
        });
        $notifier->toUser(
            $student->user,
            'student.group_assigned',
            'Groupe pédagogique attribué',
            "Vous avez été affecté au groupe {$classGroup->code}. Consultez votre espace étudiant.",
            route('student.group'),
        );

        return redirect()->route('admin.academic-groups.show', $classGroup)
            ->with('success', 'L’étudiant a été affecté au groupe '.$classGroup->code.'.');
    }

    /**
     * Déplace un étudiant d’un groupe vers un autre en contrôlant les inscriptions et la capacité du groupe cible.
     */
    public function moveStudent(
        Request $request,
        ClassGroup $classGroup,
        Student $student,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $this->ensureGroupAccess($classGroup);
        abort_unless($this->academicScope->allowsDepartment($request->user(), $student->department_id), 404);

        $data = $request->validate([
            'new_group_id' => ['required', 'exists:classes,id'],
        ]);

        if ($data['new_group_id'] === $classGroup->id) {
            throw ValidationException::withMessages([
                'new_group_id' => 'Le groupe de destination doit être différent du groupe actuel.',
            ]);
        }

        $newGroupId = $data['new_group_id'];
        $newGroup = DB::transaction(function () use ($classGroup, $student, $newGroupId) {
            $groups = ClassGroup::query()
                ->whereIn('id', [$classGroup->id, $newGroupId])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $sourceGroup = $groups->get($classGroup->id);
            $destinationGroup = $groups->get($newGroupId);
            abort_unless($sourceGroup && $destinationGroup, 404);
            $sourceGroup->loadMissing('program.department');
            $destinationGroup->loadMissing('program.department');
            abort_unless($this->academicScope->allowsDepartment(request()->user(), $destinationGroup->program?->department_id), 404);

            $enrollment = $student->enrollments()
                ->where('class_id', $sourceGroup->id)
                ->where('academic_year_id', $sourceGroup->academic_year_id)
                ->latest('id')
                ->lockForUpdate()
                ->first();
            abort_unless($enrollment, 404, 'Cet étudiant n’est pas inscrit dans ce groupe pour cette année.');

            if ($destinationGroup->program_id !== $sourceGroup->program_id
                || (int) $destinationGroup->academic_year_id !== (int) $sourceGroup->academic_year_id
                || $destinationGroup->level_code !== $sourceGroup->level_code) {
                throw ValidationException::withMessages([
                    'new_group_id' => 'Le groupe de destination doit correspondre à la même filière, année et niveau.',
                ]);
            }

            if ($destinationGroup->enrollments()->whereKeyNot($enrollment->id)->count() >= $destinationGroup->capacity) {
                throw ValidationException::withMessages([
                    'new_group_id' => 'Ce groupe a atteint sa capacité maximale.',
                ]);
            }

            $enrollment->update(['class_id' => $destinationGroup->id]);

            return $destinationGroup;
        });
        $notifier->toUser(
            $student->user,
            'student.group_changed',
            'Groupe pédagogique modifié',
            "Votre groupe est maintenant {$newGroup->code}. Consultez votre espace étudiant.",
            route('student.group'),
        );

        return redirect()->route('admin.academic-groups.show', $classGroup)
            ->with('success', 'L’étudiant a été déplacé vers le groupe '.$newGroup->code.'.');
    }

    /**
     * Crée un groupe après vérification de son programme, de son année, de son niveau et de sa capacité.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'level_code' => ['required', 'regex:/^(L[1-7]|M[1-2]|D[1-3])$/'],
            'code' => ['required', 'string', 'max:20', 'alpha_dash'],
            'name' => ['required', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $request->validate([
            'code' => [Rule::unique('classes', 'code')
                ->where('program_id', $data['program_id'])
                ->where('academic_year_id', $data['academic_year_id'])
                ->where('level_code', strtoupper($data['level_code']))],
        ]);

        $program = Program::findOrFail($data['program_id']);
        abort_unless($this->academicScope->allowsDepartment($request->user(), $program->department_id), 404);
        abort_unless($this->levelMatchesProgram($data['level_code'], $program->degree_level, $program->duration_years), 422, 'Le niveau choisi ne correspond pas au diplôme de la filière.');

        ClassGroup::create([
            ...$data,
            'code' => strtoupper($data['code']),
            'level_code' => strtoupper($data['level_code']),
            'level' => (int) preg_replace('/\D/', '', $data['level_code']),
        ]);

        return redirect()->route('admin.academic-groups.index')->with('success', 'Groupe pédagogique créé.');
    }

    /**
     * Supprime le groupe uniquement s’il ne contient aucune inscription.
     */
    public function destroy(ClassGroup $classGroup): RedirectResponse
    {
        $this->ensureGroupAccess($classGroup);

        if ($classGroup->enrollments()->exists()) {
            return back()->withErrors(['group' => 'Ce groupe contient des étudiants inscrits et ne peut pas être supprimé.']);
        }

        $classGroup->delete();

        return back()->with('success', 'Groupe pédagogique supprimé.');
    }

    /**
     * Vérifie que le niveau de groupe correspond au cycle et à la durée du programme.
     */
    private function levelMatchesProgram(string $level, string $degree, int $duration): bool
    {
        $prefix = match ($degree) {
            'LICENCE' => 'L',
            'MASTER' => 'M',
            'DOCTORAT' => 'D',
            'DUT' => 'L',
            default => '',
        };

        return $prefix !== ''
            && str_starts_with(strtoupper($level), $prefix)
            && (int) substr($level, 1) <= $duration;
    }

    /**
     * Vérifie que le programme du groupe appartient au périmètre de département du compte connecté.
     */
    private function ensureGroupAccess(ClassGroup $classGroup): void
    {
        $classGroup->loadMissing('program.department');
        abort_unless($this->academicScope->allowsDepartment(request()->user(), $classGroup->program?->department_id), 404);
    }
}
