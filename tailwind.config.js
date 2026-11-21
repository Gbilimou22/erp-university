/* Rôle du fichier : tailwind.config.js — fournir une configuration ou une logique JavaScript exécutée par l’application. */
/* ROLE DU FICHIER : tailwind.config.js ? fournit une logique JavaScript n?cessaire au chargement ou aux interactions du ERP University. */
/* MAINTENANCE : conserver la compatibilit? navigateur, les types import?s et les erreurs r?seau explicites. */
import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.tsx',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
