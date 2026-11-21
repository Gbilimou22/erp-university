/* FICHIER MAINTENABLE : resources/js/types/index.d.ts */
/* Rôle : fournir une interface ou une logique frontend liée au ERP University. */
/* Maintenance : conserver les types, les états Inertia et les interactions accessibles. */

import { Config } from 'ziggy-js';

// SECTION FRANCAISE : type User — definit la structure TypeScript des informations utilisees dans cette partie.
export interface User {
    id: number;
    name: string;
    email: string;
    role?: string;
    email_verified_at?: string;
}

// SECTION FRANCAISE : type PageProps — definit la structure TypeScript des informations utilisees dans cette partie.
export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
    platformSettings?: {
        platform_name?: string | null;
        contact_email?: string | null;
        contact_phone?: string | null;
        address?: string | null;
        website?: string | null;
        platform_tagline?: string | null;
        logo_url?: string | null;
        emblem_url?: string | null;
    };
    ziggy: Config & { location: string };
};
