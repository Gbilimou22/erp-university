<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseUnit;
use App\Models\Department;
use App\Models\AcademicYear;
use App\Models\Faculty;
use App\Models\Subject;
use App\Models\User;
use App\Models\SubjectTeacherAssignment;
use App\Services\AcademicScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Gère les matières, unités de cours et affectations d’enseignants selon le périmètre académique. */
class TeachingController extends Controller
{
    /**
     * Initialise les propriétés à partir des dépendances ou valeurs fournies au constructeur.
     */
    public function __construct(private AcademicScope $academicScope)
    {
    }

    /**
     * Charge les informations nécessaires à cette page en respectant les droits du compte courant.
     */
    public function index(): Response
    {
        $user = request()->user();
        $courseUnits = $this->academicScope->applyToCourseUnits(CourseUnit::query(), $user);
        if ($this->academicScope->isRestricted($user)) {
            $courseUnits->withCount([
                'subjects' => fn ($subjects) => $subjects->whereIn('department_id', $this->academicScope->departmentIds($user)),
            ]);
        } else {
            $courseUnits->withCount('subjects');
        }

        return Inertia::render('Admin/Teaching/Index', [
            'faculties' => $this->academicScope->applyToFacultyColumn(Faculty::query(), $user)
                ->orderBy('name')->get(['id', 'name', 'code']),
            'departments' => $this->academicScope->applyToDepartmentColumn(Department::query(), $user, 'id')
                ->orderBy('name')->get(['id', 'faculty_id', 'name', 'code']),
            'courseUnits' => $courseUnits->with('faculty:id,name,code')
                ->orderBy('name')->paginate(20)->withQueryString(),
            'courseUnitOptions' => $this->academicScope->applyToCourseUnits(CourseUnit::query(), $user)
                ->orderBy('name')->get(['id', 'faculty_id', 'code', 'name']),
        ]);
    }

