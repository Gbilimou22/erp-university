<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        {{-- Expose Laravel's CSRF token to browser requests that modify application data. --}}
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <script>
            try {
                // Set the saved theme before rendering to avoid a flash of the wrong color scheme.
                if (localStorage.getItem('university-erp-theme') === 'dark') {
                    document.documentElement.dataset.theme = 'dark';
                }
            } catch (error) {
                // Keep the page usable when browser storage is disabled.
                console.warn('La préférence de thème enregistrée ne peut pas être chargée.', error);
            }
        </script>

        <!-- Polices partagées avec Tailwind/DaisyUI -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        {{-- Publish Laravel routes so frontend links can use Ziggy's route() helper. --}}
        @routes
        {{-- Active fast refresh during frontend development. --}}
        @viteReactRefresh
        {{-- Load the shared entry point and the page component requested by Inertia. --}}
        @vite(['resources/js/app.tsx', "resources/js/Pages/{$page['component']}.tsx"])
        {{-- Insert page-specific Inertia metadata into the document head. --}}
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        {{-- Mount the React page returned by the Laravel/Inertia request. --}}
        @inertia
    </body>
</html>
