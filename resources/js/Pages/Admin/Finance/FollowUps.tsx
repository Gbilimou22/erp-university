import { FinanceFee, formatDueDate, formatMoney, feeStatusStyles } from '@/Components/Finance/FeeOperations';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { FormEvent } from 'react';

type Paginated<T> = { data: T[]; links: Array<{ url: string | null; label: string; active: boolean }> };
type FinanceFollowUp = {
    id: number;
    channel: 'phone' | 'email' | 'in_person' | 'other';
    outcome: 'reached' | 'no_answer' | 'promised_payment' | 'dispute' | 'other';
    notes: string | null;
    contacted_at: string;
    next_follow_up_at: string | null;
    recorder?: { name: string } | null;
};
type FinanceFollowUpDelivery = {
    id: number;
    reminder_number: number;
    status: 'pending' | 'sent' | 'failed' | 'skipped';
    attempted_at: string | null;
    sent_at: string | null;
};
type OverdueFee = FinanceFee & {
    overdue_days: number;
    finance_follow_ups_count: number;
    finance_follow_ups: FinanceFollowUp[];
    finance_follow_up_deliveries: FinanceFollowUpDelivery[];
    follow_ups_paused_at: string | null;
};

const followUpChannelLabels: Record<FinanceFollowUp['channel'], string> = {
    phone: 'Téléphone',
    email: 'E-mail',
    in_person: 'En personne',
    other: 'Autre',
};
const followUpOutcomeLabels: Record<FinanceFollowUp['outcome'], string> = {
    reached: 'Étudiant joint',
    no_answer: 'Sans réponse',
    promised_payment: 'Paiement promis',
    dispute: 'Contestation',
    other: 'Autre',
};
const reminderDeliveryLabels: Record<FinanceFollowUpDelivery['status'], string> = {
    pending: 'En attente',
    sent: 'Envoyé',
    failed: 'Échec d’envoi',
    skipped: 'Non envoyé',
};