    /**
     * Liste les matières visibles dans le périmètre académique du compte.
     */
    public function subjects(): Response
    {
        return Inertia::render('Admin/Teaching/Subjects', [
            'departments' => $this->academicScope->applyToDepartmentColumn(Department::query(), request()->user(), 'id')
                ->orderBy('name')->get(['id', 'faculty_id', 'name', 'code']),
            'courseUnits' => $this->academicScope->applyToCourseUnits(CourseUnit::query(), request()->user())
                ->orderBy('name')->get(['id', 'faculty_id', 'code', 'name', 'credits']),
            'subjects' => $this->academicScope->applyToDepartmentColumn(Subject::query(), request()->user())->with([
                'courseUnit:id,faculty_id,code,name,credits',
                'courseUnit.faculty:id,name,code',
                'department:id,name,code',
            ])->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    /**
     * Liste les affectations enseignant-matière de l’année courante dans le périmètre autorisé.
     */
    public function assignments(): Response
    {
        $years = AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name', 'is_current']);
        $user = request()->user();
        $teachers = User::query()->where('role', 'teacher');
        if ($this->academicScope->isRestricted($user)) {
            $departmentIds = $this->academicScope->departmentIds($user);
            if ($departmentIds->isEmpty()) {
                $teachers->whereRaw('1 = 0');
            } else {
                $teachers->whereDoesntHave(
                    'taughtSubjectAssignments.subject',
                    fn ($query) => $query->whereNotIn('department_id', $departmentIds)
                );
            }
        }

        return Inertia::render('Admin/Teaching/Assignments', [
            'academicYears' => $years,
            'currentYearId' => $years->firstWhere('is_current', true)?->id ?? $years->first()?->id,
            'teachers' => $teachers->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']),
            'subjectOptions' => $this->academicScope->applyToDepartmentColumn(Subject::query(), $user)->orderBy('name')->get(['id', 'code', 'name']),
            'subjects' => $this->academicScope->applyToDepartmentColumn(Subject::query(), $user)
                ->with(['courseUnit:id,code,name', 'teachers:id,name,email'])
                ->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    /**
     * Valide la requête puis crée les données métier associées à cette opération.
     */
    public function storeAssignment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'teacher_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'teacher')->where('is_active', true)),
                Rule::unique('subject_teacher_assignments', 'teacher_id')
                    ->where('subject_id', $request->input('subject_id'))
                    ->where('academic_year_id', $request->input('academic_year_id')),
            ],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
        ]);
        $subject = Subject::query()->findOrFail($data['subject_id']);
        abort_unless($this->academicScope->allowsDepartment($request->user(), $subject->department_id), 404);
        $teacher = User::query()->findOrFail($data['teacher_id']);
        if ($this->academicScope->isRestricted($request->user())) {
            $departmentIds = $this->academicScope->departmentIds($request->user());
            abort_unless(
                $departmentIds->isNotEmpty()
                    && ! $teacher->taughtSubjectAssignments()
                        ->whereHas('subject', fn ($subjects) => $subjects->whereNotIn('department_id', $departmentIds))
                        ->exists(),
                404
            );
        }
        SubjectTeacherAssignment::create($data);

        return back()->with('success', 'Enseignant affecté à cette matière pour l’année sélectionnée.');
    }

    /**
     * Supprime ou désactive la ressource après contrôle des règles et dépendances métier.
     */
    public function destroyAssignment(Request $request, Subject $subject, User $teacher): RedirectResponse
    {
        abort_unless($this->academicScope->allowsDepartment($request->user(), $subject->department_id), 404);

        $data = $request->validate(['academic_year_id' => ['required', 'exists:academic_years,id']]);
        $assignment = SubjectTeacherAssignment::query()
            ->where('subject_id', $subject->id)
            ->where('teacher_id', $teacher->id)
            ->where('academic_year_id', $data['academic_year_id'])
            ->first();
        if ($assignment?->timetableEntries()->exists()) {
            return back()->withErrors(['assignment' => 'Supprimez d’abord les créneaux de cette affectation.']);
        }
        $subject->teachers()->newPivotStatement()
            ->where('subject_id', $subject->id)
            ->where('teacher_id', $teacher->id)
            ->where('academic_year_id', $data['academic_year_id'])
            ->delete();

        return back()->with('success', 'Affectation supprimée.');
    }

    /**
     * Valide la requête puis crée les données métier associées à cette opération.
     */
    public function storeCourseUnit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'faculty_id' => ['required', 'exists:faculties,id'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', 'unique:course_units,code'],
            'name' => ['required', 'string', 'max:150'],
            'credits' => ['required', 'integer', 'min:1', 'max:60'],
        ]);
        abort_unless($this->academicScope->allowsFaculty($request->user(), $data['faculty_id']), 404);
        CourseUnit::create([...$data, 'code' => strtoupper($data['code'])]);

        return back()->with('success', 'Unité d’enseignement créée.');
    }

    /**
     * Valide puis enregistre les changements autorisés sur les données concernées.
     */
    public function updateCourseUnit(Request $request, CourseUnit $courseUnit): RedirectResponse
    {
        abort_unless($this->academicScope->allowsFaculty($request->user(), $courseUnit->faculty_id), 404);

        $data = $request->validate([
            'faculty_id' => ['required', 'exists:faculties,id'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('course_units', 'code')->ignore($courseUnit->id)],
            'name' => ['required', 'string', 'max:150'],
            'credits' => ['required', 'integer', 'min:1', 'max:60'],
        ]);
        abort_unless($this->academicScope->allowsFaculty($request->user(), $data['faculty_id']), 404);

        if ($courseUnit->curriculumSemesters()->whereHas('curriculum.program.department', fn ($query) => $query->where('faculty_id', '!=', $data['faculty_id']))->exists()) {
            return back()->withErrors(['faculty_id' => 'Retirez d’abord cette UE des maquettes rattachées à sa faculté actuelle.']);
        }
        $courseUnit->update([...$data, 'code' => strtoupper($data['code'])]);

        return back()->with('success', 'Unité d’enseignement mise à jour.');
    }

