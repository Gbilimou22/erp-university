<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\StudentCertificate;
use App\Models\StudentDocumentRequest;
use App\Models\User;
use App\Notifications\StudentDocumentRequestNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class StudentDocumentRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $requests = StudentDocumentRequest::query()
            ->with([
                'student:id,registration_number,first_name,last_name',
                'certificate:id,reference_number',
                'assignee:id,name',
            ])
            ->when(in_array($status, ['pending', 'issued', 'refused'], true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (StudentDocumentRequest $documentRequest) => [
                'id' => $documentRequest->id,
                'type' => $documentRequest->request_type,
                'status' => $documentRequest->status,
                'decision_note' => $documentRequest->decision_note,
                'created_at' => $documentRequest->created_at?->toIso8601String(),
                'processed_at' => $documentRequest->processed_at?->toIso8601String(),
                'assigned_to' => $documentRequest->assigned_to,
                'assignee' => $documentRequest->assignee?->only(['id', 'name']),
                'can_process' => $documentRequest->assigned_to === null
                    || $documentRequest->assigned_to === $request->user()->id
                    || $request->user()->hasRole('admin'),
                'student' => $documentRequest->student?->only(['registration_number', 'first_name', 'last_name']),
                'certificate_reference' => $documentRequest->certificate?->reference_number,
            ]);

        return Inertia::render('Admin/StudentDocumentRequests/Index', [
            'requests' => $requests,
            'filters' => ['status' => $status],
            'registrars' => User::query()
                ->where('is_active', true)
                ->whereHas('roles', fn ($query) => $query
                    ->where('name', 'registrar')
                    ->whereHas('permissions', fn ($permissions) => $permissions->where('name', 'student_documents.manage')))
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function assign(Request $request, StudentDocumentRequest $documentRequest): RedirectResponse
    {
        $validated = $request->validate([
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
        ]);
        $assignee = User::query()->findOrFail($validated['assigned_to']);
        if (! $assignee->is_active || ! $assignee->hasRole('registrar') || ! $assignee->hasPermission('student_documents.manage')) {
            throw ValidationException::withMessages([
                'assigned_to' => 'Le responsable choisi doit être un compte scolarité actif et habilité.',
            ]);
        }

        DB::transaction(function () use ($request, $documentRequest, $assignee): void {
            $lockedRequest = StudentDocumentRequest::query()
                ->lockForUpdate()
                ->findOrFail($documentRequest->id);
            $this->ensurePending($lockedRequest);
            $this->ensureCanProcess($request->user(), $lockedRequest);

            $previousAssigneeId = $lockedRequest->assigned_to;
            if ($previousAssigneeId === $assignee->id) {
                return;
            }

            $lockedRequest->update(['assigned_to' => $assignee->id]);
            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => 'student_document_request.assigned',
                'auditable_type' => StudentDocumentRequest::class,
                'auditable_id' => $lockedRequest->id,
                'before' => ['assigned_to' => $previousAssigneeId],
                'after' => ['assigned_to' => $assignee->id],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $assignee->notify(new StudentDocumentRequestNotification(
                StudentDocumentRequestNotification::ASSIGNED,
                $documentRequest->id,
                $lockedRequest->request_type,
            ));

            if ($previousAssigneeId !== null) {
                User::query()->find($previousAssigneeId)?->notify(new StudentDocumentRequestNotification(
                    StudentDocumentRequestNotification::UNASSIGNED,
                    $documentRequest->id,
                    $lockedRequest->request_type,
                ));
            }
        });

        return back()->with('success', 'La demande a été attribuée à '.$assignee->name.'.');
    }

    public function issue(Request $request, StudentDocumentRequest $documentRequest): RedirectResponse
    {
        $request->merge([
            'reference_number' => trim((string) $request->input('reference_number')),
        ]);
        $validated = $request->validate([
            'reference_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('student_certificates', 'reference_number'),
            ],
            'certificate' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $path = $request->file('certificate')->store('student-certificates', 'local');
        if (! $path) {
            throw new RuntimeException('Le fichier de l’acte n’a pas pu être stocké.');
        }

        try {
            DB::transaction(function () use ($request, $documentRequest, $validated, $path): void {
                $lockedRequest = StudentDocumentRequest::query()
                    ->lockForUpdate()
                    ->findOrFail($documentRequest->id);
                $this->ensurePending($lockedRequest);
                $this->ensureCanProcess($request->user(), $lockedRequest);

                $certificate = StudentCertificate::create([
                    'student_id' => $lockedRequest->student_id,
                    'certificate_type' => $lockedRequest->request_type,
                    'reference_number' => $validated['reference_number'],
                    'document_path' => $path,
                    'issued_at' => today(),
                    'issued_by' => $request->user()->id,
                ]);
                $lockedRequest->update([
                    'status' => 'issued',
                    'processed_by' => $request->user()->id,
                    'processed_at' => now(),
                    'student_certificate_id' => $certificate->id,
                    'decision_note' => null,
                ]);

                AuditEvent::create([
                    'actor_id' => $request->user()->id,
                    'action' => 'student_document_request.issued',
                    'auditable_type' => StudentDocumentRequest::class,
                    'auditable_id' => $lockedRequest->id,
                    'before' => ['status' => 'pending'],
                    'after' => [
                        'status' => 'issued',
                        'certificate_id' => $certificate->id,
                        'reference_number' => $certificate->reference_number,
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                $studentUserId = $lockedRequest->student()->value('user_id');
                if ($studentUserId === null) {
                    throw new RuntimeException('Le compte étudiant associé à la demande est introuvable.');
                }
                User::query()->findOrFail($studentUserId)->notify(new StudentDocumentRequestNotification(
                    StudentDocumentRequestNotification::ISSUED,
                    $lockedRequest->id,
                    $lockedRequest->request_type,
                ));
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        return back()->with('success', 'L’acte a été délivré et ajouté au dossier de l’étudiant.');
    }

    public function refuse(Request $request, StudentDocumentRequest $documentRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision_note' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $documentRequest, $validated): void {
            $lockedRequest = StudentDocumentRequest::query()
                ->lockForUpdate()
                ->findOrFail($documentRequest->id);
            $this->ensurePending($lockedRequest);
            $this->ensureCanProcess($request->user(), $lockedRequest);
            $lockedRequest->update([
                'status' => 'refused',
                'decision_note' => trim($validated['decision_note']),
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
            ]);

            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => 'student_document_request.refused',
                'auditable_type' => StudentDocumentRequest::class,
                'auditable_id' => $lockedRequest->id,
                'before' => ['status' => 'pending'],
                'after' => ['status' => 'refused', 'decision_note' => $lockedRequest->decision_note],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $studentUserId = $lockedRequest->student()->value('user_id');
            if ($studentUserId === null) {
                throw new RuntimeException('Le compte étudiant associé à la demande est introuvable.');
            }
            User::query()->findOrFail($studentUserId)->notify(new StudentDocumentRequestNotification(
                StudentDocumentRequestNotification::REFUSED,
                $lockedRequest->id,
                $lockedRequest->request_type,
            ));
        });

        return back()->with('success', 'La demande a été refusée et le motif sera visible par l’étudiant.');
    }

    private function ensurePending(StudentDocumentRequest $documentRequest): void
    {
        if ($documentRequest->status !== 'pending') {
            throw ValidationException::withMessages([
                'request' => 'Cette demande a déjà été traitée.',
            ]);
        }
    }

    private function ensureCanProcess(User $user, StudentDocumentRequest $documentRequest): void
    {
        abort_unless(
            $documentRequest->assigned_to === null
                || $documentRequest->assigned_to === $user->id
                || $user->hasRole('admin'),
            403,
        );
    }
}
