<?php
// Rôle du fichier : app/Providers/AppServiceProvider.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

// Rôle de la classe : AppServiceProvider — encapsuler uniquement les responsabilités propres à ce domaine.
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    // Rôle de la méthode : register — effectue le traitement métier propre à register.
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    // Rôle de la méthode : boot — initialise les paramètres applicatifs nécessaires au démarrage.
    public function boot(): void
    {
        Gate::policy(\App\Models\Student::class, \App\Policies\StudentPolicy::class);

        Vite::prefetch(concurrency: 3);
    }
}
