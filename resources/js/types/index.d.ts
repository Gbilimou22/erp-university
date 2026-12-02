/* Rôle du fichier : resources/js/types/index.d.ts — fournir une interface React, ses types et ses interactions avec Laravel. */
/* MAINTENANCE : préserver les libellés français, l’accès clavier, les erreurs Inertia et les types de données. */
import { Config } from 'ziggy-js';

// Contrat TypeScript : User — décrire uniquement les champs réellement exploités par cet écran.
export interface User {
    id: number;
    name: string;
    email: string;
    role?: string;
    email_verified_at?: string;
}

// Contrat TypeScript : PageProps — décrire uniquement les champs réellement exploités par cet écran.
export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
        permissions: string[];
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
