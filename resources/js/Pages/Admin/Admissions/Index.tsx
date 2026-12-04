import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm, usePage, Link } from '@inertiajs/react';
import { Ban, CheckCircle2, Clock3, Eye, FileCheck2, FilePlus2, Plus, RefreshCw, Search, Upload, X } from 'lucide-react';
import { FormEvent, useState } from 'react';
interface Program { id: number; name: string; code: string }
interface AdmissionDocument { id: number; document_type: string; original_name: string; is_required: boolean; verification_status: string; file_url: string; viewed_by_user: boolean }
interface Admission { id: number; candidate_first_name: string; candidate_last_name: string; email: string; phone?: string; birth_date?: string | null; birth_place?: string | null; desired_level?: string; status: string; decision?: string; decision_reason?: string; department_review_status: 'pending' | 'approved' | 'rejected' | 'grandfathered'; department_review_reason?: string | null; review_complete_by_user: boolean; student_id?: number | null; program?: Program; documents: AdmissionDocument[] }
interface Paginator<T> { data: T[]; links: Array<{ url: string | null; label: string; active: boolean }> }

const normalizeDocumentType = (documentType: string) => documentType.trim().toLocaleLowerCase();

const latestAdmissionDocuments = (documents: AdmissionDocument[]) =>
    [...documents].sort((first, second) => second.id - first.id);

const missingRequiredDocuments = (admission: Admission, requiredDocuments: string[]) => {
    const latestDocuments = latestAdmissionDocuments(admission.documents);

    return requiredDocuments.filter(required => {
        const latest = latestDocuments.find(document =>
            normalizeDocumentType(document.document_type) === normalizeDocumentType(required),
        );

        return !latest || latest.verification_status === 'rejected';
    });
};

const admissionReadyForEnrollment = (admission: Admission, requiredDocuments: string[]) => {
    const latestDocuments = latestAdmissionDocuments(admission.documents);

    return requiredDocuments.every(required => {
        const document = latestDocuments.find(item =>
            normalizeDocumentType(item.document_type) === normalizeDocumentType(required),
        );

        return document?.verification_status === 'verified';
    });
};
/**
 * Affiche l’écran qui présente les dossiers d’admission, leurs documents et les décisions de validation.
 */
