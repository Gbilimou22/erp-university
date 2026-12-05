import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { Award, FileText } from 'lucide-react';

type RequestItem = {
    id: number;
    type: string;
    status: 'pending' | 'issued' | 'refused';
    decision_note: string | null;
    created_at: string;
    processed_at: string | null;
    assigned_to: number | null;
    assignee: { id: number; name: string } | null;
    can_process: boolean;
    student: { registration_number: string; first_name: string; last_name: string } | null;
    certificate_reference: string | null;
};

type Registrar = { id: number; name: string };

type Paginator = {
    data: RequestItem[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
};

const statusLabels = {
    pending: 'En attente',
    issued: 'Délivrée',
    refused: 'Refusée',
};

function RequestActions({ item }: { item: RequestItem }) {
    const issueForm = useForm<{ reference_number: string; certificate: File | null }>({
        reference_number: '',
        certificate: null,
    });
    const refuseForm = useForm({ decision_note: '' });

    return <div className="mt-5 grid gap-5 border-t border-slate-100 pt-4 lg:grid-cols-2">
        <form onSubmit={event => {
            event.preventDefault();
            issueForm.post(route('admin.student-document-requests.issue', item.id), {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => issueForm.reset(),
            });
        }} className="space-y-3">
            <h4 className="font-semibold text-slate-800">Délivrer l’acte</h4>
            <div><label htmlFor={`reference-${item.id}`} className="mb-1 block text-sm font-medium text-slate-700">Référence officielle</label><input id={`reference-${item.id}`} value={issueForm.data.reference_number} onChange={event => issueForm.setData('reference_number', event.target.value)} maxLength={100} required className="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600" />{issueForm.errors.reference_number && <p role="alert" className="mt-1 text-sm text-rose-700">{issueForm.errors.reference_number}</p>}</div>
            <div><label htmlFor={`certificate-${item.id}`} className="mb-1 block text-sm font-medium text-slate-700">PDF final</label><input id={`certificate-${item.id}`} type="file" accept="application/pdf,.pdf" required onChange={event => issueForm.setData('certificate', event.target.files?.[0] ?? null)} className="block w-full text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:font-semibold file:text-emerald-800" />{issueForm.errors.certificate && <p role="alert" className="mt-1 text-sm text-rose-700">{issueForm.errors.certificate}</p>}<p className="mt-1 text-xs text-slate-500">PDF privé, maximum 10 Mo.</p></div>
            <button type="submit" disabled={issueForm.processing} className="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-50">{issueForm.processing ? 'Enregistrement…' : 'Délivrer l’acte'}</button>
        </form>
        <form onSubmit={event => {
            event.preventDefault();
            refuseForm.post(route('admin.student-document-requests.refuse', item.id), {
                preserveScroll: true,
                onSuccess: () => refuseForm.reset(),
            });
        }} className="space-y-3">
            <h4 className="font-semibold text-slate-800">Refuser la demande</h4>
            <div><label htmlFor={`refusal-${item.id}`} className="mb-1 block text-sm font-medium text-slate-700">Motif communiqué à l’étudiant</label><textarea id={`refusal-${item.id}`} value={refuseForm.data.decision_note} onChange={event => refuseForm.setData('decision_note', event.target.value)} maxLength={2000} rows={3} required className="w-full rounded-lg border-slate-300 text-sm focus:border-rose-600 focus:ring-rose-600" />{refuseForm.errors.decision_note && <p role="alert" className="mt-1 text-sm text-rose-700">{refuseForm.errors.decision_note}</p>}</div>
            <button type="submit" disabled={refuseForm.processing} className="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-800 hover:bg-rose-50 disabled:opacity-50">{refuseForm.processing ? 'Enregistrement…' : 'Refuser avec motif'}</button>
        </form>
    </div>;
}

function AssignmentControl({ item, registrars }: { item: RequestItem; registrars: Registrar[] }) {
    const form = useForm({ assigned_to: item.assigned_to ? String(item.assigned_to) : '' });

    return <form onSubmit={event => {
        event.preventDefault();
        form.post(route('admin.student-document-requests.assign', item.id), { preserveScroll: true });
    }} className="flex flex-wrap items-end gap-2">
        <div className="min-w-48 flex-1"><label htmlFor={`assignee-${item.id}`} className="mb-1 block text-xs font-medium text-slate-600">Responsable scolarité</label><select id={`assignee-${item.id}`} required value={form.data.assigned_to} onChange={event => form.setData('assigned_to', event.target.value)} className="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"><option value="">Choisir un responsable</option>{registrars.map(registrar => <option key={registrar.id} value={registrar.id}>{registrar.name}</option>)}</select>{form.errors.assigned_to && <p role="alert" className="mt-1 text-xs text-rose-700">{form.errors.assigned_to}</p>}</div>
        <button type="submit" disabled={form.processing || registrars.length === 0} className="rounded-lg border border-emerald-200 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 disabled:opacity-50">{form.processing ? 'Attribution…' : 'Attribuer'}</button>
    </form>;
}

export default function StudentDocumentRequests({ requests, filters, registrars }: { requests: Paginator; filters: { status: string }; registrars: Registrar[] }) {
    const baseUrl = route('admin.student-document-requests.index');
    const filterLinks = [
        { label: 'Toutes', value: '' },
        { label: 'En attente', value: 'pending' },
        { label: 'Délivrées', value: 'issued' },
        { label: 'Refusées', value: 'refused' },
    ];

    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-emerald-700">Service scolarité</p><h1 className="mt-1 text-2xl font-semibold text-slate-900">Demandes d’actes étudiants</h1><p className="mt-1 text-sm text-slate-500">Traitez les demandes de certificats, relevés et attestations de réussite.</p></div>}>
        <Head title="Demandes d’actes étudiants" />
        <main className="min-h-[calc(100vh-4rem)] bg-slate-50 px-4 py-7 sm:px-6 lg:px-8"><div className="mx-auto max-w-6xl space-y-6">
            <section className="rounded-3xl bg-gradient-to-br from-slate-950 via-emerald-950 to-emerald-800 p-6 text-white shadow-lg sm:p-8"><div className="flex items-center gap-4"><Award className="h-10 w-10 shrink-0 text-emerald-100" /><div><h2 className="text-2xl font-bold">Traitement des actes</h2><p className="mt-1 text-sm text-emerald-100">Ajoutez le PDF final et sa référence officielle, ou motivez un refus qui sera visible dans le dossier étudiant.</p></div></div></section>
            <nav aria-label="Filtrer les demandes" className="flex flex-wrap gap-2">{filterLinks.map(filter => <Link key={filter.value} href={filter.value ? `${baseUrl}?status=${filter.value}` : baseUrl} className={`rounded-full px-4 py-2 text-sm font-semibold ${filters.status === filter.value ? 'bg-emerald-700 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50'}`}>{filter.label}</Link>)}</nav>
            {requests.data.length === 0 ? <section className="rounded-2xl border border-slate-200 bg-white p-8 text-center"><FileText className="mx-auto h-10 w-10 text-slate-300" /><p className="mt-3 font-semibold text-slate-800">Aucune demande dans cette liste.</p></section> : <section className="space-y-4">{requests.data.map(item => <article key={item.id} id={`request-${item.id}`} className="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div className="flex flex-wrap items-start justify-between gap-4"><div><p className="text-xs font-semibold uppercase tracking-wide text-emerald-700">{item.type}</p><h3 className="mt-1 text-lg font-bold text-slate-900">{item.student ? `${item.student.first_name} ${item.student.last_name}` : 'Étudiant introuvable'}</h3><p className="mt-1 text-sm text-slate-600">Matricule : {item.student?.registration_number ?? '—'}</p><p className="mt-1 text-xs text-slate-500">Demandé le {new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(new Date(item.created_at))}</p></div><span className={`rounded-full px-3 py-1 text-xs font-semibold ${item.status === 'pending' ? 'bg-amber-50 text-amber-800' : item.status === 'issued' ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-800'}`}>{statusLabels[item.status]}</span></div>
                {item.status === 'pending' && <div className="mt-4 border-t border-slate-100 pt-4"><div className="mb-4 flex flex-wrap items-center justify-between gap-2 text-sm"><p className="text-slate-600">{item.assignee ? <>Responsable désigné : <strong className="text-slate-800">{item.assignee.name}</strong></> : 'Demande non attribuée — elle reste dans la file de l’équipe.'}</p>{item.can_process && <AssignmentControl item={item} registrars={registrars} />}</div>{item.can_process ? <RequestActions item={item} /> : <p className="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Cette demande est attribuée à un autre responsable. Vous pourrez la traiter si elle vous est réattribuée.</p>}</div>}
                {item.status !== 'pending' && <div className="mt-4 border-t border-slate-100 pt-4 text-sm text-slate-600">{item.status === 'issued' ? `Référence délivrée : ${item.certificate_reference ?? '—'}` : `Motif transmis à l’étudiant : ${item.decision_note}`}</div>}
            </article>)}</section>}
            {requests.links.length > 3 && <nav aria-label="Pagination des demandes" className="flex flex-wrap gap-2">{requests.links.map((link, index) => link.url ? <Link key={index} href={link.url} preserveScroll className={`rounded-lg border px-3 py-1.5 text-sm ${link.active ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'}`} dangerouslySetInnerHTML={{ __html: link.label }} /> : <span key={index} className="rounded-lg border border-slate-100 px-3 py-1.5 text-sm text-slate-400" dangerouslySetInnerHTML={{ __html: link.label }} />)}</nav>}
            <p className="text-xs text-slate-500">Aucun paiement ni frais d’acte n’est créé dans ce workflow. Les règles de frais restent gérées séparément par Finance.</p>
        </div></main>
    </AuthenticatedLayout>;
}
