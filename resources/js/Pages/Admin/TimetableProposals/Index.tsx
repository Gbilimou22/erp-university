import { useForm } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

type Proposal = { id: number; weekday: number; start_time: string; end_time: string; subject: { code: string; name: string } | null; academic_year: string | null; teacher: string | null; group: { code: string; name: string } | null; room: { code: string; name: string } | null };
const days = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

function ProposalDecision({ proposal }: { proposal: Proposal }) {
    const form = useForm({ decision: 'approved', reason: '' });
    return <form onSubmit={event => { event.preventDefault(); form.patch(route('admin.timetable-proposals.decide', proposal.id), { preserveScroll: true }); }} className="grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-[1fr_170px_1fr_auto] sm:items-end">
        <p className="text-sm text-slate-600">{proposal.subject?.code} · {proposal.teacher} · {proposal.group?.name ?? 'Cours commun'} · {proposal.room?.code} · {days[proposal.weekday - 1]} {proposal.start_time}–{proposal.end_time} · {proposal.academic_year}</p>
        <select value={form.data.decision} onChange={event => form.setData('decision', event.target.value)} className="rounded-lg border-slate-300 text-sm"><option value="approved">Approuver</option><option value="rejected">Refuser</option></select>
        <input required={form.data.decision === 'rejected'} value={form.data.reason} onChange={event => form.setData('reason', event.target.value)} placeholder="Motif du refus (si applicable)" className="rounded-lg border-slate-300 text-sm" />
        <button disabled={form.processing || (form.data.decision === 'rejected' && !form.data.reason.trim())} className="rounded-lg bg-indigo-700 px-3 py-2 text-sm font-semibold text-white disabled:opacity-50">Traiter</button>
        {form.errors.decision && <p className="text-xs text-red-600 sm:col-span-4">{form.errors.decision}</p>}{form.errors.reason && <p className="text-xs text-red-600 sm:col-span-4">{form.errors.reason}</p>}
    </form>;
}

export default function AdminTimetableProposals({ proposals }: { proposals: Proposal[] }) {
    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-indigo-600">Organisation pédagogique</p><h1 className="mt-1 text-2xl font-bold text-slate-900">Propositions de planning</h1></div>}>
        <Head title="Propositions de planning" />
        <main className="min-h-screen bg-slate-50 px-4 py-7 sm:px-6"><div className="mx-auto max-w-6xl space-y-4">
            <p className="rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900">L’approbation ajoute un créneau récurrent au planning après vérification des conflits. Un refus doit être accompagné d’un motif.</p>
            {proposals.length === 0 ? <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">Aucune proposition en attente.</p> : proposals.map(proposal => <section key={proposal.id} className="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div><h2 className="font-bold text-slate-900">{proposal.subject?.code} · {proposal.subject?.name}</h2><p className="mt-1 text-sm text-slate-500">Proposée par {proposal.teacher} · année {proposal.academic_year}</p></div><ProposalDecision proposal={proposal} /></section>)}
        </div></main>
    </AuthenticatedLayout>;
}
