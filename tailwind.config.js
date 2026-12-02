/* Rôle du fichier : tailwind.config.js — fournir une configuration ou une logique JavaScript exécutée par l’application. */
/* ROLE DU FICHIER : tailwind.config.js ? fournit une logique JavaScript n?cessaire au chargement ou aux interactions du ERP University. */
/* MAINTENANCE : conserver la compatibilit? navigateur, les types import?s et les erreurs r?seau explicites. */
import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import daisyui from 'daisyui';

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

    plugins: [forms, daisyui],
    daisyui: {
        themes: [
            {
                erp: {
                    primary: '#2563eb',
                    'primary-content': '#ffffff',
                    secondary: '#4f46e5',
                    'secondary-content': '#ffffff',
                    accent: '#059669',
                    'accent-content': '#ffffff',
                    neutral: '#0f172a',
                    'neutral-content': '#ffffff',
                    'base-100': '#ffffff',
                    'base-200': '#f8fafc',
                    'base-300': '#e2e8f0',
                    info: '#0284c7',
                    'info-content': '#ffffff',
                    success: '#059669',
                    'success-content': '#ffffff',
                    warning: '#d97706',
                    'warning-content': '#ffffff',
                    error: '#dc2626',
                    'error-content': '#ffffff',
                },
            },
            {
                dark: {
                    primary: '#60a5fa',
                    'primary-content': '#0f172a',
                    secondary: '#818cf8',
                    'secondary-content': '#0f172a',
                    accent: '#34d399',
                    'accent-content': '#052e24',
                    neutral: '#e2e8f0',
                    'neutral-content': '#0f172a',
                    'base-100': '#0f172a',
                    'base-200': '#1e293b',
                    'base-300': '#334155',
                    'base-content': '#e2e8f0',
                    info: '#38bdf8',
                    'info-content': '#082f49',
                    success: '#34d399',
                    'success-content': '#052e24',
                    warning: '#fbbf24',
                    'warning-content': '#451a03',
                    error: '#f87171',
                    'error-content': '#450a0a',
                },
            },
        ],
        darkTheme: 'dark',
        base: true,
        styled: true,
        utils: true,
        logs: false,
    },
};
