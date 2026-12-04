import { ReactNode } from 'react';
import { Inbox } from 'lucide-react';

type EmptyStateProps = {
    title: string;
    description?: string;
    action?: ReactNode;
};

/**
 * Affiche un état vide accompagné d’une explication et d’une éventuelle action.
 */
export default function EmptyState({ title, description, action }: EmptyStateProps) {
    return (
        <section className="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center">
            <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm ring-1 ring-slate-200">
                <Inbox className="h-6 w-6" aria-hidden="true" />
            </div>
            <h2 className="mt-4 text-sm font-semibold text-slate-800">{title}</h2>
            {description && <p className="mx-auto mt-1 max-w-md text-sm leading-6 text-slate-500">{description}</p>}
            {action && <div className="mt-5">{action}</div>}
        </section>
    );
}
