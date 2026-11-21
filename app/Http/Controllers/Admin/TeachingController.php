<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Admin/TeachingController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseUnit;
use App\Models\Department;
use App\Models\AcademicYear;
use App\Models\Faculty;
use App\Models\Subject;
use App\Models\User;
use App\Models\SubjectTeacherAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

// SECTION FRANCAISE : classe TeachingController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class TeachingController extends Controller
{
    // SECTION FRANCAISE : methode index — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function index(): Response
    {
        return Inertia::render('Admin/Teaching/Index', [
            'faculties' => Faculty::query()->orderBy('name')->get(['id', 'name', 'code']),
            'departments' => Department::query()->orderBy('name')->get(['id', 'faculty_id', 'name', 'code']),
            'courseUnits' => CourseUnit::query()->with('faculty:id,name,code')->withCount('subjects')
                ->orderBy('name')->paginate(20)->withQueryString(),
            'courseUnitOptions' => CourseUnit::query()->orderBy('name')->get(['id', 'faculty_id', 'code', 'name']),
        ]);
    }

    // SECTION FRANCAISE : methode subjects — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function subjects(): Response
    {
        return Inertia::render('Admin/Teaching/Subjects', [
            'departments' => Department::query()->orderBy('name')->get(['id', 'faculty_id', 'name', 'code']),
            'courseUnits' => CourseUnit::query()->orderBy('name')->get(['id', 'faculty_id', 'code', 'name', 'credits']),
            'subjects' => Subject::query()->with([
                'courseUnit:id,faculty_id,code,name,credits',
                'courseUnit.faculty:id,name,code',
                'department:id,name,code',
            ])->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    // SECTION FRANCAISE : methode assignments — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function assignments(): Response
    {
        $years = AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name', 'is_current']);

        return Inertia::render('Admin/Teaching/Assignments', [
            'academicYears' => $years,
            'currentYearId' => $years->firstWhere('is_current', true)?->id ?? $years->first()?->id,
            'teachers' => User::query()->where('role', 'teacher')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']),
            'subjectOptions' => Subject::query()->orderBy('name')->get(['id', 'code', 'name']),
            'subjects' => Subject::query()->with(['courseUnit:id,code,name', 'teachers:id,name,email'])
                ->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    // SECTION FRANCAISE : methode storeAssignment — execute la logique metier puis controle, retourne ou persiste le resultat.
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
        SubjectTeacherAssignment::create($data);

        return back()->with('success', 'Enseignant affecté à cette matière pour l’année sélectionnée.');
    }

    // SECTION FRANCAISE : methode destroyAssignment — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function destroyAssignment(Request $request, Subject $subject, User $teacher): RedirectResponse
    {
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

    // SECTION FRANCAISE : methode storeCourseUnit — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function storeCourseUnit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'faculty_id' => ['required', 'exists:faculties,id'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', 'unique:course_units,code'],
            'name' => ['required', 'string', 'max:150'],
            'credits' => ['required', 'integer', 'min:1', 'max:60'],
        ]);
        CourseUnit::create([...$data, 'code' => strtoupper($data['code'])]);

        return back()->with('success', 'Unité d’enseignement créée.');
    }

    // SECTION FRANCAISE : methode updateCourseUnit — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function updateCourseUnit(Request $request, CourseUnit $courseUnit): RedirectResponse
    {
        $data = $request->validate([
            'faculty_id' => ['required', 'exists:faculties,id'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('course_units', 'code')->ignore($courseUnit->id)],
            'name' => ['required', 'string', 'max:150'],
            'credits' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        if ($courseUnit->curriculumSemesters()->whereHas('curriculum.program.department', fn ($query) => $query->where('faculty_id', '!=', $data['faculty_id']))->exists()) {
            return back()->withErrors(['faculty_id' => 'Retirez d’abord cette UE des maquettes rattachées à sa faculté actuelle.']);
        }
        $courseUnit->update([...$data, 'code' => strtoupper($data['code'])]);

        return back()->with('success', 'Unité d’enseignement mise à jour.');
    }

    // SECTION FRANCAISE : methode destroyCourseUnit — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function destroyCourseUnit(CourseUnit $courseUnit): RedirectResponse
    {
        if ($courseUnit->curriculumSemesters()->exists()) {
            return back()->withErrors(['courseUnit' => 'Retirez d’abord cette UE des maquettes pédagogiques.']);
        }
        if ($courseUnit->subjects()->whereHas('grades')->exists()) {
            return back()->withErrors(['courseUnit' => 'Cette UE contient des matières avec des notes et ne peut pas être supprimée.']);
        }
        $courseUnit->delete();

        return back()->with('success', 'Unité d’enseignement supprimée.');
    }

    // SECTION FRANCAISE : methode storeSubject — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function storeSubject(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_unit_id' => ['required', 'exists:course_units,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', 'unique:subjects,code'],
            'name' => ['required', 'string', 'max:150'],
            'coefficient' => ['required', 'numeric', 'gt:0', 'max:99.99'],
        ]);
        $this->ensureDepartmentMatchesCourseUnit((int) $data['department_id'], (int) $data['course_unit_id']);
        Subject::create([...$data, 'code' => strtoupper($data['code'])]);

        return redirect()->route('admin.teaching.subjects.index')->with('success', 'Matière (ECUE) créée.');
    }

    // SECTION FRANCAISE : methode updateSubject — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function updateSubject(Request $request, Subject $subject): RedirectResponse
    {
        $data = $request->validate([
            'course_unit_id' => ['required', 'exists:course_units,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('subjects', 'code')->ignore($subject->id)],
            'name' => ['required', 'string', 'max:150'],
            'coefficient' => ['required', 'numeric', 'gt:0', 'max:99.99'],
        ]);
        $this->ensureDepartmentMatchesCourseUnit((int) $data['department_id'], (int) $data['course_unit_id']);
        $subject->update([...$data, 'code' => strtoupper($data['code'])]);

        return redirect()->route('admin.teaching.subjects.index')->with('success', 'Matière mise à jour.');
    }

    // SECTION FRANCAISE : methode ensureDepartmentMatchesCourseUnit — execute la logique metier puis controle, retourne ou persiste le resultat.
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

    // SECTION FRANCAISE : methode destroySubject — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function destroySubject(Subject $subject): RedirectResponse
    {
        if ($subject->grades()->exists()) {
            return back()->withErrors(['subject' => 'Cette matière contient des notes et ne peut pas être supprimée.']);
        }
        $subject->delete();

        return back()->with('success', 'Matière supprimée.');
    }
}