function FinanceFollowUpEntry({ feeId }: { feeId: number }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        channel: '',
        outcome: '',
        notes: '',
        next_follow_up_at: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post(route('admin.finance.follow-ups.store', feeId), {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    return (
        <form onSubmit={submit} className="grid gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-2">
            <label className="text-xs font-medium text-slate-700">
                Canal
                <select required value={data.channel} onChange={event => setData('channel', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Choisir</option>
                    <option value="phone">Téléphone</option>
                    <option value="email">E-mail (manuel)</option>
                    <option value="in_person">En personne</option>
                    <option value="other">Autre</option>
                </select>
                {errors.channel && <span className="mt-1 block text-xs text-red-600">{errors.channel}</span>}
            </label>
            <label className="text-xs font-medium text-slate-700">
                Résultat
                <select required value={data.outcome} onChange={event => setData('outcome', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Choisir</option>
                    <option value="reached">Étudiant joint</option>
                    <option value="no_answer">Sans réponse</option>
                    <option value="promised_payment">Paiement promis</option>
                    <option value="dispute">Contestation</option>
                    <option value="other">Autre</option>
                </select>
                {errors.outcome && <span className="mt-1 block text-xs text-red-600">{errors.outcome}</span>}
            </label>
            <label className="text-xs font-medium text-slate-700">
                Prochaine relance (facultative)
                <input type="date" value={data.next_follow_up_at} onChange={event => setData('next_follow_up_at', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                {errors.next_follow_up_at && <span className="mt-1 block text-xs text-red-600">{errors.next_follow_up_at}</span>}
            </label>
            <label className="text-xs font-medium text-slate-700">
                Note (facultative)
                <input maxLength={500} value={data.notes} onChange={event => setData('notes', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                {errors.notes && <span className="mt-1 block text-xs text-red-600">{errors.notes}</span>}
            </label>
            <button type="submit" disabled={processing} className="rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-800 disabled:opacity-50 sm:col-span-2">
                {processing ? 'Enregistrement…' : 'Enregistrer la relance'}
            </button>
        </form>
    );
}

export default function FinanceFollowUps({
    overdueFees,
    canManagePayments,
}: {
    overdueFees: Paginated<OverdueFee>;
    canManagePayments: boolean;
}) {
    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-widest text-blue-700">Administration · Finance</p>
                        <h1 className="mt-1 text-2xl font-bold text-slate-900">Relances d’impayés</h1>
                    </div>
                    <Link href={route('admin.finance.index')} className="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700">
                        Retour à Finance
                    </Link>
                </div>
            }
        >
            <Head title="Relances d’impayés" />
            <main className="min-h-screen bg-slate-50 p-4 sm:p-7">
                <div className="mx-auto max-w-7xl space-y-4">
                    <section className="space-y-3 rounded-2xl border border-red-200 bg-white p-5 shadow-sm" aria-label="Suivi des impayés">
                        <div>
                            <h2 className="text-lg font-bold text-slate-900">Échéances en retard</h2>
                            <p className="mt-1 text-sm text-slate-500">Les dossiers affichés ont une date limite dépassée et un solde dû. Des rappels automatiques par e-mail sont prévus après 1, 7 et 14 jours ouvrés; une contestation les suspend jusqu’à leur reprise par Finance.</p>
                        </div>
                        {overdueFees.data.length === 0 ? (
                            <p className="rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Aucune échéance en retard avec un solde restant.</p>
                        ) : (
                            <div className="space-y-2">
                                {overdueFees.data.map(fee => (
                                    <details key={fee.id} className="group rounded-xl border border-slate-200">
                                        <summary className="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 bg-red-50 px-4 py-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-red-500">
                                            <div>
                                                <p className="font-semibold text-slate-900">
                                                    {fee.enrollment?.student.first_name} {fee.enrollment?.student.last_name}
                                                    <span className="ml-2 font-mono text-xs font-normal text-slate-600">{fee.enrollment?.student.registration_number}</span>
                                                </p>
                                                <p className="mt-1 text-xs text-slate-600">
                                                    {fee.title} · Échéance {formatDueDate(fee.due_date)} · {fee.overdue_days} jour(s) de retard
                                                </p>
                                            </div>
                                            <div className="flex items-center gap-3">
                                                <span className="text-sm font-bold text-red-700">Solde : {formatMoney(fee.balance)}</span>
                                                <span className="text-xs text-slate-500">{fee.finance_follow_ups_count} relance(s)</span>
                                                <ChevronDown className="h-4 w-4 text-slate-500 transition-transform group-open:rotate-180" aria-hidden="true" />
                                            </div>
                                        </summary>
                                        <div className="space-y-3 border-t border-slate-100 p-3">
                                            {fee.follow_ups_paused_at && (
                                                <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                                                    <p>Les relances automatiques sont suspendues depuis une contestation.</p>
                                                    {canManagePayments && (
                                                        <button
                                                            type="button"
                                                            onClick={() => router.post(route('admin.finance.follow-ups.resume', fee.id), {}, { preserveScroll: true })}
                                                            className="rounded-lg bg-amber-800 px-3 py-2 text-xs font-semibold text-white hover:bg-amber-900"
                                                        >
                                                            Reprendre les relances
                                                        </button>
                                                    )}
                                                </div>
                                            )}
                                            {fee.finance_follow_up_deliveries.length > 0 && (
                                                <section aria-label="Historique des e-mails automatiques" className="rounded-lg border border-slate-200 p-3">
                                                    <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-600">E-mails automatiques</h3>
                                                    <ol className="mt-2 space-y-1 text-xs text-slate-600">
                                                        {fee.finance_follow_up_deliveries.map(delivery => (
                                                            <li key={delivery.id}>
                                                                Rappel {delivery.reminder_number} · {reminderDeliveryLabels[delivery.status]}
                                                                {delivery.sent_at ? ` le ${new Date(delivery.sent_at).toLocaleString('fr-FR')}` : ''}
                                                                {!delivery.sent_at && delivery.attempted_at ? ` · tentative ${new Date(delivery.attempted_at).toLocaleString('fr-FR')}` : ''}
                                                            </li>
                                                        ))}
                                                    </ol>
                                                </section>
                                            )}
                                            <dl className="grid gap-2 text-sm sm:grid-cols-3">
                                                <div>
                                                    <dt className="text-xs text-slate-500">Année universitaire</dt>
                                                    <dd className="mt-1 font-medium">{fee.enrollment?.academic_year.name ?? '—'}</dd>
                                                </div>
                                                <div>
                                                    <dt className="text-xs text-slate-500">Filière</dt>
                                                    <dd className="mt-1 font-medium">{fee.enrollment?.program?.name ?? fee.program_code ?? '—'}</dd>
                                                </div>
                                                <div>
                                                    <dt className="text-xs text-slate-500">État du frais</dt>
                                                    <dd className="mt-1">
                                                        <span className={`inline-flex rounded-full px-2 py-0.5 text-xs font-semibold ${feeStatusStyles[fee.computed_status][1]}`}>
                                                            {feeStatusStyles[fee.computed_status][0]}
                                                        </span>
                                                    </dd>
                                                </div>
                                            </dl>
                                            {fee.finance_follow_ups.length > 0 && (
                                                <ol className="space-y-2">
                                                    {fee.finance_follow_ups.map(followUp => (
                                                        <li key={followUp.id} className="rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
                                                            <p className="font-semibold">
                                                                {new Date(followUp.contacted_at).toLocaleString('fr-FR')} · {followUp.recorder?.name ?? 'Compte supprimé'}
                                                            </p>
                                                            <p className="mt-1">
                                                                {followUpChannelLabels[followUp.channel]} · {followUpOutcomeLabels[followUp.outcome]}
                                                                {followUp.next_follow_up_at ? ` · Prochaine relance : ${formatDueDate(followUp.next_follow_up_at)}` : ''}
                                                            </p>
                                                            {followUp.notes && <p className="mt-1">{followUp.notes}</p>}
                                                        </li>
                                                    ))}
                                                </ol>
                                            )}
                                            {canManagePayments ? (
                                                <FinanceFollowUpEntry feeId={fee.id} />
                                            ) : (
                                                <p className="text-xs text-slate-500">Consultation uniquement — la consignation des relances exige le droit de gestion financière.</p>
                                            )}
                                        </div>
                                    </details>
                                ))}
                            </div>
                        )}
                        {overdueFees.data.length > 0 && overdueFees.links.length > 3 && (
                            <div className="flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                                {overdueFees.links.map((link, index) => (
                                    <button
                                        key={index}
                                        disabled={!link.url}
                                        onClick={() => link.url && router.visit(link.url, { preserveScroll: true })}
                                        className={`rounded-lg px-3 py-1.5 text-sm ${link.active ? 'bg-red-700 text-white' : 'border border-slate-200 text-slate-600'} disabled:opacity-40`}
                                    >
                                        {link.label.replace('&laquo;', '«').replace('&raquo;', '»')}
                                    </button>
                                ))}
                            </div>
                        )}
                    </section>
                </div>
            </main>
        </AuthenticatedLayout>
    );
}
