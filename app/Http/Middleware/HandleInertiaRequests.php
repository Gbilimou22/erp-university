<?php

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use App\Notifications\GradesPublishedNotification;
use App\Notifications\WorkflowNotification;
use App\Services\StudentFeeLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

/** Partage avec les pages Inertia les données de compte, de navigation et d’état communes. */
class HandleInertiaRequests extends Middleware
{
    /**
     * Vue racine utilisée par Inertia lors du premier chargement d’une page.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Retourne la version des ressources compilées afin qu’Inertia invalide le cache client lorsqu’elles changent.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Partage les données de navigation et de compte ainsi que les indicateurs communs des pages Inertia.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
                'temporaryCredentials' => fn () => $request->session()->get('temporaryCredentials'),
            ],
            'auth' => [
                'user' => $request->user(),
                'tuitionSettled' => fn () => $this->tuitionSettledFor($request),
                'permissions' => fn () => $request->user()
                    ?->roles()
                    ->with('permissions:id,name')
                    ->get()
                    ->flatMap(fn ($role) => $role->permissions->pluck('name'))
                    ->unique()
                    ->sort()
                    ->values()
                    ->all() ?? [],
            ],
            'platformSettings' => function () {
                $settings = PlatformSetting::query()
                    ->whereIn('key', ['platform_name', 'contact_email', 'contact_phone', 'address', 'website', 'platform_tagline', 'logo_path', 'emblem_path'])
                    ->pluck('value', 'key')
                    ->all();
                $settings['logo_url'] = ! empty($settings['logo_path']) ? Storage::disk('public')->url($settings['logo_path']) : null;
                $settings['emblem_url'] = ! empty($settings['emblem_path']) ? Storage::disk('public')->url($settings['emblem_path']) : null;

                return $settings;
            },
            'teacherNotifications' => fn () => $request->user()?->role === 'teacher'
                ? $request->user()->unreadNotifications()->where('type', GradesPublishedNotification::class)->latest()->limit(8)->get()->map(fn ($notification) => [
                    'id' => $notification->id,
                    'title' => $notification->data['title'] ?? 'Notification',
                    'message' => $notification->data['message'] ?? '',
                    'url' => $notification->data['url'] ?? route('teacher.grades.index'),
                    'created_at' => $notification->created_at?->toIso8601String(),
                ])->values()
                : [],
            'notifications' => function () use ($request): array {
                $user = $request->user();
                if ($user === null) {
                    return ['unread_count' => 0, 'items' => []];
                }

                $unreadNotifications = $user->unreadNotifications()
                    ->when($user->role === 'teacher', fn ($query) => $query->where('type', WorkflowNotification::class));

                return [
                    'unread_count' => $unreadNotifications->count(),
                    'items' => $unreadNotifications->latest()->limit(8)->get()->map(fn ($notification) => [
                        'id' => $notification->id,
                        'title' => $notification->data['title'] ?? 'Notification',
                        'message' => $notification->data['message'] ?? '',
                        'url' => $notification->data['url'] ?? route('dashboard'),
                        'created_at' => $notification->created_at?->toIso8601String(),
                    ])->values(),
                ];
            },
        ]);
    }

    /**
     * Détermine si les frais de scolarité de l’inscription étudiante sont entièrement soldés.
     */
    private function tuitionSettledFor(Request $request): bool
    {
        $user = $request->user();
        if (! $user?->isStudent()) {
            return false;
        }

        $student = $user->student()->with('enrollments.fees.payments')->first();
        if ($student === null) {
            return false;
        }

        $fees = $student->enrollments->flatMap(fn ($enrollment) => $enrollment->fees);

        return app(StudentFeeLedger::class)->isTuitionSettled($fees);
    }
}
