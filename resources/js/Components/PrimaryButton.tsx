import { ButtonHTMLAttributes } from 'react';
/**
 * Présente une action principale de formulaire avec les styles et états visuels standard.
 */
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
