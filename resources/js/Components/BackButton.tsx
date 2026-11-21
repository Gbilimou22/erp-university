/* Rôle du fichier : resources/js/Components/BackButton.tsx — fournir une interface React, ses types et ses interactions avec Laravel. */
/* MAINTENANCE : préserver les libellés français, l’accès clavier, les erreurs Inertia et les types de données. */
import React, { useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { createPortal } from 'react-dom';

// Contrat TypeScript : BackButtonProps — décrire uniquement les champs réellement exploités par cet écran.
interface BackButtonProps {
    href: string;
    label?: string;
    className?: string;
}

// Rôle du composant : BackButton — afficher les données reçues et coordonner les actions utilisateur avec les réponses Inertia.
export default function BackButton({ href, label = 'Retour', className = '' }: BackButtonProps) {
    const [headerSlot, setHeaderSlot] = useState<HTMLElement | null>(null);

    // Effet React : synchroniser l’état de l’écran avec ses dépendances et nettoyer les ressources temporaires.
    useEffect(() => {
        setHeaderSlot(document.getElementById('page-back-button'));
    }, []);

    const button = (
        <Link
            href={href}
            className={`group inline-flex items-center gap-2 rounded-xl border border-indigo-100 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600 shadow-sm transition duration-200 hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100 ${className}`}
        >
            <ArrowLeft className="h-4 w-4 transition-transform group-hover:-translate-x-0.5" />
            <span>{label}</span>
        </Link>
    );

    return headerSlot ? createPortal(button, headerSlot) : button;
}
