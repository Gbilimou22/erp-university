import {
    discountTypeLabels,
    feeStatusStyles,
    formatDateTime,
    formatDueDate,
    formatMoney,
    paymentMethodLabels,
    paymentStatusStyles,
} from '@/Components/Finance/FeeOperations';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft, Printer, UserRound } from 'lucide-react';

type ReceiptProps = {
    payment: {
        id: number;
        receipt_number: string;
        reference_number: string;
        amount: string;
        payment_method: string;
        paid_at: string | null;
        status: 'confirmed' | 'cancelled' | 'refunded';
        recorder_name?: string | null;
        cancelled_at?: string | null;
        canceller_name?: string | null;
        cancellation_reason?: string | null;
        refunded_at?: string | null;
        refunder_name?: string | null;
        refund_reason?: string | null;
        refund_reference?: string | null;
    };
    fee: {
        id: number;
        title: string;
        fee_type: string;
        installment_number: number | null;
        due_date: string | null;
        gross_amount: string;
        discount_amount: string;
        discount_type?: string | null;
        discount_reason?: string | null;
        net_amount: string;
        paid_amount: string;
        balance: string;
        computed_status: 'paid' | 'overdue' | 'partial' | 'due';
    };
    student: {
        id: number;
        registration_number: string;
        first_name: string;
        last_name: string;
        email: string;
        department?: string | null;
        faculty?: string | null;
        program?: string | null;
        program_code?: string | null;
        academic_year?: string | null;
        level?: string | null;
    };
};

/**
 * Affiche l’écran qui présente les opérations financières, paiements, soldes et reçus.
 */
