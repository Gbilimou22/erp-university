import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

type Aggregate = { responses: number; average: number | null; ratings: { rating: number; count: number }[] };
type Campaign = { id: number; title: string; closed_at: string; assignments: { id: number; subject: { code: string; name: string } | null; aggregate: Aggregate }[] };

export default function TeacherTeachingEvaluations({ campaigns }: { campaigns: Campaign[] }) {
    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-indigo-600">Espace enseignant</p><h1 className="mt-1 text-2xl font-bold text-slate-900">Retours pédagogiques</h1></div>}>
        <Head title="Retours pédagogiques" />
        <main className="min-h-screen bg-slate-50 px-4 py-7 sm:px-6"><div className="mx-auto max-w-5xl space-y-5">
            <p className="rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900">Les résultats ne sont disponibles qu’après clôture. Aucune réponse individuelle ni identité d’étudiant n’est exposée.</p>
            {campaigns.length === 0 ? <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">Aucun résultat publié pour vos matières.</p> : campaigns.map(campaign => <section key={campaign.id} className="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div><h2 className="font-bold text-slate-900">{campaign.title}</h2><p className="text-sm text-slate-500">Clôturée le {new Date(campaign.closed_at).toLocaleString('fr-FR')}</p></div>{campaign.assignments.map(item => <article key={item.id} className="border-t border-slate-100 pt-3"><div className="flex flex-wrap items-center justify-between gap-2"><h3 className="font-semibold text-slate-800">{item.subject?.code} · {item.subject?.name}</h3><p className="text-sm font-semibold text-indigo-700">{item.aggregate.average ?? '—'} / 5 · {item.aggregate.responses} réponses</p></div><div className="mt-3 grid grid-cols-5 gap-2">{item.aggregate.ratings.map(rating => <div key={rating.rating} className="rounded-lg bg-slate-50 p-2 text-center"><p className="font-bold text-slate-800">{rating.count}</p><p className="text-xs text-slate-500">{rating.rating} / 5</p></div>)}</div></article>)}</section>)}
        </div></main>
    </AuthenticatedLayout>;
}
