import { InputHTMLAttributes } from 'react';
/**
 * Affiche une case à cocher accessible dont l’état est piloté par les propriétés du formulaire.
 */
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
