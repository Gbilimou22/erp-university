/* FICHIER MAINTENABLE : resources/js/Components/BackButton.tsx */
/* Rôle : fournir une interface ou une logique frontend liée au ERP University. */
/* Maintenance : conserver les types, les états Inertia et les interactions accessibles. */

import React, { useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { createPortal } from 'react-dom';

// SECTION FRANCAISE : type BackButtonProps — definit la structure TypeScript des informations utilisees dans cette partie.
interface BackButtonProps {
    href: string;
    label?: string;
    className?: string;
}

// SECTION FRANCAISE : fonction BackButton — prepare les donnees ou gere une interaction utilisateur de cet ecran.
export default function BackButton({ href, label = 'Retour', className = '' }: BackButtonProps) {
    const [headerSlot, setHeaderSlot] = useState<HTMLElement | null>(null);

    // SECTION FRANCAISE : effet React — synchronise l ecran ou nettoie les ecouteurs temporaires.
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
