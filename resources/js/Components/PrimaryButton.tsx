/* Rôle du fichier : resources/js/Components/PrimaryButton.tsx — fournir une interface React, ses types et ses interactions avec Laravel. */
/* MAINTENANCE : préserver les libellés français, l’accès clavier, les erreurs Inertia et les types de données. */
import { ButtonHTMLAttributes } from 'react';

// Rôle du composant : PrimaryButton — afficher les données reçues et coordonner les actions utilisateur avec les réponses Inertia.
export default function PrimaryButton({
    className = '',
    disabled,
    children,
    ...props
}: ButtonHTMLAttributes<HTMLButtonElement>) {
    return (
        <button
            {...props}
            className={
                `inline-flex items-center rounded-md border border-transparent bg-indigo-700 px-4 py-2 text-sm font-semibold text-white transition duration-150 ease-in-out hover:bg-indigo-800 focus:bg-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 active:bg-indigo-900 ${
                    disabled && 'opacity-25'
                } ` + className
            }
            disabled={disabled}
        >
            {children}
        </button>
    );
}
