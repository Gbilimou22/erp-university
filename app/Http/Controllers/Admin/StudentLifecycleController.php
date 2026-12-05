<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\ClassGroup;
use App\Models\DepartmentFeeSchedule;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentStatusEvent;
use App\Services\AcademicScope;
use App\Services\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Gère les réinscriptions, changements de programme et transitions d’état d’un étudiant. */
class StudentLifecycleController extends Controller
{
    /**
     * Initialise les propriétés à partir des dépendances ou valeurs fournies au constructeur.
     */
    public function __construct(private AcademicScope $academicScope) {}

    /**
     * Crée une nouvelle inscription à partir du parcours existant, vérifie le groupe et le barème puis journalise la transition.
     */
    public function reEnroll(Request $request, Student $student, WorkflowNotifier $notifier): RedirectResponse
    {
        $this->authorize('update', $student);
        $data = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'program_id' => ['required', 'uuid', 'exists:programs,id'],
            'level' => ['required', 'regex:/^(L[1-7]|M[1-2]|D[1-3])$/'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $request, $student, $notifier): void {
            $lockedStudent = Student::query()->lockForUpdate()->findOrFail($student->id);
            if (Enrollment::query()->where('student_id', $lockedStudent->id)->where('academic_year_id', $data['academic_year_id'])->exists()) {
                throw ValidationException::withMessages(['academic_year_id' => 'Cet étudiant possède déjà une inscription pour cette année universitaire.']);
            }

            $program = Program::query()->with('department')->findOrFail($data['program_id']);
            abort_unless($this->academicScope->allowsDepartment($request->user(), $program->department_id), 404);
            $schedule = DepartmentFeeSchedule::query()
                ->where('department_id', $program->department_id)
                ->where('academic_year_id', $data['academic_year_id'])
                ->first();
            if (! $schedule) {
                throw ValidationException::withMessages(['academic_year_id' => 'Aucun barème de scolarité n’est configuré pour cette filière et cette année.']);
            }

            $classGroup = $this->validatedClassGroup($data, $program);
            $previous = $lockedStudent->enrollments()->with('academicYear')->latest('academic_year_id')->first();
            $enrollment = Enrollment::create([
                'student_id' => $lockedStudent->id,
                'faculty_id' => $program->department->faculty_id,
                'program_id' => $program->id,
                'class_id' => $classGroup?->id,
                'academic_year_id' => $data['academic_year_id'],
                'level' => strtoupper($data['level']),
                'status' => 'pending',
                'administrative_status' => 'pending',
                'pedagogical_status' => 'pending',
            ]);
            $lockedStudent->update(['department_id' => $program->department_id, 'status' => 'active']);
            $lockedStudent->user?->update(['is_active' => true]);
            $this->createFees($enrollment, $schedule, true);

            StudentStatusEvent::create([
                'student_id' => $lockedStudent->id,
                'enrollment_id' => $enrollment->id,
                'event_type' => 're_enrollment',
                'from_value' => $previous?->academicYear?->name,
                'to_value' => AcademicYear::findOrFail($data['academic_year_id'])->name,
                'reason' => $data['reason'],
                'effective_at' => now(),
                'actor_id' => $request->user()->id,
            ]);
            $this->audit($request, $lockedStudent, 'student.re_enrolled', ['enrollment_id' => $enrollment->id, 'academic_year_id' => $data['academic_year_id']]);
            $notifier->toUser(
                $lockedStudent->user,
                'student.re_enrolled',
                'Réinscription enregistrée',
                'Votre réinscription a été enregistrée. Consultez votre historique étudiant.',
                route('student.history.index'),
            );
        });

