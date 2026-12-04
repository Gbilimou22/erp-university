import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatMoney } from '@/Components/Finance/FeeOperations';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Download, FileText, Upload } from 'lucide-react';
import { FormEvent } from 'react';

type Paginated<T> = { data: T[]; links: Array<{ url: string | null; label: string; active: boolean }> };

type ReconciliationLine = {
    id: number;
    line_number: number | null;
    reference_number: string;
    statement_date: string | null;
    system_date: string | null;
    statement_amount: string | null;
    system_amount: string | null;
    status: string;
};

type Reconciliation = {
    id: number;
    statement_filename: string;
    period_start: string;
    period_end: string;
    statement_rows: number;
    matched_rows: number;
    amount_mismatch_rows: number;
    unknown_reference_rows: number;
    duplicate_reference_rows: number;
    reversed_payment_rows: number;
    date_mismatch_rows: number;
    missing_in_statement_rows: number;
    lines?: Paginated<ReconciliationLine>;
};

const reconciliationStatusLabels: Record<string, string> = {
    matched: 'Correspondance exacte',
    amount_mismatch: 'Écart de montant',
    unknown_reference: 'Référence absente du registre',
    duplicate_reference: 'Référence dupliquée dans le relevé',
    reversed_payment: 'Paiement annulé ou remboursé',
    date_mismatch: 'Écart de date',
    amount_date_mismatch: 'Écart de montant et de date',
    missing_in_statement: 'Absent du relevé',
};

