<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;
use App\Services\AcademicScope;

/** Centralise les autorisations de consultation et de gestion des dossiers étudiants. */
class StudentPolicy
{
    /**
     * Autorise l’accès à la liste des étudiants uniquement aux rôles habilités.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('students.view')
            || $user->isStudent()
            || $user->isAdmin();
    }

    /**
     * Autorise la consultation d’un dossier étudiant selon le rôle et le périmètre académique du compte.
     */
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

        return app(AcademicScope::class)->allowsDepartment($user, $department->id);
    }

    /**
     * Vérifie si le rôle du compte permet de créer un dossier étudiant.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('students.manage') || $user->isAdmin();
    }

    /**
     * Autorise la modification d’un étudiant si le compte peut gérer son département.
     */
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

        return app(AcademicScope::class)->allowsDepartment($user, $department->id);
    }

    /**
     * Autorise la suppression uniquement si le rôle et les relations du dossier le permettent.
     */
    public function delete(User $user, Student $student): bool
    {
        return $this->update($user, $student);
    }
}
