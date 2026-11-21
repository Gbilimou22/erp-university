<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Admin/AdmissionController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\AuditEvent;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// SECTION FRANCAISE : classe AdmissionController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class AdmissionController extends Controller
{
    // SECTION FRANCAISE : methode index — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function index(Request $request): Response
    {
        $query = Admission::query()->with(['program:id,name,code', 'documents', 'student:id,registration_number']);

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

        return Inertia::render('Admin/Admissions/Index', [
            'admissions' => $query->latest()->paginate(20)->withQueryString(),
            'programs' => Program::query()->select('id', 'name', 'code')->orderBy('name')->get(),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    // SECTION FRANCAISE : methode store — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'candidate_first_name' => ['required', 'string', 'max:100'],
            'candidate_last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'birth_place' => ['nullable', 'string', 'max:150'],
            'desired_program_id' => ['nullable', 'exists:programs,id'],
            'desired_level' => ['nullable', 'string', 'max:20'],
            'documents' => ['nullable', 'array'],
            'documents.*.document_type' => ['required_with:documents', 'string', 'max:100'],
            'documents.*.file' => ['required_with:documents', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
            'documents.*.is_required' => ['nullable', 'boolean'],
        ]);

        $storedPaths = [];
        try {
            DB::transaction(function () use ($request, $validated, &$storedPaths): void {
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

                    $path = $file->store('private/admissions', 'local');
                    $storedPaths[] = $path;
                    AdmissionDocument::create([
                        'admission_id' => $admission->id,
                        'document_type' => $document['document_type'],
                        'storage_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'checksum' => hash_file('sha256', $file->getRealPath()) ?: null,
                        'is_required' => (bool) ($document['is_required'] ?? true),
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

    // SECTION FRANCAISE : methode decide — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function decide(Request $request, Admission $admission): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:accepted,rejected,waiting,additional_documents'],
            'decision_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $admission, $validated): void {
            $locked = Admission::query()->lockForUpdate()->findOrFail($admission->id);
            if ($locked->student_id) {
                throw ValidationException::withMessages(['decision' => 'Une admission déjà convertie ne peut pas être modifiée.']);
            }
            if ($validated['decision'] === 'accepted') {
                $missingRequired = $locked->documents()->where('is_required', true)->where('verification_status', '!=', 'verified')->exists();
                if ($missingRequired) {
                    throw ValidationException::withMessages(['decision' => 'Toutes les pièces obligatoires doivent être vérifiées avant acceptation.']);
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

    // SECTION FRANCAISE : methode verifyDocument — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function verifyDocument(Request $request, AdmissionDocument $document): RedirectResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', 'in:pending,verified,rejected'],
        ]);

        DB::transaction(function () use ($request, $document, $validated): void {
            $locked = AdmissionDocument::query()->lockForUpdate()->findOrFail($document->id);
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
