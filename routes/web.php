<?php

// Rôle du fichier : web.php — configuration ou comportement maintenu.

use App\Http\Controllers\Admin\AcademicStructureController;
use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AccountRecoveryController;
use App\Http\Controllers\Admin\AdmissionController;
use App\Http\Controllers\Admin\AttendanceCorrectionController;
use App\Http\Controllers\Admin\ClassGroupController;
use App\Http\Controllers\Admin\CurriculumController;
use App\Http\Controllers\Admin\FinanceController as AdminFinanceController;
use App\Http\Controllers\Admin\GradePublicationController;
use App\Http\Controllers\Admin\RegistrarAccountController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\StudentDocumentRequestController;
use App\Http\Controllers\Admin\StudentLifecycleController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\TeachingController;
use App\Http\Controllers\Admin\TimetableController;
use App\Http\Controllers\Admin\TimetableProposalController as AdminTimetableProposalController;
use App\Http\Controllers\Admin\TeachingEvaluationCampaignController;
use App\Http\Controllers\Admin\UserScopeController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AssessmentAntiCheatController;
use App\Http\Controllers\Auth\FirstLoginPasswordController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\AssessmentController as StudentAssessmentController;
use App\Http\Controllers\Student\CourseController as StudentCourseController;
use App\Http\Controllers\Student\FinanceController as StudentFinanceController;
use App\Http\Controllers\Student\GradeController as StudentGradeController;
use App\Http\Controllers\Student\GroupController as StudentGroupController;
use App\Http\Controllers\Student\PortalController as StudentPortalController;
use App\Http\Controllers\Student\TimetableController as StudentTimetableController;
use App\Http\Controllers\Student\TeachingEvaluationController as StudentTeachingEvaluationController;
use App\Http\Controllers\Teacher\AttendanceController as TeacherAttendanceController;
use App\Http\Controllers\Teacher\AssessmentController as TeacherAssessmentController;
use App\Http\Controllers\Teacher\CourseContentController;
use App\Http\Controllers\Teacher\NotificationController as TeacherNotificationController;
use App\Http\Controllers\Teacher\TeachingProgressController;
use App\Http\Controllers\Teacher\TeachingEvaluationController as TeacherTeachingEvaluationController;
use App\Http\Controllers\Teacher\TimetableProposalController as TeacherTimetableProposalController;
use App\Http\Controllers\Teacher\TimetableController as TeacherTimetableController;
use App\Http\Controllers\Teacher\StatisticsController as TeacherStatisticsController;
use App\Http\Controllers\Teacher\WorkspaceController as TeacherWorkspaceController;
use App\Http\Middleware\RequirePasswordChange;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\Grade;
use App\Models\SubjectTeacherAssignment;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// 1. Portail Unifié (Accueil)
Route::get('/', [PortalController::class, 'index'])->name('portal.index');

