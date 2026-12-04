import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatMoney } from '@/Components/Finance/FeeOperations';
import { Head, Link } from '@inertiajs/react';

type ReportMovement = {
    key: string;
    label: string;
    code: string | null;
    collected: string;
    refunds: string;
    net: string;
    payment_count: number;
    refund_count: number;
};

type FinanceReport = {
    summary: {
        collected: string;
        refunds: string;
        net: string;
        discounts: string;
        cancelled: string;
    };
    byMethod: ReportMovement[];
    byProgram: ReportMovement[];
    byAcademicYear: ReportMovement[];
    discountsByType: Array<{ discount_type: string; amount: string; count: number }>;
};

type ReportFilters = {
    from: string;
    to: string;
    program_id: string | null;
    academic_year_id: number | null;
};

type AcademicYearOption = { id: number; name: string };
type ProgramOption = { id: string; code: string; name: string };

const paymentMethodLabels: Record<string, string> = {
    cash: 'Espèces',
    bank_transfer: 'Virement',
    mobile_money: 'Mobile money',
    card: 'Carte bancaire',
    other: 'Autre',
};

const discountTypeLabels: Record<string, string> = {
    discount: 'Remise',
    scholarship: 'Bourse',
    exemption: 'Exonération',
};

function MovementTable({ title, rows, methodLabels = false }: { title: string; rows: ReportMovement[]; methodLabels?: boolean }) {
    return (
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <h2 className="border-b border-slate-100 px-5 py-4 text-lg font-bold text-slate-900">{title}</h2>
            {rows.length === 0 ? (
                <p className="p-5 text-sm text-slate-500">Aucun mouvement sur les filtres sélectionnés.</p>
            ) : (
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[680px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th className="px-5 py-3">Regroupement</th>
                                <th className="px-5 py-3 text-right">Encaissé</th>
                                <th className="px-5 py-3 text-right">Remboursé</th>
                                <th className="px-5 py-3 text-right">Net</th>
                                <th className="px-5 py-3 text-right">Paiements / remboursements</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {rows.map(row => (
                                <tr key={row.key}>
                                    <td className="px-5 py-3 font-medium text-slate-800">
                                        {row.code ? `${row.code} — ` : ''}
                                        {methodLabels ? paymentMethodLabels[row.label] ?? row.label : row.label}
                                    </td>
                                    <td className="px-5 py-3 text-right">{formatMoney(row.collected)}</td>
                                    <td className="px-5 py-3 text-right">{formatMoney(row.refunds)}</td>
                                    <td className="px-5 py-3 text-right font-semibold">{formatMoney(row.net)}</td>
                                    <td className="px-5 py-3 text-right">{row.payment_count} / {row.refund_count}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </section>
    );
}

export default function FinanceReports({
    filters,
    report,
    academicYears,
    programs,
}: {
    filters: ReportFilters;
    report: FinanceReport;
    academicYears: AcademicYearOption[];
    programs: ProgramOption[];
}) {
    const exportUrl = route('admin.finance.reports.export', {
        from: filters.from,
        to: filters.to,
        program_id: filters.program_id ?? '',
        academic_year_id: filters.academic_year_id ?? '',
    });

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-widest text-blue-700">Administration · Finance</p>
                        <h1 className="mt-1 text-2xl font-bold text-slate-900">Rapports financiers</h1>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <a href={exportUrl} className="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Exporter CSV
                        </a>
                        <Link href={route('admin.finance.index')} className="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700">
                            Retour à Finance
                        </Link>
                    </div>
                </div>
            }
        >
            <Head title="Rapports financiers" />
            <main className="min-h-screen bg-slate-50 p-4 sm:p-7">
                <div className="mx-auto max-w-7xl space-y-5">
                    <form
                        method="get"
                        action={route('admin.finance.reports')}
                        className="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-5"
                    >
                        <label className="text-sm font-medium text-slate-700">
                            Du
                            <input name="from" type="date" required defaultValue={filters.from} className="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                        </label>
                        <label className="text-sm font-medium text-slate-700">
                            Au
                            <input name="to" type="date" required defaultValue={filters.to} className="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                        </label>
                        <label className="text-sm font-medium text-slate-700">
                            Année universitaire
                            <select name="academic_year_id" defaultValue={filters.academic_year_id ?? ''} className="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                <option value="">Toutes</option>
                                {academicYears.map(year => <option key={year.id} value={year.id}>{year.name}</option>)}
                            </select>
                        </label>
                        <label className="text-sm font-medium text-slate-700">
                            Filière
                            <select name="program_id" defaultValue={filters.program_id ?? ''} className="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                <option value="">Toutes</option>
                                {programs.map(program => <option key={program.id} value={program.id}>{program.code} — {program.name}</option>)}
                            </select>
                        </label>
                        <div className="flex items-end">
                            <button className="w-full rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">Afficher le rapport</button>
                        </div>
                    </form>

                    <p className="text-xs text-slate-500">
                        Les encaissements sont classés par date de paiement; les remboursements par date de remboursement. Les annulations sont exclues des encaissements et indiquées à part. Les remises sont classées par date d’application.
                    </p>

                    <section className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5" aria-label="Synthèse des rapports financiers">
                        {[
                            ['Encaissements', report.summary.collected],
                            ['Remboursements', report.summary.refunds],
                            ['Net de la période', report.summary.net],
                            ['Remises appliquées', report.summary.discounts],
                            ['Paiements annulés', report.summary.cancelled],
                        ].map(([label, amount]) => (
                            <article key={label} className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <p className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</p>
                                <p className="mt-2 text-xl font-bold text-slate-900">{formatMoney(amount)}</p>
                            </article>
                        ))}
                    </section>

                    <MovementTable title="Encaissements par mode de paiement" rows={report.byMethod} methodLabels />
                    <MovementTable title="Encaissements par filière" rows={report.byProgram} />
                    <MovementTable title="Encaissements par année universitaire" rows={report.byAcademicYear} />

                    <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <h2 className="border-b border-slate-100 px-5 py-4 text-lg font-bold text-slate-900">Remises, bourses et exonérations</h2>
                        {report.discountsByType.length === 0 ? (
                            <p className="p-5 text-sm text-slate-500">Aucune remise appliquée sur la période.</p>
                        ) : (
                            <div className="divide-y divide-slate-100">
                                {report.discountsByType.map(item => (
                                    <div key={item.discount_type} className="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                                        <span className="font-medium text-slate-800">{discountTypeLabels[item.discount_type] ?? item.discount_type} ({item.count})</span>
                                        <span className="font-semibold text-slate-900">{formatMoney(item.amount)}</span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>
                </div>
            </main>
        </AuthenticatedLayout>
    );
}