export default function Receipt({ payment, fee, student }: ReceiptProps) {
    const platformName = usePage().props.platformSettings?.platform_name || 'Université';
    const [statusLabel, statusClass] = paymentStatusStyles[payment.status] ?? paymentStatusStyles.confirmed;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3 print:hidden">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-widest text-blue-700">Scolarité · Reçu de paiement</p>
                        <h1 className="mt-1 text-2xl font-bold text-slate-900">Reçu {payment.receipt_number}</h1>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Link
                            href={route('admin.finance.index')}
                            className="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700"
                        >
                            <ArrowLeft className="h-4 w-4" />
                            Frais et règlements
                        </Link>
                        <Link
                            href={route('admin.students.show', student.id)}
                            className="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700"
                        >
                            <UserRound className="h-4 w-4" />
                            Dossier étudiant
                        </Link>
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800"
                        >
                            <Printer className="h-4 w-4" />
                            Imprimer / PDF
                        </button>
                    </div>
                </div>
            }
        >
            <Head title={`Reçu ${payment.receipt_number}`} />
            <main className="min-h-screen bg-slate-50 p-4 sm:p-8 print:bg-white print:p-0">
                <article className="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10 print:border-0 print:shadow-none">
                    <header className="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-widest text-slate-500">{platformName}</p>
                            <h2 className="mt-1 text-2xl font-bold text-slate-900">Reçu de règlement scolaire</h2>
                            <p className="mt-1 font-mono text-sm text-slate-600">N° {payment.receipt_number}</p>
                        </div>
                        <div className="text-right">
                            <span className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold ${statusClass}`}>
                                {statusLabel}
                            </span>
                            <p className="mt-2 text-xs text-slate-500">Émis le {formatDateTime(payment.paid_at)}</p>
                        </div>
                    </header>

                    {payment.status === 'cancelled' && (
                        <div className="mt-5 rounded-xl border border-slate-300 bg-slate-100 p-4 text-sm text-slate-800" role="alert">
                            <p className="font-semibold">Ce règlement a été annulé</p>
                            <p className="mt-1">
                                Date : {formatDateTime(payment.cancelled_at)} · Par : {payment.canceller_name ?? 'Administration'}
                            </p>
                            {payment.cancellation_reason && <p className="mt-1">Motif : {payment.cancellation_reason}</p>}
                        </div>
                    )}

                    {payment.status === 'refunded' && (
                        <div className="mt-5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950" role="alert">
                            <p className="font-semibold">Ce règlement a fait l’objet d’un remboursement</p>
                            <p className="mt-1">
                                Date : {formatDateTime(payment.refunded_at)} · Par : {payment.refunder_name ?? 'Administration'} · Réf. :{' '}
                                {payment.refund_reference ?? '—'}
                            </p>
                            {payment.refund_reason && <p className="mt-1">Motif : {payment.refund_reason}</p>}
                        </div>
                    )}

                    <section className="mt-6 grid gap-6 sm:grid-cols-2">
                        <div className="rounded-xl bg-slate-50 p-4">
                            <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">Étudiant</h3>
                            <p className="mt-2 text-base font-bold text-slate-900">
                                {student.first_name} {student.last_name}
                            </p>
                            <p className="font-mono text-xs text-slate-600">{student.registration_number}</p>
                            <p className="mt-2 text-xs text-slate-600">{student.faculty ?? '—'} · {student.department ?? '—'}</p>
                            <p className="text-xs text-slate-600">
                                {student.program_code ? `${student.program_code} — ` : ''}
                                {student.program ?? '—'} ({student.level ?? '—'})
                            </p>
                            <p className="mt-1 text-xs text-slate-500">Année : {student.academic_year ?? '—'}</p>
                        </div>

                        <div className="rounded-xl bg-slate-50 p-4">
                            <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">Détails du règlement</h3>
                            <dl className="mt-2 space-y-1.5 text-sm">
                                <div className="flex justify-between gap-2">
                                    <dt className="text-slate-500">Montant réglé</dt>
                                    <dd className="font-bold text-slate-900">{formatMoney(payment.amount)}</dd>
                                </div>
                                <div className="flex justify-between gap-2">
                                    <dt className="text-slate-500">Mode</dt>
                                    <dd className="font-medium">{paymentMethodLabels[payment.payment_method] ?? payment.payment_method}</dd>
                                </div>
                                <div className="flex justify-between gap-2">
                                    <dt className="text-slate-500">Référence</dt>
                                    <dd className="font-mono text-xs">{payment.reference_number}</dd>
                                </div>
                                <div className="flex justify-between gap-2">
                                    <dt className="text-slate-500">Enregistré par</dt>
                                    <dd>{payment.recorder_name ?? 'Administration'}</dd>
                                </div>
                            </dl>
                        </div>
                    </section>

                    <section className="mt-6 rounded-xl border border-slate-200 p-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 className="font-semibold text-slate-900">{fee.title}</h3>
                                <p className="text-xs text-slate-500">Date limite : {formatDueDate(fee.due_date)}</p>
                            </div>
                            <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${feeStatusStyles[fee.computed_status][1]}`}>
                                {feeStatusStyles[fee.computed_status][0]}
                            </span>
                        </div>
                        <dl className="mt-4 grid gap-3 border-t border-slate-100 pt-4 text-sm sm:grid-cols-4">
                            <div>
                                <dt className="text-xs text-slate-500">Montant brut</dt>
                                <dd className="font-medium">{formatMoney(fee.gross_amount)}</dd>
                            </div>
                            <div>
                                <dt className="text-xs text-slate-500">
                                    {discountTypeLabels[fee.discount_type ?? 'discount'] ?? 'Remise'}
                                </dt>
                                <dd className="font-medium text-indigo-700">-{formatMoney(fee.discount_amount)}</dd>
                            </div>
                            <div>
                                <dt className="text-xs text-slate-500">Total payé (confirmé)</dt>
                                <dd className="font-medium text-emerald-700">{formatMoney(fee.paid_amount)}</dd>
                            </div>
                            <div>
                                <dt className="text-xs text-slate-500">Solde restant</dt>
                                <dd className="font-bold text-slate-900">{formatMoney(fee.balance)}</dd>
                            </div>
                        </dl>
                    </section>

                    <footer className="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 pt-4 text-xs text-slate-500">
                        <p>Document généré par {platformName} — Service de la scolarité et des finances.</p>
                        <p>Réf. interne #{payment.id}</p>
                    </footer>
                </article>
            </main>
        </AuthenticatedLayout>
    );
}
