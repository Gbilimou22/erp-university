import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import { ClipboardCheck } from 'lucide-react';

type AttendanceRecord = {
    id: number;
    date: string | null;
    status: 'present' | 'absent' | 'late' | 'justified';
    academic_year: string | null;
    subject: { code: string; name: string } | null;
    teacher: string | null;
    room: string | null;
};

const statusLabels = {
    present: 'Présent',
    absent: 'Absent',
    late: 'En retard',
    justified: 'Absence justifiée',
};

const statusStyles = {
    present: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    absent: 'bg-rose-50 text-rose-800 ring-rose-200',
    late: 'bg-amber-50 text-amber-800 ring-amber-200',
    justified: 'bg-sky-50 text-sky-800 ring-sky-200',
};

export default function StudentAttendance({ records, summary }: {
    records: { data: AttendanceRecord[]; links: Array<{ url: string | null; label: string; active: boolean }> };
    summary: { total: number; present: number; absent: number; late: number; justified: number };
}) {
    const cards = [
        { label: 'Séances clôturées', value: summary.total },
        { label: 'Présences', value: summary.present },
        { label: 'Absences', value: summary.absent },
        { label: 'Retards', value: summary.late },
        { label: 'Absences justifiées', value: summary.justified },
    ];

    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-emerald-700">Portail étudiant</p><h1 className="mt-1 text-2xl font-semibold text-slate-900">Mes présences</h1><p className="mt-1 text-sm text-slate-500">Historique des appels clôturés pour vos inscriptions.</p></div>}>
        <Head title="Mes présences" />
        <main className="min-h-[calc(100vh-4rem)] bg-slate-50 px-4 py-7 sm:px-6 lg:px-8"><div className="mx-auto max-w-7xl space-y-6">
            <section className="flex items-center gap-4 rounded-3xl bg-gradient-to-br from-slate-950 via-emerald-950 to-emerald-800 p-6 text-white shadow-lg sm:p-8"><ClipboardCheck className="h-10 w-10 shrink-0 text-emerald-100" /><div><h2 className="text-2xl font-bold">Suivi de présence</h2><p className="mt-1 text-sm text-emerald-100">Seules les présences validées par la clôture de l’appel sont affichées.</p></div></section>
            <section className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5" aria-label="Résumé des présences">{cards.map(card => <article key={card.label} className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p className="text-xs font-semibold uppercase tracking-wide text-slate-500">{card.label}</p><p className="mt-2 text-2xl font-bold text-slate-900">{card.value}</p></article>)}</section>
            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                {records.data.length === 0 ? <p className="p-6 text-sm text-slate-600">Aucun appel clôturé n’est encore disponible pour vos inscriptions.</p> : <div className="overflow-x-auto"><table className="w-full min-w-[760px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Date</th><th className="px-5 py-3">Matière</th><th className="px-5 py-3">Enseignant</th><th className="px-5 py-3">Salle</th><th className="px-5 py-3">Année</th><th className="px-5 py-3">Statut</th></tr></thead><tbody className="divide-y divide-slate-100">{records.data.map(record => <tr key={record.id}><td className="px-5 py-3">{record.date ? new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(new Date(`${record.date}T00:00:00`)) : '—'}</td><td className="px-5 py-3">{record.subject ? `${record.subject.code} · ${record.subject.name}` : 'Matière non définie'}</td><td className="px-5 py-3">{record.teacher ?? '—'}</td><td className="px-5 py-3">{record.room ?? '—'}</td><td className="px-5 py-3">{record.academic_year ?? '—'}</td><td className="px-5 py-3"><span className={`rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset ${statusStyles[record.status]}`}>{statusLabels[record.status]}</span></td></tr>)}</tbody></table></div>}
                {records.links.length > 3 && <nav aria-label="Pagination des présences" className="flex flex-wrap gap-2 border-t border-slate-100 px-5 py-4">{records.links.map((link, index) => link.url ? <Link key={index} href={link.url} preserveScroll className={`rounded-lg border px-3 py-1.5 text-sm ${link.active ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'}`} dangerouslySetInnerHTML={{ __html: link.label }} /> : <span key={index} className="rounded-lg border border-slate-100 px-3 py-1.5 text-sm text-slate-400" dangerouslySetInnerHTML={{ __html: link.label }} />)}</nav>}
            </section>
            <p className="text-xs text-slate-500">Une séance encore ouverte n’apparaît pas dans cet historique. Pour signaler une erreur, contactez l’enseignant ou le service de scolarité.</p>
        </div></main>
    </AuthenticatedLayout>;
}
