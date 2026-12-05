import { useForm } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

type Assignment = { id: number; subject: { code: string; name: string } | null; teacher: string | null; submitted: boolean };
type Campaign = { id: number; title: string; closes_at: string; assignments: Assignment[] };

function EvaluationForm({ campaign, assignment }: { campaign: Campaign; assignment: Assignment }) {
    const form = useForm({ rating: 5 });
    if (assignment.submitted) return <p className="rounded-lg bg-green-50 px-3 py-2 text-sm font-medium text-green-800">Réponse enregistrée</p>;
    return <form onSubmit={event => { event.preventDefault(); form.post(route('student.teaching-evaluations.store', [campaign.id, assignment.id]), { preserveScroll: true }); }} className="flex flex-wrap items-center gap-2">
        <label className="text-sm text-slate-600">Votre note
            <select value={form.data.rating} onChange={event => form.setData('rating', Number(event.target.value))} className="ml-2 rounded-lg border-slate-300 text-sm">{[1, 2, 3, 4, 5].map(value => <option key={value} value={value}>{value} / 5</option>)}</select>
        </label>
        <button disabled={form.processing} className="rounded-lg bg-indigo-700 px-3 py-2 text-sm font-semibold text-white disabled:opacity-50">Envoyer anonymement</button>
        {form.errors.rating && <p className="w-full text-xs text-red-600">{form.errors.rating}</p>}
    </form>;
}

export default function StudentTeachingEvaluations({ campaigns }: { campaigns: Campaign[] }) {
    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-indigo-600">Espace étudiant</p><h1 className="mt-1 text-2xl font-bold text-slate-900">Évaluation des enseignements</h1></div>}>
        <Head title="Évaluations des enseignements" />
        <main className="min-h-screen bg-slate-50 px-4 py-7 sm:px-6"><div className="mx-auto max-w-5xl space-y-5">
            <p className="rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900">Votre note de 1 à 5 n’est associée à aucune identité. Une participation séparée empêche les réponses multiples. Seuls les résultats agrégés sont consultables après clôture.</p>
            {campaigns.length === 0 ? <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">Aucune campagne ouverte ne concerne vos matières.</p> : campaigns.map(campaign => <section key={campaign.id} className="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div><h2 className="font-bold text-slate-900">{campaign.title}</h2><p className="text-sm text-slate-500">Clôture le {new Date(campaign.closes_at).toLocaleString('fr-FR')}</p></div>
                {campaign.assignments.map(assignment => <article key={assignment.id} className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3"><div><p className="font-semibold text-slate-800">{assignment.subject?.code} · {assignment.subject?.name}</p><p className="text-xs text-slate-500">{assignment.teacher}</p></div><EvaluationForm campaign={campaign} assignment={assignment} /></article>)}
            </section>)}
        </div></main>
    </AuthenticatedLayout>;
}