        return back()->with('success', 'Réinscription créée. Les frais de réinscription et les trois tranches ont été générés.');
    }

    /**
     * Modifie le programme ou le groupe d’une inscription admissible, puis journalise le changement avec son motif.
     */
    public function changeProgram(Request $request, Student $student, WorkflowNotifier $notifier): RedirectResponse
    {
        $this->authorize('update', $student);
        $data = $request->validate([
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'program_id' => ['required', 'uuid', 'exists:programs,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'reason' => ['required', 'string', 'max:1000'],
            'is_transfer' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $request, $student, $notifier): void {
            $lockedStudent = Student::query()->lockForUpdate()->findOrFail($student->id);
            $enrollment = Enrollment::query()->where('student_id', $lockedStudent->id)->lockForUpdate()->findOrFail($data['enrollment_id']);
            if (! in_array($enrollment->status, ['pending', 'active', 'suspended'], true)) {
                throw ValidationException::withMessages(['enrollment_id' => 'Cette inscription ne peut plus être modifiée.']);
            }
            $program = Program::query()->with('department')->findOrFail($data['program_id']);
            abort_unless($this->academicScope->allowsDepartment($request->user(), $program->department_id), 404);
            $classGroup = $this->validatedClassGroup(['academic_year_id' => $enrollment->academic_year_id, 'level' => $enrollment->level, 'class_id' => $data['class_id'] ?? null], $program, $enrollment->id);
            $previousProgram = $enrollment->program()->firstOrFail();
            if ((string) $previousProgram->id === (string) $program->id && (int) ($enrollment->class_id ?? 0) === (int) ($classGroup?->id ?? 0)) {
                throw ValidationException::withMessages(['program_id' => 'La filière et le groupe sélectionnés sont déjà affectés à cette inscription.']);
            }

            $enrollment->update(['program_id' => $program->id, 'faculty_id' => $program->department->faculty_id, 'class_id' => $classGroup?->id]);
            $lockedStudent->update(['department_id' => $program->department_id]);
            StudentStatusEvent::create([
                'student_id' => $lockedStudent->id,
                'enrollment_id' => $enrollment->id,
                'event_type' => $request->boolean('is_transfer') ? 'transfer' : 'program_change',
                'from_value' => $previousProgram->code,
                'to_value' => $program->code,
                'reason' => $data['reason'],
                'effective_at' => now(),
                'actor_id' => $request->user()->id,
            ]);
            $this->audit($request, $lockedStudent, $request->boolean('is_transfer') ? 'student.transferred' : 'student.program_changed', ['enrollment_id' => $enrollment->id, 'from_program_id' => $previousProgram->id, 'to_program_id' => $program->id]);
            $notifier->toUser(
                $lockedStudent->user,
                $request->boolean('is_transfer') ? 'student.transferred' : 'student.program_changed',
                'Parcours académique mis à jour',
                'Votre filière ou votre groupe a été modifié. Consultez votre historique étudiant.',
                route('student.history.index'),
            );
        });

        return back()->with('success', 'Parcours académique mis à jour et historisé.');
    }

    /**
     * Enregistre un changement d’état étudiant et son motif dans l’historique immuable du parcours.
     */
    public function changeStatus(Request $request, Student $student, WorkflowNotifier $notifier): RedirectResponse
    {
        $this->authorize('update', $student);
        $data = $request->validate([
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'status' => ['required', 'in:active,suspended,abandoned,excluded'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $request, $student, $notifier): void {
            $lockedStudent = Student::query()->lockForUpdate()->findOrFail($student->id);
            $enrollment = Enrollment::query()->where('student_id', $lockedStudent->id)->lockForUpdate()->findOrFail($data['enrollment_id']);
            $previousStatus = $lockedStudent->status;
            if ($previousStatus === $data['status']) {
                throw ValidationException::withMessages(['status' => 'Ce statut est déjà appliqué au dossier étudiant.']);
            }
            $enrollmentStatus = match ($data['status']) {
                'active' => 'active',
                'suspended' => 'suspended',
                default => 'cancelled',
            };
            $enrollment->update([
                'status' => $enrollmentStatus,
                'administrative_status' => $data['status'] === 'active' ? 'active' : $data['status'],
                'pedagogical_status' => $data['status'] === 'active' ? 'active' : $data['status'],
                'cancellation_reason' => in_array($data['status'], ['abandoned', 'excluded'], true) ? $data['reason'] : null,
                'cancelled_at' => in_array($data['status'], ['abandoned', 'excluded'], true) ? now() : null,
            ]);
            $lockedStudent->update(['status' => $data['status']]);
            $lockedStudent->user?->update(['is_active' => ! in_array($data['status'], ['abandoned', 'excluded'], true)]);
            StudentStatusEvent::create([
                'student_id' => $lockedStudent->id,
                'enrollment_id' => $enrollment->id,
                'event_type' => 'status_change',
                'from_value' => $previousStatus,
                'to_value' => $data['status'],
                'reason' => $data['reason'],
                'effective_at' => now(),
                'actor_id' => $request->user()->id,
            ]);
            $this->audit($request, $lockedStudent, 'student.status_changed', ['enrollment_id' => $enrollment->id, 'from_status' => $previousStatus, 'to_status' => $data['status']]);
            $statusLabel = match ($data['status']) {
                'active' => 'actif',
                'suspended' => 'suspendu',
                'abandoned' => 'abandonné',
                'excluded' => 'exclu',
            };
            $notifier->toUser(
                $lockedStudent->user,
                'student.status_changed',
                'Statut étudiant mis à jour',
                "Le statut de votre dossier est maintenant « {$statusLabel} ». Consultez votre historique étudiant.",
                route('student.history.index'),
            );
        });

        return back()->with('success', 'Statut du dossier modifié et ajouté à l’historique.');
    }

    /**
     * Valide que le groupe appartient au programme et à l’année concernés avant de l’associer à une inscription.
     */
    private function validatedClassGroup(array $data, Program $program, ?int $ignoreEnrollmentId = null): ?ClassGroup
    {
        if (empty($data['class_id'])) {
            return null;
        }
        $classGroup = ClassGroup::query()->with('program.department')->lockForUpdate()->findOrFail($data['class_id']);
        abort_unless($this->academicScope->allowsDepartment(request()->user(), $classGroup->program?->department_id), 404);
        if ((string) $classGroup->program_id !== (string) $program->id || (int) $classGroup->academic_year_id !== (int) $data['academic_year_id'] || $classGroup->level_code !== strtoupper($data['level'])) {
            throw ValidationException::withMessages(['class_id' => 'Le groupe doit correspondre à la filière, à l’année et au niveau de l’inscription.']);
        }
        $occupancy = $classGroup->enrollments()->when($ignoreEnrollmentId, fn ($query) => $query->whereKeyNot($ignoreEnrollmentId))->count();
        if ($occupancy >= $classGroup->capacity) {
            throw ValidationException::withMessages(['class_id' => 'Ce groupe a atteint sa capacité maximale.']);
        }

        return $classGroup;
    }

    /**
     * Crée les échéances depuis le barème du département en distinguant une réinscription.
     */
    private function createFees(Enrollment $enrollment, DepartmentFeeSchedule $schedule, bool $isReEnrollment): void
    {
        StudentFee::create(['enrollment_id' => $enrollment->id, 'title' => $isReEnrollment ? 'Frais de réinscription' : 'Frais d’inscription', 'fee_type' => 'registration', 'amount' => $schedule->registration_amount, 'due_date' => $schedule->registration_due_date]);
        for ($number = 1; $number <= 3; $number++) {
            StudentFee::create(['enrollment_id' => $enrollment->id, 'title' => "Frais de scolarité — Tranche {$number}", 'fee_type' => 'tuition', 'installment_number' => $number, 'amount' => $schedule->{"tuition_installment_{$number}_amount"}, 'due_date' => $schedule->{"tuition_installment_{$number}_due_date"}]);
        }
    }

    /**
     * Ajoute au journal une action de parcours avec son auteur, son contexte réseau et les données résultantes.
     */
    private function audit(Request $request, Student $student, string $action, array $after): void
    {
        AuditEvent::create(['actor_id' => $request->user()->id, 'action' => $action, 'auditable_type' => Student::class, 'auditable_id' => $student->id, 'after' => $after, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
    }
}
