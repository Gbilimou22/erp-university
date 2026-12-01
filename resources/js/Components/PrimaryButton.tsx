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
                `btn btn-primary min-h-10 h-10 rounded-lg px-4 text-sm font-semibold ${
                    disabled && 'btn-disabled'
                } ` + className
            }
            disabled={disabled}
        >
            {children}
        </button>
    );
}
