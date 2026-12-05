import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import BackButton from '@/Components/BackButton';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { FormEventHandler } from 'react';
import { Award, ClipboardList } from 'lucide-react';
type Assessment = { id: number; title: string; subject: { code: string; name: string }; questions: { id: number; question_text: string; type: string; points: string; options: { id: number; option_text: string; is_correct: boolean }[] }[] };
type Signal = { id: number; signal: string; created_at: string };
type Attempt = { id: number; score: string | null; status: string; submitted_at: string | null; submission_reason: string; focus_violations: number; anti_cheat_exempted_at: string | null; anti_cheat_exemption_reason: string | null; anti_cheat_reviewed_at: string | null; reviewed_by: { name: string } | null; violations: Signal[]; enrollment: { student: { registration_number: string; first_name: string; last_name: string } }; answers: { question_id: number; answer_text: string | null; question: { question_text: string; type: string }; option: { option_text: string } | null }[] };
type RankedAttempt = { rank: number; score: number; submitted_at: string | null; focus_violations: number; student: { registration_number: string; first_name: string; last_name: string } };
const signalLabels: Record<string, string> = { focus_lost: 'Perte de focus', tab_hidden: 'Onglet masqué', navigation: 'Navigation hors de l’épreuve', fullscreen_exit: 'Sortie du plein écran', clipboard_copy: 'Copie', clipboard_paste: 'Collage' };
/**
 * Affiche le résumé d’une tentative et permet d’en consulter le détail.
 */
