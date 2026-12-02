<?php
// Rôle du fichier : app/Http/Controllers/Admin/AdmissionController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\AuditEvent;
use App\Models\Program;
use App\Services\AcademicScope;
use App\Services\AdmissionDocumentRequirements;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Rôle de la classe : AdmissionController — encapsuler uniquement les responsabilités propres à ce domaine.
class AdmissionController extends Controller
{
    // Rôle de la méthode : index — charge les données nécessaires à la vue avec les filtres et la pagination attendus.
    public function index(
        Request $request,
        AdmissionDocumentRequirements $documentRequirements,
        AcademicScope $academicScope,
    ): Response
    {
        $query = Admission::query()->with(['program:id,name,code', 'documents', 'student:id,registration_number']);
        $user = $request->user();

        if ($user && $academicScope->isRestricted($user)) {
            $query->whereHas(
                'program',
                fn ($programs) => $programs->whereIn('department_id', $academicScope->departmentIds($user)),
            );
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($admissions) use ($search) {
                $admissions->where('candidate_first_name', 'ilike', "%{$search}%")
                    ->orWhere('candidate_last_name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $admissions = $query->latest()->paginate(20)->withQueryString();
        $admissions->getCollection()->each(function (Admission $admission): void {
            $admission->documents->each(function (AdmissionDocument $document): void {
                $document->setAttribute(
                    'file_url',
                    URL::temporarySignedRoute(
                        'admin.admissions.documents.file',
                        now()->addMinutes(10),
                        ['document' => $document->id],
                        false,
                    ),
                );
            });
        });

        return Inertia::render('Admin/Admissions/Index', [
            'admissions' => $admissions,
            'programs' => $user?->hasPermission('admissions.manage')
                ? Program::query()->select('id', 'name', 'code')->orderBy('name')->get()
                : [],
            'requiredDocuments' => $documentRequirements->all(),
            'canManageAdmissions' => $user?->hasPermission('admissions.manage') ?? false,
            'canReviewDepartment' => $user?->hasPermission('admissions.review') ?? false,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function downloadDocument(AdmissionDocument $document): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($document->storage_path), 404);

        return Storage::disk('local')->download($document->storage_path, $document->original_name);
    }

    // Rôle de la méthode : store — valide puis enregistre une nouvelle ressource.
    public function store(Request $request, AdmissionDocumentRequirements $documentRequirements): RedirectResponse
    {
        $validated = $request->validate([
            'candidate_first_name' => ['required', 'string', 'max:100'],
            'candidate_last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'birth_place' => ['nullable', 'string', 'max:150'],
            'desired_program_id' => ['required', 'exists:programs,id'],
            'desired_level' => ['nullable', 'string', 'max:20'],
            'documents' => ['nullable', 'array'],
            'documents.*.document_type' => ['required_with:documents', 'string', 'max:100', 'distinct:ignore_case'],
            'documents.*.file' => ['required_with:documents', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
        ]);
        $requiredDocuments = $documentRequirements->all();

        $storedPaths = [];
        try {
            DB::transaction(function () use ($request, $validated, $requiredDocuments, $documentRequirements, &$storedPaths): void {
                $admission = Admission::create([
                    'candidate_first_name' => $validated['candidate_first_name'],
                    'candidate_last_name' => $validated['candidate_last_name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'birth_date' => $validated['birth_date'] ?? null,
                    'birth_place' => $validated['birth_place'] ?? null,
                    'desired_program_id' => $validated['desired_program_id'] ?? null,
                    'desired_level' => $validated['desired_level'] ?? null,
                    'status' => 'pending',
                ]);

                foreach ($request->input('documents', []) as $index => $document) {
                    $file = $request->file("documents.{$index}.file");
                    if (! $file) {
                        continue;
                    }

                    $documentType = trim($document['document_type']);
                    $requiredType = collect($requiredDocuments)->first(
                        fn ($required) => $documentRequirements->normalize($required) === $documentRequirements->normalize($documentType),
                    );
                    $path = $file->store('private/admissions', 'local');
                    if (! $path) {
                        throw new \RuntimeException('Le téléversement d’une pièce d’admission a échoué.');
                    }
                    $storedPaths[] = $path;
                    AdmissionDocument::create([
                        'admission_id' => $admission->id,
                        'document_type' => $requiredType ?? $documentType,
                        'storage_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'checksum' => hash_file('sha256', $file->getRealPath()) ?: null,
                        'is_required' => $requiredType !== null,
                        'verification_status' => 'pending',
                    ]);
                }

                AuditEvent::create([
                    'actor_id' => $request->user()?->id,
                    'action' => 'admission.created',
                    'auditable_type' => Admission::class,
                    'auditable_id' => $admission->id,
                    'after' => $admission->only(['candidate_first_name', 'candidate_last_name', 'email', 'desired_program_id', 'desired_level', 'status']),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            });
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return back()->with('success', 'Candidature enregistrée.');
    }

    public function storeDocument(
        Request $request,
        Admission $admission,
        AdmissionDocumentRequirements $documentRequirements,
    ): RedirectResponse {
        $validated = $request->validate([
            'document_type' => ['required', 'string', 'min:2', 'max:100'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
        ]);
        $documentType = trim($validated['document_type']);
        $normalizedType = $documentRequirements->normalize($documentType);
        $requiredType = collect($documentRequirements->all())->first(
            fn ($required) => $documentRequirements->normalize($required) === $normalizedType,
        );
        $file = $request->file('file');
        $path = $file->store('private/admissions', 'local');
        if (! $path) {
            throw new \RuntimeException('Le téléversement d’une pièce d’admission a échoué.');
        }

        try {
            DB::transaction(function () use ($request, $admission, $file, $path, $requiredType, $normalizedType): void {
                $lockedAdmission = Admission::query()->lockForUpdate()->findOrFail($admission->id);
                if ($lockedAdmission->student_id) {
                    throw ValidationException::withMessages([
                        'document_type' => 'Le dossier documentaire ne peut plus être modifié après la conversion en étudiant.',
                    ]);
                }

                $existingDocument = $lockedAdmission->documents()
                    ->whereRaw('LOWER(document_type) = ?', [$normalizedType])
                    ->orderByDesc('id')
                    ->first();
                if ($existingDocument && $existingDocument->verification_status !== 'rejected') {
                    throw ValidationException::withMessages([
                        'document_type' => 'Une pièce de ce type existe déjà. Seule une pièce refusée peut être remplacée.',
                    ]);
                }

                $document = AdmissionDocument::create([
                    'admission_id' => $lockedAdmission->id,
                    'document_type' => $requiredType ?? trim($request->string('document_type')->toString()),
                    'storage_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'checksum' => hash_file('sha256', $file->getRealPath()) ?: null,
                    'is_required' => $requiredType !== null,
                    'verification_status' => 'pending',
                ]);

                AuditEvent::create([
                    'actor_id' => $request->user()?->id,
                    'action' => 'admission.document_added',
                    'auditable_type' => AdmissionDocument::class,
                    'auditable_id' => $document->id,
                    'after' => $document->only(['admission_id', 'document_type', 'is_required', 'verification_status']),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('success', 'Pièce ajoutée au dossier de candidature.');
    }

    public function reviewDepartment(Request $request, Admission $admission, AcademicScope $academicScope): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'decision_reason' => ['required_if:decision,rejected', 'nullable', 'string', 'max:2000'],
        ]);
        $user = $request->user();

        DB::transaction(function () use ($request, $admission, $validated, $academicScope, $user): void {
            $locked = Admission::query()->lockForUpdate()->findOrFail($admission->id);
            if ($locked->student_id || in_array($locked->status, ['admitted', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'decision' => 'Une décision finale déjà enregistrée ne peut pas être réexaminée à cette étape.',
                ]);
            }
            if ($locked->department_review_status !== 'pending') {
                throw ValidationException::withMessages([
                    'decision' => 'Cette candidature a déjà été examinée par le responsable du département.',
                ]);
            }

            $departmentId = $locked->program()->value('department_id');
            if (! $departmentId) {
                throw ValidationException::withMessages([
                    'decision' => 'Une filière doit être associée à la candidature avant son examen par un département.',
                ]);
            }
            abort_unless($user && $academicScope->allowsDepartment($user, $departmentId), 403);

            $before = $locked->only([
                'status',
                'decision',
                'department_review_status',
                'department_review_reason',
                'department_reviewed_by',
                'department_reviewed_at',
            ]);
            $reviewedAt = now();
            $updates = [
                'department_review_status' => $validated['decision'],
                'department_review_reason' => $validated['decision_reason'] ?? null,
                'department_reviewed_by' => $user->id,
                'department_reviewed_at' => $reviewedAt,
                'status' => $validated['decision'] === 'rejected' ? 'rejected' : 'processing',
            ];

            if ($validated['decision'] === 'rejected') {
                $updates['decision'] = 'rejected';
                $updates['decision_reason'] = $validated['decision_reason'];
                $updates['decided_by'] = $user->id;
                $updates['decided_at'] = $reviewedAt;
            }

            $locked->update($updates);
            AuditEvent::create([
                'actor_id' => $user->id,
                'action' => 'admission.department_reviewed',
                'auditable_type' => Admission::class,
                'auditable_id' => $locked->id,
                'before' => $before,
                'after' => $locked->only([
                    'status',
                    'decision',
                    'decision_reason',
                    'department_review_status',
                    'department_review_reason',
                    'department_reviewed_by',
                    'department_reviewed_at',
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', 'Examen départemental enregistré.');
    }

    // Rôle de la méthode : decide — enregistre une décision, son auteur, sa date et son motif.
    public function decide(
        Request $request,
        Admission $admission,
        AdmissionDocumentRequirements $documentRequirements,
    ): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:accepted,rejected,waiting,additional_documents'],
            'decision_reason' => ['required_if:decision,rejected', 'nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $admission, $validated, $documentRequirements): void {
            $locked = Admission::query()->lockForUpdate()->findOrFail($admission->id);
            if ($locked->student_id) {
                throw ValidationException::withMessages(['decision' => 'Une admission déjà convertie ne peut pas être modifiée.']);
            }
            if (in_array($locked->status, ['admitted', 'rejected'], true)) {
                throw ValidationException::withMessages(['decision' => 'Cette candidature a déjà reçu une décision finale.']);
            }
            if ($locked->department_review_status !== 'approved') {
                throw ValidationException::withMessages([
                    'decision' => 'La validation du responsable du département est requise avant la décision de la scolarité.',
                ]);
            }
            if ($validated['decision'] === 'accepted') {
                $readinessError = $documentRequirements->readinessError($locked);
                if ($readinessError) {
                    throw ValidationException::withMessages(['decision' => $readinessError]);
                }
            }
            $locked->update([
                'decision' => $validated['decision'],
                'decision_reason' => $validated['decision_reason'] ?? null,
                'decided_by' => $request->user()?->id,
                'decided_at' => now(),
                'status' => $validated['decision'] === 'accepted' ? 'admitted' : ($validated['decision'] === 'rejected' ? 'rejected' : 'processing'),
            ]);

            AuditEvent::create([
                'actor_id' => $request->user()?->id,
                'action' => 'admission.decided',
                'auditable_type' => Admission::class,
                'auditable_id' => $locked->id,
                'after' => $locked->only(['decision', 'decision_reason', 'status', 'decided_by', 'decided_at']),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', 'Décision enregistrée.');
    }

    // Rôle de la méthode : verifyDocument — vérifie une pièce et conserve les informations de validation.
    public function verifyDocument(Request $request, AdmissionDocument $document): RedirectResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', 'in:pending,verified,rejected'],
        ]);

        DB::transaction(function () use ($request, $document, $validated): void {
            $locked = AdmissionDocument::query()->lockForUpdate()->findOrFail($document->id);
            $admission = Admission::query()->lockForUpdate()->findOrFail($locked->admission_id);
            if ($admission->student_id) {
                throw ValidationException::withMessages([
                    'verification_status' => 'Les pièces ne peuvent plus être modifiées après la conversion en étudiant.',
                ]);
            }
            $before = $locked->only(['verification_status', 'verified_by', 'verified_at']);
            $locked->update([
                'verification_status' => $validated['verification_status'],
                'verified_by' => $request->user()?->id,
                'verified_at' => now(),
            ]);
            AuditEvent::create([
                'actor_id' => $request->user()?->id,
                'action' => 'admission.document_verified',
                'auditable_type' => AdmissionDocument::class,
                'auditable_id' => $locked->id,
                'before' => $before,
                'after' => $locked->only(['verification_status', 'verified_by', 'verified_at']),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', 'Statut de la pièce mis à jour.');
    }
}
