<?php
// FICHIER MAINTENABLE : app/Providers/AppServiceProvider.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

// SECTION FRANCAISE : classe AppServiceProvider — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    // SECTION FRANCAISE : methode register — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    // SECTION FRANCAISE : methode boot — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function boot(): void
    {
        Gate::policy(\App\Models\Student::class, \App\Policies\StudentPolicy::class);

        Vite::prefetch(concurrency: 3);
    }
}
