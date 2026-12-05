import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';
import { Award, Download, FileText } from 'lucide-react';

type StudentDocument = {
    id: number;
    type: string;
    title: string;
    original_name: string;
    verification_status: string;
    download_url: string | null;
};

type Certificate = {
    id: number;
    type: string;
    reference_number: string;
    issued_at: string | null;
    download_url: string | null;
};

type DocumentRequest = {
    id: number;
    type: string;
    status: 'pending' | 'issued' | 'refused';
    decision_note: string | null;
    reference_number: string | null;
    created_at: string;
    processed_at: string | null;
};

const requestStatusLabels = {
    pending: 'En cours de traitement',
    issued: 'Délivrée',
    refused: 'Refusée',
};

const requestStatusStyles = {
    pending: 'bg-amber-50 text-amber-800',
    issued: 'bg-emerald-50 text-emerald-800',
    refused: 'bg-rose-50 text-rose-800',
};

const verificationLabels: Record<string, string> = {
    pending: 'En vérification',
    verified: 'Vérifié',
    rejected: 'À régulariser',
};

const verificationStyles: Record<string, string> = {
    pending: 'bg-amber-50 text-amber-800',
    verified: 'bg-emerald-50 text-emerald-800',
    rejected: 'bg-rose-50 text-rose-800',
};

export default function StudentDocuments({ documents, certificates, requests }: { documents: StudentDocument[]; certificates: Certificate[]; requests: DocumentRequest[] }) {
    const requestForm = useForm({ request_type: '' });

    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-emerald-700">Portail étudiant</p><h1 className="mt-1 text-2xl font-semibold text-slate-900">Mes documents</h1><p className="mt-1 text-sm text-slate-500">Pièces de votre dossier et actes déjà délivrés.</p></div>}>
        <Head title="Mes documents" />
        <main className="min-h-[calc(100vh-4rem)] bg-slate-50 px-4 py-7 sm:px-6 lg:px-8"><div className="mx-auto max-w-5xl space-y-6">
            <section className="flex items-center gap-4 rounded-3xl bg-gradient-to-br from-slate-950 via-emerald-950 to-emerald-800 p-6 text-white shadow-lg sm:p-8"><FileText className="h-10 w-10 shrink-0 text-emerald-100" /><div><h2 className="text-2xl font-bold">Mes pièces et attestations</h2><p className="mt-1 text-sm text-emerald-100">Les fichiers ne sont accessibles qu’au titulaire du dossier.</p></div></section>
            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 className="font-bold text-slate-900">Pièces de mon dossier</h2>{documents.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucune pièce n’est enregistrée dans votre dossier.</p> : <div className="mt-3 divide-y divide-slate-100">{documents.map(document => <article key={document.id} className="flex flex-wrap items-center justify-between gap-3 py-4"><div><h3 className="font-semibold text-slate-900">{document.title}</h3><p className="mt-1 text-xs text-slate-500">{document.type} · {document.original_name}</p></div><div className="flex items-center gap-3"><span className={`rounded-full px-3 py-1 text-xs font-semibold ${verificationStyles[document.verification_status] ?? 'bg-slate-100 text-slate-700'}`}>{verificationLabels[document.verification_status] ?? document.verification_status}</span>{document.download_url && <a href={document.download_url} className="inline-flex items-center gap-2 rounded-lg border border-emerald-200 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50"><Download className="h-4 w-4" />Télécharger</a>}</div></article>)}</div>}</section>
            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 className="flex items-center gap-2 font-bold text-slate-900"><Award className="h-5 w-5 text-amber-600" />Actes délivrés</h2>{certificates.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucune attestation ou aucun diplôme n’a encore été délivré à votre dossier.</p> : <div className="mt-3 divide-y divide-slate-100">{certificates.map(certificate => <article key={certificate.id} className="flex flex-wrap items-center justify-between gap-3 py-4"><div><h3 className="font-semibold text-slate-900">{certificate.type}</h3><p className="mt-1 text-xs text-slate-500">Référence {certificate.reference_number}{certificate.issued_at ? ` · délivré le ${new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(new Date(`${certificate.issued_at}T00:00:00`))}` : ''}</p></div>{certificate.download_url && <a href={certificate.download_url} className="inline-flex items-center gap-2 rounded-lg border border-emerald-200 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50"><Download className="h-4 w-4" />Télécharger</a>}</article>)}</div>}</section>
            <section id="document-requests" className="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 className="font-bold text-slate-900">Demander un document</h2>
                <p className="mt-1 text-sm text-slate-500">La scolarité traitera votre demande. Aucun frais nouveau n’est créé par cette demande.</p>
                <form onSubmit={event => {
                    event.preventDefault();
                    requestForm.post(route('student.document-requests.store'), { preserveScroll: true, onSuccess: () => requestForm.reset() });
                }} className="mt-4 flex flex-wrap items-end gap-3">
                    <div className="min-w-64 flex-1"><label htmlFor="request_type" className="mb-1 block text-sm font-medium text-slate-700">Type d’acte</label><select id="request_type" value={requestForm.data.request_type} onChange={event => requestForm.setData('request_type', event.target.value)} className="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"><option value="">Choisir un document</option><option>Certificat de scolarité</option><option>Relevé de notes</option><option>Attestation de réussite</option></select>{requestForm.errors.request_type && <p role="alert" className="mt-1 text-sm text-rose-700">{requestForm.errors.request_type}</p>}</div>
                    <button type="submit" disabled={requestForm.processing || !requestForm.data.request_type} className="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-50">{requestForm.processing ? 'Envoi…' : 'Envoyer la demande'}</button>
                </form>
                <div className="mt-5 divide-y divide-slate-100">{requests.length === 0 ? <p className="py-3 text-sm text-slate-500">Vous n’avez aucune demande en cours ou passée.</p> : requests.map(item => <article key={item.id} className="py-4"><div className="flex flex-wrap items-center justify-between gap-2"><h3 className="font-semibold text-slate-900">{item.type}</h3><span className={`rounded-full px-3 py-1 text-xs font-semibold ${requestStatusStyles[item.status]}`}>{requestStatusLabels[item.status]}</span></div><p className="mt-1 text-xs text-slate-500">Demandé le {new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(new Date(item.created_at))}{item.reference_number ? ` · Référence ${item.reference_number}` : ''}</p>{item.status === 'refused' && item.decision_note && <p className="mt-2 rounded-lg bg-rose-50 p-3 text-sm text-rose-900">Motif : {item.decision_note}</p>}</article>)}</div>
            </section>
        </div></main>
    </AuthenticatedLayout>;
}
