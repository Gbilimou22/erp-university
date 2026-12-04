import { ButtonHTMLAttributes, ReactNode } from 'react';

type UiButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
    variant?: 'primary' | 'secondary' | 'success' | 'danger' | 'ghost';
    icon?: ReactNode;
};

const variants = {
    primary: 'btn-primary',
    secondary: 'btn-outline btn-primary',
    success: 'btn-success',
    danger: 'btn-error',
    ghost: 'btn-ghost',
};

/**
 * Centralise l’apparence des boutons selon leur variante et leur taille.
 */
export default function UiButton({
    variant = 'primary',
    icon,
    children,
    className = '',
    type = 'button',
    ...props
}: UiButtonProps) {
    return (
        <button
            type={type}
            className={`btn min-h-10 h-10 rounded-lg px-4 text-sm font-semibold ${variants[variant]} ${className}`}
            {...props}
        >
            {icon}
            {children}
        </button>
    );
}
