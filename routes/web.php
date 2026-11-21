<?php
// FICHIER MAINTENABLE : routes/web.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

use App\Http\Controllers\Admin\AcademicStructureController;
use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AccountRecoveryController;
use App\Http\Controllers\Admin\AdmissionController;
use App\Http\Controllers\Admin\ClassGroupController;
use App\Http\Controllers\Admin\CurriculumController;
use App\Http\Controllers\Admin\FinanceController as AdminFinanceController;
use App\Http\Controllers\Admin\GradePublicationController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\TeachingController;
use App\Http\Controllers\Admin\TimetableController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Auth\FirstLoginPasswordController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\AssessmentController as StudentAssessmentController;
use App\Http\Controllers\Student\FinanceController as StudentFinanceController;
use App\Http\Controllers\Student\GradeController as StudentGradeController;
use App\Http\Controllers\Student\GroupController as StudentGroupController;
use App\Http\Controllers\Student\TimetableController as StudentTimetableController;
use App\Http\Controllers\Teacher\AssessmentController as TeacherAssessmentController;
use App\Http\Controllers\Teacher\NotificationController as TeacherNotificationController;
use App\Http\Controllers\Teacher\TeachingProgressController;
use App\Http\Controllers\Teacher\TimetableController as TeacherTimetableController;
use App\Http\Controllers\Teacher\WorkspaceController as TeacherWorkspaceController;
use App\Http\Middleware\RequirePasswordChange;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\Grade;
use App\Models\SubjectTeacherAssignment;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// 1. Portail Unifié (Accueil)
// SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
Route::get('/', [PortalController::class, 'index'])->name('portal.index');

// 2. Première Connexion (Changement de mot de passe obligatoire)
// SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
Route::middleware(['auth', 'active'])->prefix('first-login')->name('first-login.')->group(function () {
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::get('/password', [FirstLoginPasswordController::class, 'edit'])->name('password.edit');
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::put('/password', [FirstLoginPasswordController::class, 'update'])->name('password.update');
});

