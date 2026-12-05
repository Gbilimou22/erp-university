import { Config } from 'ziggy-js';
export interface User {
    id: number;
    name: string;
    email: string;
    role?: string;
    email_verified_at?: string;
}
export interface AppNotification {
    id: string;
    title: string;
    message: string;
    url: string;
    created_at: string | null;
}
export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
        permissions: string[];
        tuitionSettled: boolean;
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
    notifications?: {
        unread_count: number;
        items: AppNotification[];
    };
    ziggy: Config & { location: string };
};
