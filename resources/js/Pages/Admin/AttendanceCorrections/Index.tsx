import { Link, useForm } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

type RecordItem = { id: number; status: string; justification: string | null; student: { registration_number: string | null; name: string } };
type Session = { id: number; date: string; closed_at: string | null; subject: { code: string; name: string } | null; group: { code: string; name: string } | null; records: RecordItem[] };

function CorrectionForm({ record }: { record: RecordItem }) {
    const form = useForm({ status: record.status, reason: '' });
    return <form onSubmit={event => { event.preventDefault(); form.patch(route('admin.attendance.records.correct', record.id), { preserveScroll: true, onSuccess: () => form.reset('reason') }); }} className="grid gap-2 rounded-lg bg-slate-50 p-3 sm:grid-cols-[1fr_160px_1fr_auto] sm:items-center">
        <div><p className="text-sm font-semibold text-slate-800">{record.student.name}</p><p className="text-xs text-slate-500">{record.student.registration_number}</p></div>
        <select value={form.data.status} onChange={event => form.setData('status', event.target.value)} className="rounded-lg border-slate-300 text-sm"><option value="present">Présent</option><option value="absent">Absent</option><option value="late">En retard</option><option value="justified">Absence justifiée</option></select>
        <input required minLength={5} value={form.data.reason} onChange={event => form.setData('reason', event.target.value)} placeholder="Motif obligatoire (min. 5 caractères)" className="rounded-lg border-slate-300 text-sm" />
        <button disabled={form.processing || !form.data.reason.trim()} className="rounded-lg bg-indigo-700 px-3 py-2 text-sm font-semibold text-white disabled:opacity-50">Corriger</button>
        {form.errors.reason && <p className="text-xs text-red-600 sm:col-span-4">{form.errors.reason}</p>}
    </form>;
}

export default function AttendanceCorrections({ sessions }: { sessions: { data: Session[]; links: { url: string | null; label: string; active: boolean }[] } }) {
    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-indigo-600">Administration pédagogique</p><h1 className="mt-1 text-2xl font-bold text-slate-900">Corrections de présence</h1></div>}>
        <Head title="Corrections de présence" />
        <main className="min-h-screen bg-slate-50 px-4 py-7 sm:px-6"><div className="mx-auto max-w-6xl space-y-5">
            <p className="rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900">Toute correction après clôture exige un motif et est enregistrée dans le journal d’audit. Les responsables ne voient que les étudiants de leur périmètre.</p>
            {sessions.data.length === 0 ? <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">Aucun appel clôturé à corriger.</p> : sessions.data.map(session => <section key={session.id} className="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div><h2 className="font-bold text-slate-900">{session.subject?.code} · {session.subject?.name}</h2><p className="mt-1 text-sm text-slate-500">{new Date(session.date).toLocaleDateString('fr-FR')} · {session.group?.name ?? 'Cours commun'}</p></div>
                {session.records.map(record => <CorrectionForm key={record.id} record={record} />)}
            </section>)}
            {sessions.links.length > 3 && <nav aria-label="Pagination des appels" className="flex flex-wrap justify-center gap-1">{sessions.links.map((link, index) => link.url
                ? <Link key={index} href={link.url} preserveScroll className={`rounded-lg px-3 py-2 text-sm ${link.active ? 'bg-indigo-700 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'}`} dangerouslySetInnerHTML={{ __html: link.label }} />
                : <span key={index} className="rounded-lg px-3 py-2 text-sm text-slate-400" dangerouslySetInnerHTML={{ __html: link.label }} />)}</nav>}
        </div></main>
    </AuthenticatedLayout>;
}
