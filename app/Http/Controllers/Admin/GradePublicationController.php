<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Subject;
use App\Models\SubjectTeacherAssignment;
use App\Models\User;
use App\Notifications\GradesPublishedNotification;
use App\Services\AcademicScope;
use App\Services\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Prépare et publie les notes en respectant le périmètre académique et les règles de publication. */
class GradePublicationController extends Controller
{
    /**
     * Initialise les propriétés à partir des dépendances ou valeurs fournies au constructeur.
     */
    public function __construct(private AcademicScope $academicScope) {}

    /**
     * Charge les informations nécessaires à cette page en respectant les droits du compte courant.
     */
    public function index(): Response
    {
        $assessments = Grade::query()
            ->join('enrollments', 'grades.enrollment_id', '=', 'enrollments.id')
            ->join('subjects', 'grades.subject_id', '=', 'subjects.id')
            ->join('academic_years', 'enrollments.academic_year_id', '=', 'academic_years.id')
            ->where('grades.status', 'draft')
            ->when(
                $this->academicScope->isRestricted(request()->user()),
                fn ($query) => $query->whereIn('subjects.department_id', $this->academicScope->departmentIds(request()->user()))
            )
            ->select([
                'grades.subject_id',
                'grades.assessment_id',
                'grades.type',
                'grades.assessment_label',
                'enrollments.academic_year_id',
                'subjects.code as subject_code',
                'subjects.name as subject_name',
                'academic_years.name as academic_year_name',
            ])
            ->selectRaw('COUNT(DISTINCT grades.enrollment_id) as student_count')
            ->groupBy([
                'grades.subject_id', 'grades.assessment_id', 'grades.type', 'grades.assessment_label',
                'enrollments.academic_year_id', 'subjects.code', 'subjects.name', 'academic_years.name',
            ])
            ->orderBy('academic_years.name')
            ->orderBy('subjects.name')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Admin/Grades/Index', [
            'assessments' => $assessments,
            'flash' => ['success' => session('success'), 'error' => session('error')],
            'canPublish' => request()->user()?->hasPermission('grades.publish') ?? false,
        ]);
    }

    /**
     * Publie les notes admissibles du périmètre et notifie les étudiants concernés.
     */
    public function publish(Request $request, WorkflowNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')],
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')],
            'type' => ['required', Rule::in(['cc', 'exam', 'rattrapage'])],
            'assessment_label' => ['nullable', 'string', 'max:100'],
            'assessment_id' => ['nullable', 'integer', Rule::exists('assessments', 'id')],
        ]);
        $subject = Subject::query()->findOrFail($data['subject_id']);
        abort_unless($this->academicScope->allowsDepartment($request->user(), $subject->department_id), 404);

        $count = DB::transaction(function () use ($data, $request, $notifier) {
            $subject = Subject::query()->lockForUpdate()->findOrFail($data['subject_id']);
            abort_unless($this->academicScope->allowsDepartment($request->user(), $subject->department_id), 404);

            $grades = Grade::query()
                ->where('subject_id', $data['subject_id'])
                ->where('type', $data['type'])
                ->where('status', 'draft')
                ->whereHas('enrollment', fn ($query) => $query->where('academic_year_id', $data['academic_year_id']))
                ->where('assessment_id', $data['assessment_id'] ?? null)
                ->when(
                    $data['assessment_label'] === null,
                    fn ($query) => $query->whereNull('assessment_label'),
                    fn ($query) => $query->where('assessment_label', $data['assessment_label']),
                )
                ->lockForUpdate();

            $gradeRows = $grades->get(['id', 'entered_by', 'enrollment_id']);
            $gradeIds = $gradeRows->pluck('id');
            $count = $gradeIds->count();
            if ($count === 0) {
                return 0;
            }

            Grade::query()->whereIn('id', $gradeIds)->update([
                'status' => 'published',
                'published_by' => $request->user()->id,
                'published_at' => now(),
            ]);

            $teacherIds = $gradeRows->pluck('entered_by')->filter()->merge(
                SubjectTeacherAssignment::query()
                    ->where('subject_id', $data['subject_id'])
                    ->where('academic_year_id', $data['academic_year_id'])
                    ->pluck('teacher_id')
            )->unique();
            $teachers = User::query()->whereIn('id', $teacherIds)->where('role', 'teacher')->get();
            $yearName = AcademicYear::query()->whereKey($data['academic_year_id'])->value('name');
            foreach ($teachers as $teacher) {
                $teacher->notify(new GradesPublishedNotification(
                    subjectId: (int) $data['subject_id'],
                    subjectName: $subject?->name ?? 'Matière',
                    academicYear: $yearName ?? '',
                    assessmentType: $data['type'],
                    assessmentLabel: $data['assessment_label'],
                    gradeCount: $count,
                ));
            }

            $studentUsers = Enrollment::query()
                ->with('student.user')
                ->whereIn('id', $gradeRows->pluck('enrollment_id')->unique())
                ->get()
                ->map(fn (Enrollment $enrollment) => $enrollment->student?->user)
                ->filter();
            $notifier->toUsers(
                $studentUsers,
                'grades.published',
                'Notes disponibles',
                'Les notes d’une évaluation ont été publiées. Consultez votre relevé de notes.',
                route('student.grades.index'),
            );

            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => 'grades.assessment_published',
                'after' => [
                    'subject_id' => $data['subject_id'],
                    'academic_year_id' => $data['academic_year_id'],
                    'type' => $data['type'],
                    'assessment_label' => $data['assessment_label'],
                    'grade_count' => $count,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $count;
        });

        if ($count === 0) {
            return back()->with('error', 'Aucune note brouillon ne correspond à cette évaluation.');
        }

        return back()->with('success', "{$count} note(s) publiée(s). Les étudiants peuvent maintenant les consulter.");
    }
}
