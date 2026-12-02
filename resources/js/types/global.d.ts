/* Rôle du fichier : resources/js/types/global.d.ts — fournir une interface React, ses types et ses interactions avec Laravel. */
/* MAINTENANCE : préserver les libellés français, l’accès clavier, les erreurs Inertia et les types de données. */
import { PageProps as InertiaPageProps } from '@inertiajs/core';
import { AxiosInstance } from 'axios';
import { route as ziggyRoute } from 'ziggy-js';
import { PageProps as AppPageProps } from './';

declare global {
    // Contrat TypeScript : Window — décrire uniquement les champs réellement exploités par cet écran.
    interface Window {
        axios: AxiosInstance;
    }

    /* eslint-disable no-var */
    var route: typeof ziggyRoute;
}

declare module '@inertiajs/core' {
    // Contrat TypeScript : PageProps — décrire uniquement les champs réellement exploités par cet écran.
    interface PageProps extends InertiaPageProps, AppPageProps {}
}
