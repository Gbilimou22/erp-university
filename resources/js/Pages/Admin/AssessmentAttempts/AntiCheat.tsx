import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import BackButton from '@/Components/BackButton';
import { Head, useForm, usePage } from '@inertiajs/react';
import { FormEventHandler } from 'react';

type Signal = { signal: string; occurred_at: string };
type Attempt = {
    id: number;
    focus_violations: number;
    anti_cheat_reviewed_at: string | null;
    reviewed_by: string | null;
    assessment: { id: number; title: string; subject: { code: string; name: string }; teacher: string };
    student: { registration_number: string; name: string };
    signals: Signal[];
};

const signalLabels: Record<string, string> = {
    focus_lost: 'Perte de focus',
    tab_hidden: 'Onglet masqué',
    navigation: 'Navigation hors de l’épreuve',
    fullscreen_exit: 'Sortie du plein écran',
    clipboard_copy: 'Copie',
    clipboard_paste: 'Collage',
};

function AttemptCard({ attempt }: { attempt: Attempt }) {
    const form = useForm({ reason: '' });
    const reviewForm = useForm({});
    const markReviewed = () => reviewForm.post(route('admin.assessment-attempts.anti-cheat.review', attempt.id), { preserveScroll: true });
    const submit: FormEventHandler = event => {
        event.preventDefault();
        form.post(route('admin.assessment-attempts.anti-cheat.exempt', attempt.id), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return <article className="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
        <div>
            <h2 className="font-semibold text-slate-900">{attempt.student.registration_number} · {attempt.student.name}</h2>
            <p className="mt-1 text-sm text-slate-600">{attempt.assessment.title} · {attempt.assessment.subject.code} · Enseignant : {attempt.assessment.teacher}</p>
        </div>
        <p className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-950">
            {attempt.focus_violations} signal(aux). Un signal du navigateur n’est pas une preuve de fraude et ne justifie pas, à lui seul, une sanction.
        </p>
        {attempt.signals.length > 0 && <ul className="space-y-1 text-sm text-slate-600">
            {attempt.signals.map((signal, index) => <li key={`${signal.signal}-${index}`}>{signalLabels[signal.signal] ?? signal.signal} · {new Date(signal.occurred_at).toLocaleString()}</li>)}
        </ul>}
        {attempt.focus_violations > 0 && (attempt.anti_cheat_reviewed_at
            ? <p className="text-sm font-medium text-emerald-800">Signalement examiné par {attempt.reviewed_by ?? 'un responsable'} le {new Date(attempt.anti_cheat_reviewed_at).toLocaleString()}.</p>
            : <button type="button" disabled={reviewForm.processing} onClick={markReviewed} className="rounded-lg border border-amber-400 px-3 py-1.5 text-sm font-semibold text-amber-950 disabled:opacity-50">{reviewForm.processing ? 'Enregistrement…' : 'Marquer les signaux comme examinés'}</button>)}
        <form onSubmit={submit} className="space-y-2 border-t border-slate-100 pt-4">
            <label className="block text-sm font-medium text-slate-700">
                Motif administratif de l’aménagement
                <textarea required minLength={5} maxLength={500} value={form.data.reason} onChange={event => form.setData('reason', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300 text-sm" placeholder="Indiquez la mesure pédagogique validée, sans donnée médicale sensible." />
            </label>
            {form.errors.reason && <p role="alert" className="text-sm text-red-700">{form.errors.reason}</p>}
            <button disabled={form.processing} className="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">
                {form.processing ? 'Enregistrement…' : 'Accorder une exemption pour cette tentative'}
            </button>
        </form>
    </article>;
}

export default function AntiCheat({ attempts }: { attempts: { data: Attempt[]; links: { url: string | null; label: string; active: boolean }[] } }) {
    const { flash } = usePage().props as unknown as { flash: { success?: string } };

    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-indigo-600">Suivi des évaluations</p><h1 className="mt-1 text-2xl font-semibold">Aménagements anti-triche</h1></div>}>
        <Head title="Aménagements anti-triche" />
        <main className="mx-auto max-w-5xl space-y-5 px-4 py-7 sm:px-6 lg:px-8">
            <BackButton href={route('admin.dashboard')} label="Retour au tableau de bord" />
            {flash.success && <p role="status" className="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{flash.success}</p>}
            <p className="rounded-xl border border-slate-200 bg-white p-4 text-sm leading-6 text-slate-700">
                Cette liste est limitée aux tentatives en cours des départements autorisés. Les exemptions doivent être motivées. La plateforme ne collecte ni image, ni audio, ni capture d’écran.
            </p>
            {attempts.data.length === 0 ? <p className="rounded-xl border bg-white p-6 text-sm text-slate-600">Aucune tentative active ne nécessite actuellement d’examen ou d’aménagement.</p> : attempts.data.map(attempt => <AttemptCard key={attempt.id} attempt={attempt} />)}
        </main>
    </AuthenticatedLayout>;
}
