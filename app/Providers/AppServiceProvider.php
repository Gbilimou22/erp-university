<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Enregistre les services applicatifs et les configurations partagées au démarrage. */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Aucune liaison de service additionnelle n’est nécessaire dans cette application.
     */
    public function register(): void
    {
        //
    }

    /**
     * Associe la politique d’autorisation des étudiants et active la prélecture des ressources Vite.
     */
    public function boot(): void
    {
        Gate::policy(\App\Models\Student::class, \App\Policies\StudentPolicy::class);

        Vite::prefetch(concurrency: 3);
    }
}
