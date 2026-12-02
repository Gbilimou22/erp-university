<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <script>
            try {
                if (localStorage.getItem('university-erp-theme') === 'dark') {
                    document.documentElement.dataset.theme = 'dark';
                }
            } catch (error) {
                console.warn('La préférence de thème enregistrée ne peut pas être chargée.', error);
            }
        </script>

        <!-- Polices partagées avec Tailwind/DaisyUI -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        {{-- Charge les ressources frontend compilées et conserve le mode de développement. --}}
        @viteReactRefresh
        {{-- Charge les ressources frontend compilées et conserve le mode de développement. --}}
        @vite(['resources/js/app.tsx', "resources/js/Pages/{$page['component']}.tsx"])
        {{-- Ce point reçoit le rendu React/Inertia produit par Laravel. --}}
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        {{-- Ce point reçoit le rendu React/Inertia produit par Laravel. --}}
        @inertia
    </body>
</html>