export default function AdmissionsIndex({ admissions, programs, filters, requiredDocuments, canManageAdmissions, canReviewDepartment }: { admissions: Paginator<Admission>; programs: Program[]; filters: { search?: string; status?: string }; requiredDocuments: string[]; canManageAdmissions: boolean; canReviewDepartment: boolean }) {
    const { flash } = usePage().props as unknown as { flash?: { success?: string } };
    const [open, setOpen] = useState(false);
    const [search, setSearch] = useState(filters.search ?? '');
    const [statusFilter, setStatusFilter] = useState(filters.status ?? '');
    const [decisionModal, setDecisionModal] = useState<{ admission: Admission; decision: string; stage: 'department' | 'final' } | null>(null);
    const [decisionReason, setDecisionReason] = useState('');
    const [decisionError, setDecisionError] = useState<string | null>(null);
    const [decisionProcessing, setDecisionProcessing] = useState(false);
    const [reviewAdmissionId, setReviewAdmissionId] = useState<number | null>(null);
    const [uploadAdmission, setUploadAdmission] = useState<Admission | null>(null);
    const reviewAdmission = admissions.data.find(admission => admission.id === reviewAdmissionId) ?? null;
    const uploadForm = useForm({ document_type: '', file: null as File | null });
    const form = useForm({
        candidate_first_name: '', candidate_last_name: '', email: '', phone: '', birth_date: '', birth_place: '',
        desired_program_id: '', desired_level: '',         documents: [] as Array<{ document_type: string; file: File | null }>,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('admin.admissions.store'), {
            forceFormData: true,
            onSuccess: () => { form.reset(); setOpen(false); },
        });
    };

    const openDecision = (admission: Admission, decision: string, stage: 'department' | 'final' = 'final') => {
        setDecisionReason(stage === 'department'
            ? admission.department_review_reason ?? ''
            : admission.decision_reason ?? '');
        setDecisionError(null);
        setDecisionModal({ admission, decision, stage });
    };

    const openReview = (admission: Admission) => {
        setReviewAdmissionId(admission.id);
        router.post(route('admin.admissions.viewed', admission.id), {}, {
            preserveScroll: true,
            preserveState: true,
        });
    };

    const refreshReviewStatus = () => {
        router.reload({
            only: ['admissions'],
        });
    };

    const submitDecision = (event: FormEvent) => {
        event.preventDefault();
        if (!decisionModal) return;

        setDecisionProcessing(true);
        const payload = {
            decision: decisionModal.decision,
            decision_reason: decisionReason.trim(),
        };
        const options = {
            preserveScroll: true,
            onFinish: () => setDecisionProcessing(false),
            onSuccess: () => setDecisionModal(null),
            onError: (errors: Record<string, string>) => setDecisionError(
                errors.decision ?? errors.decision_reason ?? 'La décision n’a pas pu être enregistrée.',
            ),
        };

        if (decisionModal.stage === 'department') {
            router.patch(route('admin.admissions.department-review', decisionModal.admission.id), payload, options);
            return;
        }

        router.post(route('admin.admissions.decide', decisionModal.admission.id), payload, options);
    };

    const openUpload = (admission: Admission) => {
        const missingRequired = missingRequiredDocuments(admission, requiredDocuments)[0];
        uploadForm.clearErrors();
        uploadForm.setData({ document_type: missingRequired ?? '', file: null });
        setUploadAdmission(admission);
    };

    const submitUpload = (event: FormEvent) => {
        event.preventDefault();
        if (!uploadAdmission) return;

        uploadForm.post(route('admin.admissions.documents.store', uploadAdmission.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setUploadAdmission(null);
                uploadForm.reset();
            },
        });
    };

    const filter = (event: FormEvent) => {
        event.preventDefault();
        router.get(route('admin.admissions.index'), { search, status: statusFilter }, { preserveState: true, replace: true });
    };

    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-[0.14em] text-blue-700">Administration · Scolarité</p><h1 className="mt-1 text-2xl font-bold text-slate-900">Admissions</h1></div>}>
        <Head title="Admissions" />
        <main className="min-h-screen bg-slate-50 p-4 sm:p-7">
            <div className="mx-auto max-w-7xl space-y-5">
                {flash?.success && <p className="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{flash.success}</p>}
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <form onSubmit={filter} className="flex flex-1 flex-col gap-2 sm:flex-row">
                        <div className="relative flex-1"><Search className="absolute left-3 top-2.5 h-4 w-4 text-slate-400" /><input value={search} onChange={event => setSearch(event.target.value)} placeholder="Nom, prénom ou email" className="w-full rounded-lg border-slate-300 pl-9" /></div>
                        <select value={statusFilter} onChange={event => setStatusFilter(event.target.value)} className="rounded-lg border-slate-300"><option value="">Tous les statuts</option><option value="pending">En attente</option><option value="processing">En étude</option><option value="admitted">Admis</option><option value="rejected">Refusé</option></select>
                        <button className="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">Filtrer</button>
                    </form>
                    {canManageAdmissions && <button onClick={() => setOpen(true)} className="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white"><Plus className="h-4 w-4" />Nouvelle candidature</button>}
                </div>

                {open && <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><h2 className="font-semibold text-slate-900">Enregistrer une candidature</h2>
                    <form onSubmit={submit} className="mt-4 grid gap-4 sm:grid-cols-2">
                        <label className="text-sm">Prénom<input required value={form.data.candidate_first_name} onChange={event => form.setData('candidate_first_name', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300" /></label>
                        <label className="text-sm">Nom<input required value={form.data.candidate_last_name} onChange={event => form.setData('candidate_last_name', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300" /></label>
                        <label className="text-sm">Email<input required type="email" value={form.data.email} onChange={event => form.setData('email', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300" /></label>
                        <label className="text-sm">Téléphone<input value={form.data.phone} onChange={event => form.setData('phone', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300" /></label>
                        <label className="text-sm">Date de naissance<input type="date" value={form.data.birth_date} onChange={event => form.setData('birth_date', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300" /></label>
                        <label className="text-sm">Lieu de naissance<input value={form.data.birth_place} onChange={event => form.setData('birth_place', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300" /></label>
                        <label className="text-sm">Filière souhaitée<select required value={form.data.desired_program_id} onChange={event => form.setData('desired_program_id', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300"><option value="">Choisir une filière</option>{programs.map(program => <option key={program.id} value={program.id}>{program.name}</option>)}</select></label>
                        <label className="text-sm">Niveau<input value={form.data.desired_level} onChange={event => form.setData('desired_level', event.target.value)} placeholder="Ex. L1" className="mt-1 w-full rounded-lg border-slate-300" /></label>
                        <div className="sm:col-span-2">
                            <p className="mb-2 text-xs text-slate-500">Pièces obligatoires avant acceptation : {requiredDocuments.join(', ')}. Une candidature peut être enregistrée sans toutes les pièces.</p>
                            <datalist id="admission-required-documents-new">{requiredDocuments.map(document => <option key={document} value={document} />)}</datalist>
                            <button type="button" onClick={() => form.setData('documents', [...form.data.documents, { document_type: '', file: null }])} className="rounded-lg border border-slate-300 px-3 py-2 text-sm">Ajouter une pièce</button>
                            {form.data.documents.map((document, index) => <div key={index} className="mt-3 grid gap-2 rounded-lg border border-slate-200 p-3 sm:grid-cols-[1fr_1fr_auto]">
                                <input required list="admission-required-documents-new" placeholder="Type de pièce" value={document.document_type} onChange={event => form.setData('documents', form.data.documents.map((item, itemIndex) => itemIndex === index ? { ...item, document_type: event.target.value } : item))} className="rounded-lg border-slate-300" />
                                <input required type="file" accept=".pdf,.jpg,.jpeg,.png" onChange={event => form.setData('documents', form.data.documents.map((item, itemIndex) => itemIndex === index ? { ...item, file: event.target.files?.[0] ?? null } : item))} />
                                <button type="button" onClick={() => form.setData('documents', form.data.documents.filter((_, itemIndex) => itemIndex !== index))} className="text-sm text-red-700">Retirer</button>
                            </div>)}
                        </div>
                        <div className="flex gap-2 sm:col-span-2"><button disabled={form.processing || !form.data.candidate_first_name.trim() || !form.data.candidate_last_name.trim() || !form.data.email.trim() || !form.data.desired_program_id} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">{form.processing ? 'Enregistrement…' : 'Enregistrer'}</button><button type="button" onClick={() => setOpen(false)} className="rounded-lg border border-slate-300 px-4 py-2 text-sm">Annuler</button></div>
                    </form>
                </section>}

                <section className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div className="divide-y divide-slate-100">
                        {admissions.data.length === 0 ? <p className="p-10 text-center text-sm text-slate-500">Aucune candidature enregistrée.</p> : admissions.data.map(admission => {
                            const missingRequired = missingRequiredDocuments(admission, requiredDocuments);
                            const readyForEnrollment = admissionReadyForEnrollment(admission, requiredDocuments);

                            return (
                                <article key={admission.id} className="space-y-4 p-5">
                                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <h2 className="font-semibold text-slate-900">{admission.candidate_first_name} {admission.candidate_last_name}</h2>
                                            <p className="text-sm text-slate-500">{admission.email} · {admission.phone || 'Téléphone non renseigné'}</p>
                                            <p className="mt-1 text-sm text-slate-600">{admission.program?.name ?? 'Filière non renseignée'} · {admission.desired_level || 'Niveau non renseigné'}</p>
                                            <p className="mt-2 text-xs text-slate-500">Statut de la candidature : {admission.status}</p>
                                            <p className="mt-1 text-xs text-slate-500">Examen départemental : {admission.department_review_status === 'approved' ? 'Validé' : admission.department_review_status === 'rejected' ? 'Refus définitif' : admission.department_review_status === 'grandfathered' ? 'Décision antérieure conservée' : 'À examiner'}</p>
                                            {admission.department_review_reason && <p className="mt-1 text-xs text-slate-600">Motif départemental : {admission.department_review_reason}</p>}
                                        </div>
                                        <div className="flex flex-wrap gap-2">
                                            <button onClick={() => openReview(admission)} className="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-800">
                                                <Eye className="h-3.5 w-3.5" />
                                                Voir candidature et docs
                                            </button>
                                            {canManageAdmissions && admission.status === 'admitted' && !admission.student_id && readyForEnrollment && <Link href={route('admin.students.create', { admission: admission.id })} className="rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white">Inscrire cet étudiant</Link>}
                                            {canReviewDepartment && admission.department_review_status === 'pending' && ['pending', 'processing'].includes(admission.status) && !admission.student_id && <>
                                                <button disabled={!admission.review_complete_by_user} title={!admission.review_complete_by_user ? 'Consultez le dossier et toutes les pièces avant de décider.' : undefined} onClick={() => openDecision(admission, 'approved', 'department')} className="rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">Valider au département</button>
                                                <button disabled={!admission.review_complete_by_user} title={!admission.review_complete_by_user ? 'Consultez le dossier et toutes les pièces avant de décider.' : undefined} onClick={() => openDecision(admission, 'rejected', 'department')} className="rounded-lg border border-red-300 px-3 py-2 text-xs font-semibold text-red-700 disabled:cursor-not-allowed disabled:opacity-50">Refuser définitivement</button>
                                            </>}
                                            {canManageAdmissions && admission.department_review_status === 'approved' && ['pending', 'processing'].includes(admission.status) && !admission.student_id && <>
                                                <button disabled={!admission.review_complete_by_user} title={!admission.review_complete_by_user ? 'Consultez le dossier et toutes les pièces avant de décider.' : undefined} onClick={() => openDecision(admission, 'accepted')} className="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">Admettre</button>
                                                <button disabled={!admission.review_complete_by_user} title={!admission.review_complete_by_user ? 'Consultez le dossier et toutes les pièces avant de décider.' : undefined} onClick={() => openDecision(admission, 'waiting')} className="rounded-lg border border-amber-300 px-3 py-2 text-xs font-semibold text-amber-800 disabled:cursor-not-allowed disabled:opacity-50">Mettre en étude</button>
                                                <button disabled={!admission.review_complete_by_user} title={!admission.review_complete_by_user ? 'Consultez le dossier et toutes les pièces avant de décider.' : undefined} onClick={() => openDecision(admission, 'additional_documents')} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 disabled:cursor-not-allowed disabled:opacity-50">Pièces complémentaires</button>
                                                <button disabled={!admission.review_complete_by_user} title={!admission.review_complete_by_user ? 'Consultez le dossier et toutes les pièces avant de décider.' : undefined} onClick={() => openDecision(admission, 'rejected')} className="rounded-lg border border-red-300 px-3 py-2 text-xs font-semibold text-red-700 disabled:cursor-not-allowed disabled:opacity-50">Refuser</button>
                                            </>}
                                        </div>
                                    </div>
                                    <p className={`text-xs ${admission.review_complete_by_user ? 'text-emerald-700' : 'text-amber-800'}`}>
                                        {admission.review_complete_by_user
                                            ? 'Dossier et pièces consultés par votre compte.'
                                            : 'Consultez le dossier et ouvrez chaque pièce avant toute décision.'}
                                    </p>
                                    <div className="rounded-xl border border-slate-100 bg-slate-50 p-4">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <h3 className="text-sm font-semibold text-slate-800">Pièces du dossier</h3>
                                            {canManageAdmissions && !admission.student_id && <button onClick={() => openUpload(admission)} className="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700"><Upload className="h-3.5 w-3.5" />Ajouter / remplacer une pièce</button>}
                                        </div>
                                        {missingRequired.length > 0 && <p className="mt-2 text-xs text-amber-800">Pièces obligatoires à déposer : {missingRequired.join(', ')}</p>}
                                        {admission.status === 'admitted' && !admission.student_id && !readyForEnrollment && <p className="mt-2 text-xs text-amber-800">L’inscription est bloquée jusqu’au dépôt et à la vérification des pièces obligatoires.</p>}
                                        {admission.documents.length === 0 ? <p className="mt-2 text-xs text-slate-500">Aucune pièce déposée.</p> : (
                                            <ul className="mt-3 space-y-2">
                                                {admission.documents.map(document => (
                                                    <li key={document.id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-3 py-2 text-xs">
                                                        <span className="min-w-0 break-all text-slate-700">
                                                            <a href={document.file_url} target="_blank" rel="noopener noreferrer" className="font-semibold text-blue-700 underline">{document.document_type}</a>{document.is_required && <span className="ml-1 text-red-700">(obligatoire à la réception)</span>} · {document.original_name}
                                                        </span>
                                                        <div className="flex items-center gap-2">
                                                            <span className={document.verification_status === 'verified' ? 'font-semibold text-emerald-700' : document.verification_status === 'rejected' ? 'font-semibold text-red-700' : 'font-semibold text-amber-700'}>
                                                                {document.verification_status === 'verified' ? 'Vérifiée' : document.verification_status === 'rejected' ? 'Refusée' : 'À vérifier'}
                                                            </span>
                                                            {canManageAdmissions && !admission.student_id && document.verification_status === 'pending' && (
                                                                <>
                                                                    <button disabled={!document.viewed_by_user} title={!document.viewed_by_user ? 'Ouvrez la pièce avant de la vérifier.' : undefined} onClick={() => router.patch(route('admin.admissions.documents.verify', document.id), { verification_status: 'verified' }, { preserveScroll: true })} className="inline-flex items-center gap-1 rounded-md bg-emerald-700 px-2 py-1 text-white disabled:cursor-not-allowed disabled:opacity-50"><FileCheck2 className="h-3.5 w-3.5" />Vérifier</button>
                                                                    <button disabled={!document.viewed_by_user} title={!document.viewed_by_user ? 'Ouvrez la pièce avant de la vérifier.' : undefined} onClick={() => router.patch(route('admin.admissions.documents.verify', document.id), { verification_status: 'rejected' }, { preserveScroll: true })} className="rounded-md border border-red-200 px-2 py-1 text-red-700 disabled:cursor-not-allowed disabled:opacity-50">Refuser</button>
                                                                </>
                                                            )}
                                                        </div>
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </div>
                                </article>
                            );
                        })}
                    </div>
                </section>
            </div>

            {reviewAdmission && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm" role="presentation" onMouseDown={event => { if (event.target === event.currentTarget) setReviewAdmissionId(null); }}>
                <section role="dialog" aria-modal="true" aria-labelledby="review-admission-title" className="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div className="flex items-start justify-between gap-4 border-b border-slate-100 p-5">
                        <div>
                            <h2 id="review-admission-title" className="text-lg font-semibold text-slate-900">Consulter la candidature</h2>
                            <p className="mt-1 text-sm text-slate-500">{reviewAdmission.candidate_first_name} {reviewAdmission.candidate_last_name}</p>
                        </div>
                        <button type="button" aria-label="Fermer" onClick={() => setReviewAdmissionId(null)} className="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><X className="h-5 w-5" /></button>
                    </div>
                    <div className="space-y-5 p-5">
                        <dl className="grid gap-3 text-sm sm:grid-cols-2">
                            <div><dt className="text-xs text-slate-500">Adresse e-mail</dt><dd className="font-medium text-slate-800">{reviewAdmission.email}</dd></div>
                            <div><dt className="text-xs text-slate-500">Téléphone</dt><dd className="font-medium text-slate-800">{reviewAdmission.phone || 'Non renseigné'}</dd></div>
                            <div><dt className="text-xs text-slate-500">Date de naissance</dt><dd className="font-medium text-slate-800">{reviewAdmission.birth_date || 'Non renseignée'}</dd></div>
                            <div><dt className="text-xs text-slate-500">Lieu de naissance</dt><dd className="font-medium text-slate-800">{reviewAdmission.birth_place || 'Non renseigné'}</dd></div>
                            <div><dt className="text-xs text-slate-500">Filière demandée</dt><dd className="font-medium text-slate-800">{reviewAdmission.program?.name || 'Non renseignée'}</dd></div>
                            <div><dt className="text-xs text-slate-500">Niveau demandé</dt><dd className="font-medium text-slate-800">{reviewAdmission.desired_level || 'Non renseigné'}</dd></div>
                            <div><dt className="text-xs text-slate-500">Statut</dt><dd className="font-medium text-slate-800">{reviewAdmission.status}</dd></div>
                            <div><dt className="text-xs text-slate-500">Examen départemental</dt><dd className="font-medium text-slate-800">{reviewAdmission.department_review_status}</dd></div>
                            {reviewAdmission.department_review_reason && <div className="sm:col-span-2"><dt className="text-xs text-slate-500">Motif départemental</dt><dd className="font-medium text-slate-800">{reviewAdmission.department_review_reason}</dd></div>}
                            {reviewAdmission.decision_reason && <div className="sm:col-span-2"><dt className="text-xs text-slate-500">Motif de la décision</dt><dd className="font-medium text-slate-800">{reviewAdmission.decision_reason}</dd></div>}
                        </dl>
                        <section className="rounded-xl border border-slate-200 p-4">
                            <h3 className="font-semibold text-slate-900">Documents de candidature ({reviewAdmission.documents.length})</h3>
                            {reviewAdmission.documents.length === 0 ? (
                                <p className="mt-2 text-sm text-amber-800">Aucun document n’a été déposé.</p>
                            ) : (
                                <ul className="mt-3 space-y-2">
                                    {reviewAdmission.documents.map(document => (
                                        <li key={document.id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 p-3 text-sm">
                                            <div>
                                                <p className="font-medium text-slate-800">{document.document_type}{document.is_required ? ' · Obligatoire' : ''}</p>
                                                <p className="text-xs text-slate-500">{document.original_name} · {document.verification_status}</p>
                                            </div>
                                            <a href={document.file_url} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-800">
                                                <Eye className="h-3.5 w-3.5" />Ouvrir la pièce
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                        <p role="status" className={`rounded-lg p-3 text-sm ${reviewAdmission.review_complete_by_user ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-900'}`}>
                            {reviewAdmission.review_complete_by_user
                                ? 'Le dossier et toutes les pièces ont été consultés par votre compte.'
                                : 'Pour débloquer la décision, ouvrez toutes les pièces ci-dessus puis actualisez cet état.'}
                        </p>
                    </div>
                    <div className="flex flex-wrap justify-end gap-3 border-t border-slate-100 bg-slate-50 px-5 py-4">
                        <button type="button" onClick={refreshReviewStatus} className="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700">
                            <RefreshCw className="h-4 w-4" />Actualiser l’état de consultation
                        </button>
                        <button type="button" onClick={() => setReviewAdmissionId(null)} className="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white">Fermer</button>
                    </div>
                </section>
            </div>}

            {uploadAdmission && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm" role="presentation" onMouseDown={event => { if (event.target === event.currentTarget) setUploadAdmission(null); }}>
                <form onSubmit={submitUpload} role="dialog" aria-modal="true" aria-labelledby="upload-document-title" className="w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div className="flex items-start justify-between gap-4 border-b border-slate-100 p-5">
                        <div><h2 id="upload-document-title" className="text-lg font-semibold text-slate-900">Ajouter une pièce</h2><p className="mt-1 text-sm text-slate-500">{uploadAdmission.candidate_first_name} {uploadAdmission.candidate_last_name}</p></div>
                        <button type="button" aria-label="Fermer" onClick={() => setUploadAdmission(null)} className="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><X className="h-5 w-5" /></button>
                    </div>
                    <div className="space-y-4 p-5">
                        <label className="block text-sm font-medium text-slate-700">Type de pièce<input required maxLength={100} list="admission-required-documents" value={uploadForm.data.document_type} onChange={event => uploadForm.setData('document_type', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300" />{uploadForm.errors.document_type && <span className="mt-1 block text-xs text-red-600">{uploadForm.errors.document_type}</span>}</label>
                        <datalist id="admission-required-documents">{requiredDocuments.map(document => <option key={document} value={document} />)}</datalist>
                        <label className="block text-sm font-medium text-slate-700">Fichier (PDF ou image, 10 Mo max)<input required type="file" accept=".pdf,.jpg,.jpeg,.png" onChange={event => uploadForm.setData('file', event.target.files?.[0] ?? null)} className="mt-1 block w-full rounded-lg border border-slate-300 p-2 text-sm" />{uploadForm.errors.file && <span className="mt-1 block text-xs text-red-600">{uploadForm.errors.file}</span>}</label>
                    </div>
                    <div className="flex justify-end gap-3 border-t border-slate-100 bg-slate-50 px-5 py-4"><button type="button" onClick={() => setUploadAdmission(null)} disabled={uploadForm.processing} className="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700">Annuler</button><button type="submit" disabled={uploadForm.processing} className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50"><Upload className="h-4 w-4" />{uploadForm.processing ? 'Envoi…' : 'Déposer la pièce'}</button></div>
                </form>
            </div>}

            {decisionModal && (() => {
                const configs = {
                    accepted: { title: 'Admettre le candidat', description: 'Cette décision permettra de convertir ensuite la candidature en inscription étudiant.', icon: CheckCircle2, iconClass: 'bg-emerald-100 text-emerald-700', buttonClass: 'bg-emerald-700 hover:bg-emerald-800', buttonLabel: 'Confirmer l’admission', required: false },
                    approved: { title: 'Valider au niveau du département', description: 'Après validation, le dossier sera transmis à la scolarité pour décision finale.', icon: CheckCircle2, iconClass: 'bg-blue-100 text-blue-700', buttonClass: 'bg-blue-700 hover:bg-blue-800', buttonLabel: 'Valider le dossier', required: false },
                    waiting: { title: 'Mettre la candidature en étude', description: 'La candidature restera en cours d’examen par le service de scolarité.', icon: Clock3, iconClass: 'bg-amber-100 text-amber-700', buttonClass: 'bg-amber-700 hover:bg-amber-800', buttonLabel: 'Mettre en étude', required: false },
                    additional_documents: { title: 'Demander des pièces complémentaires', description: 'Indiquez clairement les pièces ou informations encore attendues.', icon: FilePlus2, iconClass: 'bg-blue-100 text-blue-700', buttonClass: 'bg-blue-700 hover:bg-blue-800', buttonLabel: 'Demander les pièces', required: true },
                    rejected: { title: 'Refuser la candidature', description: 'Un refus est définitif. Ajoutez un motif précis qui sera conservé dans l’historique.', icon: Ban, iconClass: 'bg-red-100 text-red-700', buttonClass: 'bg-red-700 hover:bg-red-800', buttonLabel: 'Confirmer le refus définitif', required: true },
                } as const;
                const config = configs[decisionModal.decision as keyof typeof configs];
                const DecisionIcon = config.icon;

                return <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm" role="presentation" onMouseDown={event => { if (event.target === event.currentTarget) setDecisionModal(null); }}>
                    <form onSubmit={submitDecision} role="dialog" aria-modal="true" aria-labelledby="decision-modal-title" className="w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl">
                        <div className="flex items-start gap-4 border-b border-slate-100 p-5"><div className={`flex h-11 w-11 shrink-0 items-center justify-center rounded-full ${config.iconClass}`}><DecisionIcon className="h-5 w-5" /></div><div className="min-w-0 flex-1"><h2 id="decision-modal-title" className="text-lg font-semibold text-slate-900">{config.title}</h2><p className="mt-1 text-sm text-slate-500">Candidat : {decisionModal.admission.candidate_first_name} {decisionModal.admission.candidate_last_name}</p></div><button type="button" aria-label="Fermer" onClick={() => setDecisionModal(null)} className="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><X className="h-5 w-5" /></button></div>
                        <div className="p-5"><p className="text-sm text-slate-600">{config.description}</p>{decisionError && <p role="alert" className="mt-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">{decisionError}</p>}<label className="mt-4 block text-sm font-medium text-slate-700">Motif de la décision {config.required ? <span className="text-red-600">*</span> : <span className="font-normal text-slate-400">(facultatif)</span>}<textarea autoFocus required={config.required} rows={4} value={decisionReason} onChange={event => setDecisionReason(event.target.value)} placeholder="Expliquez la décision…" className="mt-2 w-full resize-none rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" /></label></div>
                        <div className="flex justify-end gap-3 border-t border-slate-100 bg-slate-50 px-5 py-4"><button type="button" onClick={() => setDecisionModal(null)} disabled={decisionProcessing} className="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50">Annuler</button><button type="submit" disabled={decisionProcessing || (config.required && !decisionReason.trim())} className={`rounded-lg px-4 py-2.5 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50 ${config.buttonClass}`}>{decisionProcessing ? 'Enregistrement…' : config.buttonLabel}</button></div>
                    </form>
                </div>;
            })()}
        </main>
    </AuthenticatedLayout>;
}
