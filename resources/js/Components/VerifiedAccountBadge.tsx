import { BadgeCheck } from 'lucide-react';

/**
 * Indique visuellement qu’un compte a été vérifié.
 */
export default function VerifiedAccountBadge({
    verified,
    label = 'Adresse e-mail vérifiée',
}: {
    verified: boolean;
    label?: string;
}) {
    if (!verified) return null;

    return (
        <span
            aria-label={label}
            title={label}
            className="inline-flex shrink-0 text-blue-600"
        >
            <BadgeCheck aria-hidden="true" className="h-4 w-4 fill-blue-100" />
        </span>
    );
}
