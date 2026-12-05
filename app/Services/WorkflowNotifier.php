<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\WorkflowNotification;

class WorkflowNotifier
{
    public function __construct(private AcademicScope $academicScope) {}

    /**
     * Notifie un compte, notamment l’utilisateur directement concerné par une décision.
     */
    public function toUser(
        ?User $user,
        string $kind,
        string $title,
        string $message,
        string $url,
    ): void {
        if ($user === null) {
            return;
        }

        $user->notify(new WorkflowNotification($kind, $title, $message, $url));
    }

    /**
     * Notifie les comptes actifs habilités, en respectant le périmètre départemental éventuel.
     */
    public function toPermission(
        string $permission,
        string $kind,
        string $title,
        string $message,
        string $url,
        ?int $departmentId = null,
        ?int $exceptUserId = null,
    ): void {
        $recipients = User::query()
            ->where('is_active', true)
            ->where(function ($users) use ($permission): void {
                $users->where('role', 'admin')
                    ->orWhereHas('roles.permissions', fn ($permissions) => $permissions->where('name', $permission));
            })
            ->when($exceptUserId !== null, fn ($users) => $users->whereKeyNot($exceptUserId))
            ->get()
            ->filter(function (User $user) use ($departmentId): bool {
                return $departmentId === null
                    || $this->academicScope->allowsDepartment($user, $departmentId);
            });

        $this->toUsers($recipients, $kind, $title, $message, $url);
    }

    /**
     * Envoie une alerte unique à chaque compte de la liste.
     *
     * @param  iterable<User>  $users
     */
    public function toUsers(
        iterable $users,
        string $kind,
        string $title,
        string $message,
        string $url,
    ): void {
        $notification = new WorkflowNotification($kind, $title, $message, $url);
        $uniqueUsers = collect($users)
            ->filter(fn ($user) => $user instanceof User)
            ->unique('id');

        $uniqueUsers->each(fn (User $user) => $user->notify($notification));
    }
}
