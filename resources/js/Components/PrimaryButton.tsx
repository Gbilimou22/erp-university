/* FICHIER MAINTENABLE : resources/js/Components/PrimaryButton.tsx */
/* Rôle : fournir une interface ou une logique frontend liée au ERP University. */
/* Maintenance : conserver les types, les états Inertia et les interactions accessibles. */

import { ButtonHTMLAttributes } from 'react';

// SECTION FRANCAISE : fonction PrimaryButton — prepare les donnees ou gere une interaction utilisateur de cet ecran.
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
