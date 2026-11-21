/* FICHIER MAINTENABLE : resources/js/types/global.d.ts */
/* Rôle : fournir une interface ou une logique frontend liée au ERP University. */
/* Maintenance : conserver les types, les états Inertia et les interactions accessibles. */

import { PageProps as InertiaPageProps } from '@inertiajs/core';
import { AxiosInstance } from 'axios';
import { route as ziggyRoute } from 'ziggy-js';
import { PageProps as AppPageProps } from './';

declare global {
    // SECTION FRANCAISE : type Window — definit la structure TypeScript des informations utilisees dans cette partie.
    interface Window {
        axios: AxiosInstance;
    }

    /* eslint-disable no-var */
    var route: typeof ziggyRoute;
}

declare module '@inertiajs/core' {
    // SECTION FRANCAISE : type PageProps — definit la structure TypeScript des informations utilisees dans cette partie.
    interface PageProps extends InertiaPageProps, AppPageProps {}
}
