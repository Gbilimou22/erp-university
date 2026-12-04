import { formatMoney } from '@/Components/Finance/FeeOperations';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type CashClosing = {
    id: number;
    business_date: string;
    cash_collected: string;
    cash_refunded: string;
    expected_cash: string;
    counted_cash: string;
    variance: string;
    payment_count: number;
    refund_count: number;
    notes: string | null;
    closed_at: string;
    cashier?: { name: string } | null;
};

type ExpectedCash = {
    cash_collected: string;
    cash_refunded: string;
    expected_cash: string;
    payment_count: number;
    refund_count: number;
};

function varianceClass(variance: string): string {
    return Number(variance) === 0 ? 'text-emerald-700' : Number(variance) > 0 ? 'text-blue-700' : 'text-red-700';
}

export default function FinanceCashClosings({
    businessDate,
    expected,
    closing,
    closings,
}: {
    businessDate: string;
    expected: ExpectedCash;
    closing: CashClosing | null;
    closings: CashClosing[];
}) {
    const { data, setData, post, processing, errors } = useForm({
        business_date: businessDate,
        counted_cash: '',
        notes: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post(route('admin.finance.cash-closings.store'), { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-widest text-blue-700">Administration · Finance</p>
                        <h1 className="mt-1 text-2xl font-bold text-slate-900">Clôture de caisse</h1>
                    </div>
                    <Link href={route('admin.finance.index')} className="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700">
                        Retour à Finance
                    </Link>
                </div>
            }
        >
            <Head title="Clôture de caisse" />
            <main className="min-h-screen bg-slate-50 p-4 sm:p-7">
                <div className="mx-auto max-w-6xl space-y-5">
                    <form method="get" action={route('admin.finance.cash-closings')} className="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <label className="text-sm font-medium text-slate-700">
                            Journée à clôturer
                            <input type="date" name="business_date" defaultValue={businessDate} className="mt-1 block rounded-lg border-slate-300 text-sm" />
                        </label>
                        <button className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Afficher</button>
                        <p className="text-xs text-slate-500">Seuls les mouvements en espèces sont inclus; les clôtures enregistrées sont définitives.</p>
                    </form>

                    <section className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4" aria-label="Mouvements espèces de la journée">
                        {[
                            ['Espèces enregistrées', expected.cash_collected],
                            ['Remboursements espèces', expected.cash_refunded],
                            ['Montant attendu', expected.expected_cash],
                        ].map(([label, amount]) => (
                            <article key={label} className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <p className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</p>
                                <p className="mt-2 text-xl font-bold text-slate-900">{formatMoney(amount)}</p>
                            </article>
                        ))}
                        <article className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <p className="text-xs font-medium uppercase tracking-wide text-slate-500">Mouvements</p>
                            <p className="mt-2 text-xl font-bold text-slate-900">{expected.payment_count} paiement(s) · {expected.refund_count} remboursement(s)</p>
                        </article>
                    </section>

                    {closing ? (
                        <section className="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                            <p className="text-sm font-semibold text-emerald-800">Journée déjà clôturée — aucun changement ne peut être effectué.</p>
                            <div className="mt-4 grid gap-3 sm:grid-cols-3">
                                <p className="text-sm text-slate-600">Attendu : <strong>{formatMoney(closing.expected_cash)}</strong></p>
                                <p className="text-sm text-slate-600">Compté : <strong>{formatMoney(closing.counted_cash)}</strong></p>
                                <p className={`text-sm font-semibold ${varianceClass(closing.variance)}`}>Écart : {formatMoney(closing.variance)}</p>
                            </div>
                            {closing.notes && <p className="mt-3 text-sm text-slate-600">Note : {closing.notes}</p>}
                        </section>
                    ) : (
                        <form onSubmit={submit} className="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <h2 className="text-lg font-bold text-slate-900">Enregistrer ma clôture</h2>
                            <label className="block max-w-sm text-sm font-medium text-slate-700">
                                Espèces réellement comptées
                                <input
                                    required
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={data.counted_cash}
                                    onChange={event => setData('counted_cash', event.target.value)}
                                    className="mt-1 w-full rounded-lg border-slate-300 text-sm"
                                />
                                {errors.counted_cash && <span className="mt-1 block text-xs text-red-600">{errors.counted_cash}</span>}
                            </label>
                            <label className="block text-sm font-medium text-slate-700">
                                Note (facultative)
                                <textarea maxLength={500} value={data.notes} onChange={event => setData('notes', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm" rows={2} />
                                {errors.notes && <span className="mt-1 block text-xs text-red-600">{errors.notes}</span>}
                            </label>
                            {errors.business_date && <p className="text-sm text-red-600">{errors.business_date}</p>}
                            <p className="text-xs text-slate-500">La différence sera enregistrée avec l’instantané du montant attendu et ne pourra pas être modifiée.</p>
                            <button disabled={processing} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-50">
                                {processing ? 'Clôture…' : 'Clôturer la journée'}
                            </button>
                        </form>
                    )}

                    <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <h2 className="border-b border-slate-100 px-5 py-4 text-lg font-bold text-slate-900">Clôtures récentes par agent</h2>
                        {closings.length === 0 ? (
                            <p className="p-5 text-sm text-slate-500">Aucune clôture enregistrée.</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[760px] text-left text-sm">
                                    <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-5 py-3">Date</th>
                                            <th className="px-5 py-3">Agent</th>
                                            <th className="px-5 py-3 text-right">Attendu</th>
                                            <th className="px-5 py-3 text-right">Compté</th>
                                            <th className="px-5 py-3 text-right">Écart</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {closings.map(item => (
                                            <tr key={item.id}>
                                                <td className="px-5 py-3">{new Date(`${item.business_date}T00:00:00`).toLocaleDateString('fr-FR')}</td>
                                                <td className="px-5 py-3">{item.cashier?.name ?? 'Compte supprimé'}</td>
                                                <td className="px-5 py-3 text-right">{formatMoney(item.expected_cash)}</td>
                                                <td className="px-5 py-3 text-right">{formatMoney(item.counted_cash)}</td>
                                                <td className={`px-5 py-3 text-right font-semibold ${varianceClass(item.variance)}`}>{formatMoney(item.variance)}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </section>
                </div>
            </main>
        </AuthenticatedLayout>
    );
}
