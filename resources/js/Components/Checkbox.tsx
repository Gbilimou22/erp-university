/* Rôle du fichier : resources/js/Components/Checkbox.tsx — fournir une interface React, ses types et ses interactions avec Laravel. */
/* MAINTENANCE : préserver les libellés français, l’accès clavier, les erreurs Inertia et les types de données. */
import { InputHTMLAttributes } from 'react';

// Rôle du composant : Checkbox — afficher les données reçues et coordonner les actions utilisateur avec les réponses Inertia.
export default function Checkbox({
    className = '',
    ...props
}: InputHTMLAttributes<HTMLInputElement>) {
    return (
        <input
            {...props}
            type="checkbox"
            className={
                'rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 ' +
                className
            }
        />
    );
}
