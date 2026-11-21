/* FICHIER MAINTENABLE : resources/js/Pages/Student/Assessments/Show.tsx */
/* Rôle : fournir une interface ou une logique frontend liée au ERP University. */
/* Maintenance : conserver les types, les états Inertia et les interactions accessibles. */

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

// SECTION FRANCAISE : type Option — definit la structure TypeScript des informations utilisees dans cette partie.
type Option = { id: number; option_text: string };
// SECTION FRANCAISE : type Question — definit la structure TypeScript des informations utilisees dans cette partie.
type Question = { id: number; question_text: string; type: 'qcm' | 'direct'; points: string; options: Option[] };
// SECTION FRANCAISE : type Assessment — definit la structure TypeScript des informations utilisees dans cette partie.
type Assessment = { id: number; title: string; instructions: string | null; type: string; anti_cheat_enabled: boolean; duration_minutes: number | null; deadline: string; subject: { code: string; name: string } };
// SECTION FRANCAISE : type Answer — definit la structure TypeScript des informations utilisees dans cette partie.
type Answer = { question_id: number; option_id: string; answer_text: string };

// SECTION FRANCAISE : fonction Countdown — prepare les donnees ou gere une interaction utilisateur de cet ecran.
function Countdown({ deadline, active, onExpire }: { deadline: string; active: boolean; onExpire: () => void }) {
    const [secondsLeft, setSecondsLeft] = useState(Math.max(0, Math.floor((new Date(deadline).getTime() - Date.now()) / 1000)));
    const onExpireRef = useRef(onExpire);
    onExpireRef.current = onExpire;

    // SECTION FRANCAISE : effet React — synchronise l ecran ou nettoie les ecouteurs temporaires.
    useEffect(() => {
        if (!active) return;
        // SECTION FRANCAISE : action update — gere un calcul, un envoi ou une mise a jour locale de l interface.
        const update = () => {
            const remaining = Math.max(0, Math.floor((new Date(deadline).getTime() - Date.now()) / 1000));
            setSecondsLeft(remaining);
            if (remaining === 0) onExpireRef.current();
        };
        update();
        const timer = window.setInterval(update, 1000);
        return () => window.clearInterval(timer);
    }, [active, deadline]);

    return <strong className="font-mono text-xl text-amber-950">{`${Math.floor(secondsLeft / 60).toString().padStart(2, '0')}:${(secondsLeft % 60).toString().padStart(2, '0')}`}</strong>;
}

