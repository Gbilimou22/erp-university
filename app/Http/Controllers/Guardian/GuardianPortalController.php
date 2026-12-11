<?php

namespace App\Http\Controllers\Guardian;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentGuardian;
use App\Services\StudentFeeLedger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\AuditEvent;
use Illuminate\Support\Facades\Cache;

/** Portail parent : n'expose que les étudiants rattachés, avec consentement valide, selon les droits accordés. */
class GuardianPortalController extends Controller
{
    public function __construct(private StudentFeeLedger $ledger) {}

    /**
     * Liste les étudiants accessibles et signale les accès en attente, sans aucune donnée scolaire.
     */
    public function dashboard(Request $request): Response
    {
        $links = $request->user()->guardianLinks()
            ->with([
                'student.department.faculty:id,name',
                'student.enrollments' => fn ($query) => $query
                    ->with(['academicYear:id,name', 'program:id,name,code'])
                    ->orderByDesc('academic_year_id')
                    ->orderByDesc('id'),
            ])
            ->orderBy('id')
            ->get();

        $students = collect();
        $pending = collect();

        foreach ($links as $link) {
            if ($link->hasValidConsent()) {
                $students->push($this->summary($link));
            } elseif ($link->revoked_at === null) {
                $pending->push([
                    'name' => trim($link->student->first_name.' '.$link->student->last_name),
                    'status' => $link->consentStatus(),
                ]);
            }
        }

        return Inertia::render('Parent/Dashboard', [
            'students' => $students->values(),
            'pending' => $pending->values(),
        ]);
    }

    /**
     * Affiche le suivi d'un étudiant rattaché; chaque section n'est envoyée que si le droit correspondant est accordé.
     */
    public function show(Request $request, Student $student): Response
    {
        $link = $this->activeLink($request, $student);

        $this->auditConsultation($request, $student, $link);

        $student->load([
            'department.faculty:id,name',
            'enrollments' => fn ($query) => $query
                ->with(['academicYear:id,name', 'program:id,name,code'])
                ->orderByDesc('academic_year_id')
                ->orderByDesc('id'),
        ]);

        $grades = $link->allows('grades')
            ? Grade::query()
                ->with(['subject:id,code,name', 'enrollment.academicYear:id,name'])
                ->where('status', 'published')
                ->whereHas('enrollment', fn ($query) => $query->where('student_id', $student->id))
                ->orderByDesc('published_at')
                ->get(['id', 'enrollment_id', 'subject_id', 'score', 'type', 'assessment_label', 'published_at'])
            : null;

        $certificates = $link->allows('documents')
            ? $student->certificates()
                ->orderByDesc('issued_at')
                ->get(['id', 'certificate_type', 'reference_number', 'issued_at'])
            : null;

        return Inertia::render('Parent/Child/Show', [
            'child' => $this->summary($link),
            'grades' => $grades,
            'finance' => $link->allows('payments') ? $this->financeFor($student) : null,
            'certificates' => $certificates,
        ]);
    }

    /**
     * Regroupe les diplômes et attestations des étudiants dont le parent a le droit « Documents ».
     */
    public function documents(Request $request): Response
    {
        $groups = $request->user()->guardianLinks()
            ->with('student')
            ->orderBy('id')
            ->get()
            ->filter(fn (StudentGuardian $link) => $link->allows('documents'))
            ->map(fn (StudentGuardian $link) => [
                'student' => ['id' => $link->student->id, 'name' => trim($link->student->first_name.' '.$link->student->last_name)],
                'certificates' => $link->student->certificates()
                    ->orderByDesc('issued_at')
                    ->get(['id', 'certificate_type', 'reference_number', 'issued_at']),
            ])
            ->values();

        return Inertia::render('Parent/Documents', ['groups' => $groups]);
    }