// 2. Première Connexion (Changement de mot de passe obligatoire)
Route::middleware(['auth', 'active'])->prefix('first-login')->name('first-login.')->group(function () {
    Route::get('/password', [FirstLoginPasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [FirstLoginPasswordController::class, 'update'])->name('password.update');
});

// 3. Espaces Sécurisés
Route::middleware(['auth', 'active', 'verified', RequirePasswordChange::class])->group(function () {
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    // --- DASHBOARD GÉNÉRAL DE REDIRECTION (/dashboard) ---
    Route::get('/dashboard', function () {
        $user = auth()->user();
        $role = strtoupper($user->role ?? $user->user_type ?? 'ADMIN');

        return match ($role) {
            'STUDENT' => redirect()->route('student.dashboard'),
            'TEACHER' => redirect()->route('teacher.dashboard'),
            'PARENT' => redirect()->route('parent.dashboard'),
            'REGISTRAR' => redirect()->route('admin.dashboard'),
            'FACULTY_HEAD', 'DEPARTMENT_HEAD' => redirect()->route('admin.dashboard'),
            'FINANCE' => redirect()->route('admin.finance.index'),
            'AUDITOR' => redirect()->route('admin.students.index'),
            default => abort(403, 'Aucun espace métier n’est configuré pour ce rôle.'),
        };
    })->name('dashboard');

    // --- ESPACE ADMIN (/admin/...) ---
    Route::prefix('admin')->name('admin.')->middleware('role:admin,registrar,faculty_head,department_head,finance,hr,librarian,auditor')->group(function () {

        // Tableau de bord Admin
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard')->middleware('role:admin,registrar,faculty_head,department_head');
        Route::get('/registrars', [RegistrarAccountController::class, 'index'])->name('registrars.index')->middleware('role:admin');
        Route::post('/registrars', [RegistrarAccountController::class, 'store'])->name('registrars.store')->middleware('role:admin');
        Route::get('/scopes', [UserScopeController::class, 'index'])->name('scopes.index')->middleware('role:admin');
        Route::post('/scopes', [UserScopeController::class, 'store'])->name('scopes.store')->middleware('role:admin');
        Route::put('/scopes/{user}', [UserScopeController::class, 'update'])->name('scopes.update')->middleware('role:admin');
        Route::get('/account-recovery', [AccountRecoveryController::class, 'index'])->name('account-recovery.index')->middleware('permission:settings.manage');
        Route::post('/account-recovery/{user}/reset', [AccountRecoveryController::class, 'reset'])->name('account-recovery.reset')->middleware('permission:settings.manage');
        Route::get('/grades/publication', [GradePublicationController::class, 'index'])->name('grades.index')->middleware('permission:grades.view');
        Route::post('/grades/publication', [GradePublicationController::class, 'publish'])->name('grades.publish')->middleware('permission:grades.publish');
        Route::get('/finance', [AdminFinanceController::class, 'index'])->name('finance.index')->middleware('permission:finance.view');
        Route::get('/finance/follow-ups', [AdminFinanceController::class, 'followUps'])->name('finance.follow-ups')->middleware('permission:finance.view');
        Route::get('/finance/reconciliations', [AdminFinanceController::class, 'reconciliations'])->name('finance.reconciliations.index')->middleware('permission:finance.view');
        Route::get('/finance/reports', [AdminFinanceController::class, 'reports'])->name('finance.reports')->middleware('permission:finance.view');
        Route::get('/finance/reports/export', [AdminFinanceController::class, 'exportReportCsv'])->name('finance.reports.export')->middleware('permission:finance.view');
        Route::get('/finance/cash-closings', [AdminFinanceController::class, 'cashClosings'])->name('finance.cash-closings')->middleware('permission:finance.manage');
        Route::post('/finance/cash-closings', [AdminFinanceController::class, 'closeCashRegister'])->name('finance.cash-closings.store')->middleware('permission:finance.manage');
        Route::get('/finance/export', [AdminFinanceController::class, 'exportCsv'])->name('finance.export')->middleware('permission:finance.view');
        Route::post('/finance/reconciliations', [AdminFinanceController::class, 'reconcileStatement'])->name('finance.reconciliations.store')->middleware('permission:finance.view');
        Route::get('/finance/reconciliations/{reconciliation}/export', [AdminFinanceController::class, 'exportReconciliation'])->name('finance.reconciliations.export')->middleware('permission:finance.view');
        Route::get('/finance/payments/{payment}/receipt', [AdminFinanceController::class, 'receipt'])->name('finance.payments.receipt')->middleware('permission:finance.view');
        Route::post('/finance/fees/{fee}/payments', [AdminFinanceController::class, 'recordPayment'])->name('finance.payments.store')->middleware('permission:finance.manage');
        Route::post('/finance/fees/{fee}/follow-ups', [AdminFinanceController::class, 'recordFollowUp'])->name('finance.follow-ups.store')->middleware('permission:finance.manage');
        Route::post('/finance/fees/{fee}/follow-ups/resume', [AdminFinanceController::class, 'resumeFollowUps'])->name('finance.follow-ups.resume')->middleware('permission:finance.manage');
        Route::post('/finance/enrollments/{enrollment}/pay-full', [AdminFinanceController::class, 'payEnrollmentInFull'])->name('finance.enrollments.pay-full')->middleware('permission:finance.manage');
        Route::patch('/finance/fees/{fee}/discount', [AdminFinanceController::class, 'applyDiscount'])->name('finance.fees.discount')->middleware('permission:finance.manage');
        Route::post('/finance/payments/{payment}/cancel', [AdminFinanceController::class, 'cancelPayment'])->name('finance.payments.cancel')->middleware('permission:finance.manage');
        Route::post('/finance/payments/{payment}/refund', [AdminFinanceController::class, 'refundPayment'])->name('finance.payments.refund')->middleware('permission:finance.manage');
        Route::post('/finance/approvals/{approval}/approve', [AdminFinanceController::class, 'approveOperation'])->name('finance.approvals.approve')->middleware('permission:finance.approve');
        Route::post('/finance/approvals/{approval}/reject', [AdminFinanceController::class, 'rejectOperation'])->name('finance.approvals.reject')->middleware('permission:finance.approve');
        Route::get('/admissions', [AdmissionController::class, 'index'])->name('admissions.index')->middleware('permission:admissions.view');
        Route::post('/admissions/{admission}/viewed', [AdmissionController::class, 'recordDossierView'])->name('admissions.viewed')->middleware('permission:admissions.view');
        Route::post('/admissions', [AdmissionController::class, 'store'])->name('admissions.store')->middleware('permission:admissions.manage');
        Route::post('/admissions/{admission}/documents', [AdmissionController::class, 'storeDocument'])->name('admissions.documents.store')->middleware('permission:admissions.manage');
        Route::get('/admissions/documents/{document}/file', [AdmissionController::class, 'downloadDocument'])->name('admissions.documents.file')->middleware(['permission:admissions.view', 'signed:relative']);
        Route::patch('/admissions/{admission}/department-review', [AdmissionController::class, 'reviewDepartment'])->name('admissions.department-review')->middleware('permission:admissions.review');
        Route::post('/admissions/{admission}/decide', [AdmissionController::class, 'decide'])->name('admissions.decide')->middleware('permission:admissions.manage');
        Route::patch('/admissions/documents/{document}/verify', [AdmissionController::class, 'verifyDocument'])->name('admissions.documents.verify')->middleware('permission:admissions.manage');
        Route::get('/student-document-requests', [StudentDocumentRequestController::class, 'index'])->name('student-document-requests.index')->middleware('permission:student_documents.manage');
        Route::post('/student-document-requests/{documentRequest}/assign', [StudentDocumentRequestController::class, 'assign'])->name('student-document-requests.assign')->middleware('permission:student_documents.manage');
        Route::post('/student-document-requests/{documentRequest}/issue', [StudentDocumentRequestController::class, 'issue'])->name('student-document-requests.issue')->middleware('permission:student_documents.manage');
        Route::post('/student-document-requests/{documentRequest}/refuse', [StudentDocumentRequestController::class, 'refuse'])->name('student-document-requests.refuse')->middleware('permission:student_documents.manage');
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index')->middleware('permission:settings.manage');
        Route::post('/settings/platform', [SettingsController::class, 'updatePlatform'])->name('settings.platform.update')->middleware('permission:settings.manage');
        Route::put('/settings/admissions/documents', [SettingsController::class, 'updateAdmissionDocumentRequirements'])->name('settings.admissions.documents.update')->middleware('permission:settings.manage');
        Route::put('/settings/departments/{department}/fee-schedule', [SettingsController::class, 'saveDepartmentFeeSchedule'])->name('settings.departments.fee-schedule.update')->middleware('permission:settings.manage');

        // Enseignants
        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index')->middleware('permission:teachers.view');
        Route::get('/teachers/create', [TeacherController::class, 'create'])->name('teachers.create')->middleware('permission:teachers.manage');
        Route::get('/teachers/{teacher}', [TeacherController::class, 'show'])->name('teachers.show')->middleware('permission:teachers.view');
        Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store')->middleware('permission:teachers.manage');

        // Maquette Pédagogique
        Route::controller(CurriculumController::class)->prefix('curricula')->name('curricula.')->middleware('permission:academic.manage')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::delete('/{curriculum}', 'destroy')->name('destroy');
            Route::post('/{curriculum}/semesters', 'storeSemester')->name('semesters.store');
            Route::delete('/semesters/{semester}', 'destroySemester')->name('semesters.destroy');
            Route::post('/semesters/{semester}/course-units', 'attachCourseUnit')->name('course-units.attach');
            Route::delete('/semesters/{semester}/course-units/{courseUnit}', 'detachCourseUnit')->name('course-units.detach');
        });
        Route::controller(ClassGroupController::class)->prefix('academic-groups')->name('academic-groups.')->middleware('permission:academic.manage')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{classGroup}', 'show')->name('show');
            Route::post('/', 'store')->name('store');
            Route::post('/{classGroup}/students/{student}/assign', 'assignStudent')->name('students.assign');
            Route::post('/{classGroup}/students/{student}/move', 'moveStudent')->name('students.move');
            Route::delete('/{classGroup}', 'destroy')->name('destroy');
        });

        // Emploi du temps (Admin)
        Route::controller(TimetableController::class)->prefix('timetable')->name('timetable.')->middleware('permission:scheduling.manage')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/rooms', 'rooms')->name('rooms.index');
            Route::get('/entries', 'entries')->name('entries.index');
            Route::post('/rooms', 'storeRoom')->name('rooms.store');
            Route::delete('/rooms/{room}', 'destroyRoom')->name('rooms.destroy');
            Route::post('/entries', 'storeEntry')->name('entries.store');
            Route::delete('/entries/{entry}', 'destroyEntry')->name('entries.destroy');
        });

        // Enseignements
        Route::prefix('teaching')->name('teaching.')->controller(TeachingController::class)->middleware('permission:academic.manage')->group(function () {
            Route::get('/course-units', 'index')->name('index');
            Route::get('/subjects', 'subjects')->name('subjects.index');
            Route::get('/assignments', 'assignments')->name('assignments');
            Route::post('/assignments', 'storeAssignment')->name('assignments.store');
            Route::delete('/assignments/{subject}/{teacher}', 'destroyAssignment')->name('assignments.destroy');
            Route::post('/course-units', 'storeCourseUnit')->name('course-units.store');
            Route::put('/course-units/{courseUnit}', 'updateCourseUnit')->name('course-units.update');
            Route::delete('/course-units/{courseUnit}', 'destroyCourseUnit')->name('course-units.destroy');
            Route::post('/subjects', 'storeSubject')->name('subjects.store');
            Route::put('/subjects/{subject}', 'updateSubject')->name('subjects.update');
            Route::delete('/subjects/{subject}', 'destroySubject')->name('subjects.destroy');
        });

        // RESOURCE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
        Route::resource('students', StudentController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])->middleware('permission:students.view');
        Route::post('students/{student}/re-enroll', [StudentLifecycleController::class, 'reEnroll'])->name('students.re-enroll')->middleware('permission:students.manage');
        Route::post('students/{student}/change-program', [StudentLifecycleController::class, 'changeProgram'])->name('students.change-program')->middleware('permission:students.manage');
        Route::post('students/{student}/change-status', [StudentLifecycleController::class, 'changeStatus'])->name('students.change-status')->middleware('permission:students.manage');

        // Années Académiques
        Route::prefix('academic-years')->name('academic-years.')->middleware('permission:institution.manage')->group(function () {
            Route::get('/', [AcademicYearController::class, 'index'])->name('index');
            Route::post('/', [AcademicYearController::class, 'store'])->name('store');
            Route::patch('/{academicYear}/set-current', [AcademicYearController::class, 'setCurrent'])->name('set-current');
            Route::delete('/{academicYear}', [AcademicYearController::class, 'destroy'])->name('destroy');
        });

        // Structure Académique
        Route::prefix('academic-structure')->name('academic.')->middleware('permission:institution.manage')->group(function () {
            Route::get('/', [AcademicStructureController::class, 'index'])->name('index');

            // Campus
            Route::post('/campuses', [AcademicStructureController::class, 'storeCampus'])->name('campuses.store');
            Route::put('/campuses/{campus}', [AcademicStructureController::class, 'updateCampus'])->name('campuses.update');
            Route::delete('/campuses/{campus}', [AcademicStructureController::class, 'destroyCampus'])->name('campuses.destroy');

            // Facultés
            Route::post('/faculties', [AcademicStructureController::class, 'storeFaculty'])->name('faculties.store');
            Route::put('/faculties/{faculty}', [AcademicStructureController::class, 'updateFaculty'])->name('faculties.update');
            Route::delete('/faculties/{faculty}', [AcademicStructureController::class, 'destroyFaculty'])->name('faculties.destroy');

            // Départements
            Route::post('/departments', [AcademicStructureController::class, 'storeDepartment'])->name('departments.store');
            Route::put('/departments/{department}', [AcademicStructureController::class, 'updateDepartment'])->name('departments.update');
            Route::delete('/departments/{department}', [AcademicStructureController::class, 'destroyDepartment'])->name('departments.destroy');

            // Cours / Programmes
            Route::post('/courses', [AcademicStructureController::class, 'storeCourse'])->name('courses.store');
            Route::delete('/courses/{course}', [AcademicStructureController::class, 'destroyCourse'])->name('courses.destroy');
            Route::post('/programs', [AcademicStructureController::class, 'storeProgram'])->name('programs.store');
            Route::delete('/programs/{program}', [AcademicStructureController::class, 'destroyProgram'])->name('programs.destroy');
        });
    });

    // --- ESPACE ÉTUDIANT (/student/...) ---
    Route::prefix('student')->name('student.')->middleware('role:student')->group(function () {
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
        Route::get('/timetable', [StudentTimetableController::class, 'index'])->name('timetable');
        Route::get('/group', [StudentGroupController::class, 'show'])->name('group');
        Route::get('/grades', [StudentGradeController::class, 'index'])->name('grades.index');
        Route::get('/courses', [StudentCourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/resources/{resource}/download', [StudentCourseController::class, 'download'])->name('courses.resources.download');
        Route::get('/teaching-evaluations', [StudentTeachingEvaluationController::class, 'index'])->name('teaching-evaluations.index');
        Route::post('/teaching-evaluations/{campaign}/assignments/{assignment}', [StudentTeachingEvaluationController::class, 'store'])->name('teaching-evaluations.store');
        Route::get('/attendance', [StudentPortalController::class, 'attendance'])->name('attendance.index');
        Route::get('/history', [StudentPortalController::class, 'history'])->name('history.index');
        Route::get('/documents', [StudentPortalController::class, 'documents'])->name('documents.index');
        Route::get('/documents/{document}/download', [StudentPortalController::class, 'downloadDocument'])->name('documents.download');
        Route::get('/certificates/{certificate}/download', [StudentPortalController::class, 'downloadCertificate'])->name('certificates.download');
        Route::post('/document-requests', [StudentPortalController::class, 'storeDocumentRequest'])->name('document-requests.store');
        Route::get('/finance', [StudentFinanceController::class, 'index'])->name('finance.index');
        Route::get('/assessments', [StudentAssessmentController::class, 'index'])->name('assessments.index');
        Route::get('/assessments/{assessment}', [StudentAssessmentController::class, 'show'])->name('assessments.show');
        Route::post('/assessments/{assessment}/start', [StudentAssessmentController::class, 'start'])->name('assessments.start');
        Route::post('/assessments/{assessment}/submit', [StudentAssessmentController::class, 'submit'])->name('assessments.submit');
        Route::post('/assessments/{assessment}/signals', [StudentAssessmentController::class, 'reportViolation'])->middleware('throttle:30,1')->name('assessments.signals');
        Route::put('/assessments/{assessment}/answers', [StudentAssessmentController::class, 'saveAnswers'])->name('assessments.answers.save');
    });

    // --- ESPACE ENSEIGNANT (/teacher/...) ---
    Route::prefix('teacher')->name('teacher.')->middleware('role:teacher')->group(function () {
        Route::patch('/notifications/{notification}/read', [TeacherNotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/progress/sessions', [TeachingProgressController::class, 'storeSession'])->name('progress.sessions.store');
        Route::get('/attendance', [TeacherAttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/{entry}', [TeacherAttendanceController::class, 'store'])->name('attendance.store');
        Route::post('/attendance/sessions/{session}/close', [TeacherAttendanceController::class, 'close'])->name('attendance.close');
        Route::get('/course-content', [CourseContentController::class, 'teacherIndex'])->name('course-content.index');
        Route::post('/course-content/resources', [CourseContentController::class, 'storeResource'])->name('course-content.resources.store');
        Route::delete('/course-content/resources/{resource}', [CourseContentController::class, 'destroyResource'])->name('course-content.resources.destroy');
        Route::post('/course-content/announcements', [CourseContentController::class, 'storeAnnouncement'])->name('course-content.announcements.store');
        Route::delete('/course-content/announcements/{announcement}', [CourseContentController::class, 'destroyAnnouncement'])->name('course-content.announcements.destroy');
        Route::get('/timetable-proposals', [TeacherTimetableProposalController::class, 'index'])->name('timetable-proposals.index');
        Route::post('/timetable-proposals', [TeacherTimetableProposalController::class, 'store'])->name('timetable-proposals.store');
        Route::get('/teaching-evaluations', [TeacherTeachingEvaluationController::class, 'index'])->name('teaching-evaluations.index');
        Route::get('/statistics', [TeacherStatisticsController::class, 'index'])->name('statistics.index');
        Route::get('/assessments', [TeacherAssessmentController::class, 'index'])->name('assessments.index');
        Route::get('/assessments/create', [TeacherAssessmentController::class, 'create'])->name('assessments.create');
        Route::get('/assessments/to-launch', [TeacherAssessmentController::class, 'toLaunch'])->name('assessments.to-launch');
        Route::get('/assessments/active', [TeacherAssessmentController::class, 'active'])->name('assessments.active');
        Route::get('/assessments/completed', [TeacherAssessmentController::class, 'completed'])->name('assessments.completed');
        Route::get('/assessments/results', [TeacherAssessmentController::class, 'resultSheets'])->name('assessments.result-sheets');
        Route::get('/assessments/students', [TeacherAssessmentController::class, 'studentResults'])->name('assessments.students');
        Route::post('/assessments', [TeacherAssessmentController::class, 'store'])->name('assessments.store');
        Route::post('/assessments/{assessment}/launch', [TeacherAssessmentController::class, 'launch'])->name('assessments.launch');
        Route::get('/assessments/{assessment}/results', [TeacherAssessmentController::class, 'results'])->name('assessments.results');
        Route::post('/assessment-attempts/{attempt}/anti-cheat-exemption', [AssessmentAntiCheatController::class, 'exempt'])->name('assessments.anti-cheat.exempt');
        Route::post('/assessment-attempts/{attempt}/anti-cheat-review', [AssessmentAntiCheatController::class, 'markReviewed'])->name('assessments.anti-cheat.review');
        Route::post('/assessments/{assessment}/attempts/{attempt}/correct', [TeacherAssessmentController::class, 'correct'])->name('assessments.correct');
        Route::get('/timetable', [TeacherTimetableController::class, 'index'])->name('timetable');
        Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');
        Route::post('/grades', [GradeController::class, 'store'])->name('grades.store');
        Route::get('/subjects', [TeacherWorkspaceController::class, 'subjects'])->name('subjects.index');
        Route::get('/groups', [TeacherWorkspaceController::class, 'groups'])->name('groups.index');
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

    Route::prefix('admin')->name('admin.')->middleware('role:admin,department_head')->group(function () {
        Route::get('/assessment-attempts/anti-cheat', [AssessmentAntiCheatController::class, 'index'])->name('assessment-attempts.anti-cheat.index');
        Route::post('/assessment-attempts/{attempt}/anti-cheat-exemption', [AssessmentAntiCheatController::class, 'exempt'])->name('assessment-attempts.anti-cheat.exempt');
        Route::post('/assessment-attempts/{attempt}/anti-cheat-review', [AssessmentAntiCheatController::class, 'markReviewed'])->name('assessment-attempts.anti-cheat.review');
        Route::get('/attendance/corrections', [AttendanceCorrectionController::class, 'index'])
            ->middleware('permission:attendance.correct')->name('attendance.corrections.index');
        Route::patch('/attendance/records/{record}', [AttendanceCorrectionController::class, 'update'])
            ->middleware('permission:attendance.correct')->name('attendance.records.correct');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/timetable-proposals', [AdminTimetableProposalController::class, 'index'])
            ->middleware('permission:scheduling.manage')->name('timetable-proposals.index');
        Route::patch('/timetable-proposals/{proposal}', [AdminTimetableProposalController::class, 'decide'])
            ->middleware('permission:scheduling.manage')->name('timetable-proposals.decide');
        Route::get('/teaching-evaluations', [TeachingEvaluationCampaignController::class, 'index'])
            ->middleware('permission:academic.manage')->name('teaching-evaluations.index');
        Route::post('/teaching-evaluations', [TeachingEvaluationCampaignController::class, 'store'])
            ->middleware('permission:academic.manage')->name('teaching-evaluations.store');
        Route::post('/teaching-evaluations/{campaign}/close', [TeachingEvaluationCampaignController::class, 'close'])
            ->middleware('permission:academic.manage')->name('teaching-evaluations.close');
    });

    // --- ESPACE PARENT (/parent/...) ---
    Route::prefix('parent')->name('parent.')->middleware('role:parent')->group(function () {
        Route::get('/dashboard', function () {
            return Inertia::render('Parent/Dashboard');
        })->name('dashboard');
        Route::get('/tracking', function () {
            return Inertia::render('Parent/Feature', [
                'title' => 'Suivi de l’élève',
                'description' => 'Le suivi des notes, présences et informations de scolarité sera regroupé dans cet espace.',
            ]);
        })->name('tracking');
        Route::get('/documents', function () {
            return Inertia::render('Parent/Feature', [
                'title' => 'Documents',
                'description' => 'Les relevés, attestations et documents partagés apparaîtront dans cet espace.',
            ]);
        })->name('documents');
    });

    // --- PROFIL UTILISATEUR ---
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
