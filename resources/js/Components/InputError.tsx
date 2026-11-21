/* FICHIER MAINTENABLE : resources/js/Components/InputError.tsx */
/* Rôle : fournir une interface ou une logique frontend liée au ERP University. */
/* Maintenance : conserver les types, les états Inertia et les interactions accessibles. */

import { HTMLAttributes } from 'react';

// SECTION FRANCAISE : fonction InputError — prepare les donnees ou gere une interaction utilisateur de cet ecran.
export default function InputError({
    message,
    className = '',
    ...props
}: HTMLAttributes<HTMLParagraphElement> & { message?: string }) {
    return message ? (
        <p
            {...props}
            className={'text-sm text-red-600 ' + className}
        >
            {message}
        </p>
    ) : null;
}