    /**
     * Retrouve le lien du parent connecté avec cet étudiant : 404 si aucun lien, 403 si le consentement n'est pas valide.
     */
    private function activeLink(Request $request, Student $student): StudentGuardian
    {
        $link = $request->user()->guardianLinks()->where('student_id', $student->id)->first();
        abort_unless($link, 404);

        $link->setRelation('student', $student);
        abort_unless($link->hasValidConsent(), 403, 'Votre accès à ce dossier n’est pas actif.');

        return $link;
    }

    /**
     * Journalise la consultation du dossier, au plus une fois toutes les 30 minutes par parent et par étudiant.
     */
    private function auditConsultation(Request $request, Student $student, StudentGuardian $link): void
    {
        $key = 'guardian-consulted:'.$request->user()->id.':'.$student->id;

        if (! Cache::add($key, true, now()->addMinutes(30))) {
            return;
        }

        AuditEvent::create([
            'actor_id' => $request->user()->id,
            'action' => 'student.guardian_consulted',
            'auditable_type' => Student::class,
            'auditable_id' => $student->id,
            'before' => [],
            'after' => ['sections' => array_values(array_filter(StudentGuardian::RIGHTS, fn (string $right) => $link->allows($right)))],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

    /**
     * Identité de base et droits accordés : jamais d'e-mail, de téléphone ni de date de naissance.
     */
    private function summary(StudentGuardian $link): array
    {
        $student = $link->student;
        $enrollment = $student->enrollments->first();

        return [
            'id' => $student->id,
            'name' => trim($student->first_name.' '.$student->last_name),
            'registration_number' => $student->registration_number,
            'status' => $student->status,
            'faculty' => $student->department?->faculty?->name,
            'department' => $student->department?->name,
            'program' => $enrollment?->program?->name,
            'level' => $enrollment?->level,
            'academic_year' => $enrollment?->academicYear?->name,
            'relationship' => $link->relationship,
            'rights' => [
                'grades' => $link->allows('grades'),
                'payments' => $link->allows('payments'),
                'documents' => $link->allows('documents'),
            ],
        ];
    }

    /**
     * Frais, paiements confirmés et soldes, calculés comme dans l'espace étudiant (logique à factoriser plus tard).
     */
    private function financeFor(Student $student): array
    {
        $fees = StudentFee::query()
            ->with([
                'enrollment.academicYear:id,name',
                'payments:id,student_fee_id,receipt_number,reference_number,amount,payment_method,paid_at,status',
            ])
            ->whereHas('enrollment', fn ($query) => $query->where('student_id', $student->id))
            ->orderByDesc('due_date')
            ->get();

        $summary = $this->ledger->summarizeFees($fees);

        return [
            'fees' => $fees->map(function (StudentFee $fee) {
                $metrics = $this->ledger->metricsForFee($fee);

                return [
                    'id' => $fee->id,
                    'title' => $fee->title,
                    'amount' => round($metrics['net_cents'] / 100, 2),
                    'paid_amount' => round($metrics['paid_cents'] / 100, 2),
                    'balance' => round($metrics['balance_cents'] / 100, 2),
                    'due_date' => $fee->due_date?->toDateString(),
                    'status' => $metrics['computed_status'],
                    'academic_year' => $fee->enrollment->academicYear?->name,
                    'payments' => $fee->payments
                        ->filter(fn (Payment $payment) => $this->ledger->isConfirmedPayment($payment))
                        ->sortByDesc('paid_at')
                        ->map(fn (Payment $payment) => [
                            'receipt_number' => $payment->receipt_number,
                            'amount' => (float) $payment->amount,
                            'payment_method' => $payment->payment_method,
                            'paid_at' => $payment->paid_at?->toIso8601String(),
                        ])->values(),
                ];
            })->values(),
            'summary' => [
                'total_amount' => $summary['total_net_amount'],
                'total_paid' => $summary['total_paid_amount'],
                'balance' => $summary['total_balance'],
            ],
        ];
    }
}

