import { Head } from '@inertiajs/react';
import { Award, CreditCard, Lock, ClipboardList } from 'lucide-react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { feeStatusStyles, formatDueDate, formatMoney } from '@/Components/Finance/FeeOperations';

interface Child {
    id: number;
    name: string;
    registration_number: string;
    faculty?: string | null;
    department?: string | null;
    program?: string | null;
    level?: string | null;
    academic_year?: string | null;
    relationship: string;
    rights: { grades: boolean; payments: boolean; documents: boolean };
}
interface GradeRow {
    id: number;
    score: number | string;
    assessment_label?: string | null;
    published_at?: string | null;
    subject?: { code: string; name: string };
    enrollment?: { academic_year?: { name: string } };
}
interface FeeRow {
    id: number;
    title: string;
    amount: number;
    paid_amount: number;
    balance: number;
    due_date: string | null;
    status: string;
    academic_year?: string | null;
    payments: Array<{ receipt_number?: string | null; amount: number; payment_method?: string | null; paid_at?: string | null }>;
}
interface Finance { fees: FeeRow[]; summary: { total_amount: number; total_paid: number; balance: number } }
interface Certificate { id: number; certificate_type: string; reference_number: string; issued_at?: string | null }

const formatDate = (value?: string | null) => (value ? new Date(value).toLocaleDateString('fr-FR') : '—');
const statusInfo = (status: string): [string, string] => (feeStatusStyles as unknown as Record<string, [string, string]>)[status] ?? [status, 'bg-slate-100 text-slate-700'];

function Locked({ label }: { label: string }) {
    return <p className="mt-3 flex items-center gap-2 text-sm text-slate-500"><Lock className="h-4 w-4" />{label} : l’accès n’a pas été autorisé pour ce compte.</p>;
}

/**
 * Suivi d'un étudiant rattaché : chaque section n'apparaît que si le droit correspondant a été accordé.
 */
