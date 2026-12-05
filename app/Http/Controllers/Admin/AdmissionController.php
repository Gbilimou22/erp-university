<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\AuditEvent;
use App\Models\Program;
use App\Services\AcademicScope;
use App\Services\AdmissionDocumentRequirements;
use App\Services\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;

/** Gère les candidatures, leurs pièces et les étapes de revue départementale et de décision finale. */
class AdmissionController extends Controller
{
    /**
     * Prépare la liste des candidatures et l’état de consultation des pièces pour le compte courant, en conservant le périmètre académique.
     */
    public function index(
        Request $request,
        AdmissionDocumentRequirements $documentRequirements,
        AcademicScope $academicScope,
    ): Response {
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
        $admissionRows = $admissions->getCollection();
        $userId = $user?->id;
        $dossierViewedIds = $userId
            ? AuditEvent::query()
                ->where('actor_id', $userId)
                ->where('action', 'admission.dossier_viewed')
                ->where('auditable_type', Admission::class)
                ->whereIn('auditable_id', $admissionRows->pluck('id'))
                ->distinct()
                ->pluck('auditable_id')
                ->map(fn ($id) => (int) $id)
            : collect();
        $documentIds = $admissionRows->flatMap(fn (Admission $admission) => $admission->documents->pluck('id'));
        $documentsViewedIds = $userId && $documentIds->isNotEmpty()
            ? AuditEvent::query()
                ->where('actor_id', $userId)
                ->where('action', 'admission.document_viewed')
                ->where('auditable_type', AdmissionDocument::class)
                ->whereIn('auditable_id', $documentIds)
                ->distinct()
                ->pluck('auditable_id')
                ->map(fn ($id) => (int) $id)
            : collect();

        $admissionRows->each(function (Admission $admission) use ($dossierViewedIds, $documentsViewedIds): void {
            $admission->setAttribute(
                'review_complete_by_user',
                $dossierViewedIds->contains($admission->id)
                    && $admission->documents->every(fn (AdmissionDocument $document) => $documentsViewedIds->contains($document->id)),
            );
            $admission->documents->each(function (AdmissionDocument $document) use ($documentsViewedIds): void {
                $document->setAttribute('viewed_by_user', $documentsViewedIds->contains($document->id));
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

    /**
     * Journalise que le compte courant a consulté le dossier et les pièces de cette candidature; un autre responsable ne peut réutiliser cette preuve.
     */
    public function recordDossierView(Request $request, Admission $admission, AcademicScope $academicScope): RedirectResponse
    {
        $user = $request->user();
        $admission->loadMissing('program');
        if ($user && $academicScope->isRestricted($user)) {
            abort_unless(
                $admission->program && $academicScope->allowsDepartment($user, $admission->program->department_id),
                404,
            );
        }

        AuditEvent::create([
            'actor_id' => $user?->id,
            'action' => 'admission.dossier_viewed',
            'auditable_type' => Admission::class,
            'auditable_id' => $admission->id,
            'after' => ['document_ids' => $admission->documents()->pluck('id')->map(fn ($id) => (int) $id)->all()],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Consultation du dossier enregistrée pour votre compte.');
    }

    /**
     * Vérifie l’accès académique, journalise l’ouverture de la pièce puis la sert au navigateur sans téléchargement forcé.
     */
    public function downloadDocument(
        Request $request,
        AdmissionDocument $document,
        AcademicScope $academicScope,
    ): BinaryFileResponse {
        $admission = $document->admission()->with('program')->firstOrFail();
        $user = $request->user();
        if ($user && $academicScope->isRestricted($user)) {
            abort_unless(
                $admission->program && $academicScope->allowsDepartment($user, $admission->program->department_id),
                404,
            );
        }

        abort_unless(Storage::disk('local')->exists($document->storage_path), 404);

        AuditEvent::create([
            'actor_id' => $user?->id,
            'action' => 'admission.document_viewed',
            'auditable_type' => AdmissionDocument::class,
            'auditable_id' => $document->id,
            'after' => ['admission_id' => $admission->id],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->file(Storage::disk('local')->path($document->storage_path), [
            'Content-Disposition' => HeaderUtils::makeDisposition('inline', $document->original_name),
        ]);
    }

    /**
     * Valide une candidature et ses pièces obligatoires avant de créer le dossier et d’enregistrer la réception.
     */
    public function store(
        Request $request,
        AdmissionDocumentRequirements $documentRequirements,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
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

        $departmentId = Program::query()->whereKey($validated['desired_program_id'])->value('department_id');
        if ($departmentId !== null) {
            $notifier->toPermission(
                'admissions.review',
                'admissions.received',
                'Nouvelle candidature à examiner',
                'Une candidature attend une première revue départementale.',
                route('admin.admissions.index'),
                (int) $departmentId,
                $request->user()?->id,
            );
        } else {
            $notifier->toPermission(
                'admissions.manage',
                'admissions.department_unassigned',
                'Candidature sans département assigné',
                'Une candidature ne peut pas être orientée vers un responsable départemental.',
                route('admin.admissions.index'),
                null,
                $request->user()?->id,
            );
        }

        return back()->with('success', 'Candidature enregistrée.');
    }

    /**
     * Ajoute une pièce au dossier après validation du fichier, du type autorisé et des droits d’accès.
     */
    public function storeDocument(
        Request $request,
        Admission $admission,
        AdmissionDocumentRequirements $documentRequirements,
        WorkflowNotifier $notifier,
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

        $departmentId = Program::query()->whereKey($admission->desired_program_id)->value('department_id');
        $notifier->toPermission(
            'admissions.manage',
            'admissions.document_received',
            'Nouvelle pièce de candidature',
            'Une pièce ajoutée à un dossier attend une vérification.',
            route('admin.admissions.index'),
            $departmentId ? (int) $departmentId : null,
            $request->user()?->id,
        );

        return back()->with('success', 'Pièce ajoutée au dossier de candidature.');
    }

    /**
     * Enregistre la revue départementale après contrôle du périmètre et de la consultation préalable du dossier complet par le responsable.
     */
    public function reviewDepartment(
        Request $request,
        Admission $admission,
        AcademicScope $academicScope,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'decision_reason' => ['required_if:decision,rejected', 'nullable', 'string', 'max:2000'],
        ]);
        $user = $request->user();

        DB::transaction(function () use ($request, $admission, $validated, $academicScope, $user, $notifier): void {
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
            $this->ensureCurrentUserReviewed($user->id, $locked, 'decision');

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

            if ($validated['decision'] === 'approved') {
                $notifier->toPermission(
                    'admissions.manage',
                    'admissions.department_approved',
                    'Candidature prête pour la décision finale',
                    'Une candidature a été approuvée par le département et attend la décision de la scolarité.',
                    route('admin.admissions.index'),
                    null,
                    $user->id,
                );
            }
        });

        return back()->with('success', 'Examen départemental enregistré.');
    }

    /**
     * Applique la décision finale seulement si le compte courant a consulté le dossier et chaque pièce; la création d’étudiant liée est protégée par transaction.
     */
    public function decide(
        Request $request,
        Admission $admission,
        AdmissionDocumentRequirements $documentRequirements,
    ): RedirectResponse {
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
            $userId = $request->user()?->id;
            if (! $userId) {
                abort(403);
            }
            $this->ensureCurrentUserReviewed($userId, $locked, 'decision');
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

    /**
     * Modifie l’état de vérification d’une pièce seulement après son ouverture par le compte qui effectue cette action.
     */
    public function verifyDocument(
        Request $request,
        AdmissionDocument $document,
    ): RedirectResponse {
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
            $userId = $request->user()?->id;
            if (! $userId || ! $this->hasViewedDocument($userId, $locked->id)) {
                throw ValidationException::withMessages([
                    'verification_status' => 'Ouvrez cette pièce avant de modifier son statut de vérification.',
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

    /**
     * Refuse la décision si le compte courant n’a pas consulté le dossier ou si une pièce actuelle manque à son historique.
     */
    private function ensureCurrentUserReviewed(int $userId, Admission $admission, string $errorKey): void
    {
        $admission->loadMissing('documents');
        $hasViewedDossier = AuditEvent::query()
            ->where('actor_id', $userId)
            ->where('action', 'admission.dossier_viewed')
            ->where('auditable_type', Admission::class)
            ->where('auditable_id', $admission->id)
            ->exists();
        $allDocumentsViewed = $admission->documents->every(
            fn (AdmissionDocument $document) => $this->hasViewedDocument($userId, $document->id),
        );

        if (! $hasViewedDossier || ! $allDocumentsViewed) {
            throw ValidationException::withMessages([
                $errorKey => 'Avant de poursuivre, consultez le dossier et ouvrez chaque pièce avec votre compte.',
            ]);
        }
    }

    /**
     * Vérifie dans le journal d’audit si ce compte a ouvert cette pièce précise.
     */
    private function hasViewedDocument(int $userId, int $documentId): bool
    {
        return AuditEvent::query()
            ->where('actor_id', $userId)
            ->where('action', 'admission.document_viewed')
            ->where('auditable_type', AdmissionDocument::class)
            ->where('auditable_id', $documentId)
            ->exists();
    }
}
