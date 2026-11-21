/* FICHIER MAINTENABLE : resources/js/Components/Checkbox.tsx */
/* Rôle : fournir une interface ou une logique frontend liée au ERP University. */
/* Maintenance : conserver les types, les états Inertia et les interactions accessibles. */

import { InputHTMLAttributes } from 'react';

// SECTION FRANCAISE : fonction Checkbox — prepare les donnees ou gere une interaction utilisateur de cet ecran.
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
