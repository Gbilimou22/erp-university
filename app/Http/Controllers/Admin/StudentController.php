<?php


namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Admission;
use App\Models\AuditEvent;
use App\Models\ClassGroup;
use App\Models\Department;
use App\Models\DepartmentFeeSchedule;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\AcademicScope;
use App\Services\AdmissionDocumentRequirements;
use App\Services\RegistrationNumberGenerator;
use App\Services\StudentFeeLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\StudentGuardian;

/** Gère les dossiers étudiants, leur création, leur consultation et leurs modifications administratives. */
class StudentController extends Controller
{
    /**
     * Injecte les services de périmètre académique et de calcul des soldes étudiants.
     */
    public function __construct(
        private AcademicScope $academicScope,
        private StudentFeeLedger $ledger,
    ) {}

    /**
     * Liste les étudiants autorisés, applique les filtres académiques et ne charge les soldes que si le compte peut consulter la Finance.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Student::class);

        $query = Student::query()->with(['user', 'department.faculty', 'enrollments.academicYear', 'enrollments.program']);
        $user = $request->user();
        $canViewFinance = $user?->hasPermission('finance.view') ?? false;

        $this->academicScope->applyToDepartmentColumn($query, $user);

        if ($canViewFinance) {
            $query->with([
                'enrollments.fees' => fn ($fees) => $fees->where('fee_type', 'tuition')->with('payments'),
            ]);
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($students) use ($search) {
                $students->where('registration_number', 'ilike', "%{$search}%")
                    ->orWhere('first_name', 'ilike', "%{$search}%")
                    ->orWhere('last_name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('faculty_id')) {
            $query->whereHas('department.faculty', fn ($faculty) => $faculty->whereKey($request->input('faculty_id')));
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->input('department_id'));
        }

        if ($request->filled('academic_year_id')) {
            $query->whereHas('enrollments', fn ($enrollments) => $enrollments->where('academic_year_id', $request->input('academic_year_id')));
        }

        if ($request->filled('program_id')) {
            $query->whereHas('enrollments', fn ($enrollments) => $enrollments->where('program_id', $request->input('program_id')));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $students = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $students->getCollection()->each(function (Student $student) use ($canViewFinance) {
            $fees = $student->enrollments->flatMap(fn (Enrollment $enrollment) => $enrollment->fees);
            $student->setAttribute(
                'tuition_settled',
                $canViewFinance && $this->ledger->isTuitionSettled($fees),
            );
        });

        return Inertia::render('Admin/Students/Index', [
            'students' => $students,
            'faculties' => $this->academicScope->applyToDepartmentRelation(
                Faculty::query(),
                $user,
                'departments'
            )->select('id', 'name', 'code')->orderBy('name')->get(),
            'departments' => $this->academicScope->applyToDepartmentColumn(
                Department::query(),
                $user,
                'id'
            )->select('id', 'faculty_id', 'name', 'code')->orderBy('name')->get(),
            'academicYears' => AcademicYear::select('id', 'name')->orderByDesc('start_date')->get(),
            'programs' => $this->academicScope->applyToDepartmentColumn(
                Program::query(),
                $user
            )->select('id', 'name', 'code', 'department_id')->orderBy('name')->get(),
            'filters' => $request->only(['search', 'faculty_id', 'department_id', 'program_id', 'academic_year_id', 'status']),
        ]);
    }

    /**
     * Prépare le formulaire et les choix académiques; une candidature transmise doit être admise, non convertie et accessible au compte.
     */
    public function create(Request $request): Response
    {
        $this->authorize('create', Student::class);

        $admission = null;
        if ($request->filled('admission')) {
            $admission = Admission::query()
                ->with('program:id,department_id,name,code')
                ->where('status', 'admitted')
                ->where('decision', 'accepted')
                ->whereNull('student_id')
                ->findOrFail($request->integer('admission'));
            abort_unless($this->academicScope->allowsDepartment($request->user(), $admission->program?->department_id), 404);
        }

        return Inertia::render('Admin/Students/Create', [
            'departments' => $this->academicScope->applyToDepartmentColumn(Department::query(), $request->user(), 'id')->with([
                'faculty:id,name',
                'programs:id,department_id,name,code',
                'feeSchedules',
            ])->orderBy('name')->get(['id', 'faculty_id', 'name', 'code']),
            'academicYears' => AcademicYear::select('id', 'name', 'is_current')->orderByDesc('start_date')->get(),
            'currentYear' => AcademicYear::where('is_current', true)->first(['id', 'name']),
            'groups' => $this->academicScope->applyToDepartmentRelation(
                ClassGroup::query(),
                $request->user(),
                'program.department'
            )->withCount('enrollments')->orderBy('code')->get(['id', 'program_id', 'academic_year_id', 'level_code', 'code', 'name', 'capacity']),
            'admission' => $admission?->only(['id', 'candidate_first_name', 'candidate_last_name', 'email', 'phone', 'birth_date', 'birth_place', 'desired_program_id', 'desired_level']),
        ]);
    }

