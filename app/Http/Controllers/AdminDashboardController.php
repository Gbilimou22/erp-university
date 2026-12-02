<?php
// Rôle du fichier : app/Http/Controllers/AdminDashboardController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use App\Models\Faculty;
use App\Models\Department;
use App\Services\AcademicScope;

// Rôle de la classe : AdminDashboardController — encapsuler uniquement les responsabilités propres à ce domaine.
class AdminDashboardController extends Controller
{
    public function __construct(private AcademicScope $academicScope)
    {
    }

    // Rôle de la méthode : index — charge les données nécessaires à la vue avec les filtres et la pagination attendus.
    public function index(): Response
    {
        $user = request()->user();
        $departmentIds = $this->academicScope->departmentIds($user);
        $students = $this->academicScope->applyToDepartmentColumn(Student::query(), $user);
        $programs = $this->academicScope->applyToDepartmentColumn(Program::query(), $user);
        $enrollments = $this->academicScope->applyToDepartmentRelation(Enrollment::query(), $user, 'program.department');
        $faculties = $this->academicScope->applyToFacultyColumn(Faculty::query(), $user);
        $departments = $this->academicScope->applyToDepartmentColumn(Department::query(), $user, 'id');
        $teachers = User::query()->where('role', 'teacher');

        if ($this->academicScope->isRestricted($user)) {
            $teachers->whereHas(
                'taughtSubjectAssignments.subject',
                fn ($subjects) => $subjects->whereIn('department_id', $departmentIds)
            );
        }

        $stats = [
            'total_students'    => (clone $students)->count(),
            'active_students'   => (clone $students)->where('status', 'active')->count(),
            'total_teachers'    => $teachers->count(),
            'total_programs'    => $programs->count(),
            'total_enrollments' => $enrollments->count(),
            'total_faculties'   => $faculties->count(),
            'total_departments' => $departments->count(),
        ];

        $enrollmentsByFaculty = $faculties->withCount([
            'enrollments' => fn ($facultyEnrollments) => $this->academicScope->applyToDepartmentRelation(
                $facultyEnrollments,
                $user,
                'program.department'
            ),
        ])
            ->orderBy('name')
            ->get()
            ->map(fn($faculty) => [
                'name'  => $faculty->name,
                'count' => $faculty->enrollments_count,
            ]);

        $monthlyNewStudents = collect(range(5, 0))
            ->map(function (int $monthsAgo) use ($students) {
                $monthStart = now()->startOfMonth()->subMonths($monthsAgo);

                return [
                    'month' => $monthStart->copy()->locale('fr')->translatedFormat('M Y'),
                    'count' => (clone $students)
                        ->where('created_at', '>=', $monthStart)
                        ->where('created_at', '<', $monthStart->copy()->addMonth())
                        ->count(),
                ];
            })
            ->values();

        $recentStudents = $students->with(['user', 'department.faculty', 'enrollments.faculty'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'stats'                => $stats,
            'enrollmentsByFaculty'  => $enrollmentsByFaculty,
            'monthlyNewStudents'    => $monthlyNewStudents,
            'recentStudents'        => $recentStudents,
            'today'                 => now()->locale('fr')->translatedFormat('l j F Y'),
        ]);
    }
}
