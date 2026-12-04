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
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, ChevronDown, RotateCcw, Search } from 'lucide-react';
import { FormEvent, useState } from 'react';
type Paginated<T> = { data: T[]; links: Array<{ url: string | null; label: string; active: boolean }> };
type FinanceApproval = {
    id: number;
    operation_type: 'payment_cancel' | 'payment_refund' | 'manual_discount';
    status: 'pending' | 'approved' | 'rejected';
    target_id: number | null;
    requested_by: number;
    reason: string | null;
    payload: {
        reason?: string;
        refund_reference?: string;
        manual_discounts?: Array<{
            student_fee_id: number;
            discount_amount: string;
            discount_type: string;
            discount_reason: string;
        }>;
    };
    can_approve: boolean;
    decision_note: string | null;
    executed_at: string | null;
    requester?: { name: string } | null;
    reviewer?: { name: string } | null;
};
const financeOperationLabels: Record<FinanceApproval['operation_type'], string> = {
    payment_cancel: 'Annulation de paiement',
    payment_refund: 'Remboursement de paiement',
    manual_discount: 'Remise manuelle',
};
type AcademicYearOption = { id: number; name: string; is_current: boolean };
type ProgramOption = { id: string; code: string; name: string };
type FinanceFilters = {
    search?: string;
    status?: string;
    academic_year_id?: string;
    fee_type?: string;
    program_id?: string;
};

type EnrollmentGroup = {
    key: string;
    student?: { id: number; registration_number: string; first_name: string; last_name: string; email: string };
    academicYear?: string;
    programCode?: string | null;
    settlement?: EnrollmentSettlement | null;
    fees: FinanceFee[];
};
/**
 * Regroupe les frais par inscription afin d’afficher les soldes et opérations cohérents.
 */

function groupFeesByEnrollment(fees: FinanceFee[]): EnrollmentGroup[] {
    const groups: EnrollmentGroup[] = [];
    const byKey = new Map<string, EnrollmentGroup>();

    for (const fee of fees) {
        const key = String(fee.enrollment_settlement?.enrollment_id ?? `fee-${fee.id}`);
        let group = byKey.get(key);
        if (!group) {
            group = {
                key,
                student: fee.enrollment?.student,
                academicYear: fee.enrollment?.academic_year.name,
                programCode: fee.enrollment?.program?.code,
                settlement: fee.enrollment_settlement,
                fees: [],
            };
            byKey.set(key, group);
            groups.push(group);
        }
        group.fees.push(fee);
    }

    return groups;
}

