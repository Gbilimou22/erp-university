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

// Rôle de la classe : AdminDashboardController — encapsuler uniquement les responsabilités propres à ce domaine.
class AdminDashboardController extends Controller
{
    // Rôle de la méthode : index — charge les données nécessaires à la vue avec les filtres et la pagination attendus.
    public function index(): Response
    {
        $stats = [
            'total_students'    => Student::count(),
            'active_students'   => Student::where('status', 'active')->count(),
            'total_teachers'    => User::where('role', 'teacher')->count(),
            'total_programs'    => Program::count(),
            'total_enrollments' => Enrollment::count(),
            'total_faculties'   => Faculty::count(),
            'total_departments' => Department::count(),
        ];

        $enrollmentsByFaculty = Faculty::withCount('enrollments')
            ->orderBy('name')
            ->get()
            ->map(fn($faculty) => [
                'name'  => $faculty->name,
                'count' => $faculty->enrollments_count,
            ]);

        $monthlyNewStudents = collect(range(5, 0))
            ->map(function (int $monthsAgo) {
                $monthStart = now()->startOfMonth()->subMonths($monthsAgo);

                return [
                    'month' => $monthStart->copy()->locale('fr')->translatedFormat('M Y'),
                    'count' => Student::query()
                        ->where('created_at', '>=', $monthStart)
                        ->where('created_at', '<', $monthStart->copy()->addMonth())
                        ->count(),
                ];
            })
            ->values();

        $recentStudents = Student::with(['user', 'department.faculty', 'enrollments.faculty'])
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