export default function FinanceReconciliations({
    reconciliations,
    activeReconciliation,
}: {
    reconciliations: Reconciliation[];
    activeReconciliation: Reconciliation | null;
}) {
    const form = useForm<{ statement: File | null; period_start: string; period_end: string }>({
        statement: null,
        period_start: '',
        period_end: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('admin.finance.reconciliations.store'), {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-widest text-blue-700">Administration · Finance</p>
                        <h1 className="mt-1 text-2xl font-bold text-slate-900">Rapprochement de relevé CSV</h1>
                    </div>
                    <Link href={route('admin.finance.index')} className="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700">
                        Retour à Finance
                    </Link>
                </div>
            }
        >
            <Head title="Rapprochement de relevé CSV" />
            <main className="min-h-screen bg-slate-50 p-4 sm:p-7">
                <div className="mx-auto max-w-7xl space-y-5">
                    <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div>
                            <h2 className="text-lg font-bold text-slate-900">Importer un relevé</h2>
                            <p className="mt-1 text-sm text-slate-500">
                                Compare les références et montants sur une période. Le rapprochement signale les écarts et ne modifie jamais les paiements.
                                Colonnes obligatoires : <code>reference_number</code>, <code>amount</code>, <code>paid_at</code>.
                            </p>
                        </div>
                        <form onSubmit={submit} className="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                            <label className="text-sm font-medium text-slate-700">
                                Fichier CSV (max. 5 Mo)
                                <input
                                    type="file"
                                    accept=".csv,.txt,text/csv"
                                    required
                                    onChange={event => form.setData('statement', event.target.files?.[0] ?? null)}
                                    className="mt-1 block w-full rounded-lg border border-slate-300 p-2 text-sm"
                                />
                                {form.errors.statement && <span className="mt-1 block text-xs text-red-600">{form.errors.statement}</span>}
                            </label>
                            <label className="text-sm font-medium text-slate-700">
                                Début de période
                                <input
                                    type="date"
                                    required
                                    value={form.data.period_start}
                                    onChange={event => form.setData('period_start', event.target.value)}
                                    className="mt-1 block w-full rounded-lg border border-slate-300 p-2 text-sm"
                                />
                                {form.errors.period_start && <span className="mt-1 block text-xs text-red-600">{form.errors.period_start}</span>}
                            </label>
                            <label className="text-sm font-medium text-slate-700">
                                Fin de période
                                <input
                                    type="date"
                                    required
                                    min={form.data.period_start}
                                    value={form.data.period_end}
                                    onChange={event => form.setData('period_end', event.target.value)}
                                    className="mt-1 block w-full rounded-lg border border-slate-300 p-2 text-sm"
                                />
                                {form.errors.period_end && <span className="mt-1 block text-xs text-red-600">{form.errors.period_end}</span>}
                            </label>
                            <div className="flex items-end">
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-50"
                                >
                                    <Upload className="h-4 w-4" />
                                    {form.processing ? 'Analyse…' : 'Analyser le relevé'}
                                </button>
                            </div>
                            {form.errors.statement && <p className="text-sm text-red-600 md:col-span-2 xl:col-span-4">{form.errors.statement}</p>}
                        </form>
                    </section>

                    <section className="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div>
                            <h2 className="text-lg font-bold text-slate-900">Rapprochements récents</h2>
                            <p className="mt-1 text-sm text-slate-500">Les dix derniers rapports restent consultables et exportables.</p>
                        </div>
                        {reconciliations.length === 0 ? (
                            <p className="rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Aucun relevé n’a encore été rapproché.</p>
                        ) : (
                            <div className="flex flex-wrap gap-2">
                                {reconciliations.map(run => (
                                    <Link
                                        key={run.id}
                                        href={route('admin.finance.reconciliations.index', { reconciliation: run.id })}
                                        className={`inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-xs ${activeReconciliation?.id === run.id ? 'border-blue-300 bg-blue-50 text-blue-800' : 'border-slate-200 text-slate-600 hover:bg-slate-50'}`}
                                    >
                                        <FileText className="h-3.5 w-3.5" />
                                        {run.statement_filename} · {run.period_start} – {run.period_end}
                                    </Link>
                                ))}
                            </div>
                        )}
                    </section>

                    {activeReconciliation?.lines && (
                        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <header className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">
                                <div>
                                    <h2 className="text-lg font-bold text-slate-900">Rapport de rapprochement #{activeReconciliation.id}</h2>
                                    <p className="mt-1 text-sm text-slate-500">
                                        {activeReconciliation.statement_filename} · {activeReconciliation.period_start} – {activeReconciliation.period_end}
                                    </p>
                                </div>
                                <a
                                    href={route('admin.finance.reconciliations.export', activeReconciliation.id)}
                                    className="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                                >
                                    <Download className="h-4 w-4" />
                                    Exporter le rapport
                                </a>
                            </header>
                            <div className="grid grid-cols-2 gap-3 p-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7">
                                {[
                                    ['Correspondances', activeReconciliation.matched_rows],
                                    ['Écart de montant', activeReconciliation.amount_mismatch_rows],
                                    ['Références inconnues', activeReconciliation.unknown_reference_rows],
                                    ['Doublons relevé', activeReconciliation.duplicate_reference_rows],
                                    ['Paiements annulés/remboursés', activeReconciliation.reversed_payment_rows],
                                    ['Écarts de date', activeReconciliation.date_mismatch_rows],
                                    ['Absents du relevé', activeReconciliation.missing_in_statement_rows],
                                ].map(([label, count]) => (
                                    <div key={label} className="rounded-xl bg-slate-50 p-3">
                                        <p className="text-xs text-slate-500">{label}</p>
                                        <p className="mt-1 text-xl font-bold text-slate-900">{count}</p>
                                    </div>
                                ))}
                            </div>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[840px] text-left text-sm">
                                    <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-4 py-3">Ligne</th>
                                            <th className="px-4 py-3">Référence</th>
                                            <th className="px-4 py-3">Date relevé</th>
                                            <th className="px-4 py-3">Date ERP</th>
                                            <th className="px-4 py-3">Montant relevé</th>
                                            <th className="px-4 py-3">Montant ERP</th>
                                            <th className="px-4 py-3">Résultat</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {activeReconciliation.lines.data.map(line => (
                                            <tr key={line.id}>
                                                <td className="px-4 py-3">{line.line_number ?? '—'}</td>
                                                <td className="px-4 py-3 font-mono text-xs">{line.reference_number}</td>
                                                <td className="px-4 py-3">{line.statement_date ?? '—'}</td>
                                                <td className="px-4 py-3">{line.system_date ?? '—'}</td>
                                                <td className="px-4 py-3">{line.statement_amount ? formatMoney(line.statement_amount) : '—'}</td>
                                                <td className="px-4 py-3">{line.system_amount ? formatMoney(line.system_amount) : '—'}</td>
                                                <td className="px-4 py-3">{reconciliationStatusLabels[line.status] ?? line.status}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            <div className="flex flex-wrap gap-2 border-t border-slate-100 p-4">
                                {activeReconciliation.lines.links.map((link, index) => (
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
                    )}
                </div>
            </main>
        </AuthenticatedLayout>
    );
}