function FinanceApprovalCard({ approval }: { approval: FinanceApproval }) {
    const { data, setData, post, processing, errors } = useForm({ decision_note: '' });
    const statusLabel = approval.status === 'pending'
        ? 'En attente'
        : approval.status === 'rejected'
            ? 'Refusée'
            : approval.operation_type === 'manual_discount' && !approval.executed_at
                ? 'Approuvée · règlement à effectuer'
                : 'Approuvée et exécutée';

    const approve = () => {
        router.post(route('admin.finance.approvals.approve', approval.id), {}, { preserveScroll: true });
    };

    const reject = (event: FormEvent) => {
        event.preventDefault();
        post(route('admin.finance.approvals.reject', approval.id), { preserveScroll: true });
    };

    return (
        <article className="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h3 className="font-semibold text-slate-900">{financeOperationLabels[approval.operation_type]}</h3>
                    <p className="mt-1 text-xs text-slate-500">
                        Demande #{approval.id} · par {approval.requester?.name ?? 'Compte supprimé'}
                        {approval.target_id ? ` · dossier lié #${approval.target_id}` : ''}
                    </p>
                </div>
                <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${approval.status === 'pending' ? 'bg-amber-100 text-amber-800' : approval.status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800'}`}>
                    {statusLabel}
                </span>
            </div>
            {approval.reason && <p className="text-sm text-slate-700">Motif : {approval.reason}</p>}
            {approval.payload.refund_reference && <p className="text-xs text-slate-600">Référence de remboursement : {approval.payload.refund_reference}</p>}
            {approval.payload.manual_discounts && (
                <ul className="space-y-1 rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
                    {approval.payload.manual_discounts.map(adjustment => (
                        <li key={adjustment.student_fee_id}>
                            Frais #{adjustment.student_fee_id} · {formatMoney(adjustment.discount_amount)} · {adjustment.discount_type} · {adjustment.discount_reason}
                        </li>
                    ))}
                </ul>
            )}
            {approval.decision_note && <p className="text-xs text-slate-600">Note de décision : {approval.decision_note}</p>}
            {approval.operation_type === 'manual_discount' && approval.status === 'approved' && !approval.executed_at && (
                <p className="text-xs text-blue-700">La personne qui a soumis la demande doit ressaisir les mêmes ajustements dans le règlement intégral pour les appliquer.</p>
            )}
            {approval.can_approve && (
                <div className="grid gap-2 border-t border-slate-100 pt-3 sm:grid-cols-[auto_1fr]">
                    <button type="button" onClick={approve} disabled={processing} className="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white disabled:opacity-50">
                        Approuver
                    </button>
                    <form onSubmit={reject} className="flex flex-wrap gap-2">
                        <input
                            required
                            minLength={3}
                            maxLength={500}
                            value={data.decision_note}
                            onChange={event => setData('decision_note', event.target.value)}
                            placeholder="Motif du refus"
                            aria-label="Motif du refus"
                            className="min-w-[220px] flex-1 rounded-lg border-slate-300 text-xs"
                        />
                        {errors.decision_note && <span className="w-full text-xs text-red-600">{errors.decision_note}</span>}
                        <button disabled={processing} className="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-700 disabled:opacity-50">
                            Refuser
                        </button>
                    </form>
                </div>
            )}
        </article>
    );
}

/**
 * Présente les frais d’une inscription et les actions autorisées de paiement ou d’annulation.
 */
function FeeCard({ fee, canManagePayments }: { fee: FinanceFee; canManagePayments: boolean }) {
    const discountAmount = Number(fee.discount_amount || 0);
    const isSettled = Number(fee.balance) <= 0;

    return (
        <article className="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
            <div>
                <p className="font-medium text-slate-800">{fee.title}</p>
                {fee.installment_number && <p className="text-xs text-slate-500">Tranche {fee.installment_number} sur 3</p>}
                {discountAmount > 0 && (
                    <p className="mt-1 text-xs text-indigo-700">
                        {discountTypeLabels[fee.discount_type ?? 'discount'] ?? 'Remise'} : -{formatMoney(discountAmount)}
                        {fee.discount_reason ? ` (${fee.discount_reason})` : ''}
                    </p>
                )}
            </div>
            <dl className="grid grid-cols-2 gap-3 text-sm">
                <div>
                    <dt className="text-xs text-slate-500">Date limite</dt>
                    <dd className="mt-1 font-medium">{formatDueDate(fee.due_date)}</dd>
                </div>
                <div>
                    <dt className="text-xs text-slate-500">Montant net dû</dt>
                    <dd className="mt-1 font-medium">
                        {formatMoney(fee.net_amount)}
                        {discountAmount > 0 && <span className="ml-1 text-xs text-slate-400 line-through">{formatMoney(fee.amount)}</span>}
                    </dd>
                </div>
                <div>
                    <dt className="text-xs text-slate-500">Déjà payé</dt>
                    <dd className="mt-1 font-medium text-emerald-700">{formatMoney(fee.paid_amount)}</dd>
                </div>
                <div>
                    <dt className="text-xs text-slate-500">Solde restant</dt>
                    <dd className="mt-1 font-bold">
                        {formatMoney(fee.balance)}{' '}
                        <span className={`inline-flex rounded-full px-2 py-0.5 text-xs font-semibold ${feeStatusStyles[fee.computed_status][1]}`}>
                            {feeStatusStyles[fee.computed_status][0]}
                        </span>
                    </dd>
                </div>
            </dl>
            <div className="border-t border-slate-100 pt-3">
                {isSettled ? (
                    <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                        <CheckCircle2 className="h-3.5 w-3.5" />
                        Échéance soldée
                    </span>
                ) : canManagePayments ? (
                    <PaymentEntry fee={fee} />
                ) : (
                    <span className="text-sm text-slate-500">Consultation uniquement</span>
                )}
                <PaymentHistoryList payments={fee.payments} canManagePayments={canManagePayments} />
            </div>
        </article>
    );
}
/**
 * Affiche l’écran qui présente les opérations financières, paiements, soldes et reçus.
 */
export default function FinanceAdminIndex({
    fees,
    summary,
    filters,
    academicYears = [],
    programs = [],
    canManagePayments,
    operationApprovals = [],
}: {
    fees: Paginated<FinanceFee>;
    summary?: FinancialSummary;
    filters: FinanceFilters;
    academicYears?: AcademicYearOption[];
    programs?: ProgramOption[];
    canManagePayments: boolean;
    operationApprovals?: FinanceApproval[];
}) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [academicYearId, setAcademicYearId] = useState(filters.academic_year_id ?? '');
    const [feeType, setFeeType] = useState(filters.fee_type ?? '');
    const [programId, setProgramId] = useState(filters.program_id ?? '');
    const buildQueryParams = () => {
        const params: Record<string, string> = {};
        if (search.trim()) params.search = search.trim();
        if (status) params.status = status;
        if (academicYearId) params.academic_year_id = academicYearId;
        if (feeType) params.fee_type = feeType;
        if (programId) params.program_id = programId;
        return params;
    };

    const applyFilters = (event: FormEvent) => {
        event.preventDefault();
        router.get(route('admin.finance.index'), buildQueryParams(), { preserveState: true });
    };

    const resetFilters = () => {
        setSearch('');
        setStatus('');
        setAcademicYearId('');
        setFeeType('');
        setProgramId('');
        router.get(route('admin.finance.index'));
    };

    const enrollmentGroups = groupFeesByEnrollment(fees.data);

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="min-w-0">
                        <p className="text-xs font-semibold tracking-widest text-blue-700 uppercase">
                            Administration · {canManagePayments ? 'Finance et scolarité' : 'Consultation financière'}
                        </p>
                        <h1 className="mt-1 text-2xl font-bold text-slate-900">Frais et règlements</h1>
                        <p className="mt-1 text-sm text-slate-500">Suivez les frais d’inscription, les échéances, les remises et les reçus.</p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Link
                            href={route('admin.students.index')}
                            className="inline-flex self-start shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 sm:self-auto"
                        >
                            <ArrowLeft className="h-4 w-4" />
                            Étudiants
                        </Link>
                    </div>
                </div>
            }
        >
            <Head title="Frais et règlements" />
            <main className="min-h-screen bg-slate-50 p-4 sm:p-7">
                <div className="mx-auto max-w-7xl space-y-5">
                    <section className="rounded-2xl bg-gradient-to-r from-slate-950 to-blue-800 p-6 text-white">
                        <h2 className="text-xl font-bold">Suivi des échéances et encaissements</h2>
                        <p className="mt-1 max-w-3xl text-sm text-blue-100">
                            {canManagePayments
                                ? 'Les frais sont créés à l’inscription et à la réinscription. Enregistrez les paiements, appliquez les remises ou bourses, éditez les reçus numérotés et tracez toute annulation ou remboursement.'
                                : 'Consultez les frais, les soldes, les remises et les reçus enregistrés. Votre rôle ne permet pas de modifier les règlements.'}
                        </p>
                    </section>

                    {summary && (
                        <section className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Synthèse financière">
                            <article className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <p className="text-xs font-medium uppercase tracking-wide text-slate-500">Montant net attendu</p>
                                <p className="mt-2 text-2xl font-bold text-slate-900">{formatMoney(summary.total_net_amount)}</p>
                                <p className="mt-1 text-xs text-slate-500">
                                    {summary.fees_count} échéance(s)
                                    {summary.total_discount_amount > 0 ? ` · ${formatMoney(summary.total_discount_amount)} de remises` : ''}
                                </p>
                            </article>
                            <article className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <p className="text-xs font-medium uppercase tracking-wide text-slate-500">Total encaissé</p>
                                <p className="mt-2 text-2xl font-bold text-emerald-700">{formatMoney(summary.total_paid_amount)}</p>
                                <p className="mt-1 text-xs text-slate-500">Paiements confirmés</p>
                            </article>
                            <article className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <p className="text-xs font-medium uppercase tracking-wide text-slate-500">Solde restant</p>
                                <p className="mt-2 text-2xl font-bold text-slate-900">{formatMoney(summary.total_balance)}</p>
                                <p className="mt-1 text-xs text-slate-500">Reste à recouvrer sur la sélection</p>
                            </article>
                            <article className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <p className="text-xs font-medium uppercase tracking-wide text-slate-500">Échéances en retard</p>
                                <p className={`mt-2 text-2xl font-bold ${summary.overdue_count > 0 ? 'text-red-700' : 'text-slate-900'}`}>
                                    {summary.overdue_count}
                                </p>
                                <p className="mt-1 text-xs text-slate-500">Montant en retard : {formatMoney(summary.overdue_balance)}</p>
                            </article>
                        </section>
                    )}

                    {operationApprovals.length > 0 && (
                        <section className="space-y-3 rounded-2xl border border-indigo-200 bg-indigo-50 p-5 shadow-sm" aria-label="Approbations financières">
                            <div>
                                <h2 className="text-lg font-bold text-slate-900">Approbations financières</h2>
                                <p className="mt-1 text-sm text-slate-600">Les annulations, remboursements et remises manuelles nécessitent une décision distincte. L’auteur ne peut pas approuver sa propre demande.</p>
                            </div>
                            <div className="space-y-2">
                                {operationApprovals.map(approval => <FinanceApprovalCard key={approval.id} approval={approval} />)}
                            </div>
                        </section>
                    )}

                    <form onSubmit={applyFilters} className="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-6">
                        <div className="relative min-w-0 sm:col-span-2">
                            <Search className="absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                            <input
                                value={search}
                                onChange={e => setSearch(e.target.value)}
                                placeholder="Étudiant, matricule, référence ou n° de reçu"
                                className="w-full rounded-lg border-slate-300 pl-9 text-sm"
                            />
                        </div>
                        <select value={status} onChange={e => setStatus(e.target.value)} className="rounded-lg border-slate-300 text-sm" aria-label="Filtrer par statut">
                            <option value="">Tous les statuts</option>
                            <option value="due">À payer</option>
                            <option value="partial">Partiel</option>
                            <option value="overdue">En retard</option>
                            <option value="paid">Soldé</option>
                        </select>
                        <select value={academicYearId} onChange={e => setAcademicYearId(e.target.value)} className="rounded-lg border-slate-300 text-sm" aria-label="Filtrer par année universitaire">
                            <option value="">Toutes les années</option>
                            {academicYears.map(year => (
                                <option key={year.id} value={year.id}>
                                    {year.name}
                                    {year.is_current ? ' (en cours)' : ''}
                                </option>
                            ))}
                        </select>
                        <select value={feeType} onChange={e => setFeeType(e.target.value)} className="rounded-lg border-slate-300 text-sm" aria-label="Filtrer par type de frais">
                            <option value="">Tous les types</option>
                            <option value="registration">Inscription / réinscription</option>
                            <option value="tuition">Scolarité</option>
                            <option value="other">Autre</option>
                        </select>
                        <select value={programId} onChange={e => setProgramId(e.target.value)} className="rounded-lg border-slate-300 text-sm" aria-label="Filtrer par filière">
                            <option value="">Toutes les filières</option>
                            {programs.map(program => (
                                <option key={program.id} value={program.id}>
                                    {program.code} — {program.name}
                                </option>
                            ))}
                        </select>
                        <div className="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-6">
                            <button className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                                Filtrer
                            </button>
                            <button
                                type="button"
                                onClick={resetFilters}
                                className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
                            >
                                <RotateCcw className="h-4 w-4" />
                                Réinitialiser
                            </button>
                        </div>
                    </form>

                    <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        {enrollmentGroups.length === 0 ? (
                            <p className="p-10 text-center text-sm text-slate-500">Aucun frais à afficher.</p>
                        ) : (
                            <div className="divide-y divide-slate-200">
                                {enrollmentGroups.map(group => {
                                    const settlement = group.settlement;
                                    const allPaid = Boolean(settlement?.all_paid);

                                    return (
                                        <details key={group.key} className="group bg-white">
                                            <summary className="flex cursor-pointer list-none items-center justify-between gap-3 bg-slate-50/90 px-4 py-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-blue-500">
                                                <div className="min-w-0">
                                                    {group.student && (
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <span className="text-base font-bold text-slate-900">
                                                                {group.student.first_name} {group.student.last_name}
                                                            </span>
                                                            <span className="rounded-md bg-white px-2 py-0.5 font-mono text-xs text-slate-600 ring-1 ring-slate-200">
                                                                {group.student.registration_number}
                                                            </span>
                                                            {allPaid && (
                                                                <span className="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                                                    Tout payé · Scolarité soldée
                                                                </span>
                                                            )}
                                                        </div>
                                                    )}
                                                    <p className="mt-1 text-xs text-slate-500">
                                                        {group.academicYear ?? '—'}
                                                        {group.programCode ? ` · ${group.programCode}` : ''}
                                                        {settlement ? (
                                                            <>
                                                                {' · '}Net inscription : <strong>{formatMoney(settlement.enrollment_net_amount ?? 0)}</strong>
                                                                {' · '}Payé : <strong className="text-emerald-700">{formatMoney(settlement.enrollment_paid_amount ?? 0)}</strong>
                                                                {' · '}Solde : <strong>{formatMoney(settlement.total_remaining_amount)}</strong>
                                                            </>
                                                        ) : null}
                                                    </p>
                                                </div>
                                                <ChevronDown className="h-5 w-5 shrink-0 text-slate-500 transition-transform group-open:rotate-180" aria-hidden="true" />
                                            </summary>

                                            <div className="border-t border-slate-100">
                                                <div className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                                                    {group.student && (
                                                        <Link
                                                            href={route('admin.students.show', group.student.id)}
                                                            className="text-sm font-semibold text-blue-700 hover:underline"
                                                        >
                                                            Voir le dossier étudiant
                                                        </Link>
                                                    )}
                                                    {!allPaid && canManagePayments && settlement && (
                                                        <div className="shrink-0 sm:max-w-md">
                                                            <FullBalancePaymentEntry settlement={settlement} />
                                                        </div>
                                                    )}
                                                </div>

                                                <div className="space-y-3 p-3 md:hidden">
                                                    {group.fees.map(fee => (
                                                        <FeeCard key={fee.id} fee={fee} canManagePayments={canManagePayments} />
                                                    ))}
                                                </div>

                                                <div className="hidden overflow-x-auto md:block">
                                                    <table className="w-full min-w-[960px] text-left text-sm">
                                                        <thead className="bg-white text-xs uppercase tracking-wide text-slate-400">
                                                            <tr className="border-b border-slate-100">
                                                                <th className="px-4 py-2.5">Frais / échéance</th>
                                                                <th className="px-4 py-2.5">Date limite</th>
                                                                <th className="px-4 py-2.5">Montant net</th>
                                                                <th className="px-4 py-2.5">Payé</th>
                                                                <th className="px-4 py-2.5">Solde / état</th>
                                                                <th className="px-4 py-2.5">Opérations et reçus</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody className="divide-y divide-slate-100">
                                                            {group.fees.map(fee => {
                                                                const discountAmount = Number(fee.discount_amount || 0);
                                                                const isSettled = Number(fee.balance) <= 0;

                                                                return (
                                                                    <tr key={fee.id} className="align-top hover:bg-slate-50/70">
                                                                        <td className="p-4">
                                                                            <p className="font-medium text-slate-800">{fee.title}</p>
                                                                            {fee.installment_number && (
                                                                                <p className="text-xs text-slate-500">Tranche {fee.installment_number} sur 3</p>
                                                                            )}
                                                                            {discountAmount > 0 && (
                                                                                <p className="mt-1 text-xs text-indigo-700">
                                                                                    {discountTypeLabels[fee.discount_type ?? 'discount'] ?? 'Remise'} : -{formatMoney(discountAmount)}
                                                                                    {fee.discount_reason ? ` — ${fee.discount_reason}` : ''}
                                                                                </p>
                                                                            )}
                                                                        </td>
                                                                        <td className="p-4">{formatDueDate(fee.due_date)}</td>
                                                                        <td className="p-4">
                                                                            <p className="font-medium text-slate-900">{formatMoney(fee.net_amount)}</p>
                                                                            {discountAmount > 0 && (
                                                                                <p className="text-xs text-slate-400 line-through">{formatMoney(fee.amount)}</p>
                                                                            )}
                                                                        </td>
                                                                        <td className="p-4 font-medium text-emerald-700">{formatMoney(fee.paid_amount)}</td>
                                                                        <td className="p-4">
                                                                            <p className="font-bold">{formatMoney(fee.balance)}</p>
                                                                            <span
                                                                                className={`mt-1 inline-flex rounded-full px-2 py-1 text-xs font-semibold ${feeStatusStyles[fee.computed_status][1]}`}
                                                                            >
                                                                                {feeStatusStyles[fee.computed_status][0]}
                                                                            </span>
                                                                        </td>
                                                                        <td className="p-4">
                                                                            {isSettled ? (
                                                                                <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                                                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                                                                    Échéance soldée
                                                                                </span>
                                                                            ) : canManagePayments ? (
                                                                                <PaymentEntry fee={fee} />
                                                                            ) : (
                                                                                <span className="text-sm text-slate-500">Consultation uniquement</span>
                                                                            )}
                                                                            <PaymentHistoryList payments={fee.payments} canManagePayments={canManagePayments} />
                                                                        </td>
                                                                    </tr>
                                                                );
                                                            })}
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </details>
                                    );
                                })}
                            </div>
                        )}
                        <div className="flex flex-wrap gap-2 border-t border-slate-100 p-4">
                            {fees.links.map((link, index) => (
                                <button
                                    key={index}
                                    disabled={!link.url}
                                    onClick={() => link.url && router.visit(link.url)}
                                    className={`rounded-lg px-3 py-1.5 text-sm ${link.active ? 'bg-blue-700 text-white' : 'border border-slate-200 text-slate-600'} disabled:opacity-40`}
                                >
                                    {link.label.replace('&laquo;', '«').replace('&raquo;', '»')}
                                </button>
                            ))}
                        </div>
                    </section>
                </div>
            </main>
        </AuthenticatedLayout>
    );
}
