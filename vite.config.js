/* Rôle du fichier : vite.config.js — fournir une configuration ou une logique JavaScript exécutée par l’application. */
/* ROLE DU FICHIER : vite.config.js ? fournit une logique JavaScript n?cessaire au chargement ou aux interactions du ERP University. */
/* MAINTENANCE : conserver la compatibilit? navigateur, les types import?s et les erreurs r?seau explicites. */
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.tsx',
            ssr: 'resources/js/ssr.tsx',
            refresh: true,
        }),
        react(),
    ],
});