export default function ParentChildShow({ child, grades, finance, certificates }: { child: Child; grades: GradeRow[] | null; finance: Finance | null; certificates: Certificate[] | null }) {
    return (
        <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-[0.14em] text-indigo-700">Portail parent</p><h1 className="mt-1 text-2xl font-semibold text-slate-900">{child.name}</h1><p className="mt-1 text-sm text-slate-500">{child.registration_number}</p></div>}>
            <Head title={`${child.name} · Portail parent`} />
            <main className="min-h-[calc(100vh-4rem)] bg-slate-50 px-4 py-6 sm:px-6 lg:px-8">
                <div className="mx-auto max-w-4xl space-y-6">
                    <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 className="text-sm font-semibold uppercase text-slate-500">Inscription</h2>
                        <dl className="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                            <div className="flex justify-between gap-4"><dt className="text-slate-500">Faculté</dt><dd>{child.faculty ?? '—'}</dd></div>
                            <div className="flex justify-between gap-4"><dt className="text-slate-500">Département</dt><dd>{child.department ?? '—'}</dd></div>
                            <div className="flex justify-between gap-4"><dt className="text-slate-500">Filière</dt><dd>{child.program ?? '—'}</dd></div>
                            <div className="flex justify-between gap-4"><dt className="text-slate-500">Niveau</dt><dd>{child.level ?? '—'}</dd></div>
                            <div className="flex justify-between gap-4"><dt className="text-slate-500">Année</dt><dd>{child.academic_year ?? '—'}</dd></div>
                        </dl>
                    </section>

                    <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 className="flex items-center gap-2 font-semibold text-slate-900"><ClipboardList className="h-4 w-4 text-indigo-700" />Résultats publiés</h2>
                        {grades === null ? <Locked label="Notes" /> : grades.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucune note publiée pour le moment.</p> : (
                            <div className="mt-3 overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="text-xs uppercase text-slate-500"><tr><th className="py-2 pr-4">Matière</th><th className="py-2 pr-4">Évaluation</th><th className="py-2 pr-4">Année</th><th className="py-2 pr-4">Note</th><th className="py-2">Publiée le</th></tr></thead>
                                    <tbody>{grades.map(grade => (
                                        <tr key={grade.id} className="border-t border-slate-100">
                                            <td className="py-2 pr-4">{grade.subject ? `${grade.subject.code} · ${grade.subject.name}` : '—'}</td>
                                            <td className="py-2 pr-4">{grade.assessment_label ?? '—'}</td>
                                            <td className="py-2 pr-4">{grade.enrollment?.academic_year?.name ?? '—'}</td>
                                            <td className="py-2 pr-4 font-semibold">{grade.score}</td>
                                            <td className="py-2">{formatDate(grade.published_at)}</td>
                                        </tr>
                                    ))}</tbody>
                                </table>
                            </div>
                        )}
                    </section>

                    <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 className="flex items-center gap-2 font-semibold text-slate-900"><CreditCard className="h-4 w-4 text-indigo-700" />Frais et paiements</h2>
                        {finance === null ? <Locked label="Paiements" /> : (
                            <>
                                <div className="mt-3 grid gap-3 sm:grid-cols-3">
                                    <div className="rounded-xl bg-slate-50 p-3"><p className="text-xs text-slate-500">Total dû</p><p className="mt-1 font-bold text-slate-900">{formatMoney(finance.summary.total_amount)}</p></div>
                                    <div className="rounded-xl bg-slate-50 p-3"><p className="text-xs text-slate-500">Déjà payé</p><p className="mt-1 font-semibold text-emerald-700">{formatMoney(finance.summary.total_paid)}</p></div>
                                    <div className="rounded-xl bg-slate-50 p-3"><p className="text-xs text-slate-500">Solde restant</p><p className="mt-1 font-bold text-slate-900">{formatMoney(finance.summary.balance)}</p></div>
                                </div>
                                {finance.fees.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucun frais enregistré.</p> : (
                                    <div className="mt-4 space-y-3">{finance.fees.map(fee => {
                                        const [label, style] = statusInfo(fee.status);
                                        return (
                                            <article key={fee.id} className="rounded-xl border border-slate-200 p-4">
                                                <div className="flex flex-wrap items-start justify-between gap-3">
                                                    <div>
                                                        <div className="flex flex-wrap items-center gap-2"><h3 className="font-semibold text-slate-900">{fee.title}</h3><span className={`inline-flex rounded-full px-2 py-0.5 text-xs font-semibold ${style}`}>{label}</span></div>
                                                        <p className="mt-1 text-xs text-slate-500">{fee.academic_year ?? '—'} · Échéance : {formatDueDate(fee.due_date)}</p>
                                                    </div>
                                                    <div className="text-right text-sm"><p className="font-bold text-slate-900">Solde : {formatMoney(fee.balance)}</p><p className="text-xs text-slate-500">Net {formatMoney(fee.amount)} · Payé {formatMoney(fee.paid_amount)}</p></div>
                                                </div>
                                                {fee.payments.length > 0 && (
                                                    <ul className="mt-3 space-y-1 border-t border-slate-100 pt-3 text-xs text-slate-600">
                                                        {fee.payments.map((payment, index) => <li key={index}>{formatDate(payment.paid_at)} · {formatMoney(payment.amount)}{payment.payment_method ? ` · ${payment.payment_method}` : ''}{payment.receipt_number ? ` · reçu ${payment.receipt_number}` : ''}</li>)}
                                                    </ul>
                                                )}
                                            </article>
                                        );
                                    })}</div>
                                )}
                            </>
                        )}
                    </section>

                    <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 className="flex items-center gap-2 font-semibold text-slate-900"><Award className="h-4 w-4 text-amber-700" />Diplômes et attestations</h2>
                        {certificates === null ? <Locked label="Documents" /> : certificates.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucun document délivré pour le moment.</p> : (
                            <ul className="mt-3 space-y-2 text-sm">{certificates.map(certificate => (
                                <li key={certificate.id} className="flex flex-wrap justify-between gap-2"><span className="font-medium">{certificate.certificate_type}</span><span className="text-xs text-slate-500">{certificate.reference_number} · {formatDate(certificate.issued_at)}</span></li>
                            ))}</ul>
                        )}
                    </section>
                </div>
            </main>
        </AuthenticatedLayout>
    );
}