// 3. Espaces Sécurisés
// SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
Route::middleware(['auth', 'active', 'verified', RequirePasswordChange::class])->group(function () {

    // --- DASHBOARD GÉNÉRAL DE REDIRECTION (/dashboard) ---
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::get('/dashboard', function () {
        $user = auth()->user();
        $role = strtoupper($user->role ?? $user->user_type ?? 'ADMIN');

        return match ($role) {
            'STUDENT' => redirect()->route('student.dashboard'),
            'TEACHER' => redirect()->route('teacher.dashboard'),
            'PARENT' => redirect()->route('parent.dashboard'),
            default => redirect()->route('admin.dashboard'),
        };
    })->name('dashboard');

    // --- ESPACE ADMIN (/admin/...) ---
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::prefix('admin')->name('admin.')->middleware('role:admin,registrar,faculty_head,department_head,finance,hr,librarian,auditor')->group(function () {

        // Tableau de bord Admin
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/account-recovery', [AccountRecoveryController::class, 'index'])->name('account-recovery.index')->middleware('permission:settings.manage');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/account-recovery/{user}/reset', [AccountRecoveryController::class, 'reset'])->name('account-recovery.reset')->middleware('permission:settings.manage');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/grades/publication', [GradePublicationController::class, 'index'])->name('grades.index')->middleware('permission:grades.view');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/grades/publication', [GradePublicationController::class, 'publish'])->name('grades.publish')->middleware('permission:grades.publish');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/finance', [AdminFinanceController::class, 'index'])->name('finance.index')->middleware('permission:finance.view');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/finance/fees/{fee}/payments', [AdminFinanceController::class, 'recordPayment'])->name('finance.payments.store')->middleware('permission:finance.manage');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/admissions', [AdmissionController::class, 'index'])->name('admissions.index')->middleware('permission:admissions.view');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/admissions', [AdmissionController::class, 'store'])->name('admissions.store')->middleware('permission:admissions.manage');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/admissions/{admission}/decide', [AdmissionController::class, 'decide'])->name('admissions.decide')->middleware('permission:admissions.manage');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::patch('/admissions/documents/{document}/verify', [AdmissionController::class, 'verifyDocument'])->name('admissions.documents.verify')->middleware('permission:admissions.manage');

        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index')->middleware('permission:settings.manage');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/settings/platform', [SettingsController::class, 'updatePlatform'])->name('settings.platform.update')->middleware('permission:settings.manage');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::put('/settings/departments/{department}/fee-schedule', [SettingsController::class, 'saveDepartmentFeeSchedule'])->name('settings.departments.fee-schedule.update')->middleware('permission:settings.manage');

        // Enseignants
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index')->middleware('permission:teachers.view');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/teachers/create', [TeacherController::class, 'create'])->name('teachers.create')->middleware('permission:teachers.manage');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/teachers/{teacher}', [TeacherController::class, 'show'])->name('teachers.show')->middleware('permission:teachers.view');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store')->middleware('permission:teachers.manage');

        // Maquette Pédagogique
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::controller(CurriculumController::class)->prefix('curricula')->name('curricula.')->middleware('permission:academic.manage')->group(function () {
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::get('/', 'index')->name('index');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/', 'store')->name('store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/{curriculum}', 'destroy')->name('destroy');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/{curriculum}/semesters', 'storeSemester')->name('semesters.store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/semesters/{semester}', 'destroySemester')->name('semesters.destroy');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/semesters/{semester}/course-units', 'attachCourseUnit')->name('course-units.attach');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/semesters/{semester}/course-units/{courseUnit}', 'detachCourseUnit')->name('course-units.detach');
        });

        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::controller(ClassGroupController::class)->prefix('academic-groups')->name('academic-groups.')->middleware('permission:academic.manage')->group(function () {
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::get('/', 'index')->name('index');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::get('/{classGroup}', 'show')->name('show');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/', 'store')->name('store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/{classGroup}/students/{student}/assign', 'assignStudent')->name('students.assign');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/{classGroup}/students/{student}/move', 'moveStudent')->name('students.move');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/{classGroup}', 'destroy')->name('destroy');
        });

        // Emploi du temps (Admin)
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::controller(TimetableController::class)->prefix('timetable')->name('timetable.')->middleware('permission:scheduling.manage')->group(function () {
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::get('/', 'index')->name('index');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::get('/rooms', 'rooms')->name('rooms.index');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::get('/entries', 'entries')->name('entries.index');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/rooms', 'storeRoom')->name('rooms.store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/rooms/{room}', 'destroyRoom')->name('rooms.destroy');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/entries', 'storeEntry')->name('entries.store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/entries/{entry}', 'destroyEntry')->name('entries.destroy');
        });

        // Enseignements
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::prefix('teaching')->name('teaching.')->controller(TeachingController::class)->middleware('permission:academic.manage')->group(function () {
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::get('/course-units', 'index')->name('index');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::get('/subjects', 'subjects')->name('subjects.index');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::get('/assignments', 'assignments')->name('assignments');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/assignments', 'storeAssignment')->name('assignments.store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/assignments/{subject}/{teacher}', 'destroyAssignment')->name('assignments.destroy');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/course-units', 'storeCourseUnit')->name('course-units.store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::put('/course-units/{courseUnit}', 'updateCourseUnit')->name('course-units.update');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/course-units/{courseUnit}', 'destroyCourseUnit')->name('course-units.destroy');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/subjects', 'storeSubject')->name('subjects.store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::put('/subjects/{subject}', 'updateSubject')->name('subjects.update');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/subjects/{subject}', 'destroySubject')->name('subjects.destroy');
        });

        // Gestion des Étudiants
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::resource('students', StudentController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])->middleware('permission:students.view');

        // Années Académiques
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::prefix('academic-years')->name('academic-years.')->middleware('permission:institution.manage')->group(function () {
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::get('/', [AcademicYearController::class, 'index'])->name('index');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/', [AcademicYearController::class, 'store'])->name('store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::patch('/{academicYear}/set-current', [AcademicYearController::class, 'setCurrent'])->name('set-current');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/{academicYear}', [AcademicYearController::class, 'destroy'])->name('destroy');
        });

        // Structure Académique
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::prefix('academic-structure')->name('academic.')->middleware('permission:institution.manage')->group(function () {
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::get('/', [AcademicStructureController::class, 'index'])->name('index');

            // Campus
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/campuses', [AcademicStructureController::class, 'storeCampus'])->name('campuses.store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::put('/campuses/{campus}', [AcademicStructureController::class, 'updateCampus'])->name('campuses.update');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/campuses/{campus}', [AcademicStructureController::class, 'destroyCampus'])->name('campuses.destroy');

            // Facultés
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/faculties', [AcademicStructureController::class, 'storeFaculty'])->name('faculties.store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::put('/faculties/{faculty}', [AcademicStructureController::class, 'updateFaculty'])->name('faculties.update');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/faculties/{faculty}', [AcademicStructureController::class, 'destroyFaculty'])->name('faculties.destroy');

            // Départements
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/departments', [AcademicStructureController::class, 'storeDepartment'])->name('departments.store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::put('/departments/{department}', [AcademicStructureController::class, 'updateDepartment'])->name('departments.update');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/departments/{department}', [AcademicStructureController::class, 'destroyDepartment'])->name('departments.destroy');

            // Cours / Programmes
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/courses', [AcademicStructureController::class, 'storeCourse'])->name('courses.store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/courses/{course}', [AcademicStructureController::class, 'destroyCourse'])->name('courses.destroy');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::post('/programs', [AcademicStructureController::class, 'storeProgram'])->name('programs.store');
            // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
            Route::delete('/programs/{program}', [AcademicStructureController::class, 'destroyProgram'])->name('programs.destroy');
        });
    });

    // --- ESPACE ÉTUDIANT (/student/...) ---
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::prefix('student')->name('student.')->middleware('role:student')->group(function () {
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/dashboard', function () {
            $currentYear = AcademicYear::query()->where('is_current', true)->first();
            $student = auth()->user()->student()
                ->with([
                    'department.faculty',
                    'enrollments.academicYear:id,name',
                    'enrollments.program:id,name',
                    'enrollments.classGroup:id,code,name,level_code,capacity',
                ])
                ->first();

            if ($student) {
                $student->setRelation('enrollments', $student->enrollments->map(function ($enrollment) {
                    $payload = $enrollment->toArray();
                    $payload['class_group'] = $enrollment->classGroup?->only(['code', 'name', 'level_code', 'capacity']);
                    unset($payload['class_group_id']);

                    return $payload;
                }));
            }
            $enrollments = $student?->enrollments()->where('status', 'active');
            $enrollment = $enrollments
                ? (clone $enrollments)->when($currentYear, fn ($query) => $query->where('academic_year_id', $currentYear->id))
                    ->with(['academicYear:id,name', 'program:id,name', 'classGroup:id,code,name'])->latest('id')->first()
                : null;
            $enrollment ??= $enrollments?->with(['academicYear:id,name', 'program:id,name', 'classGroup:id,code,name'])->latest('id')->first();
            $pendingFinancialEnrollment = $student?->enrollments()->where('status', 'pending')->exists() ?? false;
            $publishedGradesCount = $student
                ? Grade::query()->where('status', 'published')
                    ->whereHas('enrollment', fn ($query) => $query->where('student_id', $student->id))->count()
                : 0;

            return Inertia::render('Student/Dashboard', [
                'student' => $student,
                'enrollment' => $enrollment,
                'currentAcademicYear' => $currentYear?->name,
                'publishedGradesCount' => $publishedGradesCount,
                'pendingFinancialEnrollment' => $pendingFinancialEnrollment,
            ]);
        })->name('dashboard');

        // Emploi du Temps Étudiant
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/timetable', [StudentTimetableController::class, 'index'])->name('timetable');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/group', [StudentGroupController::class, 'show'])->name('group');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/grades', [StudentGradeController::class, 'index'])->name('grades.index');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/finance', [StudentFinanceController::class, 'index'])->name('finance.index');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/assessments', [StudentAssessmentController::class, 'index'])->name('assessments.index');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/assessments/{assessment}', [StudentAssessmentController::class, 'show'])->name('assessments.show');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/assessments/{assessment}/start', [StudentAssessmentController::class, 'start'])->name('assessments.start');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/assessments/{assessment}/submit', [StudentAssessmentController::class, 'submit'])->name('assessments.submit');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::put('/assessments/{assessment}/answers', [StudentAssessmentController::class, 'saveAnswers'])->name('assessments.answers.save');
    });

    // --- ESPACE ENSEIGNANT (/teacher/...) ---
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::prefix('teacher')->name('teacher.')->middleware('role:teacher')->group(function () {
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::patch('/notifications/{notification}/read', [TeacherNotificationController::class, 'markRead'])->name('notifications.read');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/progress/sessions', [TeachingProgressController::class, 'storeSession'])->name('progress.sessions.store');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/assessments', [TeacherAssessmentController::class, 'index'])->name('assessments.index');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/assessments/create', [TeacherAssessmentController::class, 'create'])->name('assessments.create');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/assessments/to-launch', [TeacherAssessmentController::class, 'toLaunch'])->name('assessments.to-launch');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/assessments/active', [TeacherAssessmentController::class, 'active'])->name('assessments.active');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/assessments/completed', [TeacherAssessmentController::class, 'completed'])->name('assessments.completed');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/assessments/results', [TeacherAssessmentController::class, 'resultSheets'])->name('assessments.result-sheets');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/assessments/students', [TeacherAssessmentController::class, 'studentResults'])->name('assessments.students');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/assessments', [TeacherAssessmentController::class, 'store'])->name('assessments.store');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/assessments/{assessment}/launch', [TeacherAssessmentController::class, 'launch'])->name('assessments.launch');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/assessments/{assessment}/results', [TeacherAssessmentController::class, 'results'])->name('assessments.results');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/assessments/{assessment}/attempts/{attempt}/correct', [TeacherAssessmentController::class, 'correct'])->name('assessments.correct');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/timetable', [TeacherTimetableController::class, 'index'])->name('timetable');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::post('/grades', [GradeController::class, 'store'])->name('grades.store');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/subjects', [TeacherWorkspaceController::class, 'subjects'])->name('subjects.index');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/groups', [TeacherWorkspaceController::class, 'groups'])->name('groups.index');

        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/dashboard', function () {
            $user = request()->user();
            $currentYear = AcademicYear::where('is_current', true)->first();
            $subjects = $currentYear
                ? SubjectTeacherAssignment::query()
                    ->with('subject.courseUnit:id,code,name')
                    ->withSum('teachingSessions as completed_hours', 'hours')
                    ->where('teacher_id', $user->id)
                    ->where('academic_year_id', $currentYear->id)
                    ->get()
                    ->map(fn ($assignment) => [
                        'assignment_id' => $assignment->id,
                        'id' => $assignment->subject->id,
                        'code' => $assignment->subject->code,
                        'name' => $assignment->subject->name,
                        'course_unit' => $assignment->subject->courseUnit?->only(['code', 'name']),
                        'planned_hours' => $assignment->planned_hours,
                        'completed_hours' => (float) ($assignment->completed_hours ?? 0),
                    ])
                : collect();
            $assessments = $currentYear
                ? Assessment::query()->with('subject:id,code,name')->withCount('attempts')
                    ->where('teacher_id', $user->id)->where('academic_year_id', $currentYear->id)
                    ->whereIn('status', ['draft', 'launched'])->orderBy('starts_at')->limit(5)->get()
                : collect();

            return Inertia::render('Teacher/Dashboard', [
                'academicYear' => $currentYear?->only(['id', 'name']),
                'subjects' => $subjects,
                'assessments' => $assessments,
            ]);
        })->name('dashboard');
    });

    // --- ESPACE PARENT (/parent/...) ---
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::prefix('parent')->name('parent.')->middleware('role:parent')->group(function () {
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/dashboard', function () {
            return Inertia::render('Parent/Dashboard');
        })->name('dashboard');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/tracking', function () {
            return Inertia::render('Parent/Feature', [
                'title' => 'Suivi de l’élève',
                'description' => 'Le suivi des notes, présences et informations de scolarité sera regroupé dans cet espace.',
            ]);
        })->name('tracking');
        // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
        Route::get('/documents', function () {
            return Inertia::render('Parent/Feature', [
                'title' => 'Documents',
                'description' => 'Les relevés, attestations et documents partagés apparaîtront dans cet espace.',
            ]);
        })->name('documents');
    });

    // --- PROFIL UTILISATEUR ---
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
