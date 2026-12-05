import { Head, router, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

type Assignment = { id: number; academic_year_id: number; subject: { code: string; name: string } | null; teacher: string | null };
type Aggregate = { responses: number; average: number | null; ratings: { rating: number; count: number }[] };
type Campaign = { id: number; title: string; opens_at: string; closes_at: string; closed: boolean; assignments: (Assignment & { aggregate: Aggregate | null })[] };

export default function TeachingEvaluationsAdmin({ campaigns, academicYears, assignments }: { campaigns: Campaign[]; academicYears: { id: number; name: string }[]; assignments: Assignment[] }) {
    const form = useForm({ title: '', academic_year_id: '', opens_at: '', closes_at: '', assignment_ids: [] as number[] });
    const selectedAssignments = assignments.filter(item => String(item.academic_year_id) === form.data.academic_year_id);
    const toggleAssignment = (id: number) => form.setData('assignment_ids', form.data.assignment_ids.includes(id)
        ? form.data.assignment_ids.filter(value => value !== id)
        : [...form.data.assignment_ids, id]);

    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-indigo-600">Administration pédagogique</p><h1 className="mt-1 text-2xl font-bold text-slate-900">Évaluations des enseignements</h1></div>}>
        <Head title="Campagnes d’évaluation" />
        <main className="min-h-screen bg-slate-50 px-4 py-7 sm:px-6"><div className="mx-auto max-w-6xl space-y-6">
            <p className="rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900">Les réponses individuelles ne sont jamais exposées dans l’application. Les enseignants et l’administration ne voient que des agrégats, après clôture. L’identité de participation est conservée séparément de la note anonyme afin d’empêcher les doublons.</p>
            <form onSubmit={event => { event.preventDefault(); form.post(route('admin.teaching-evaluations.store'), { preserveScroll: true, onSuccess: () => form.reset() }); }} className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
                <h2 className="font-bold text-slate-900 sm:col-span-2">Créer une campagne</h2>
                <label className="text-sm font-medium text-slate-700">Titre<input required maxLength={160} value={form.data.title} onChange={event => form.setData('title', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300" /></label>
                <label className="text-sm font-medium text-slate-700">Année universitaire
                    <select required value={form.data.academic_year_id} onChange={event => form.setData(data => ({ ...data, academic_year_id: event.target.value, assignment_ids: [] }))} className="mt-1 block w-full rounded-lg border-slate-300"><option value="">Choisir</option>{academicYears.map(year => <option key={year.id} value={year.id}>{year.name}</option>)}</select>
                </label>
                <label className="text-sm font-medium text-slate-700">Ouverture<input required type="datetime-local" value={form.data.opens_at} onChange={event => form.setData('opens_at', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300" /></label>
                <label className="text-sm font-medium text-slate-700">Clôture prévue<input required type="datetime-local" value={form.data.closes_at} onChange={event => form.setData('closes_at', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300" /></label>
                <fieldset className="sm:col-span-2"><legend className="text-sm font-semibold text-slate-700">Matières et enseignants concernés</legend><div className="mt-2 grid gap-2 sm:grid-cols-2">{selectedAssignments.map(item => <label key={item.id} className="flex items-center gap-2 rounded-lg border border-slate-200 p-3 text-sm"><input type="checkbox" checked={form.data.assignment_ids.includes(item.id)} onChange={() => toggleAssignment(item.id)} className="rounded border-slate-300 text-indigo-700" /><span>{item.subject?.code} · {item.subject?.name} — {item.teacher}</span></label>)}</div>{selectedAssignments.length === 0 && <p className="mt-2 text-sm text-slate-500">Choisissez une année ayant des affectations pédagogiques.</p>}{form.errors.assignment_ids && <p className="mt-2 text-sm text-red-600">{form.errors.assignment_ids}</p>}</fieldset>
                <div className="sm:col-span-2"><button disabled={form.processing || form.data.assignment_ids.length === 0} className="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Créer la campagne</button></div>
            </form>

            <section className="space-y-4"><h2 className="text-lg font-bold text-slate-900">Campagnes</h2>{campaigns.length === 0 ? <p className="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500">Aucune campagne créée.</p> : campaigns.map(campaign => <article key={campaign.id} className="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div className="flex flex-wrap items-start justify-between gap-3"><div><h3 className="font-bold text-slate-900">{campaign.title}</h3><p className="mt-1 text-sm text-slate-500">{new Date(campaign.opens_at).toLocaleString('fr-FR')} – {new Date(campaign.closes_at).toLocaleString('fr-FR')}</p></div>{!campaign.closed && <button type="button" onClick={() => router.post(route('admin.teaching-evaluations.close', campaign.id), {}, { preserveScroll: true })} className="rounded-lg border border-amber-300 px-3 py-2 text-sm font-semibold text-amber-900">Clôturer maintenant</button>}</div>
                <div className="divide-y divide-slate-100">{campaign.assignments.map(item => <div key={item.id} className="py-3"><p className="font-semibold text-slate-800">{item.subject?.code} · {item.subject?.name} — {item.teacher}</p>{item.aggregate ? <p className="mt-1 text-sm text-slate-600">{item.aggregate.responses} réponses · moyenne {item.aggregate.average ?? '—'} / 5 · {item.aggregate.ratings.map(rating => `${rating.rating}★: ${rating.count}`).join(' · ')}</p> : <p className="mt-1 text-xs text-slate-500">Les résultats apparaîtront à la clôture.</p>}</div>)}</div>
            </article>)}</section>
        </div></main>
    </AuthenticatedLayout>;
}