// SECTION FRANCAISE : fonction Show — prepare les donnees ou gere une interaction utilisateur de cet ecran.
export default function Show({ assessment, attempt, questions, savedAnswers }: { assessment: Assessment; attempt: { status: string; score: string | null; submitted_at: string | null; submission_reason: string } | null; questions: Question[]; savedAnswers: Record<number, { option_id: number | null; answer_text: string | null }> }) {
    const { flash } = usePage().props as unknown as { flash: { success?: string } };
    const form = useForm({ answers: questions.map(q => ({ question_id: q.id, option_id: String(savedAnswers[q.id]?.option_id ?? ''), answer_text: savedAnswers[q.id]?.answer_text ?? '' })) });
    const autoSubmitted = useRef(false);
    const violationSubmitted = useRef(false);
    const normalSubmission = useRef(false);
    const answersRef = useRef<Answer[]>(form.data.answers);
    const answerRevision = useRef(0);
    const lastSavedRevision = useRef(0);
    const saveInProgress = useRef(false);
    const [violationTriggered, setViolationTriggered] = useState(false);
    const [saveState, setSaveState] = useState<'idle' | 'saving' | 'saved' | 'error'>('idle');
    const [saveError, setSaveError] = useState('');
    answersRef.current = form.data.answers;

    // SECTION FRANCAISE : action submit — gere un calcul, un envoi ou une mise a jour locale de l interface.
    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        normalSubmission.current = true;
        form.post(route('student.assessments.submit', assessment.id), {
            preserveScroll: true,
            onFinish: () => { normalSubmission.current = false; },
        });
    };

    // SECTION FRANCAISE : action submitAtDeadline — gere un calcul, un envoi ou une mise a jour locale de l interface.
    const submitAtDeadline = () => {
        if (!attempt || attempt.status !== 'in_progress' || autoSubmitted.current || normalSubmission.current) return;
        autoSubmitted.current = true;
        normalSubmission.current = true;
        form.post(route('student.assessments.submit', assessment.id), {
            preserveScroll: true,
            onFinish: () => { normalSubmission.current = false; },
        });
    };

    // SECTION FRANCAISE : action updateAnswer — gere un calcul, un envoi ou une mise a jour locale de l interface.
    const updateAnswer = (index: number, field: 'option_id' | 'answer_text', value: string) => {
        answerRevision.current += 1;
        form.setData('answers', form.data.answers.map((answer, i) => i === index ? { ...answer, [field]: value } : answer));
    };

    // SECTION FRANCAISE : action saveAnswersRef — gere un calcul, un envoi ou une mise a jour locale de l interface.
    const saveAnswersRef = useRef<() => Promise<void>>(async () => {});
    saveAnswersRef.current = async () => {
        if (!attempt || attempt.status !== 'in_progress' || normalSubmission.current || violationSubmitted.current || saveInProgress.current) return;
        saveInProgress.current = true;
        setSaveState('saving');
        setSaveError('');

        try {
            do {
                const revision = answerRevision.current;
                const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
                const response = await fetch(route('student.assessments.answers.save', assessment.id), {
                    method: 'PUT',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                    },
                    body: JSON.stringify({ answers: answersRef.current }),
                });

                if (!response.ok) {
                    throw new Error(response.status === 419
                        ? 'Votre session a expiré. Rechargez la page pour continuer.'
                        : 'La sauvegarde automatique a échoué. Vérifiez votre connexion et réessayez.');
                }

                lastSavedRevision.current = revision;
                if (response.status !== 204) {
                    const result = await response.json() as { submitted?: boolean };
                    if (result.submitted) {
                        autoSubmitted.current = true;
                        router.reload({ only: ['attempt', 'questions', 'savedAnswers'] });
                        return;
                    }
                }
            } while (lastSavedRevision.current !== answerRevision.current);

            setSaveState('saved');
        } catch (error) {
            setSaveState('error');
            setSaveError(error instanceof Error ? error.message : 'La sauvegarde automatique a échoué.');
        } finally {
            saveInProgress.current = false;
        }
    };

    // SECTION FRANCAISE : effet React — synchronise l ecran ou nettoie les ecouteurs temporaires.
    useEffect(() => {
        if (!attempt || attempt.status !== 'in_progress' || Date.now() >= new Date(assessment.deadline).getTime()) return;
        const timeout = window.setTimeout(() => { void saveAnswersRef.current(); }, 1200);
        return () => window.clearTimeout(timeout);
    }, [form.data.answers, assessment.deadline, attempt?.status]);

    // SECTION FRANCAISE : action submitForViolation — gere un calcul, un envoi ou une mise a jour locale de l interface.
    const submitForViolation = (reason: 'focus_lost' | 'tab_hidden' | 'navigation') => {
        if (!assessment.anti_cheat_enabled || !attempt || attempt.status !== 'in_progress' || normalSubmission.current || violationSubmitted.current) return;
        violationSubmitted.current = true;
        setViolationTriggered(true);
        const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
        const url = route('student.assessments.submit', assessment.id);
        void fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf ?? '',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ reason, answers: answersRef.current }),
        }).then(response => {
            if (!response.ok) throw new Error('La soumission n’a pas été confirmée par le serveur.');
            router.reload({ only: ['attempt', 'questions', 'savedAnswers'] });
        }).catch(() => {
            violationSubmitted.current = false;
            setSaveState('error');
            setSaveError('La soumission n’a pas été confirmée. Veuillez rétablir la connexion puis remettre la copie.');
        });
    };

    // SECTION FRANCAISE : effet React — synchronise l ecran ou nettoie les ecouteurs temporaires.
    useEffect(() => {
        if (!assessment.anti_cheat_enabled || !attempt || attempt.status !== 'in_progress') return;
        const onVisibility = () => { if (document.visibilityState === 'hidden') submitForViolation('tab_hidden'); };
        const onPageHide = () => submitForViolation('navigation');
        const onFocus = () => {
            if (violationSubmitted.current) window.setTimeout(() => router.reload({ only: ['attempt', 'questions', 'savedAnswers'] }), 700);
        };
        document.addEventListener('visibilitychange', onVisibility);
        window.addEventListener('pagehide', onPageHide);
        window.addEventListener('focus', onFocus);
        return () => {
            document.removeEventListener('visibilitychange', onVisibility);
            window.removeEventListener('pagehide', onPageHide);
            window.removeEventListener('focus', onFocus);
        };
    }, [attempt?.status, assessment.anti_cheat_enabled, assessment.id]);

    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-emerald-700">{assessment.subject.code} · {assessment.subject.name}</p><h1 className="mt-1 text-2xl font-semibold">{assessment.title}</h1></div>}>
        <Head title={assessment.title} />
        <main className="mx-auto max-w-4xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            {flash.success && <p role="status" className="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{flash.success}</p>}
            {assessment.instructions && <p className="rounded-xl border bg-white p-4 text-sm leading-6">{assessment.instructions}</p>}
            {!attempt ? <section className="rounded-xl border bg-white p-6"><p className="text-sm text-slate-700">Une seule tentative est autorisée. {assessment.duration_minutes ? `Vous aurez ${assessment.duration_minutes} minutes après le démarrage.` : ''} La copie doit être remise avant la fin de l’évaluation.</p>{assessment.anti_cheat_enabled && <p className="mt-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm font-medium text-red-900">Restez sur cette page pendant toute l’épreuve. Changer d’onglet ou de fenêtre, suivre un lien ou quitter la page soumet immédiatement votre copie.</p>}<button onClick={() => router.post(route('student.assessments.start', assessment.id))} className="mt-4 rounded-lg bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white">Démarrer l’évaluation</button></section> : attempt.status === 'in_progress' ? <>
                <div className="sticky top-2 z-10 flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 p-4"><span className="text-sm font-medium text-amber-950">Temps restant</span><Countdown deadline={assessment.deadline} active onExpire={submitAtDeadline} /></div>
                <form onSubmit={submit} className="space-y-4">{questions.map((q, qi) => <fieldset key={q.id} className="rounded-xl border border-slate-200 bg-white p-5"><legend className="px-2 text-sm font-semibold">Question {qi + 1} · {q.points} point(s)</legend><p className="mb-4 whitespace-pre-wrap text-sm leading-6">{q.question_text}</p>{q.type === 'qcm' ? <div className="space-y-2">{q.options.map(option => <label key={option.id} className="flex gap-3 rounded-lg border p-3 text-sm"><input type="radio" name={`question-${q.id}`} checked={String(form.data.answers[qi]?.option_id) === String(option.id)} onChange={() => updateAnswer(qi, 'option_id', String(option.id))} />{option.option_text}</label>)}</div> : <textarea rows={5} maxLength={10000} value={form.data.answers[qi]?.answer_text ?? ''} onChange={event => updateAnswer(qi, 'answer_text', event.target.value)} className="w-full rounded-lg border-slate-300 text-sm" placeholder="Votre réponse" />}</fieldset>)}<div className="flex flex-wrap items-center gap-4"><button disabled={form.processing} className="rounded-lg bg-emerald-700 px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">{form.processing ? 'Remise en cours…' : 'Remettre ma copie'}</button><p aria-live="polite" className="text-sm text-slate-600">{saveState === 'saving' ? 'Enregistrement des réponses…' : saveState === 'saved' ? 'Réponses enregistrées' : ''}</p></div>{saveState === 'error' && <p role="alert" className="text-sm text-red-700">{saveError} <button type="button" className="font-semibold underline" onClick={() => { void saveAnswersRef.current(); }}>Réessayer</button></p>}</form>
            </> : violationTriggered && attempt.status === 'in_progress' ? <section role="alert" className="rounded-xl border border-red-200 bg-red-50 p-6"><h2 className="font-semibold text-red-900">Évaluation soumise automatiquement</h2><p className="mt-2 text-sm text-red-800">La page a perdu le focus ou a été quittée. Votre copie est en cours d’enregistrement ; elle est verrouillée.</p></section> : <section className="rounded-xl border bg-white p-6"><h2 className="font-semibold">Copie remise</h2><p className="mt-2 text-sm text-slate-600">{attempt.submission_reason === 'timeout' ? 'Le temps imparti est écoulé. Votre copie a été remise automatiquement.' : ['focus_lost', 'tab_hidden', 'navigation'].includes(attempt.submission_reason) ? 'Soumission automatique : la page d’évaluation a perdu le focus ou a été quittée.' : ''}</p>            {['focus_lost', 'tab_hidden', 'navigation'].includes(attempt.submission_reason) && <p className="mt-2 rounded-lg bg-amber-50 p-3 text-sm font-medium text-amber-900">Violation enregistrée pour vérification. La note est calculée selon la copie remise et n’est pas automatiquement mise à zéro.</p>}<p className="mt-2 text-sm text-slate-600">{attempt.status === 'corrected' ? `Note : ${attempt.score ?? '—'} / 10` : attempt.score !== null ? `Note automatique provisoire : ${attempt.score} / 10. Les réponses écrites restent à corriger par l’enseignant.` : 'Correction écrite en attente par l’enseignant.'}</p></section>}
        </main>
    </AuthenticatedLayout>;
}
