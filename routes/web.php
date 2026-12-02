<?php
// Rôle du fichier : routes/web.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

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
use App\Http\Controllers\Admin\StudentLifecycleController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\TeachingController;
use App\Http\Controllers\Admin\TimetableController;
use App\Http\Controllers\Admin\UserScopeController;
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
// GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'portal.index'.
Route::get('/', [PortalController::class, 'index'])->name('portal.index');

// 2. Première Connexion (Changement de mot de passe obligatoire)
// MIDDLEWARE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'first-login.'.
Route::middleware(['auth', 'active'])->prefix('first-login')->name('first-login.')->group(function () {
    // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'password.edit'.
    Route::get('/password', [FirstLoginPasswordController::class, 'edit'])->name('password.edit');
    // PUT : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'password.update'.
    Route::put('/password', [FirstLoginPasswordController::class, 'update'])->name('password.update');
});

// 3. Espaces Sécurisés
// MIDDLEWARE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
Route::middleware(['auth', 'active', 'verified', RequirePasswordChange::class])->group(function () {

    // --- DASHBOARD GÉNÉRAL DE REDIRECTION (/dashboard) ---
    // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
    Route::get('/dashboard', function () {
        $user = auth()->user();
        $role = strtoupper($user->role ?? $user->user_type ?? 'ADMIN');

        return match ($role) {
            'STUDENT' => redirect()->route('student.dashboard'),
            'TEACHER' => redirect()->route('teacher.dashboard'),
            'PARENT' => redirect()->route('parent.dashboard'),
            'FACULTY_HEAD', 'DEPARTMENT_HEAD' => redirect()->route('admin.dashboard'),
            'FINANCE' => redirect()->route('admin.finance.index'),
            'AUDITOR' => redirect()->route('admin.students.index'),
            default => abort(403, 'Aucun espace métier n’est configuré pour ce rôle.'),
        };
    })->name('dashboard');

    // --- ESPACE ADMIN (/admin/...) ---
    // PREFIX : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'admin.'.
    Route::prefix('admin')->name('admin.')->middleware('role:admin,registrar,faculty_head,department_head,finance,hr,librarian,auditor')->group(function () {

        // Tableau de bord Admin
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'dashboard'.
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard')->middleware('role:admin,registrar,faculty_head,department_head');
        Route::get('/scopes', [UserScopeController::class, 'index'])->name('scopes.index')->middleware('role:admin');
        Route::post('/scopes', [UserScopeController::class, 'store'])->name('scopes.store')->middleware('role:admin');
        Route::put('/scopes/{user}', [UserScopeController::class, 'update'])->name('scopes.update')->middleware('role:admin');

        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'account-recovery.index'.
        Route::get('/account-recovery', [AccountRecoveryController::class, 'index'])->name('account-recovery.index')->middleware('permission:settings.manage');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'account-recovery.reset'.
        Route::post('/account-recovery/{user}/reset', [AccountRecoveryController::class, 'reset'])->name('account-recovery.reset')->middleware('permission:settings.manage');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'grades.index'.
        Route::get('/grades/publication', [GradePublicationController::class, 'index'])->name('grades.index')->middleware('permission:grades.view');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'grades.publish'.
        Route::post('/grades/publication', [GradePublicationController::class, 'publish'])->name('grades.publish')->middleware('permission:grades.publish');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'finance.index'.
        Route::get('/finance', [AdminFinanceController::class, 'index'])->name('finance.index')->middleware('permission:finance.view');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'finance.payments.store'.
        Route::post('/finance/fees/{fee}/payments', [AdminFinanceController::class, 'recordPayment'])->name('finance.payments.store')->middleware('permission:finance.manage');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'admissions.index'.
        Route::get('/admissions', [AdmissionController::class, 'index'])->name('admissions.index')->middleware('permission:admissions.view');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'admissions.store'.
        Route::post('/admissions', [AdmissionController::class, 'store'])->name('admissions.store')->middleware('permission:admissions.manage');
        Route::post('/admissions/{admission}/documents', [AdmissionController::class, 'storeDocument'])->name('admissions.documents.store')->middleware('permission:admissions.manage');
        Route::get('/admissions/documents/{document}/file', [AdmissionController::class, 'downloadDocument'])->name('admissions.documents.file')->middleware(['permission:admissions.view', 'signed:relative']);
        Route::patch('/admissions/{admission}/department-review', [AdmissionController::class, 'reviewDepartment'])->name('admissions.department-review')->middleware('permission:admissions.review');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'admissions.decide'.
        Route::post('/admissions/{admission}/decide', [AdmissionController::class, 'decide'])->name('admissions.decide')->middleware('permission:admissions.manage');
        // PATCH : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'admissions.documents.verify'.
        Route::patch('/admissions/documents/{document}/verify', [AdmissionController::class, 'verifyDocument'])->name('admissions.documents.verify')->middleware('permission:admissions.manage');

        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'settings.index'.
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index')->middleware('permission:settings.manage');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'settings.platform.update'.
        Route::post('/settings/platform', [SettingsController::class, 'updatePlatform'])->name('settings.platform.update')->middleware('permission:settings.manage');
        Route::put('/settings/admissions/documents', [SettingsController::class, 'updateAdmissionDocumentRequirements'])->name('settings.admissions.documents.update')->middleware('permission:settings.manage');
        // PUT : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'settings.departments.fee-schedule.update'.
        Route::put('/settings/departments/{department}/fee-schedule', [SettingsController::class, 'saveDepartmentFeeSchedule'])->name('settings.departments.fee-schedule.update')->middleware('permission:settings.manage');

        // Enseignants
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'teachers.index'.
        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index')->middleware('permission:teachers.view');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'teachers.create'.
        Route::get('/teachers/create', [TeacherController::class, 'create'])->name('teachers.create')->middleware('permission:teachers.manage');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'teachers.show'.
        Route::get('/teachers/{teacher}', [TeacherController::class, 'show'])->name('teachers.show')->middleware('permission:teachers.view');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'teachers.store'.
        Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store')->middleware('permission:teachers.manage');

        // Maquette Pédagogique
        // CONTROLLER : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'curricula.'.
        Route::controller(CurriculumController::class)->prefix('curricula')->name('curricula.')->middleware('permission:academic.manage')->group(function () {
            // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'index'.
            Route::get('/', 'index')->name('index');
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'store'.
            Route::post('/', 'store')->name('store');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'destroy'.
            Route::delete('/{curriculum}', 'destroy')->name('destroy');
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'semesters.store'.
            Route::post('/{curriculum}/semesters', 'storeSemester')->name('semesters.store');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'semesters.destroy'.
            Route::delete('/semesters/{semester}', 'destroySemester')->name('semesters.destroy');
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'course-units.attach'.
            Route::post('/semesters/{semester}/course-units', 'attachCourseUnit')->name('course-units.attach');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'course-units.detach'.
            Route::delete('/semesters/{semester}/course-units/{courseUnit}', 'detachCourseUnit')->name('course-units.detach');
        });

        // CONTROLLER : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'academic-groups.'.
        Route::controller(ClassGroupController::class)->prefix('academic-groups')->name('academic-groups.')->middleware('permission:academic.manage')->group(function () {
            // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'index'.
            Route::get('/', 'index')->name('index');
            // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'show'.
            Route::get('/{classGroup}', 'show')->name('show');
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'store'.
            Route::post('/', 'store')->name('store');
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'students.assign'.
            Route::post('/{classGroup}/students/{student}/assign', 'assignStudent')->name('students.assign');
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'students.move'.
            Route::post('/{classGroup}/students/{student}/move', 'moveStudent')->name('students.move');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'destroy'.
            Route::delete('/{classGroup}', 'destroy')->name('destroy');
        });

        // Emploi du temps (Admin)
        // CONTROLLER : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'timetable.'.
        Route::controller(TimetableController::class)->prefix('timetable')->name('timetable.')->middleware('permission:scheduling.manage')->group(function () {
            // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'index'.
            Route::get('/', 'index')->name('index');
            // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'rooms.index'.
            Route::get('/rooms', 'rooms')->name('rooms.index');
            // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'entries.index'.
            Route::get('/entries', 'entries')->name('entries.index');
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'rooms.store'.
            Route::post('/rooms', 'storeRoom')->name('rooms.store');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'rooms.destroy'.
            Route::delete('/rooms/{room}', 'destroyRoom')->name('rooms.destroy');
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'entries.store'.
            Route::post('/entries', 'storeEntry')->name('entries.store');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'entries.destroy'.
            Route::delete('/entries/{entry}', 'destroyEntry')->name('entries.destroy');
        });

        // Enseignements
        // PREFIX : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'teaching.'.
        Route::prefix('teaching')->name('teaching.')->controller(TeachingController::class)->middleware('permission:academic.manage')->group(function () {
            // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'index'.
            Route::get('/course-units', 'index')->name('index');
            // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'subjects.index'.
            Route::get('/subjects', 'subjects')->name('subjects.index');
            // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assignments'.
            Route::get('/assignments', 'assignments')->name('assignments');
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assignments.store'.
            Route::post('/assignments', 'storeAssignment')->name('assignments.store');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assignments.destroy'.
            Route::delete('/assignments/{subject}/{teacher}', 'destroyAssignment')->name('assignments.destroy');
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'course-units.store'.
            Route::post('/course-units', 'storeCourseUnit')->name('course-units.store');
            // PUT : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'course-units.update'.
            Route::put('/course-units/{courseUnit}', 'updateCourseUnit')->name('course-units.update');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'course-units.destroy'.
            Route::delete('/course-units/{courseUnit}', 'destroyCourseUnit')->name('course-units.destroy');
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'subjects.store'.
            Route::post('/subjects', 'storeSubject')->name('subjects.store');
            // PUT : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'subjects.update'.
            Route::put('/subjects/{subject}', 'updateSubject')->name('subjects.update');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'subjects.destroy'.
            Route::delete('/subjects/{subject}', 'destroySubject')->name('subjects.destroy');
        });

        // RESOURCE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
        Route::resource('students', StudentController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])->middleware('permission:students.view');
        Route::post('students/{student}/re-enroll', [StudentLifecycleController::class, 'reEnroll'])->name('students.re-enroll')->middleware('permission:students.manage');
        Route::post('students/{student}/change-program', [StudentLifecycleController::class, 'changeProgram'])->name('students.change-program')->middleware('permission:students.manage');
        Route::post('students/{student}/change-status', [StudentLifecycleController::class, 'changeStatus'])->name('students.change-status')->middleware('permission:students.manage');

        // Années Académiques
        // PREFIX : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'academic-years.'.
        Route::prefix('academic-years')->name('academic-years.')->middleware('permission:institution.manage')->group(function () {
            // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'index'.
            Route::get('/', [AcademicYearController::class, 'index'])->name('index');
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'store'.
            Route::post('/', [AcademicYearController::class, 'store'])->name('store');
            // PATCH : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'set-current'.
            Route::patch('/{academicYear}/set-current', [AcademicYearController::class, 'setCurrent'])->name('set-current');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'destroy'.
            Route::delete('/{academicYear}', [AcademicYearController::class, 'destroy'])->name('destroy');
        });

        // Structure Académique
        // PREFIX : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'academic.'.
        Route::prefix('academic-structure')->name('academic.')->middleware('permission:institution.manage')->group(function () {
            // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'index'.
            Route::get('/', [AcademicStructureController::class, 'index'])->name('index');

            // Campus
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'campuses.store'.
            Route::post('/campuses', [AcademicStructureController::class, 'storeCampus'])->name('campuses.store');
            // PUT : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'campuses.update'.
            Route::put('/campuses/{campus}', [AcademicStructureController::class, 'updateCampus'])->name('campuses.update');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'campuses.destroy'.
            Route::delete('/campuses/{campus}', [AcademicStructureController::class, 'destroyCampus'])->name('campuses.destroy');

            // Facultés
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'faculties.store'.
            Route::post('/faculties', [AcademicStructureController::class, 'storeFaculty'])->name('faculties.store');
            // PUT : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'faculties.update'.
            Route::put('/faculties/{faculty}', [AcademicStructureController::class, 'updateFaculty'])->name('faculties.update');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'faculties.destroy'.
            Route::delete('/faculties/{faculty}', [AcademicStructureController::class, 'destroyFaculty'])->name('faculties.destroy');

            // Départements
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'departments.store'.
            Route::post('/departments', [AcademicStructureController::class, 'storeDepartment'])->name('departments.store');
            // PUT : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'departments.update'.
            Route::put('/departments/{department}', [AcademicStructureController::class, 'updateDepartment'])->name('departments.update');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'departments.destroy'.
            Route::delete('/departments/{department}', [AcademicStructureController::class, 'destroyDepartment'])->name('departments.destroy');

            // Cours / Programmes
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'courses.store'.
            Route::post('/courses', [AcademicStructureController::class, 'storeCourse'])->name('courses.store');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'courses.destroy'.
            Route::delete('/courses/{course}', [AcademicStructureController::class, 'destroyCourse'])->name('courses.destroy');
            // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'programs.store'.
            Route::post('/programs', [AcademicStructureController::class, 'storeProgram'])->name('programs.store');
            // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'programs.destroy'.
            Route::delete('/programs/{program}', [AcademicStructureController::class, 'destroyProgram'])->name('programs.destroy');
        });
    });

    // --- ESPACE ÉTUDIANT (/student/...) ---
    // PREFIX : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'student.'.
    Route::prefix('student')->name('student.')->middleware('role:student')->group(function () {
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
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
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'timetable'.
        Route::get('/timetable', [StudentTimetableController::class, 'index'])->name('timetable');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'group'.
        Route::get('/group', [StudentGroupController::class, 'show'])->name('group');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'grades.index'.
        Route::get('/grades', [StudentGradeController::class, 'index'])->name('grades.index');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'finance.index'.
        Route::get('/finance', [StudentFinanceController::class, 'index'])->name('finance.index');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.index'.
        Route::get('/assessments', [StudentAssessmentController::class, 'index'])->name('assessments.index');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.show'.
        Route::get('/assessments/{assessment}', [StudentAssessmentController::class, 'show'])->name('assessments.show');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.start'.
        Route::post('/assessments/{assessment}/start', [StudentAssessmentController::class, 'start'])->name('assessments.start');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.submit'.
        Route::post('/assessments/{assessment}/submit', [StudentAssessmentController::class, 'submit'])->name('assessments.submit');
        // PUT : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.answers.save'.
        Route::put('/assessments/{assessment}/answers', [StudentAssessmentController::class, 'saveAnswers'])->name('assessments.answers.save');
    });

    // --- ESPACE ENSEIGNANT (/teacher/...) ---
    // PREFIX : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'teacher.'.
    Route::prefix('teacher')->name('teacher.')->middleware('role:teacher')->group(function () {
        // PATCH : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'notifications.read'.
        Route::patch('/notifications/{notification}/read', [TeacherNotificationController::class, 'markRead'])->name('notifications.read');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'progress.sessions.store'.
        Route::post('/progress/sessions', [TeachingProgressController::class, 'storeSession'])->name('progress.sessions.store');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.index'.
        Route::get('/assessments', [TeacherAssessmentController::class, 'index'])->name('assessments.index');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.create'.
        Route::get('/assessments/create', [TeacherAssessmentController::class, 'create'])->name('assessments.create');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.to-launch'.
        Route::get('/assessments/to-launch', [TeacherAssessmentController::class, 'toLaunch'])->name('assessments.to-launch');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.active'.
        Route::get('/assessments/active', [TeacherAssessmentController::class, 'active'])->name('assessments.active');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.completed'.
        Route::get('/assessments/completed', [TeacherAssessmentController::class, 'completed'])->name('assessments.completed');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.result-sheets'.
        Route::get('/assessments/results', [TeacherAssessmentController::class, 'resultSheets'])->name('assessments.result-sheets');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.students'.
        Route::get('/assessments/students', [TeacherAssessmentController::class, 'studentResults'])->name('assessments.students');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.store'.
        Route::post('/assessments', [TeacherAssessmentController::class, 'store'])->name('assessments.store');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.launch'.
        Route::post('/assessments/{assessment}/launch', [TeacherAssessmentController::class, 'launch'])->name('assessments.launch');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.results'.
        Route::get('/assessments/{assessment}/results', [TeacherAssessmentController::class, 'results'])->name('assessments.results');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'assessments.correct'.
        Route::post('/assessments/{assessment}/attempts/{attempt}/correct', [TeacherAssessmentController::class, 'correct'])->name('assessments.correct');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'timetable'.
        Route::get('/timetable', [TeacherTimetableController::class, 'index'])->name('timetable');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'grades.index'.
        Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');
        // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'grades.store'.
        Route::post('/grades', [GradeController::class, 'store'])->name('grades.store');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'subjects.index'.
        Route::get('/subjects', [TeacherWorkspaceController::class, 'subjects'])->name('subjects.index');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'groups.index'.
        Route::get('/groups', [TeacherWorkspaceController::class, 'groups'])->name('groups.index');

        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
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
    // PREFIX : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'parent.'.
    Route::prefix('parent')->name('parent.')->middleware('role:parent')->group(function () {
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
        Route::get('/dashboard', function () {
            return Inertia::render('Parent/Dashboard');
        })->name('dashboard');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
        Route::get('/tracking', function () {
            return Inertia::render('Parent/Feature', [
                'title' => 'Suivi de l’élève',
                'description' => 'Le suivi des notes, présences et informations de scolarité sera regroupé dans cet espace.',
            ]);
        })->name('tracking');
        // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
        Route::get('/documents', function () {
            return Inertia::render('Parent/Feature', [
                'title' => 'Documents',
                'description' => 'Les relevés, attestations et documents partagés apparaîtront dans cet espace.',
            ]);
        })->name('documents');
    });

    // --- PROFIL UTILISATEUR ---
    // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'profile.edit'.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // PATCH : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'profile.update'.
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // DELETE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'profile.destroy'.
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