    /**
     * Supprime ou désactive la ressource après contrôle des règles et dépendances métier.
     */
    public function destroyCourseUnit(CourseUnit $courseUnit): RedirectResponse
    {
        abort_unless($this->academicScope->allowsFaculty(request()->user(), $courseUnit->faculty_id), 404);

        if ($courseUnit->curriculumSemesters()->exists()) {
            return back()->withErrors(['courseUnit' => 'Retirez d’abord cette UE des maquettes pédagogiques.']);
        }
        if ($courseUnit->subjects()->whereHas('grades')->exists()) {
            return back()->withErrors(['courseUnit' => 'Cette UE contient des matières avec des notes et ne peut pas être supprimée.']);
        }
        $courseUnit->delete();

        return back()->with('success', 'Unité d’enseignement supprimée.');
    }

    /**
     * Valide la requête puis crée les données métier associées à cette opération.
     */
    public function storeSubject(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_unit_id' => ['required', 'exists:course_units,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', 'unique:subjects,code'],
            'name' => ['required', 'string', 'max:150'],
            'coefficient' => ['required', 'numeric', 'gt:0', 'max:99.99'],
        ]);
        abort_unless($this->academicScope->allowsDepartment($request->user(), $data['department_id']), 404);
        $this->ensureDepartmentMatchesCourseUnit((int) $data['department_id'], (int) $data['course_unit_id']);
        Subject::create([...$data, 'code' => strtoupper($data['code'])]);

        return redirect()->route('admin.teaching.subjects.index')->with('success', 'Matière (ECUE) créée.');
    }

    /**
     * Valide puis enregistre les changements autorisés sur les données concernées.
     */
    public function updateSubject(Request $request, Subject $subject): RedirectResponse
    {
        $this->ensureSubjectAccess($subject);

        $data = $request->validate([
            'course_unit_id' => ['required', 'exists:course_units,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('subjects', 'code')->ignore($subject->id)],
            'name' => ['required', 'string', 'max:150'],
            'coefficient' => ['required', 'numeric', 'gt:0', 'max:99.99'],
        ]);
        abort_unless($this->academicScope->allowsDepartment($request->user(), $data['department_id']), 404);
        $this->ensureDepartmentMatchesCourseUnit((int) $data['department_id'], (int) $data['course_unit_id']);
        $subject->update([...$data, 'code' => strtoupper($data['code'])]);

        return redirect()->route('admin.teaching.subjects.index')->with('success', 'Matière mise à jour.');
    }

    /**
     * Refuse le traitement lorsque les données ou le périmètre ne satisfont pas les règles métier attendues.
     */
    private function ensureDepartmentMatchesCourseUnit(int $departmentId, int $courseUnitId): void
    {
        $departmentFacultyId = Department::query()->whereKey($departmentId)->value('faculty_id');
        $unitFacultyId = CourseUnit::query()->whereKey($courseUnitId)->value('faculty_id');
        if (! $departmentFacultyId || (int) $departmentFacultyId !== (int) $unitFacultyId) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'department_id' => "Le departement choisi doit appartenir a la faculte de l’UE selectionnee.",
            ]);
        }
    }

    /**
     * Supprime ou désactive la ressource après contrôle des règles et dépendances métier.
     */
    public function destroySubject(Subject $subject): RedirectResponse
    {
        $this->ensureSubjectAccess($subject);

        if ($subject->grades()->exists()) {
            return back()->withErrors(['subject' => 'Cette matière contient des notes et ne peut pas être supprimée.']);
        }
        $subject->delete();

        return back()->with('success', 'Matière supprimée.');
    }

    /**
     * Refuse le traitement lorsque les données ou le périmètre ne satisfont pas les règles métier attendues.
     */
    private function ensureSubjectAccess(Subject $subject): void
    {
        abort_unless($this->academicScope->allowsDepartment(request()->user(), $subject->department_id), 404);
    }
}
