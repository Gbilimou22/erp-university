import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

type Option = { id: number; option_text: string };
type Question = { id: number; question_text: string; type: 'qcm' | 'direct'; points: string; options: Option[] };
type Answer = { question_id: number; option_id: string; answer_text: string };
type Assessment = {
    id: number;
    title: string;
    instructions: string | null;
    anti_cheat_enabled: boolean;
    duration_minutes: number | null;
    deadline: string;
    subject: { code: string; name: string };
};
type Attempt = { status: string; score: string | null; submitted_at: string | null; submission_reason: string; focus_violations: number; anti_cheat_exempted_at: string | null; anti_cheat_notice_accepted_at: string | null };
type AntiCheat = { violationLimit: number };

/**
 * Affiche l’écran qui gère les évaluations, questions, tentatives et résultats.
 */
export default function Show({ assessment, attempt, questions, savedAnswers, antiCheat }: {
    assessment: Assessment;
    attempt: Attempt | null;
    questions: Question[];
    savedAnswers: Record<number, { option_id: number | null; answer_text: string | null }>;
    antiCheat: AntiCheat;
}) {
    const { flash } = usePage().props as unknown as { flash: { success?: string } };
    const [answers, setAnswers] = useState<Answer[]>(() => questions.map((question) => ({
        question_id: question.id,
        option_id: String(savedAnswers[question.id]?.option_id ?? ''),
        answer_text: savedAnswers[question.id]?.answer_text ?? '',
    })));
    const answersRef = useRef(answers);
    const autoSubmitted = useRef(false);
    const violationSubmitted = useRef(false);
    const submittingRef = useRef(false);
    const lastSignalAt = useRef(0);
    const exemptionRef = useRef(Boolean(attempt?.anti_cheat_exempted_at));
    const [submitting, setSubmitting] = useState(false);
    const [saveState, setSaveState] = useState<'idle' | 'saving' | 'saved' | 'failed'>('idle');
    const [violationTriggered, setViolationTriggered] = useState(false);
    const [violationCount, setViolationCount] = useState(attempt?.focus_violations ?? 0);
    const [exemptionApplied, setExemptionApplied] = useState(Boolean(attempt?.anti_cheat_exempted_at));
    const [acceptedPolicy, setAcceptedPolicy] = useState(false);
    const [signalError, setSignalError] = useState<string | null>(null);
    const [online, setOnline] = useState(() => typeof navigator === 'undefined' || navigator.onLine);
    const [isFullscreen, setIsFullscreen] = useState(false);
    const [fullscreenError, setFullscreenError] = useState<string | null>(null);
    const [currentQuestionIndex, setCurrentQuestionIndex] = useState(0);
    const [secondsLeft, setSecondsLeft] = useState(() => Math.max(0, Math.floor((new Date(assessment.deadline).getTime() - Date.now()) / 1000)));

    useEffect(() => { answersRef.current = answers; }, [answers]);
    useEffect(() => { setViolationCount(attempt?.focus_violations ?? 0); }, [attempt?.focus_violations]);
    useEffect(() => {
        if (attempt?.anti_cheat_exempted_at) {
            exemptionRef.current = true;
            setExemptionApplied(true);
        }
    }, [attempt?.anti_cheat_exempted_at]);

    useEffect(() => {
        const onOnline = () => setOnline(true);
        const onOffline = () => setOnline(false);
        window.addEventListener('online', onOnline);
        window.addEventListener('offline', onOffline);

        return () => {
            window.removeEventListener('online', onOnline);
            window.removeEventListener('offline', onOffline);
        };
    }, []);

    useEffect(() => {
        if (!attempt || attempt.status !== 'in_progress') return;
        const timer = window.setInterval(() => {
            setSecondsLeft(Math.max(0, Math.floor((new Date(assessment.deadline).getTime() - Date.now()) / 1000)));
        }, 1000);

        return () => window.clearInterval(timer);
    }, [assessment.deadline, attempt?.status]);

    const updateAnswer = (index: number, field: 'option_id' | 'answer_text', value: string) => {
        setAnswers((current) => current.map((answer, answerIndex) => answerIndex === index ? { ...answer, [field]: value } : answer));
    };

    const submitAssessment = () => {
        if (submittingRef.current) return;
        submittingRef.current = true;
        setSubmitting(true);
        router.post(route('student.assessments.submit', assessment.id), { answers: answersRef.current }, {
            preserveScroll: true,
            onFinish: () => {
                submittingRef.current = false;
                setSubmitting(false);
            },
        });
    };

    // Sauvegarde silencieuse : une requête JSON ne déclenche aucune navigation Inertia.
    useEffect(() => {
        if (!attempt || attempt.status !== 'in_progress' || secondsLeft <= 0 || submittingRef.current || !online) return;
        const timeout = window.setTimeout(async () => {
            setSaveState('saving');
            try {
                const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
                const response = await fetch(route('student.assessments.answers.save', assessment.id), {
                    method: 'PUT',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ answers: answersRef.current }),
                });
                setSaveState(response.ok ? 'saved' : 'failed');
            } catch {
                setSaveState('failed');
            }
        }, 900);

        return () => window.clearTimeout(timeout);
    }, [answers, assessment.id, attempt?.status, secondsLeft, online]);

    useEffect(() => {
        if (!attempt || attempt.status !== 'in_progress' || secondsLeft > 0 || autoSubmitted.current) return;
        autoSubmitted.current = true;
        submitAssessment();
    }, [secondsLeft, attempt?.status]);

    const reportViolation = (signal: string) => {
        if (!assessment.anti_cheat_enabled || !attempt || attempt.status !== 'in_progress' || exemptionRef.current || submittingRef.current || violationSubmitted.current) return;
        const now = Date.now();
        if (now - lastSignalAt.current < 1500) return;
        lastSignalAt.current = now;
        const payload = new FormData();
        const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
        if (csrf) payload.append('_token', csrf);
        payload.append('signal', signal);
        answersRef.current.forEach((answer, index) => {
            payload.append(`answers[${index}][question_id]`, String(answer.question_id));
            if (answer.option_id) payload.append(`answers[${index}][option_id]`, answer.option_id);
            if (answer.answer_text) payload.append(`answers[${index}][answer_text]`, answer.answer_text);
        });
        void fetch(route('student.assessments.signals', assessment.id), {
            method: 'POST',
            body: payload,
            credentials: 'same-origin',
            keepalive: true,
            headers: { Accept: 'application/json' },
        }).then(async response => {
            if (!response.ok) throw new Error('Le signal n’a pas pu être enregistré.');
            const result = await response.json() as { count: number; limit: number; submitted: boolean; exempted: boolean };
            setViolationCount(result.count);
            if (result.exempted) {
                exemptionRef.current = true;
                setExemptionApplied(true);
                setSignalError(null);
                return;
            }
            setSignalError(null);
            if (result.submitted) {
                violationSubmitted.current = true;
                setViolationTriggered(true);
            }
        }).catch(() => {
            setSignalError('Connexion indisponible : ce signal n’a pas été confirmé par le serveur. Vos réponses sauvegardées restent disponibles et le temps continue.');
        });
    };

    const enterFullscreen = async () => {
        if (!document.fullscreenEnabled || !document.documentElement.requestFullscreen) {
            setFullscreenError('Le mode plein écran n’est pas pris en charge par ce navigateur.');
            return;
        }
        try {
            await document.documentElement.requestFullscreen();
            setFullscreenError(null);
        } catch {
            setFullscreenError('Le navigateur n’a pas autorisé le mode plein écran. Vous pouvez continuer l’épreuve.');
        }
    };

    useEffect(() => {
        if (!assessment.anti_cheat_enabled || !attempt || attempt.status !== 'in_progress') return;
        let wasFullscreen = Boolean(document.fullscreenElement);
        setIsFullscreen(wasFullscreen);
        const onBlur = () => reportViolation('focus_lost');
        const onVisibility = () => { if (document.visibilityState === 'hidden') reportViolation('tab_hidden'); };
        const onPageHide = () => reportViolation('navigation');
        const onFullscreenChange = () => {
            const isFullscreen = Boolean(document.fullscreenElement);
            setIsFullscreen(isFullscreen);
            if (wasFullscreen && !isFullscreen) reportViolation('fullscreen_exit');
            wasFullscreen = isFullscreen;
        };
        const onCopy = () => reportViolation('clipboard_copy');
        const onPaste = () => reportViolation('clipboard_paste');
        const onClick = (event: MouseEvent) => {
            const target = event.target;
            if (target instanceof Element && target.closest('a[href]')) reportViolation('navigation');
        };
        window.addEventListener('blur', onBlur);
        document.addEventListener('visibilitychange', onVisibility);
        window.addEventListener('pagehide', onPageHide);
        document.addEventListener('fullscreenchange', onFullscreenChange);
        document.addEventListener('copy', onCopy, true);
        document.addEventListener('paste', onPaste, true);
        document.addEventListener('click', onClick, true);
        return () => {
            window.removeEventListener('blur', onBlur);
            document.removeEventListener('visibilitychange', onVisibility);
            window.removeEventListener('pagehide', onPageHide);
            document.removeEventListener('fullscreenchange', onFullscreenChange);
            document.removeEventListener('copy', onCopy, true);
            document.removeEventListener('paste', onPaste, true);
            document.removeEventListener('click', onClick, true);
        };
    }, [attempt?.status, assessment.anti_cheat_enabled]);

    const time = `${Math.floor(secondsLeft / 60).toString().padStart(2, '0')}:${(secondsLeft % 60).toString().padStart(2, '0')}`;
    const currentQuestion = questions[currentQuestionIndex];
    const currentAnswer = answers[currentQuestionIndex];

    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-emerald-700">{assessment.subject.code} · {assessment.subject.name}</p><h1 className="mt-1 text-2xl font-semibold">{assessment.title}</h1></div>}>
        <Head title={assessment.title} />
        <main className="mx-auto max-w-4xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            {flash.success && <p role="status" className="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{flash.success}</p>}
            {assessment.instructions && <p className="rounded-xl border bg-white p-4 text-sm leading-6">{assessment.instructions}</p>}
            {!attempt ? <section className="rounded-xl border bg-white p-6">
                <p className="text-sm text-slate-700">Une seule tentative est autorisée. {assessment.duration_minutes ? `Vous aurez ${assessment.duration_minutes} minutes après le démarrage.` : ''} La copie doit être remise avant la fin de l’évaluation.</p>
                {assessment.anti_cheat_enabled && <div className="mt-3 space-y-3 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                    <p className="font-semibold">Règles de surveillance de cette évaluation</p>
                    <p>La plateforme relève les changements d’onglet, la perte de focus, la navigation, une sortie du plein écran activé et les actions copier/coller. Le plein écran est facultatif. Trois signaux déclenchent la remise de la copie et un signalement à l’enseignant. Ces signaux peuvent être erronés et ne constituent pas une preuve de fraude; aucune note n’est automatiquement annulée.</p>
                    <p>Aucune caméra, aucun microphone et aucune capture ou enregistrement d’écran ne sont utilisés. Les réponses sauvegardées restent disponibles après une coupure réseau; le chronomètre continue.</p>
                    <label className="flex items-start gap-2 font-medium"><input type="checkbox" checked={acceptedPolicy} onChange={event => setAcceptedPolicy(event.target.checked)} className="mt-0.5 rounded border-amber-500" /><span>J’ai lu et compris ces règles avant de commencer.</span></label>
                </div>}
                <button disabled={assessment.anti_cheat_enabled && !acceptedPolicy} onClick={() => router.post(route('student.assessments.start', assessment.id), { accept_anti_cheat_policy: acceptedPolicy })} className="mt-4 rounded-lg bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">Démarrer l’évaluation</button>
            </section>
                : attempt.status === 'in_progress' && assessment.anti_cheat_enabled && !attempt.anti_cheat_notice_accepted_at ? <section className="space-y-3 rounded-xl border border-amber-200 bg-amber-50 p-6">
                    <h2 className="font-semibold text-amber-950">Confirmer les règles de l’évaluation</h2>
                    <p className="text-sm leading-6 text-amber-950">Cette tentative était déjà commencée avant l’affichage des règles. Les changements d’onglet, perte de focus, navigation, sortie du plein écran facultatif et copier/coller seront consignés. Trois signaux déclenchent la remise et un signalement, sans zéro automatique. Aucun enregistrement caméra, micro ou écran n’est effectué. Le chronomètre continue après une coupure réseau.</p>
                    <label className="flex items-start gap-2 text-sm font-medium text-amber-950"><input type="checkbox" checked={acceptedPolicy} onChange={event => setAcceptedPolicy(event.target.checked)} className="mt-0.5 rounded border-amber-500" /><span>J’ai lu et compris ces règles.</span></label>
                    <button disabled={!acceptedPolicy} onClick={() => router.post(route('student.assessments.start', assessment.id), { accept_anti_cheat_policy: acceptedPolicy })} className="rounded-lg bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">Confirmer et reprendre</button>
                </section>
                : violationTriggered ? <section role="alert" className="rounded-xl border border-amber-200 bg-amber-50 p-6"><h2 className="font-semibold text-amber-950">Copie remise après plusieurs signaux</h2><p className="mt-2 text-sm text-amber-900">La copie a été remise au seuil de {antiCheat.violationLimit} signaux. L’enseignant peut examiner les événements; les signaux ne prouvent pas une fraude et n’entraînent pas automatiquement une note de zéro.</p></section>
                    : attempt.status === 'in_progress' ? <>
                        {!online && <p role="status" className="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950">Connexion perdue. La dernière sauvegarde confirmée reste disponible; le chronomètre continue. La sauvegarde reprendra au retour du réseau.</p>}
                        {signalError && <p role="alert" className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">{signalError}</p>}
                        {assessment.anti_cheat_enabled && exemptionApplied && <p className="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">Un aménagement a été validé pour cette tentative; les signaux anti-triche sont désactivés.</p>}
                        {assessment.anti_cheat_enabled && !exemptionApplied && violationCount > 0 && <p role="status" className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-950">{violationCount} signal(aux) reçu(s) sur {antiCheat.violationLimit}. Au seuil, la copie sera remise et signalée, sans zéro automatique.</p>}
                        {assessment.anti_cheat_enabled && !exemptionApplied && <div className="flex flex-wrap items-center gap-3 text-sm">{isFullscreen ? <span className="font-medium text-slate-600">Plein écran activé; sa sortie est signalée si le navigateur la détecte.</span> : <button type="button" onClick={enterFullscreen} className="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700">Activer le plein écran (facultatif)</button>}{fullscreenError && <span role="alert" className="text-amber-800">{fullscreenError}</span>}</div>}
                        <div className="sticky top-2 z-10 flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 p-4"><div><span className="text-sm font-medium text-amber-950">Temps restant</span><p className="text-xs text-amber-800">{saveState === 'saving' ? 'Sauvegarde des réponses…' : saveState === 'saved' ? 'Réponses sauvegardées' : saveState === 'failed' ? 'Sauvegarde temporairement indisponible' : 'Les réponses sont sauvegardées régulièrement.'}</p></div><strong className="font-mono text-xl text-amber-950">{time}</strong></div>
                        <form onSubmit={(event) => { event.preventDefault(); submitAssessment(); }} className="space-y-4">
                            {currentQuestion && <fieldset key={currentQuestion.id} className="rounded-xl border border-slate-200 bg-white p-5"><legend className="px-2 text-sm font-semibold">Question {currentQuestionIndex + 1} sur {questions.length} · {currentQuestion.points} point(s)</legend><p className="mb-4 whitespace-pre-wrap text-sm leading-6">{currentQuestion.question_text}</p>{currentQuestion.type === 'qcm' ? <div className="space-y-2">{currentQuestion.options.map((option) => { const selected = String(currentAnswer?.option_id ?? '') === String(option.id); return <label key={option.id} className={`flex cursor-pointer items-center gap-3 rounded-lg border p-3 text-sm transition ${selected ? 'border-indigo-500 bg-indigo-50 ring-1 ring-indigo-500' : 'border-slate-200 hover:border-indigo-300'}`}><input type="radio" name={`question-${currentQuestion.id}`} value={String(option.id)} checked={selected} onChange={() => updateAnswer(currentQuestionIndex, 'option_id', String(option.id))} className="h-4 w-4 accent-indigo-700" /><span>{option.option_text}</span></label>; })}</div> : <textarea rows={6} maxLength={10000} value={currentAnswer?.answer_text ?? ''} onChange={(event) => updateAnswer(currentQuestionIndex, 'answer_text', event.target.value)} className="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Écrivez votre réponse ici…" />}</fieldset>}
                            <div className="flex items-center justify-between gap-3"><button type="button" disabled={currentQuestionIndex === 0} onClick={() => setCurrentQuestionIndex((index) => Math.max(0, index - 1))} className="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 disabled:cursor-not-allowed disabled:opacity-40">Question précédente</button>{currentQuestionIndex < questions.length - 1 ? <button type="button" onClick={() => setCurrentQuestionIndex((index) => Math.min(questions.length - 1, index + 1))} className="rounded-lg bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white">Question suivante</button> : <button disabled={submitting || secondsLeft <= 0} className="rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">{submitting ? 'Remise en cours…' : 'Remettre ma copie'}</button>}</div>
                        </form>
                    </> : <section className="rounded-xl border bg-white p-6"><h2 className="font-semibold">Copie remise</h2><p className="mt-2 text-sm text-slate-600">{attempt.submission_reason === 'timeout' ? 'Le temps imparti est écoulé. Votre copie a été remise automatiquement.' : attempt.submission_reason === 'anti_cheat_limit' ? `La copie a été remise au seuil de ${antiCheat.violationLimit} signaux et est signalée à l’enseignant pour examen. Les signaux ne prouvent pas une fraude et la note n’est pas annulée automatiquement.` : ''}</p><p className="mt-2 text-sm text-slate-600">{attempt.status === 'corrected' ? `Note : ${attempt.score ?? '—'} / 10` : attempt.score !== null ? `Note automatique provisoire : ${attempt.score} / 10. Les réponses écrites restent à corriger par l’enseignant.` : 'Correction écrite en attente par l’enseignant.'}</p></section>}
        </main>
    </AuthenticatedLayout>;
}