    /**
     * Valide le dossier, ses pièces et les données d’inscription avant de créer l’étudiant et ses frais initiaux.
     */
    public function store(Request $request, AdmissionDocumentRequirements $documentRequirements): RedirectResponse
    {
        $this->authorize('create', Student::class);
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $currentYearId = AcademicYear::where('is_current', true)->value('id');
        if (! $request->filled('academic_year_id') && $currentYearId) {
            $request->merge(['academic_year_id' => $currentYearId]);
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:students,email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'birth_date' => ['required', 'date', 'before:today'],
            'birth_place' => ['nullable', 'string', 'max:150'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'gender' => ['required', 'in:M,F'],
            'department_id' => ['required', 'exists:departments,id'],
            'program_id' => ['required', 'exists:programs,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'level' => ['required', 'regex:/^(L[1-7]|M[1-2]|D[1-3])$/'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'admission_id' => ['nullable', 'integer', 'exists:admissions,id'],
        ]);

        $department = Department::with('faculty')->findOrFail($validated['department_id']);
        abort_unless($this->academicScope->allowsDepartment($request->user(), $department->id), 404);
        Program::whereKey($validated['program_id'])
            ->where('department_id', $department->id)
            ->firstOrFail();

        $feeSchedule = DepartmentFeeSchedule::query()
            ->where('department_id', $department->id)
            ->where('academic_year_id', $validated['academic_year_id'])
            ->first();

        if (! $feeSchedule) {
            throw ValidationException::withMessages([
                'department_id' => 'Aucun barème de scolarité n’est configuré pour ce département et cette année universitaire. Configurez-le dans les paramètres avant de poursuivre.',
            ]);
        }

        $temporaryPassword = Str::password(16, true, true, false);
        $academicYear = AcademicYear::query()->findOrFail($validated['academic_year_id']);

        $student = DB::transaction(function () use ($validated, $department, $feeSchedule, $temporaryPassword, $academicYear, $documentRequirements) {
            if (! empty($validated['admission_id'])) {
                $sourceAdmission = Admission::query()
                    ->whereKey($validated['admission_id'])
                    ->where('status', 'admitted')
                    ->where('decision', 'accepted')
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($sourceAdmission->student_id || Enrollment::where('admission_id', $sourceAdmission->id)->exists()) {
                    throw ValidationException::withMessages(['admission_id' => 'Cette admission a déjà été convertie en inscription.']);
                }
                if (! in_array($sourceAdmission->department_review_status, ['approved', 'grandfathered'], true)) {
                    throw ValidationException::withMessages([
                        'admission_id' => 'La candidature doit avoir franchi l’examen départemental avant sa conversion.',
                    ]);
                }
                $readinessError = $documentRequirements->readinessError($sourceAdmission);
                if ($readinessError) {
                    throw ValidationException::withMessages(['admission_id' => $readinessError]);
                }
            }

            $classGroup = null;
            if (! empty($validated['class_id'])) {
                $classGroup = ClassGroup::query()->with('program.department')->lockForUpdate()->findOrFail($validated['class_id']);
                abort_unless($this->academicScope->allowsDepartment(request()->user(), $classGroup->program?->department_id), 404);
                if (! (
                    (string) $classGroup->program_id === (string) $validated['program_id']
                    && (int) $classGroup->academic_year_id === (int) $validated['academic_year_id']
                        && $classGroup->level_code === strtoupper($validated['level'])
                )) {
                    throw ValidationException::withMessages(['class_id' => 'Le groupe ne correspond pas à la filière, l’année et au niveau sélectionnés.']);
                }
                if ($classGroup->enrollments()->count() >= $classGroup->capacity) {
                    throw ValidationException::withMessages(['class_id' => 'Ce groupe a atteint sa capacité maximale.']);
                }
            }
            $user = User::create([
                'name' => trim($validated['first_name'].' '.$validated['last_name']),
                'email' => $validated['email'],
                'password' => Hash::make($temporaryPassword),
                'role' => 'student',
                'is_active' => true,
                'must_change_password' => true,
            ]);

            $student = Student::create([
                'user_id' => $user->id,
                'department_id' => $department->id,
                'registration_number' => app(RegistrationNumberGenerator::class)->generate(
                    $validated['first_name'],
                    $validated['last_name'],
                    $validated['birth_date'],
                    $department,
                    $academicYear->start_date,
                ),
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'gender' => $validated['gender'],
                'birth_date' => $validated['birth_date'],
                'birth_place' => $validated['birth_place'] ?? null,
                'nationality' => $validated['nationality'] ?? null,
                'address' => $validated['address'] ?? null,
                'status' => 'active',
            ]);

            $enrollment = Enrollment::create([
                'student_id' => $student->id,
                'faculty_id' => $department->faculty_id,
                'program_id' => $validated['program_id'],
                'class_id' => $classGroup?->id,
                'academic_year_id' => $validated['academic_year_id'],
                'level' => $validated['level'],
                'status' => 'pending',
                'administrative_status' => 'pending',
                'pedagogical_status' => 'pending',
                'admission_id' => $validated['admission_id'] ?? null,
            ]);

            StudentFee::create([
                'enrollment_id' => $enrollment->id,
                'title' => 'Frais d’inscription',
                'fee_type' => 'registration',
                'amount' => $feeSchedule->registration_amount,
                'due_date' => $feeSchedule->registration_due_date,
            ]);
            if (! empty($validated['admission_id'])) {
                Admission::whereKey($validated['admission_id'])->update(['student_id' => $student->id]);
            }

            for ($installmentNumber = 1; $installmentNumber <= 3; $installmentNumber++) {
                StudentFee::create([
                    'enrollment_id' => $enrollment->id,
                    'title' => 'Frais de scolarité — Tranche '.$installmentNumber,
                    'fee_type' => 'tuition',
                    'installment_number' => $installmentNumber,
                    'amount' => $feeSchedule->{'tuition_installment_'.$installmentNumber.'_amount'},
                    'due_date' => $feeSchedule->{'tuition_installment_'.$installmentNumber.'_due_date'},
                ]);
            }

            AuditEvent::create([
                'actor_id' => request()->user()?->id,
                'action' => 'student.enrolled',
                'auditable_type' => Student::class,
                'auditable_id' => $student->id,
                'after' => [
                    'registration_number' => $student->registration_number,
                    'department_id' => $department->id,
                    'program_id' => $validated['program_id'],
                    'academic_year_id' => $validated['academic_year_id'],
                    'level' => $validated['level'],
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return $student;
        });

        $user = $student->user;
        $user->sendPasswordResetNotification(Password::broker()->createToken($user));

        return redirect()->route('admin.students.show', $student)
            ->with('success', "Étudiant inscrit. Matricule : {$student->registration_number}. Un lien pour définir son mot de passe a été envoyé à {$student->email}.");
    }

    /**
     * Présente le dossier et son parcours; les frais, paiements et soldes ne sont transmis qu’aux comptes ayant `finance.view`.
     */
    public function show(Student $student): Response
    {
        $this->authorize('view', $student);

        $user = request()->user();
        $canViewFinance = $user?->hasPermission('finance.view') ?? false;
        $canManagePayments = $user?->hasPermission('finance.manage') ?? false;

        $relations = [
            'user',
            'department.faculty',
            'enrollments' => fn ($query) => $query
                ->with(array_filter([
                    'academicYear',
                    'program',
                    'classGroup',
                    $canViewFinance ? 'fees.discountApplier:id,name' : null,
                    $canViewFinance ? 'fees.payments.recorder:id,name' : null,
                    $canViewFinance ? 'fees.payments.canceller:id,name' : null,
                    $canViewFinance ? 'fees.payments.refunder:id,name' : null,
                ]))
                ->orderByDesc('academic_year_id')
                ->orderByDesc('id'),
            'documents.verifier',
            'sanctions.recorder',
            'certificates.issuer',
            'admissions.program',
            'statusEvents.actor:id,name',
        ];

        $student->load($relations);

        $studentFees = collect();
        $enrollmentSettlements = collect();
        if ($canViewFinance) {
            $studentFees = $student->enrollments
                ->flatMap(function (Enrollment $enrollment) {
                    return $enrollment->fees->map(function (StudentFee $fee) use ($enrollment) {
                        $fee->setRelation('enrollment', $enrollment);

                        return $this->ledger->decorateFee($fee);
                    });
                })
                ->sortBy('due_date')
                ->values();

            $student->enrollments->each(fn (Enrollment $enrollment) => $enrollment->setRelation('student', $student));
            $enrollmentSettlements = $this->ledger->quotesByEnrollment($student->enrollments)
                ->filter(fn (array $quote) => $quote['total_fees_count'] > 0)
                ->values();
        }
        $tuitionSettled = $canViewFinance && $this->ledger->isTuitionSettled($studentFees);

        $canManageGuardians = $user?->can('update', $student) ?? false;
        $guardianLinks = $canManageGuardians
            ? $student->guardianLinks()
                ->with(['guardian:id,name,email', 'consentRecordedBy:id,name'])
                ->orderBy('id')
                ->get()
                ->map(function (StudentGuardian $link) use ($student) {
                    $link->setRelation('student', $student);

                    return [
                        'id' => $link->id,
                        'guardian' => ['name' => $link->guardian->name, 'email' => $link->guardian->email],
                        'relationship' => $link->relationship,
                        'can_view_grades' => $link->can_view_grades,
                        'can_view_payments' => $link->can_view_payments,
                        'can_view_documents' => $link->can_view_documents,
                        'consent_status' => $link->consentStatus(),
                        'consent_given_by' => $link->consent_given_by,
                        'consent_recorded_at' => $link->consent_recorded_at?->toIso8601String(),
                        'consent_recorded_by' => $link->consentRecordedBy?->name,
                        'consent_reference' => $link->consent_reference,
                        'revoked_at' => $link->revoked_at?->toIso8601String(),
                    ];
                })
                ->values()
            : collect();

        return Inertia::render('Admin/Students/Show', [
            'student' => $student,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name', 'is_current']),
            'programs' => $this->academicScope->applyToDepartmentColumn(Program::query(), request()->user())
                ->with('department:id,name,faculty_id')->orderBy('name')->get(['id', 'department_id', 'name', 'code']),
            'groups' => $this->academicScope->applyToDepartmentRelation(ClassGroup::query(), request()->user(), 'program.department')
                ->orderBy('code')->get(['id', 'program_id', 'academic_year_id', 'level_code', 'code', 'name', 'capacity']),
            'canViewFinance' => $canViewFinance,
            'canManagePayments' => $canManagePayments,
            'tuitionSettled' => $tuitionSettled,
            'canManageGuardians' => $canManageGuardians,
            'guardianLinks' => $guardianLinks,
            'studentIsMinor' => $student->isMinor(),
            'enrollmentSettlements' => $enrollmentSettlements,
            'studentFees' => $studentFees->map(fn (StudentFee $fee) => [
                'id' => $fee->id,
                'title' => $fee->title,
                'fee_type' => $fee->fee_type,
                'installment_number' => $fee->installment_number,
                'amount' => $fee->amount,
                'discount_amount' => $fee->discount_amount,
                'discount_type' => $fee->discount_type,
                'discount_reason' => $fee->discount_reason,
                'discount_applier' => $fee->discountApplier ? ['name' => $fee->discountApplier->name] : null,
                'net_amount' => $fee->net_amount,
                'paid_amount' => $fee->paid_amount,
                'balance' => $fee->balance,
                'computed_status' => $fee->computed_status,
                'due_date' => $fee->due_date?->toDateString(),
                'academic_year' => $fee->enrollment?->academicYear?->name,
                'program_code' => $fee->enrollment?->program?->code,
                'payments' => $fee->payments->sortByDesc('paid_at')->map(fn ($payment) => [
                    'id' => $payment->id,
                    'receipt_number' => $payment->receipt_number,
                    'reference_number' => $payment->reference_number,
                    'amount' => $payment->amount,
                    'payment_method' => $payment->payment_method,
                    'paid_at' => $payment->paid_at?->toIso8601String(),
                    'status' => $payment->status ?? 'confirmed',
                    'recorder' => $payment->recorder ? ['name' => $payment->recorder->name] : null,
                    'canceller' => $payment->canceller ? ['name' => $payment->canceller->name] : null,
                    'cancellation_reason' => $payment->cancellation_reason,
                    'cancelled_at' => $payment->cancelled_at?->toIso8601String(),
                    'refunder' => $payment->refunder ? ['name' => $payment->refunder->name] : null,
                    'refund_reason' => $payment->refund_reason,
                    'refund_reference' => $payment->refund_reference,
                    'refunded_at' => $payment->refunded_at?->toIso8601String(),
                ])->values(),
            ])->values(),
            'financialSummary' => $canViewFinance ? $this->ledger->summarizeFees($studentFees) : null,
        ]);
    }

    /**
     * Prépare la modification du dossier et de sa dernière inscription après autorisation de mise à jour.
     */
    public function edit(Student $student): Response
    {
        $this->authorize('update', $student);

        $student->load(['department', 'enrollments' => fn ($query) => $query->latest('id')->limit(1), 'enrollments.program', 'enrollments.academicYear', 'enrollments.classGroup']);

        return Inertia::render('Admin/Students/Edit', [
            'student' => $student,
            'departments' => $this->academicScope->applyToDepartmentColumn(Department::query(), request()->user(), 'id')
                ->with(['faculty:id,name', 'programs:id,department_id,name,code'])->orderBy('name')->get(['id', 'faculty_id', 'name', 'code']),
            'academicYears' => AcademicYear::select('id', 'name', 'is_current')->orderByDesc('start_date')->get(),
            'groups' => $this->academicScope->applyToDepartmentRelation(ClassGroup::query(), request()->user(), 'program.department')
                ->withCount('enrollments')->orderBy('code')->get(['id', 'program_id', 'academic_year_id', 'level_code', 'code', 'name', 'capacity']),
        ]);
    }

    /**
     * Met à jour le dossier et sa dernière inscription après validation du programme et du groupe, puis journalise les changements et relance la vérification d’adresse si nécessaire.
     */
    public function update(Request $request, Student $student): RedirectResponse
    {
        $this->authorize('update', $student);
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $enrollment = $student->enrollments()->latest('id')->firstOrFail();

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('students', 'email')->ignore($student->id), Rule::unique('users', 'email')->ignore($student->user_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'birth_date' => ['required', 'date', 'before:today'],
            'birth_place' => ['nullable', 'string', 'max:150'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'gender' => ['required', 'in:M,F'],
            'department_id' => ['required', 'exists:departments,id'],
            'program_id' => ['required', 'exists:programs,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'level' => ['required', 'regex:/^(L[1-7]|M[1-2]|D[1-3])$/'],
            'class_id' => ['nullable', 'exists:classes,id'],
        ]);
        $emailChanged = $student->user?->email !== $validated['email'];

        $department = Department::with('faculty')->findOrFail($validated['department_id']);
        abort_unless($this->academicScope->allowsDepartment($request->user(), $department->id), 404);
        $program = Program::whereKey($validated['program_id'])->where('department_id', $department->id)->firstOrFail();

        DB::transaction(function () use ($validated, $student, $enrollment, $department, $program, $emailChanged): void {
            $classGroup = null;
            if (! empty($validated['class_id'])) {
                $classGroup = ClassGroup::query()->with('program.department')->lockForUpdate()->findOrFail($validated['class_id']);
                abort_unless($this->academicScope->allowsDepartment(request()->user(), $classGroup->program?->department_id), 404);
                if ((string) $classGroup->program_id !== (string) $program->id
                    || (int) $classGroup->academic_year_id !== (int) $validated['academic_year_id']
                    || $classGroup->level_code !== strtoupper($validated['level'])) {
                    throw ValidationException::withMessages(['class_id' => 'Le groupe ne correspond pas à la filière, l’année et au niveau sélectionnés.']);
                }
                $currentGroupOccupancy = $classGroup->enrollments()->whereKeyNot($enrollment->id)->count();
                if ($currentGroupOccupancy >= $classGroup->capacity) {
                    throw ValidationException::withMessages(['class_id' => 'Ce groupe a atteint sa capacité maximale.']);
                }
            }

            $before = ['student' => $student->only(['first_name', 'last_name', 'email', 'phone', 'department_id', 'status']), 'enrollment' => $enrollment->only(['program_id', 'academic_year_id', 'level', 'class_id'])];
            $student->update([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'birth_date' => $validated['birth_date'],
                'birth_place' => $validated['birth_place'] ?? null,
                'nationality' => $validated['nationality'] ?? null,
                'address' => $validated['address'] ?? null,
                'gender' => $validated['gender'],
                'department_id' => $department->id,
            ]);
            if ($student->user) {
                $student->user->name = trim($validated['first_name'].' '.$validated['last_name']);
                $student->user->email = $validated['email'];
                if ($emailChanged) {
                    $student->user->email_verified_at = null;
                }
                $student->user->save();
            }
            $enrollment->update([
                'faculty_id' => $department->faculty_id,
                'program_id' => $program->id,
                'academic_year_id' => $validated['academic_year_id'],
                'level' => strtoupper($validated['level']),
                'class_id' => $classGroup?->id,
            ]);

            AuditEvent::create([
                'actor_id' => request()->user()?->id,
                'action' => 'student.updated',
                'auditable_type' => Student::class,
                'auditable_id' => $student->id,
                'before' => $before,
                'after' => ['student' => $student->fresh()->only(['first_name', 'last_name', 'email', 'phone', 'department_id', 'status']), 'enrollment' => $enrollment->fresh()->only(['program_id', 'academic_year_id', 'level', 'class_id'])],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        if ($emailChanged && $student->user) {
            $student->user->sendEmailVerificationNotification();
        }

        return redirect()->route('admin.students.show', $student)->with('success', 'Dossier étudiant modifié.');
    }

    /**
     * Archive l’étudiant et désactive son compte utilisateur plutôt que d’effacer son parcours.
     */
    public function destroy(Student $student): RedirectResponse
    {
        $this->authorize('delete', $student);

        DB::transaction(function () use ($student): void {
            $student->update(['status' => 'archived']);
            $student->user?->update(['is_active' => false]);

            AuditEvent::create([
                'actor_id' => request()->user()?->id,
                'action' => 'student.archived',
                'auditable_type' => Student::class,
                'auditable_id' => $student->id,
                'before' => ['status' => 'active'],
                'after' => ['status' => 'archived', 'account_disabled' => true],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        return redirect()->route('admin.students.index')->with('success', 'Étudiant archivé; son historique académique est conservé.');
    }
}
