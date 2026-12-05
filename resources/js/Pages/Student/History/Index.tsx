import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import { History } from 'lucide-react';

type Enrollment = {
    id: number;
    academic_year: string | null;
    program: { code: string; name: string } | null;
    level: string;
    group: { code: string; name: string } | null;
    status: string;
};

type StatusEvent = {
    id: string;
    type: string;
    from: string | null;
    to: string | null;
    effective_at: string | null;
};

type AdmissionStatus = {
    id: number;
    program: { code: string; name: string } | null;
    desired_level: string;
    status: 'pending' | 'processing' | 'admitted' | 'rejected' | string;
    submitted_at: string | null;
};

const enrollmentLabels: Record<string, string> = {
    active: 'Active',
    pending: 'En attente',
    cancelled: 'Annulée',
    completed: 'Terminée',
};

const eventLabels: Record<string, string> = {
    re_enrollment: 'Réinscription',
    transfer: 'Transfert de filière',
    program_change: 'Changement de filière',
    status_change: 'Changement de statut',
};

const admissionStatusLabels: Record<string, string> = {
    pending: 'Reçue',
    processing: 'En cours d’examen',
    admitted: 'Admise',
    rejected: 'Refusée',
};

export default function StudentHistory({ enrollments, events, admissions }: { enrollments: Enrollment[]; events: StatusEvent[]; admissions: AdmissionStatus[] }) {
    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-emerald-700">Portail étudiant</p><h1 className="mt-1 text-2xl font-semibold text-slate-900">Mon parcours</h1><p className="mt-1 text-sm text-slate-500">Historique de vos inscriptions et des changements enregistrés.</p></div>}>
        <Head title="Mon parcours" />
        <main className="min-h-[calc(100vh-4rem)] bg-slate-50 px-4 py-7 sm:px-6 lg:px-8"><div className="mx-auto max-w-5xl space-y-6">
            <section className="flex items-center gap-4 rounded-3xl bg-gradient-to-br from-slate-950 via-emerald-950 to-emerald-800 p-6 text-white shadow-lg sm:p-8"><History className="h-10 w-10 shrink-0 text-emerald-100" /><div><h2 className="text-2xl font-bold">Mon historique académique</h2><p className="mt-1 text-sm text-emerald-100">Les informations proviennent des inscriptions et événements de parcours associés à votre dossier.</p></div></section>
            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 className="font-bold text-slate-900">Suivi de mes candidatures</h2>{admissions.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucune candidature n’est associée à votre dossier.</p> : <div className="mt-3 divide-y divide-slate-100">{admissions.map(admission => <article key={admission.id} className="flex flex-wrap items-start justify-between gap-3 py-4"><div><h3 className="font-semibold text-slate-900">{admission.program?.name ?? 'Filière non précisée'}</h3><p className="mt-1 text-sm text-slate-600">Niveau demandé : {admission.desired_level}{admission.submitted_at ? ` · déposée le ${new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(new Date(admission.submitted_at))}` : ''}</p></div><span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{admissionStatusLabels[admission.status] ?? admission.status}</span></article>)}</div>}</section>
            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 className="font-bold text-slate-900">Inscriptions</h2>{enrollments.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucune inscription n’est associée à votre dossier.</p> : <div className="mt-3 divide-y divide-slate-100">{enrollments.map(enrollment => <article key={enrollment.id} className="flex flex-wrap items-start justify-between gap-3 py-4"><div><h3 className="font-semibold text-slate-900">{enrollment.academic_year ?? 'Année non précisée'} · {enrollment.program?.name ?? 'Filière non précisée'}</h3><p className="mt-1 text-sm text-slate-600">Niveau {enrollment.level}{enrollment.group ? ` · ${enrollment.group.code} — ${enrollment.group.name}` : ''}</p></div><span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{enrollmentLabels[enrollment.status] ?? enrollment.status}</span></article>)}</div>}</section>
            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 className="font-bold text-slate-900">Changements enregistrés</h2>{events.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucun changement de parcours enregistré.</p> : <ol className="mt-3 divide-y divide-slate-100">{events.map(event => <li key={event.id} className="py-4"><div className="flex flex-wrap items-center justify-between gap-2"><h3 className="font-semibold text-slate-900">{eventLabels[event.type] ?? 'Événement de parcours'}</h3><time className="text-sm text-slate-500">{event.effective_at ? new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(new Date(event.effective_at)) : 'Date non précisée'}</time></div>{(event.from || event.to) && <p className="mt-1 text-sm text-slate-600">{event.from ?? '—'} <span aria-hidden="true">→</span> {event.to ?? '—'}</p>}</li>)}</ol>}</section>
        </div></main>
    </AuthenticatedLayout>;
}
