import React, { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { Mail, Phone, GraduationCap, Pencil, FileText, ShieldAlert, Award, CreditCard, CheckCircle2 } from 'lucide-react';
import BackButton from '@/Components/BackButton';
import VerifiedAccountBadge from '@/Components/VerifiedAccountBadge';
import {
    EnrollmentSettlement,
    FinanceFee,
    FinancialSummary,
    FullBalancePaymentEntry,
    PaymentEntry,
    PaymentHistoryList,
    discountTypeLabels,
    feeStatusStyles,
    formatDueDate,
    formatMoney,
} from '@/Components/Finance/FeeOperations';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import StudentGuardiansSection, { GuardianLink } from '@/Components/Admin/StudentGuardiansSection';
interface Student {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    phone?: string;
    gender: string;
    birth_date?: string;
    registration_number: string;
    status: string;
    department?: { name: string; faculty?: { name: string } };
    enrollments?: Array<{ id: number; level: string; status: string; class_id?: number | null; academic_year_id?: number; administrative_status?: string; pedagogical_status?: string; academic_year?: { name: string }; program?: { id: string; name: string; code?: string } }>;
    documents?: Array<{ id: number; document_type: string; title: string; original_name: string; verification_status: string }>;
    sanctions?: Array<{ id: number; sanction_type: string; reason: string; authority: string; imposed_at: string }>;
    certificates?: Array<{ id: number; certificate_type: string; reference_number: string; issued_at: string }>;
    status_events?: Array<{ id: string; event_type: string; from_value?: string | null; to_value?: string | null; reason: string; effective_at: string; actor?: { name: string } }>;
}
interface Props {
    student: Student;
    flash?: { temporaryCredentials?: { email: string; password: string }; success?: string };
    academicYears: Array<{ id: number; name: string; is_current: boolean }>;
    programs: Array<{ id: string; name: string; code: string; department_id: number; department?: { name: string } }>;
    groups: Array<{ id: number; program_id: string; academic_year_id: number; level_code: string; code: string; name: string; capacity: number }>;
    canViewFinance?: boolean;
    canManagePayments?: boolean;
    tuitionSettled: boolean;
    studentFees?: FinanceFee[];
    enrollmentSettlements?: EnrollmentSettlement[];
    financialSummary?: FinancialSummary | null;
    canManageGuardians?: boolean;
    guardianLinks?: GuardianLink[];
    studentIsMinor?: boolean;
}
/**
 * Affiche l’écran qui permet d’inscrire, consulter, modifier et suivre les dossiers étudiants.
 */
export default function ShowStudent({
    student,
    flash,
    academicYears,
    programs,
    groups,
    canViewFinance = false,
    canManagePayments = false,
    tuitionSettled,
    studentFees = [],
    enrollmentSettlements = [],
    financialSummary = null,
    canManageGuardians = false,
    guardianLinks = [],
    studentIsMinor = true,
}: Props) {
    const enrollment = student.enrollments?.[0];
    const [copied, setCopied] = useState(false);
    const [openAction, setOpenAction] = useState<'re-enroll' | 'program' | 'status' | null>(null);
    const temporaryCredentials = flash?.temporaryCredentials;
    const reEnrollment = useForm({ academic_year_id: '', program_id: enrollment?.program?.id ?? '', level: enrollment?.level ?? 'L1', class_id: '', reason: '' });
    const programChange = useForm({ enrollment_id: String(enrollment?.id ?? ''), program_id: enrollment?.program?.id ?? '', class_id: String(enrollment?.class_id ?? ''), reason: '', is_transfer: false });
    const statusChange = useForm({ enrollment_id: String(enrollment?.id ?? ''), status: 'suspended', reason: '' });
    const eligibleGroups = (programId: string, yearId: string, level: string) => groups.filter(group => group.program_id === programId && String(group.academic_year_id) === yearId && group.level_code === level);

    const copyTemporaryPassword = async () => {
        if (!temporaryCredentials) return;
        await navigator.clipboard.writeText(`Identifiant : ${temporaryCredentials.email}\nMot de passe temporaire : ${temporaryCredentials.password}`);
        setCopied(true);
    };

    return (
        <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-[0.14em] text-blue-700">Administration · Scolarité</p><h1 className="mt-1 text-2xl font-bold tracking-tight text-slate-900">Dossier étudiant</h1><p className="mt-1 text-sm text-slate-500">{student.first_name} {student.last_name} · {student.registration_number}</p></div>}>
            <Head title={`Étudiant ${student.registration_number}`} />
            <main className="mx-auto min-h-screen max-w-4xl space-y-6 bg-slate-50 p-6">
                <BackButton href={route('admin.students.index')} label="Retour à la liste des étudiants" />
                {flash?.success && <p role="status" className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{flash.success}</p>}
                {temporaryCredentials && (
                    <section className="rounded-xl border border-amber-300 bg-amber-50 p-5" role="alert">
                        <h2 className="font-semibold text-amber-950">Compte portail créé — identifiants temporaires</h2>
                        <p className="mt-1 text-sm text-amber-900">Remettez ces identifiants à l’étudiant maintenant. Le mot de passe ne sera plus affiché après avoir quitté ou actualisé cette page.</p>
                        <dl className="mt-3 grid gap-2 text-sm sm:grid-cols-2"><div><dt className="text-amber-800">Identifiant</dt><dd className="font-medium text-slate-900">{temporaryCredentials.email}</dd></div><div><dt className="text-amber-800">Mot de passe temporaire</dt><dd className="select-all font-mono font-semibold text-slate-900">{temporaryCredentials.password}</dd></div></dl>
                        <button type="button" onClick={copyTemporaryPassword} className="mt-3 rounded-lg bg-amber-900 px-3 py-2 text-sm font-medium text-white">{copied ? 'Identifiants copiés' : 'Copier les identifiants'}</button>
                    </section>
                )}
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div className="flex flex-wrap items-start justify-between gap-4 border-b pb-5">
                        <div>
                            <p className="font-mono text-sm text-slate-500">{student.registration_number}</p>
                            <h1 className="mt-1 flex items-center gap-2 text-2xl font-bold text-slate-800">
                                <VerifiedAccountBadge verified={tuitionSettled} label="Scolarité soldée" />
                                {student.first_name} {student.last_name}
                            </h1>
                            <div className="mt-2 flex flex-wrap items-center gap-2">
                                <p className={`inline-flex rounded-full px-3 py-1 text-xs font-medium ${student.status === 'archived' ? 'bg-slate-100 text-slate-700' : 'bg-emerald-50 text-emerald-700'}`}>{student.status === 'archived' ? 'Archivé' : student.status}</p>
                                {canViewFinance && financialSummary && financialSummary.fees_count > 0 && financialSummary.total_balance <= 0 && (
                                    <span className="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">
                                        <CheckCircle2 className="h-3.5 w-3.5" />
                                        Tout payé · Scolarité soldée
                                    </span>
                                )}
                            </div>
                        </div>
                        <Link href={route('admin.students.edit', student.id)} className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white"><Pencil className="h-4 w-4" />Modifier le dossier</Link>
                        <div className="space-y-2 text-sm text-slate-600"><p className="flex items-center gap-2"><Mail className="h-4 w-4" />{student.email}</p><p className="flex items-center gap-2"><Phone className="h-4 w-4" />{student.phone || 'Téléphone non renseigné'}</p></div>
                    </div>
                    <div className="grid gap-6 pt-5 sm:grid-cols-2">
                        <div><h2 className="mb-3 text-sm font-semibold uppercase text-slate-500">Informations personnelles</h2><dl className="space-y-2 text-sm"><div className="flex justify-between gap-4"><dt className="text-slate-500">Date de naissance</dt><dd>{student.birth_date ? new Date(student.birth_date).toLocaleDateString('fr-FR') : '—'}</dd></div><div className="flex justify-between gap-4"><dt className="text-slate-500">Genre</dt><dd>{student.gender === 'M' ? 'Masculin' : 'Féminin'}</dd></div></dl></div>
                        <div><h2 className="mb-3 inline-flex items-center gap-2 text-sm font-semibold uppercase text-slate-500"><GraduationCap className="h-4 w-4" />Inscription académique</h2><dl className="space-y-2 text-sm"><div className="flex justify-between gap-4"><dt className="text-slate-500">Faculté</dt><dd>{student.department?.faculty?.name ?? '—'}</dd></div><div className="flex justify-between gap-4"><dt className="text-slate-500">Département</dt><dd>{student.department?.name ?? '—'}</dd></div><div className="flex justify-between gap-4"><dt className="text-slate-500">Filière</dt><dd>{enrollment?.program?.name ?? '—'}</dd></div><div className="flex justify-between gap-4"><dt className="text-slate-500">Niveau</dt><dd>{enrollment?.level ?? '—'}</dd></div><div className="flex justify-between gap-4"><dt className="text-slate-500">Année</dt><dd>{enrollment?.academic_year?.name ?? '—'}</dd></div></dl></div>
                        <div><h2 className="mb-3 text-sm font-semibold uppercase text-slate-500">Statut des inscriptions</h2><dl className="space-y-2 text-sm"><div className="flex justify-between gap-4"><dt className="text-slate-500">Administrative</dt><dd>{enrollment?.administrative_status ?? 'pending'}</dd></div><div className="flex justify-between gap-4"><dt className="text-slate-500">Pédagogique</dt><dd>{enrollment?.pedagogical_status ?? 'pending'}</dd></div></dl></div>
                    </div>
                </section>
                {enrollment && <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div className="flex flex-wrap items-start justify-between gap-4"><div><p className="text-xs font-semibold uppercase tracking-[0.14em] text-blue-700">Scolarité</p><h2 className="mt-1 text-lg font-bold text-slate-900">Parcours académique</h2><p className="mt-1 text-sm text-slate-500">Toute décision exige un motif et reste visible dans l’historique du dossier.</p></div><div className="flex flex-wrap gap-2"><button type="button" onClick={() => setOpenAction(openAction === 're-enroll' ? null : 're-enroll')} className="rounded-lg border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700">Réinscrire</button><button type="button" onClick={() => setOpenAction(openAction === 'program' ? null : 'program')} className="rounded-lg border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700">Changer de filière</button><button type="button" onClick={() => setOpenAction(openAction === 'status' ? null : 'status')} className="rounded-lg border border-amber-200 px-3 py-2 text-sm font-semibold text-amber-800">Statut</button></div></div>

                    {openAction === 're-enroll' && <form onSubmit={(event) => { event.preventDefault(); reEnrollment.post(route('admin.students.re-enroll', student.id), { preserveScroll: true, onSuccess: () => setOpenAction(null) }); }} className="mt-5 grid gap-4 rounded-xl border border-blue-100 bg-blue-50/50 p-4 md:grid-cols-2"><h3 className="md:col-span-2 font-semibold text-slate-900">Nouvelle réinscription annuelle</h3>{Object.keys(reEnrollment.errors).length > 0 && <p role="alert" className="md:col-span-2 rounded-lg bg-red-50 p-3 text-sm text-red-800">{Object.values(reEnrollment.errors)[0]}</p>}<label className="text-sm font-medium text-slate-700">Année universitaire<select value={reEnrollment.data.academic_year_id} onChange={event => reEnrollment.setData('academic_year_id', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm"><option value="">Sélectionner</option>{academicYears.filter(year => String(year.id) !== String(enrollment.academic_year_id)).map(year => <option key={year.id} value={year.id}>{year.name}{year.is_current ? ' · en cours' : ''}</option>)}</select>{reEnrollment.errors.academic_year_id && <span className="text-xs text-red-700">{reEnrollment.errors.academic_year_id}</span>}</label><label className="text-sm font-medium text-slate-700">Filière<select value={reEnrollment.data.program_id} onChange={event => { reEnrollment.setData('program_id', event.target.value); reEnrollment.setData('class_id', ''); }} className="mt-1 w-full rounded-lg border-slate-300 text-sm"><option value="">Sélectionner</option>{programs.map(program => <option key={program.id} value={program.id}>{program.code} — {program.name}</option>)}</select></label><label className="text-sm font-medium text-slate-700">Niveau<input value={reEnrollment.data.level} onChange={event => { reEnrollment.setData('level', event.target.value.toUpperCase()); reEnrollment.setData('class_id', ''); }} placeholder="Ex. L2" className="mt-1 w-full rounded-lg border-slate-300 text-sm" /></label><label className="text-sm font-medium text-slate-700">Groupe (facultatif)<select value={reEnrollment.data.class_id} onChange={event => reEnrollment.setData('class_id', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm"><option value="">Aucun groupe</option>{eligibleGroups(reEnrollment.data.program_id, reEnrollment.data.academic_year_id, reEnrollment.data.level).map(group => <option key={group.id} value={group.id}>{group.code} — {group.name}</option>)}</select></label><label className="md:col-span-2 text-sm font-medium text-slate-700">Motif<textarea required value={reEnrollment.data.reason} onChange={event => reEnrollment.setData('reason', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm" rows={3} placeholder="Ex. Passage validé en niveau supérieur" /></label><div className="md:col-span-2 flex justify-end gap-2"><button type="button" onClick={() => setOpenAction(null)} className="rounded-lg px-3 py-2 text-sm font-medium text-slate-600">Annuler</button><button disabled={reEnrollment.processing} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{reEnrollment.processing ? 'Création…' : 'Créer la réinscription'}</button></div></form>}

                    {openAction === 'program' && <form onSubmit={(event) => { event.preventDefault(); programChange.post(route('admin.students.change-program', student.id), { preserveScroll: true, onSuccess: () => setOpenAction(null) }); }} className="mt-5 grid gap-4 rounded-xl border border-blue-100 bg-blue-50/50 p-4 md:grid-cols-2"><h3 className="md:col-span-2 font-semibold text-slate-900">Changement de filière ou transfert interne</h3>{Object.keys(programChange.errors).length > 0 && <p role="alert" className="md:col-span-2 rounded-lg bg-red-50 p-3 text-sm text-red-800">{Object.values(programChange.errors)[0]}</p>}<label className="text-sm font-medium text-slate-700">Nouvelle filière<select value={programChange.data.program_id} onChange={event => { programChange.setData('program_id', event.target.value); programChange.setData('class_id', ''); }} className="mt-1 w-full rounded-lg border-slate-300 text-sm">{programs.map(program => <option key={program.id} value={program.id}>{program.code} — {program.name}</option>)}</select></label><label className="text-sm font-medium text-slate-700">Groupe (facultatif)<select value={programChange.data.class_id} onChange={event => programChange.setData('class_id', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm"><option value="">Aucun groupe</option>{eligibleGroups(programChange.data.program_id, String(enrollment.academic_year_id ?? ''), enrollment.level).map(group => <option key={group.id} value={group.id}>{group.code} — {group.name}</option>)}</select></label><label className="md:col-span-2 flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" checked={programChange.data.is_transfer} onChange={event => programChange.setData('is_transfer', event.target.checked)} />Enregistrer cette opération comme un transfert interne</label><label className="md:col-span-2 text-sm font-medium text-slate-700">Motif<textarea required value={programChange.data.reason} onChange={event => programChange.setData('reason', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm" rows={3} placeholder="Motif administratif validé" /></label><div className="md:col-span-2 flex justify-end gap-2"><button type="button" onClick={() => setOpenAction(null)} className="rounded-lg px-3 py-2 text-sm font-medium text-slate-600">Annuler</button><button disabled={programChange.processing} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{programChange.processing ? 'Enregistrement…' : 'Valider la modification'}</button></div></form>}

                    {openAction === 'status' && <form onSubmit={(event) => { event.preventDefault(); statusChange.post(route('admin.students.change-status', student.id), { preserveScroll: true, onSuccess: () => setOpenAction(null) }); }} className="mt-5 grid gap-4 rounded-xl border border-amber-100 bg-amber-50/50 p-4 md:grid-cols-2"><h3 className="md:col-span-2 font-semibold text-slate-900">Suspension, abandon, exclusion ou reprise</h3>{Object.keys(statusChange.errors).length > 0 && <p role="alert" className="md:col-span-2 rounded-lg bg-red-50 p-3 text-sm text-red-800">{Object.values(statusChange.errors)[0]}</p>}<label className="text-sm font-medium text-slate-700">Décision<select value={statusChange.data.status} onChange={event => statusChange.setData('status', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm"><option value="suspended">Suspendre</option><option value="abandoned">Abandon</option><option value="excluded">Exclusion</option><option value="active">Réactiver</option></select></label><div className="rounded-lg bg-white p-3 text-xs text-slate-600">L’abandon et l’exclusion annulent l’inscription courante et désactivent le compte portail.</div><label className="md:col-span-2 text-sm font-medium text-slate-700">Motif<textarea required value={statusChange.data.reason} onChange={event => statusChange.setData('reason', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm" rows={3} placeholder="Décision, référence ou justification" /></label><div className="md:col-span-2 flex justify-end gap-2"><button type="button" onClick={() => setOpenAction(null)} className="rounded-lg px-3 py-2 text-sm font-medium text-slate-600">Annuler</button><button disabled={statusChange.processing} className="rounded-lg bg-amber-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{statusChange.processing ? 'Enregistrement…' : 'Valider la décision'}</button></div></form>}
                </section>}
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm"><h2 className="font-semibold text-slate-900">Historique du parcours</h2>{student.status_events && student.status_events.length > 0 ? <ol className="mt-4 space-y-3 border-l border-slate-200 pl-4">{student.status_events.map(event => <li key={event.id}><p className="text-sm font-medium text-slate-900">{event.event_type.replaceAll('_', ' ')}{event.from_value || event.to_value ? ` : ${event.from_value ?? '—'} → ${event.to_value ?? '—'}` : ''}</p><p className="text-sm text-slate-600">{event.reason}</p><p className="mt-1 text-xs text-slate-500">{new Date(event.effective_at).toLocaleString('fr-FR')} · {event.actor?.name ?? 'Administration'}</p></li>)}</ol> : <p className="mt-2 text-sm text-slate-500">Aucune décision de parcours n’a encore été enregistrée.</p>}</section>
                {canViewFinance && (
                    <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                        <div className="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p className="text-xs font-semibold uppercase tracking-[0.14em] text-blue-700">Finance · Scolarité</p>
                                <h2 className="mt-1 flex items-center gap-2 text-lg font-bold text-slate-900">
                                    <CreditCard className="h-5 w-5 text-blue-700" />
                                    Situation financière
                                </h2>
                            </div>
                            <Link
                                href={route('admin.finance.index', { search: student.registration_number })}
                                className="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Ouvrir dans Frais et règlements
                            </Link>
                        </div>
                        {financialSummary && (
                            <div className="mt-4 grid gap-3 sm:grid-cols-4">
                                <div className="rounded-xl bg-slate-50 p-3">
                                    <p className="text-xs text-slate-500">Net dû</p>
                                    <p className="mt-1 font-bold text-slate-900">{formatMoney(financialSummary.total_net_amount)}</p>
                                </div>
                                <div className="rounded-xl bg-slate-50 p-3">
                                    <p className="text-xs text-slate-500">Remises / bourses</p>
                                    <p className="mt-1 font-semibold text-indigo-700">{formatMoney(financialSummary.total_discount_amount)}</p>
                                </div>
                                <div className="rounded-xl bg-slate-50 p-3">
                                    <p className="text-xs text-slate-500">Déjà payé</p>
                                    <p className="mt-1 font-semibold text-emerald-700">{formatMoney(financialSummary.total_paid_amount)}</p>
                                </div>
                                <div className="rounded-xl bg-slate-50 p-3">
                                    <p className="text-xs text-slate-500">Solde restant</p>
                                    <p className={`mt-1 font-bold ${financialSummary.overdue_count > 0 ? 'text-red-700' : 'text-slate-900'}`}>
                                        {formatMoney(financialSummary.total_balance)}
                                    </p>
                                </div>
                            </div>
                        )}
                        {financialSummary && financialSummary.fees_count > 0 && financialSummary.total_balance <= 0 && (
                            <div role="status" className="mt-4 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                                <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0 text-emerald-700" />
                                <div>
                                    <p className="font-bold">Tout payé — Scolarité entièrement soldée</p>
                                    <p className="mt-0.5 text-xs text-emerald-800">
                                        Toutes les échéances de cet étudiant sont réglées. Aucun nouveau paiement ne peut être ajouté.
                                    </p>
                                </div>
                            </div>
                        )}
                        {enrollmentSettlements.length > 0 && (
                            <div className="mt-4 space-y-2 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                                <p className="text-xs font-semibold uppercase tracking-wide text-slate-700">
                                    Situation et règlement global par inscription
                                </p>
                                {enrollmentSettlements.map(settlement => (
                                    settlement.all_paid ? (
                                        <div key={settlement.enrollment_id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-white px-3 py-2 text-xs">
                                            <span className="font-medium text-slate-800">
                                                {settlement.academic_year ?? 'Inscription'}
                                                {settlement.program_code ? ` · ${settlement.program_code}` : ''}
                                            </span>
                                            <span className="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 font-bold text-emerald-800">
                                                <CheckCircle2 className="h-3.5 w-3.5" />
                                                Tout payé (Soldé)
                                            </span>
                                        </div>
                                    ) : (
                                        canManagePayments && <FullBalancePaymentEntry key={settlement.enrollment_id} settlement={settlement} />
                                    )
                                ))}
                            </div>
                        )}
                        {studentFees.length === 0 ? (
                            <p className="mt-4 text-sm text-slate-500">Aucun frais enregistré pour cet étudiant.</p>
                        ) : (
                            <div className="mt-4 space-y-3">
                                {studentFees.map(fee => {
                                    const discountAmount = Number(fee.discount_amount || 0);
                                    return (
                                        <article key={fee.id} className="rounded-xl border border-slate-200 p-4">
                                            <div className="flex flex-wrap items-start justify-between gap-3">
                                                <div>
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <h3 className="font-semibold text-slate-900">{fee.title}</h3>
                                                        <span className={`inline-flex rounded-full px-2 py-0.5 text-xs font-semibold ${feeStatusStyles[fee.computed_status][1]}`}>
                                                            {feeStatusStyles[fee.computed_status][0]}
                                                        </span>
                                                    </div>
                                                    <p className="mt-1 text-xs text-slate-500">
                                                        {fee.academic_year ?? '—'} {fee.program_code ? `· ${fee.program_code}` : ''} · Échéance : {formatDueDate(fee.due_date)}
                                                    </p>
                                                    {discountAmount > 0 && (
                                                        <p className="mt-1 text-xs text-indigo-700">
                                                            {discountTypeLabels[fee.discount_type ?? 'discount'] ?? 'Remise'} : -{formatMoney(discountAmount)}
                                                            {fee.discount_reason ? ` (${fee.discount_reason})` : ''}
                                                        </p>
                                                    )}
                                                </div>
                                                <div className="text-right text-sm">
                                                    <p className="font-bold text-slate-900">Solde : {formatMoney(fee.balance)}</p>
                                                    <p className="text-xs text-slate-500">
                                                        Net {formatMoney(fee.net_amount)} · Payé {formatMoney(fee.paid_amount)}
                                                    </p>
                                                </div>
                                            </div>
                                            <div className="mt-3 border-t border-slate-100 pt-3">
                                                {Number(fee.balance) <= 0 ? (
                                                    <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                                        <CheckCircle2 className="h-3.5 w-3.5" />
                                                        Échéance soldée
                                                    </span>
                                                ) : canManagePayments && (
                                                    <PaymentEntry fee={fee} />
                                                )}
                                                <PaymentHistoryList payments={fee.payments} canManagePayments={canManagePayments} />
                                            </div>
                                        </article>
                                    );
                                })}
                            </div>
                        )}
                    </section>
                )}
                {canManageGuardians && <StudentGuardiansSection studentId={student.id} links={guardianLinks} studentIsMinor={studentIsMinor} />}
                <section className="grid gap-4 md:grid-cols-3">
                    <article className="rounded-xl border border-slate-200 bg-white p-5"><h2 className="flex items-center gap-2 font-semibold text-slate-900"><FileText className="h-4 w-4 text-blue-700" />Pièces du dossier</h2>{student.documents?.length ? <ul className="mt-3 space-y-2 text-sm">{student.documents.map(document => <li key={document.id} className="flex justify-between gap-3"><span>{document.title}</span><span className="text-slate-500">{document.verification_status}</span></li>)}</ul> : <p className="mt-3 text-sm text-slate-500">Aucune pièce enregistrée.</p>}</article>
                    <article className="rounded-xl border border-slate-200 bg-white p-5"><h2 className="flex items-center gap-2 font-semibold text-slate-900"><ShieldAlert className="h-4 w-4 text-red-700" />Sanctions disciplinaires</h2>{student.sanctions?.length ? <ul className="mt-3 space-y-2 text-sm">{student.sanctions.map(sanction => <li key={sanction.id}><p className="font-medium">{sanction.sanction_type}</p><p className="text-xs text-slate-500">{sanction.authority} · {sanction.imposed_at}</p></li>)}</ul> : <p className="mt-3 text-sm text-slate-500">Aucune sanction enregistrée.</p>}</article>
                    <article className="rounded-xl border border-slate-200 bg-white p-5"><h2 className="flex items-center gap-2 font-semibold text-slate-900"><Award className="h-4 w-4 text-amber-700" />Diplômes et attestations</h2>{student.certificates?.length ? <ul className="mt-3 space-y-2 text-sm">{student.certificates.map(certificate => <li key={certificate.id}><p className="font-medium">{certificate.certificate_type}</p><p className="text-xs text-slate-500">{certificate.reference_number}</p></li>)}</ul> : <p className="mt-3 text-sm text-slate-500">Aucun acte enregistré.</p>}</article>
                </section>
            </main>
        </AuthenticatedLayout>
    );
}
