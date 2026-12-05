<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\AuditEvent;
use App\Models\StudentCertificate;
use App\Models\StudentDocument;
use App\Models\StudentDocumentRequest;
use App\Models\TeachingAttendanceRecord;
use App\Models\User;
use App\Notifications\StudentDocumentRequestNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalController extends Controller
{
    private const DOCUMENT_REQUEST_TYPES = [
        'Certificat de scolarité',
        'Relevé de notes',
        'Attestation de réussite',
    ];

    public function attendance(Request $request): Response
    {
        $student = $request->user()->student()->firstOrFail();
        $records = TeachingAttendanceRecord::query()
            ->whereHas('enrollment', fn ($query) => $query->where('student_id', $student->id))
            ->whereHas('attendanceSession', fn ($query) => $query->whereNotNull('closed_at'));
        $summary = (clone $records)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count) => (int) $count);

        $entries = $records
            ->with([
                'attendanceSession.timetableEntry.assignment.subject:id,code,name',
                'attendanceSession.timetableEntry.assignment.teacher:id,name',
                'attendanceSession.timetableEntry.room:id,name',
                'enrollment.academicYear:id,name',
            ])
            ->join('teaching_attendance_sessions', 'teaching_attendance_sessions.id', '=', 'teaching_attendance_records.teaching_attendance_session_id')
            ->orderByDesc('teaching_attendance_sessions.session_date')
            ->select('teaching_attendance_records.*')
            ->paginate(25)
            ->through(fn (TeachingAttendanceRecord $record) => [
                'id' => $record->id,
                'date' => $record->attendanceSession?->session_date?->toDateString(),
                'status' => $record->status,
                'academic_year' => $record->enrollment?->academicYear?->name,
                'subject' => $record->attendanceSession?->timetableEntry?->assignment?->subject?->only(['code', 'name']),
                'teacher' => $record->attendanceSession?->timetableEntry?->assignment?->teacher?->name,
                'room' => $record->attendanceSession?->timetableEntry?->room?->name,
            ]);

        return Inertia::render('Student/Attendance/Index', [
            'records' => $entries,
            'summary' => [
                'total' => (int) $summary->sum(),
                'present' => $summary->get('present', 0),
                'absent' => $summary->get('absent', 0),
                'late' => $summary->get('late', 0),
                'justified' => $summary->get('justified', 0),
            ],
        ]);
    }

    public function history(Request $request): Response
    {
        $student = $request->user()->student()->firstOrFail();

        return Inertia::render('Student/History/Index', [
            'enrollments' => $student->enrollments()
                ->with(['academicYear:id,name', 'program:id,code,name', 'classGroup:id,code,name'])
                ->orderByDesc('academic_year_id')
                ->orderByDesc('id')
                ->get()
                ->map(fn ($enrollment) => [
                    'id' => $enrollment->id,
                    'academic_year' => $enrollment->academicYear?->name,
                    'program' => $enrollment->program?->only(['code', 'name']),
                    'level' => $enrollment->level,
                    'group' => $enrollment->classGroup?->only(['code', 'name']),
                    'status' => $enrollment->status,
                ]),
            'events' => $student->statusEvents()
                ->get(['id', 'event_type', 'from_value', 'to_value', 'effective_at'])
                ->map(fn ($event) => [
                    'id' => $event->id,
                    'type' => $event->event_type,
                    'from' => $event->from_value,
                    'to' => $event->to_value,
                    'effective_at' => $event->effective_at?->toIso8601String(),
                ]),
            'admissions' => $student->admissions()
                ->with('program:id,code,name')
                ->latest()
                ->get(['id', 'desired_program_id', 'desired_level', 'status', 'created_at'])
                ->map(fn (Admission $admission) => [
                    'id' => $admission->id,
                    'program' => $admission->program?->only(['code', 'name']),
                    'desired_level' => $admission->desired_level,
                    'status' => $admission->status,
                    'submitted_at' => $admission->created_at?->toIso8601String(),
                ]),
        ]);
    }

    public function documents(Request $request): Response
    {
        $student = $request->user()->student()->firstOrFail();

        return Inertia::render('Student/Documents/Index', [
            'documents' => $student->documents()
                ->latest()
                ->get(['id', 'document_type', 'title', 'original_name', 'verification_status', 'storage_path'])
                ->map(fn (StudentDocument $document) => [
                    'id' => $document->id,
                    'type' => $document->document_type,
                    'title' => $document->title,
                    'original_name' => $document->original_name,
                    'verification_status' => $document->verification_status,
                    'download_url' => Storage::disk('local')->exists($document->storage_path)
                        ? route('student.documents.download', $document)
                        : null,
                ]),
            'certificates' => $student->certificates()
                ->latest('issued_at')
                ->get(['id', 'certificate_type', 'reference_number', 'issued_at', 'document_path'])
                ->map(fn (StudentCertificate $certificate) => [
                    'id' => $certificate->id,
                    'type' => $certificate->certificate_type,
                    'reference_number' => $certificate->reference_number,
                    'issued_at' => $certificate->issued_at?->toDateString(),
                    'download_url' => Storage::disk('local')->exists($certificate->document_path)
                        ? route('student.certificates.download', $certificate)
                        : null,
                ]),
            'requests' => $student->documentRequests()
                ->with('certificate:id,reference_number')
                ->latest()
                ->orderByDesc('id')
                ->get(['id', 'request_type', 'status', 'decision_note', 'student_certificate_id', 'created_at', 'processed_at'])
                ->map(fn (StudentDocumentRequest $documentRequest) => [
                    'id' => $documentRequest->id,
                    'type' => $documentRequest->request_type,
                    'status' => $documentRequest->status,
                    'decision_note' => $documentRequest->status === 'refused' ? $documentRequest->decision_note : null,
                    'reference_number' => $documentRequest->certificate?->reference_number,
                    'created_at' => $documentRequest->created_at?->toIso8601String(),
                    'processed_at' => $documentRequest->processed_at?->toIso8601String(),
                ]),
        ]);
    }

    public function storeDocumentRequest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'request_type' => ['required', 'string', Rule::in(self::DOCUMENT_REQUEST_TYPES)],
        ]);
        $student = $request->user()->student()->firstOrFail();

        DB::transaction(function () use ($request, $student, $validated): void {
            $lockedStudent = $student->newQuery()->whereKey($student->id)->lockForUpdate()->firstOrFail();
            $alreadyPending = StudentDocumentRequest::query()
                ->where('student_id', $lockedStudent->id)
                ->where('request_type', $validated['request_type'])
                ->where('status', 'pending')
                ->exists();
            if ($alreadyPending) {
                throw ValidationException::withMessages([
                    'request_type' => 'Une demande identique est déjà en cours de traitement.',
                ]);
            }

            $documentRequest = StudentDocumentRequest::create([
                'student_id' => $lockedStudent->id,
                'request_type' => $validated['request_type'],
            ]);
            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => 'student_document_request.requested',
                'auditable_type' => StudentDocumentRequest::class,
                'auditable_id' => $documentRequest->id,
                'after' => ['request_type' => $documentRequest->request_type],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $recipients = User::query()
                ->where('is_active', true)
                ->where(function ($query): void {
                    $query->where('role', 'admin')
                        ->orWhereHas('roles.permissions', fn ($permissions) => $permissions->where('name', 'student_documents.manage'));
                })
                ->get();
            Notification::send($recipients, new StudentDocumentRequestNotification(
                StudentDocumentRequestNotification::REQUESTED,
                $documentRequest->id,
                $documentRequest->request_type,
            ));

        });

        return back()->with('success', 'Votre demande a été transmise au service de la scolarité.');
    }

    public function downloadDocument(Request $request, StudentDocument $document): StreamedResponse
    {
        abort_unless($document->student_id === $request->user()->student()->value('id'), 404);
        abort_unless(Storage::disk('local')->exists($document->storage_path), 404);

        return Storage::disk('local')->download($document->storage_path, basename($document->original_name));
    }

    public function downloadCertificate(Request $request, StudentCertificate $certificate): StreamedResponse
    {
        abort_unless($certificate->student_id === $request->user()->student()->value('id'), 404);
        abort_unless(Storage::disk('local')->exists($certificate->document_path), 404);

        return Storage::disk('local')->download(
            $certificate->document_path,
            'attestation-'.$certificate->reference_number.'.pdf',
        );
    }
}
