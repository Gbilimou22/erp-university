/* Rôle du fichier : resources/js/Components/InputError.tsx — fournir une interface React, ses types et ses interactions avec Laravel. */
/* MAINTENANCE : préserver les libellés français, l’accès clavier, les erreurs Inertia et les types de données. */
import { HTMLAttributes } from 'react';

// Rôle du composant : InputError — afficher les données reçues et coordonner les actions utilisateur avec les réponses Inertia.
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
