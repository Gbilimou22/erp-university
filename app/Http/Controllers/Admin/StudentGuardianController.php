<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Gère le rattachement des parents/tuteurs à un étudiant, leurs droits et leur consentement. */
class StudentGuardianController extends Controller
{
    /**
     * Rattache un parent (compte existant ou créé ici) à l’étudiant, avec ses droits et, si fourni, son consentement.
     */
    public function store(Request $request, Student $student): RedirectResponse
    {
        $this->authorize('update', $student);
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'relationship' => ['required', Rule::in(StudentGuardian::RELATIONSHIPS)],
            'can_view_grades' => ['boolean'],
            'can_view_payments' => ['boolean'],
            'can_view_documents' => ['boolean'],
            'consent_received' => ['boolean'],
            'consent_reference' => ['nullable', 'string', 'max:255'],
        ]);

        if (($data['consent_received'] ?? false) && blank($data['consent_reference'] ?? null)) {
            throw ValidationException::withMessages(['consent_reference' => 'Indiquez la référence du formulaire signé.']);
        }

        $guardianUser = User::where('email', $data['email'])->first();
        if ($guardianUser && $guardianUser->role !== 'parent') {
            throw ValidationException::withMessages(['email' => 'Cette adresse appartient déjà à un compte qui n’est pas un compte parent.']);
        }

        $isNewAccount = false;

        DB::transaction(function () use ($data, $student, $request, &$guardianUser, &$isNewAccount): void {
            if (! $guardianUser) {
                $guardianUser = User::create([
                    'name' => trim($data['name']),
                    'email' => $data['email'],
                    'password' => Str::password(16, true, true, false),
                    'role' => 'parent',
                    'is_active' => true,
                    'must_change_password' => true,
                ]);
                $isNewAccount = true;
            }

            $link = StudentGuardian::query()
                ->where('guardian_user_id', $guardianUser->id)
                ->where('student_id', $student->id)
                ->first();

            if ($link && $link->revoked_at === null) {
                throw ValidationException::withMessages(['email' => 'Ce parent est déjà rattaché à cet étudiant.']);
            }

            // Un lien révoqué est remis à zéro : l’ancien consentement ne doit pas survivre.
            $attributes = [
                'relationship' => $data['relationship'],
                'can_view_grades' => (bool) ($data['can_view_grades'] ?? false),
                'can_view_payments' => (bool) ($data['can_view_payments'] ?? false),
                'can_view_documents' => (bool) ($data['can_view_documents'] ?? false),
                'consent_given_by' => null,
                'consent_recorded_at' => null,
                'consent_recorded_by' => null,
                'consent_reference' => null,
                'revoked_at' => null,
                'revoked_by' => null,
            ];

            if ($link) {
                $link->fill($attributes)->save();
            } else {
                $link = StudentGuardian::create($attributes + [
                    'guardian_user_id' => $guardianUser->id,
                    'student_id' => $student->id,
                ]);
            }

            $link->setRelation('student', $student);
            if ($data['consent_received'] ?? false) {
                $link->recordConsent($request->user(), $data['consent_reference']);
            }

            $this->audit($request, $student, 'student.guardian_linked', [], [
                'guardian_user_id' => $guardianUser->id,
                'relationship' => $link->relationship,
                'rights' => $this->rightsOf($link),
                'consent_recorded' => $link->consent_recorded_at !== null,
                'new_account' => $isNewAccount,
            ]);
        });

        if ($isNewAccount) {
            $guardianUser->sendPasswordResetNotification(Password::broker()->createToken($guardianUser));
        }

        return redirect()->route('admin.students.show', $student)->with('success', $isNewAccount
            ? "Parent rattaché. Un lien pour définir son mot de passe a été envoyé à {$guardianUser->email}."
            : 'Parent existant rattaché à l’étudiant.');
    }

    /**
     * Modifie les droits accordés sur un lien (sans effet tant que le consentement n’est pas valide).
     */
    public function update(Request $request, Student $student, StudentGuardian $guardianLink): RedirectResponse
    {
        $this->authorize('update', $student);
        $this->ensureLinkIsActive($student, $guardianLink);

        $data = $request->validate([
            'can_view_grades' => ['required', 'boolean'],
            'can_view_payments' => ['required', 'boolean'],
            'can_view_documents' => ['required', 'boolean'],
        ]);

        $before = $this->rightsOf($guardianLink);
        $guardianLink->update($data);
        $this->audit($request, $student, 'student.guardian_rights_changed', ['rights' => $before], ['rights' => $this->rightsOf($guardianLink)] + ['guardian_user_id' => $guardianLink->guardian_user_id]);

        return redirect()->route('admin.students.show', $student)->with('success', 'Droits du parent mis à jour.');
    }

    /**
     * Enregistre le consentement : par le tuteur si l’étudiant est mineur, par l’étudiant s’il est majeur.
     */
    public function recordConsent(Request $request, Student $student, StudentGuardian $guardianLink): RedirectResponse
    {
        $this->authorize('update', $student);
        $this->ensureLinkIsActive($student, $guardianLink);

        $data = $request->validate([
            'consent_reference' => ['required', 'string', 'max:255'],
        ]);

        $guardianLink->setRelation('student', $student);
        $guardianLink->recordConsent($request->user(), $data['consent_reference']);

        $this->audit($request, $student, 'student.guardian_consent_recorded', [], [
            'guardian_user_id' => $guardianLink->guardian_user_id,
            'consent_given_by' => $guardianLink->consent_given_by,
            'consent_reference' => $guardianLink->consent_reference,
        ]);

        return redirect()->route('admin.students.show', $student)->with('success', 'Consentement enregistré.');
    }

    /**
     * Révoque le lien en conservant l’historique du consentement.
     */
    public function revoke(Request $request, Student $student, StudentGuardian $guardianLink): RedirectResponse
    {
        $this->authorize('update', $student);
        $this->ensureLinkIsActive($student, $guardianLink);

        $guardianLink->revoke($request->user());

        $this->audit($request, $student, 'student.guardian_revoked', [], ['guardian_user_id' => $guardianLink->guardian_user_id]);

        return redirect()->route('admin.students.show', $student)->with('success', 'Accès du parent révoqué.');
    }

    /** Refuse un lien qui n’appartient pas à cet étudiant, ou qui est déjà révoqué. */
    private function ensureLinkIsActive(Student $student, StudentGuardian $link): void
    {
        abort_unless((int) $link->student_id === (int) $student->id, 404);

        if ($link->revoked_at !== null) {
            throw ValidationException::withMessages(['link' => 'Ce lien est révoqué. Rattachez à nouveau le parent pour le réactiver.']);
        }
    }

    private function rightsOf(StudentGuardian $link): array
    {
        return $link->only(['can_view_grades', 'can_view_payments', 'can_view_documents']);
    }

    private function audit(Request $request, Student $student, string $action, array $before, array $after): void
    {
        AuditEvent::create([
            'actor_id' => $request->user()?->id,
            'action' => $action,
            'auditable_type' => Student::class,
            'auditable_id' => $student->id,
            'before' => $before,
            'after' => $after,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}

