<?php
// Rôle du fichier : app/Policies/StudentPolicy.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

// Rôle de la classe : StudentPolicy — encapsuler uniquement les responsabilités propres à ce domaine.
class StudentPolicy
{
    // Rôle de la méthode : viewAny — autorise ou refuse l’accès à une collection selon les permissions et périmètres.
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('students.view')
            || $user->isStudent()
            || $user->isAdmin();
    }

    // Rôle de la méthode : view — autorise ou refuse la consultation selon le dossier concerné.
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

    // Rôle de la méthode : create — autorise la création d’une ressource selon les rôles et permissions.
    public function create(User $user): bool
    {
        return $user->hasPermission('students.manage') || $user->isAdmin();
    }

    // Rôle de la méthode : update — autorise une modification selon le périmètre de la donnée.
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

    // Rôle de la méthode : delete — autorise un archivage ou une suppression selon les protections métier.
    public function delete(User $user, Student $student): bool
    {
        return $this->update($user, $student);
    }
}