function AttemptCard({ assessment, attempt }: { assessment: Assessment; attempt: Attempt }) {
    const form = useForm({ score: attempt.score ?? '' });
    const exemptionForm = useForm({ reason: '' });
    const reviewForm = useForm({});
    const submit: FormEventHandler = event => { event.preventDefault(); form.post(route('teacher.assessments.correct', [assessment.id, attempt.id]), { preserveScroll: true }); };
    const grantExemption: FormEventHandler = event => { event.preventDefault(); exemptionForm.post(route('teacher.assessments.anti-cheat.exempt', attempt.id), { preserveScroll: true, onSuccess: () => exemptionForm.reset() }); };
    const markReviewed = () => reviewForm.post(route('teacher.assessments.anti-cheat.review', attempt.id), { preserveScroll: true });
    return <article className="space-y-4 border-t p-5">
        <div className="flex flex-wrap items-center justify-between gap-2"><h3 className="font-semibold">{attempt.enrollment.student.registration_number} · {attempt.enrollment.student.first_name} {attempt.enrollment.student.last_name}</h3><span className="text-sm text-slate-600">{attempt.status === 'corrected' ? `Note : ${attempt.score} / 10` : attempt.status === 'submitted' && attempt.score !== null ? `Note automatique provisoire : ${attempt.score} / 10 · À confirmer` : attempt.status === 'submitted' ? 'À corriger' : 'En cours'}</span></div>
        {attempt.focus_violations > 0 && <section className="space-y-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-950">
            <p className="font-semibold">Signalement anti-triche · {attempt.focus_violations} signal(aux)</p>
            <p>Les signaux du navigateur ne prouvent pas une fraude. La note n’est pas annulée automatiquement; examinez le contexte avant toute décision.</p>
            {attempt.violations?.map(signal => <p key={signal.id}>{signalLabels[signal.signal] ?? signal.signal} · {new Date(signal.created_at).toLocaleString()}</p>)}
            {attempt.anti_cheat_reviewed_at ? <p className="font-medium">Signalement examiné par {attempt.reviewed_by?.name ?? 'un responsable'} le {new Date(attempt.anti_cheat_reviewed_at).toLocaleString()}.</p> : <button type="button" disabled={reviewForm.processing} onClick={markReviewed} className="rounded-lg border border-amber-400 px-3 py-1.5 font-semibold disabled:opacity-50">{reviewForm.processing ? 'Enregistrement…' : 'Marquer comme examiné'}</button>}
        </section>}
        {attempt.anti_cheat_exempted_at && <p className="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">Aménagement anti-triche accordé : {attempt.anti_cheat_exemption_reason}</p>}
        {attempt.status === 'in_progress' && !attempt.anti_cheat_exempted_at && <form onSubmit={grantExemption} className="space-y-2 rounded-lg border border-indigo-100 bg-indigo-50/50 p-3">
            <label className="block text-sm font-medium">Motif de l’aménagement (sans donnée médicale sensible)<textarea required minLength={5} maxLength={500} value={exemptionForm.data.reason} onChange={event => exemptionForm.setData('reason', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300 text-sm" /></label>
            {exemptionForm.errors.reason && <p role="alert" className="text-sm text-red-700">{exemptionForm.errors.reason}</p>}
            <button disabled={exemptionForm.processing} className="rounded-lg border border-indigo-300 px-3 py-2 text-sm font-semibold text-indigo-900 disabled:opacity-50">{exemptionForm.processing ? 'Enregistrement…' : 'Accorder un aménagement à cette tentative'}</button>
        </form>}
        {attempt.submission_reason === 'timeout' && <p className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">Copie remise automatiquement à la fin du temps imparti.</p>}
        {assessment.questions.map(question => { const answer = attempt.answers.find(item => item.question_id === question.id); return <div key={question.id} className="rounded-lg bg-slate-50 p-3"><p className="text-sm font-medium">{question.question_text}</p><p className="mt-2 whitespace-pre-wrap text-sm text-slate-700">{answer?.option?.option_text ?? answer?.answer_text ?? 'Aucune réponse déposée'}</p></div>; })}
        {attempt.status === 'submitted' && <form onSubmit={submit} className="flex flex-wrap items-end gap-3"><label className="text-sm font-medium">Note sur 10<input required type="number" min="0" max="10" step="0.01" value={form.data.score} onChange={e => form.setData('score', e.target.value)} className="mt-1 block w-40 rounded-lg border-slate-300" /></label><button disabled={form.processing} className="rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white">{form.processing ? 'Enregistrement…' : 'Enregistrer la correction'}</button>{form.errors.score && <p className="text-sm text-red-700">{form.errors.score}</p>}</form>}
    </article>;
}
/**
 * Affiche l’écran qui gère les évaluations, questions, tentatives et résultats.
 */
export default function Results({ assessment, attempts, ranking, summary }: { assessment: Assessment; attempts: { data: Attempt[]; links: { url: string | null; label: string; active: boolean }[] }; ranking: RankedAttempt[]; summary: { total: number; submitted: number; corrected: number; in_progress: number; average: number; highest: number | null } }) {
    const { flash } = usePage().props as unknown as { flash: { success?: string } };
    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-indigo-600">Copies d’évaluation</p><h1 className="mt-1 text-2xl font-semibold">{assessment.title}</h1><p className="mt-1 text-sm text-slate-600">{assessment.subject.code} · {assessment.subject.name}</p></div>}>
        <Head title={`Copies · ${assessment.title}`} />
        <main className="min-h-[calc(100vh-4rem)] bg-slate-50 px-4 py-7 sm:px-6 lg:px-8"><div className="mx-auto max-w-5xl space-y-6">
            <BackButton href={route('teacher.assessments.index')} label="Retour aux évaluations" />
            <section className="overflow-hidden rounded-2xl bg-gradient-to-r from-slate-950 via-indigo-950 to-indigo-800 p-6 text-white shadow-sm sm:p-8"><div className="flex flex-wrap items-center justify-between gap-5"><div><p className="text-sm text-indigo-200">Copies et résultats · {assessment.subject.code}</p><h2 className="mt-1 text-2xl font-bold sm:text-3xl">{assessment.title}</h2><p className="mt-2 text-sm text-indigo-100">Classement, suivi des corrections et consultation des réponses.</p></div><div className="flex items-center gap-3"><div className="rounded-2xl bg-white/10 p-4"><Award className="h-8 w-8" /></div><div><p className="text-2xl font-bold">{ranking.length}</p><p className="text-xs text-indigo-100">copie{ranking.length === 1 ? '' : 's'} classée{ranking.length === 1 ? '' : 's'}</p></div></div></div></section>
            {flash.success && <p role="status" className="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{flash.success}</p>}
            <section aria-label="Synthèse des résultats" className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">{[
                ['Copies reçues', summary.total], ['À corriger', summary.submitted], ['Corrigées', summary.corrected], ['Moyenne / 10', summary.corrected ? Number(summary.average).toFixed(2) : '—'], ['Meilleure note', summary.highest === null ? '—' : `${Number(summary.highest).toFixed(2)} / 10`],
            ].map(([label, value]) => <article key={label} className="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"><p className="text-sm text-slate-500">{label}</p><p className="mt-1 text-2xl font-bold text-slate-900">{value}</p></article>)}</section>
            <section className="overflow-hidden rounded-xl border bg-white"><div className="border-b p-5"><h2 className="font-semibold">Classement des résultats</h2><p className="mt-1 text-sm text-slate-500">Classement par note décroissante. Les copies écrites en attente de correction ne sont pas encore classées.</p></div>{ranking.length === 0 ? <p className="p-5 text-sm text-slate-600">Aucune copie corrigée pour le moment.</p> : <div className="overflow-x-auto"><table className="w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-5 py-3">Rang</th><th className="px-5 py-3">Étudiant</th><th className="px-5 py-3">Matricule</th><th className="px-5 py-3">Note / 10</th><th className="px-5 py-3">Remise</th><th className="px-5 py-3">Signalement</th></tr></thead><tbody className="divide-y">{ranking.map((item, index) => <tr key={`${item.student.registration_number}-${index}`}><td className="px-5 py-3 font-semibold">{item.rank}</td><td className="px-5 py-3">{item.student.first_name} {item.student.last_name}</td><td className="px-5 py-3">{item.student.registration_number}</td><td className="px-5 py-3 font-semibold">{Number(item.score).toFixed(2)}</td><td className="px-5 py-3">{item.submitted_at ? new Date(item.submitted_at).toLocaleString() : '—'}</td><td className="px-5 py-3">{item.focus_violations > 0 ? <span className="text-amber-800">À examiner · {item.focus_violations}</span> : '—'}</td></tr>)}</tbody></table></div>}</section>
            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div className="flex items-center gap-3 border-b border-slate-100 px-5 py-4"><div className="rounded-lg bg-indigo-50 p-2 text-indigo-700"><ClipboardList className="h-4 w-4" /></div><div><h2 className="font-semibold text-slate-900">Copies remises</h2><p className="text-xs text-slate-500">Consultation et correction</p></div></div>{attempts.data.length === 0 ? <p className="p-6 text-sm text-slate-600">Aucune copie remise.</p> : attempts.data.map(attempt => <AttemptCard key={attempt.id} assessment={assessment} attempt={attempt} />)}</section>
        </div></main>
    </AuthenticatedLayout>;
}
