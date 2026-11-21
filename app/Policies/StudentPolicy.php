<?php
// FICHIER MAINTENABLE : app/Policies/StudentPolicy.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

// SECTION FRANCAISE : classe StudentPolicy — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class StudentPolicy
{
    // SECTION FRANCAISE : methode viewAny — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('students.view')
            || $user->isStudent()
            || $user->isAdmin();
    }

    // SECTION FRANCAISE : methode view — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function view(User $user, Student $student): bool
    {
        if ($user->isAdmin() || ($user->isStudent() && $user->student?->is($student))) {
            return true;
        }

        if (!$user->hasPermission('students.view')) {
            return false;
        }

        $department = $student->department()->with('faculty')->first();
        if (!$department) {
            return false;
        }

        return $user->hasScope('department', $department->id)
            || $user->hasScope('faculty', $department->faculty_id)
            || $user->hasScope('campus', $department->faculty?->campus_id);
    }

    // SECTION FRANCAISE : methode create — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function create(User $user): bool
    {
        return $user->hasPermission('students.manage') || $user->isAdmin();
    }

    // SECTION FRANCAISE : methode update — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function update(User $user, Student $student): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (!$user->hasPermission('students.manage')) {
            return false;
        }

        $department = $student->department()->with('faculty')->first();
        if (!$department) {
            return false;
        }

        return $user->hasScope('department', $department->id)
            || $user->hasScope('faculty', $department->faculty_id)
            || $user->hasScope('campus', $department->faculty?->campus_id);
    }

    // SECTION FRANCAISE : methode delete — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function delete(User $user, Student $student): bool
    {
        return $this->update($user, $student);
    }
}
