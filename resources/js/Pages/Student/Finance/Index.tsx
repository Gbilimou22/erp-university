/* FICHIER MAINTENABLE : resources/js/Pages/Student/Finance/Index.tsx */
/* Rôle : fournir une interface ou une logique frontend liée au ERP University. */
/* Maintenance : conserver les types, les états Inertia et les interactions accessibles. */

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import { ArrowRight, CalendarDays, CreditCard, ReceiptText } from 'lucide-react';

// SECTION FRANCAISE : type Payment — definit la structure TypeScript des informations utilisees dans cette partie.
type Payment = { reference_number: string; amount: number; payment_method: string; paid_at: string | null };
// SECTION FRANCAISE : type Fee — definit la structure TypeScript des informations utilisees dans cette partie.
type Fee = { id: number; title: string; amount: number; paid_amount: number; balance: number; due_date: string | null; status: 'paid' | 'overdue' | 'partial' | 'due'; academic_year: string | null; payments: Payment[] };
const money = (value: number) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(value);
const date = (value: string | null) => value ? new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(new Date(`${value}T00:00:00`)) : 'Non définie';
const statusLabels = { paid: 'Payé', overdue: 'En retard', partial: 'Partiellement payé', due: 'À payer' };
const statusStyles = { paid: 'bg-emerald-50 text-emerald-800 ring-emerald-200', overdue: 'bg-red-50 text-red-800 ring-red-200', partial: 'bg-amber-50 text-amber-800 ring-amber-200', due: 'bg-slate-100 text-slate-700 ring-slate-200' };

// SECTION FRANCAISE : fonction FinanceIndex — prepare les donnees ou gere une interaction utilisateur de cet ecran.
export default function FinanceIndex({ fees, summary }: { fees: Fee[]; summary: { total_amount: number; total_paid: number; balance: number } }) {
    const cards = [
        { label: 'Montant total des frais', value: summary.total_amount, color: 'text-slate-950' },
        { label: 'Total réglé', value: summary.total_paid, color: 'text-emerald-700' },
        { label: 'Solde restant', value: summary.balance, color: summary.balance > 0 ? 'text-amber-700' : 'text-slate-950' },
    ];
    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700">Portail étudiant</p><h1 className="mt-1 text-2xl font-semibold text-slate-900">Frais et paiements</h1><p className="mt-1 text-sm text-slate-500">Consultez vos frais de scolarité et l’historique de vos règlements.</p></div>}>
        <Head title="Frais et paiements" />
        <main className="min-h-[calc(100vh-4rem)] bg-slate-50 px-4 py-7 sm:px-6 lg:px-8"><div className="mx-auto max-w-7xl space-y-6">
            <section className="rounded-3xl bg-gradient-to-br from-slate-950 via-emerald-950 to-emerald-800 p-6 text-white shadow-lg sm:p-8"><div className="flex flex-wrap items-center justify-between gap-5"><div><p className="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs text-emerald-100"><CreditCard className="h-4 w-4" />Situation financière</p><h2 className="mt-4 text-2xl font-bold sm:text-3xl">Suivi de vos frais universitaires</h2><p className="mt-2 max-w-2xl text-sm text-emerald-100">Les paiements affichés correspondent aux règlements enregistrés par la scolarité.</p></div><Link href={route('student.dashboard')} className="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/15">Tableau de bord <ArrowRight className="h-4 w-4" /></Link></div></section>
            <section className="grid gap-4 sm:grid-cols-3" aria-label="Résumé des frais">{cards.map(card => <article key={card.label} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p className="text-sm font-medium text-slate-500">{card.label}</p><p className={`mt-2 text-2xl font-bold ${card.color}`}>{money(card.value)}</p><p className="mt-1 text-xs text-slate-400">Montant dans la devise utilisée par l’établissement</p></article>)}</section>
            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div className="border-b border-slate-100 px-5 py-4"><h2 className="text-lg font-bold text-slate-900">Mes frais</h2><p className="mt-1 text-sm text-slate-500">Échéances et montants enregistrés pour vos inscriptions.</p></div>
                {fees.length === 0 ? <div className="px-6 py-14 text-center"><ReceiptText className="mx-auto h-10 w-10 text-slate-300" /><h3 className="mt-3 font-semibold text-slate-800">Aucun frais enregistré</h3><p className="mt-1 text-sm text-slate-500">Les frais associés à votre dossier apparaîtront ici.</p></div> : <div className="divide-y divide-slate-100">{fees.map(fee => <article key={fee.id} className="p-5 sm:p-6">
                    <div className="flex flex-wrap items-start justify-between gap-4"><div><div className="flex flex-wrap items-center gap-2"><h3 className="font-bold text-slate-900">{fee.title}</h3><span className={`rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset ${statusStyles[fee.status]}`}>{statusLabels[fee.status]}</span></div><p className="mt-1 text-sm text-slate-500">Année universitaire : {fee.academic_year ?? 'Non précisée'}</p></div><div className="text-left sm:text-right"><p className="text-xs text-slate-500">Solde restant</p><p className="text-xl font-bold text-slate-900">{money(fee.balance)}</p></div></div>
                    <div className="mt-4 grid gap-3 text-sm sm:grid-cols-3"><div className="rounded-xl bg-slate-50 p-3"><p className="text-xs text-slate-500">Montant dû</p><p className="mt-1 font-semibold text-slate-800">{money(fee.amount)}</p></div><div className="rounded-xl bg-slate-50 p-3"><p className="text-xs text-slate-500">Déjà payé</p><p className="mt-1 font-semibold text-emerald-700">{money(fee.paid_amount)}</p></div><div className="flex items-center gap-2 rounded-xl bg-slate-50 p-3 text-slate-600"><CalendarDays className="h-4 w-4 shrink-0" /><span>Échéance : {date(fee.due_date)}</span></div></div>
                    {fee.payments.length > 0 && <details className="mt-4"><summary className="cursor-pointer text-sm font-semibold text-emerald-800">Historique des règlements ({fee.payments.length})</summary><div className="mt-3 overflow-x-auto rounded-xl border border-slate-100"><table className="w-full min-w-[520px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-4 py-3">Date</th><th className="px-4 py-3">Référence</th><th className="px-4 py-3">Mode</th><th className="px-4 py-3 text-right">Montant</th></tr></thead><tbody className="divide-y divide-slate-100">{fee.payments.map((payment, index) => <tr key={`${fee.id}-${payment.reference_number}-${index}`}><td className="px-4 py-3">{payment.paid_at ? new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(new Date(payment.paid_at)) : '—'}</td><td className="px-4 py-3">{payment.reference_number || '—'}</td><td className="px-4 py-3">{payment.payment_method}</td><td className="px-4 py-3 text-right font-semibold">{money(payment.amount)}</td></tr>)}</tbody></table></div></details>}
                </article>)}</div>}
            </section>
            <p className="text-xs leading-5 text-slate-500">Pour toute erreur ou question sur un paiement, adressez-vous au service de la scolarité ou de la comptabilité.</p>
        </div></main>
    </AuthenticatedLayout>;
}
