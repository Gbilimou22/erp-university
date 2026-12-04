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
type Attempt = { status: string; score: string | null; submitted_at: string | null; submission_reason: string };

/**
 * Affiche l’écran qui gère les évaluations, questions, tentatives et résultats.
 */
export default function Show({ assessment, attempt, questions, savedAnswers }: {
    assessment: Assessment;
    attempt: Attempt | null;
    questions: Question[];
    savedAnswers: Record<number, { option_id: number | null; answer_text: string | null }>;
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
    const [submitting, setSubmitting] = useState(false);
    const [saveState, setSaveState] = useState<'idle' | 'saving' | 'saved' | 'failed'>('idle');
    const [violationTriggered, setViolationTriggered] = useState(false);
    const [currentQuestionIndex, setCurrentQuestionIndex] = useState(0);
    const [secondsLeft, setSecondsLeft] = useState(() => Math.max(0, Math.floor((new Date(assessment.deadline).getTime() - Date.now()) / 1000)));

    useEffect(() => { answersRef.current = answers; }, [answers]);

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

    const submitAssessment = (reason: 'student' | 'focus_lost' | 'tab_hidden' | 'navigation' = 'student') => {
        if (submittingRef.current) return;
        submittingRef.current = true;
        setSubmitting(true);
        router.post(route('student.assessments.submit', assessment.id), { answers: answersRef.current, ...(reason === 'student' ? {} : { reason }) }, {
            preserveScroll: true,
            onFinish: () => {
                submittingRef.current = false;
                setSubmitting(false);
            },
        });
    };

    // Sauvegarde silencieuse : une requête JSON ne déclenche aucune navigation Inertia.
    useEffect(() => {
        if (!attempt || attempt.status !== 'in_progress' || secondsLeft <= 0 || submittingRef.current) return;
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
    }, [answers, assessment.id, attempt?.status, secondsLeft]);

    useEffect(() => {
        if (!attempt || attempt.status !== 'in_progress' || secondsLeft > 0 || autoSubmitted.current) return;
        autoSubmitted.current = true;
        submitAssessment();
    }, [secondsLeft, attempt?.status]);

    const submitForViolation = (reason: 'focus_lost' | 'tab_hidden' | 'navigation') => {
        if (!assessment.anti_cheat_enabled || !attempt || attempt.status !== 'in_progress' || submittingRef.current || violationSubmitted.current) return;
        violationSubmitted.current = true;
        setViolationTriggered(true);
        const payload = new FormData();
        const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
        if (csrf) payload.append('_token', csrf);
        payload.append('reason', reason);
        answersRef.current.forEach((answer, index) => {
            payload.append(`answers[${index}][question_id]`, String(answer.question_id));
            if (answer.option_id) payload.append(`answers[${index}][option_id]`, answer.option_id);
            if (answer.answer_text) payload.append(`answers[${index}][answer_text]`, answer.answer_text);
        });
        const url = route('student.assessments.submit', assessment.id);
        if (!navigator.sendBeacon?.(url, payload)) {
            void fetch(url, { method: 'POST', body: payload, credentials: 'same-origin', keepalive: true, headers: { Accept: 'application/json' } });
        }
    };

    useEffect(() => {
        if (!assessment.anti_cheat_enabled || !attempt || attempt.status !== 'in_progress') return;
        const onBlur = () => submitForViolation('focus_lost');
        const onVisibility = () => { if (document.visibilityState === 'hidden') submitForViolation('tab_hidden'); };
        const onPageHide = () => submitForViolation('navigation');
        const onClick = (event: MouseEvent) => {
            const target = event.target;
            if (target instanceof Element && target.closest('a[href]')) submitForViolation('navigation');
        };
        window.addEventListener('blur', onBlur);
        document.addEventListener('visibilitychange', onVisibility);
        window.addEventListener('pagehide', onPageHide);
        document.addEventListener('click', onClick, true);
        return () => {
            window.removeEventListener('blur', onBlur);
            document.removeEventListener('visibilitychange', onVisibility);
            window.removeEventListener('pagehide', onPageHide);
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
            {!attempt ? <section className="rounded-xl border bg-white p-6"><p className="text-sm text-slate-700">Une seule tentative est autorisée. {assessment.duration_minutes ? `Vous aurez ${assessment.duration_minutes} minutes après le démarrage.` : ''} La copie doit être remise avant la fin de l’évaluation.</p>{assessment.anti_cheat_enabled && <p className="mt-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm font-medium text-red-900">Restez sur cette page pendant toute l’épreuve. Changer d’onglet ou de fenêtre, suivre un lien ou quitter la page soumet immédiatement votre copie.</p>}<button onClick={() => router.post(route('student.assessments.start', assessment.id))} className="mt-4 rounded-lg bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white">Démarrer l’évaluation</button></section>
                : violationTriggered ? <section role="alert" className="rounded-xl border border-red-200 bg-red-50 p-6"><h2 className="font-semibold text-red-900">Évaluation soumise automatiquement</h2><p className="mt-2 text-sm text-red-800">La copie est verrouillée car la page a perdu le focus ou a été quittée.</p></section>
                    : attempt.status === 'in_progress' ? <>
                        <div className="sticky top-2 z-10 flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 p-4"><div><span className="text-sm font-medium text-amber-950">Temps restant</span><p className="text-xs text-amber-800">{saveState === 'saving' ? 'Sauvegarde des réponses…' : saveState === 'saved' ? 'Réponses enregistrées' : saveState === 'failed' ? 'Sauvegarde temporairement indisponible' : 'Vos réponses restent visibles jusqu’à la remise.'}</p></div><strong className="font-mono text-xl text-amber-950">{time}</strong></div>
                        <form onSubmit={(event) => { event.preventDefault(); submitAssessment(); }} className="space-y-4">
                            {currentQuestion && <fieldset key={currentQuestion.id} className="rounded-xl border border-slate-200 bg-white p-5"><legend className="px-2 text-sm font-semibold">Question {currentQuestionIndex + 1} sur {questions.length} · {currentQuestion.points} point(s)</legend><p className="mb-4 whitespace-pre-wrap text-sm leading-6">{currentQuestion.question_text}</p>{currentQuestion.type === 'qcm' ? <div className="space-y-2">{currentQuestion.options.map((option) => { const selected = String(currentAnswer?.option_id ?? '') === String(option.id); return <label key={option.id} className={`flex cursor-pointer items-center gap-3 rounded-lg border p-3 text-sm transition ${selected ? 'border-indigo-500 bg-indigo-50 ring-1 ring-indigo-500' : 'border-slate-200 hover:border-indigo-300'}`}><input type="radio" name={`question-${currentQuestion.id}`} value={String(option.id)} checked={selected} onChange={() => updateAnswer(currentQuestionIndex, 'option_id', String(option.id))} className="h-4 w-4 accent-indigo-700" /><span>{option.option_text}</span></label>; })}</div> : <textarea rows={6} maxLength={10000} value={currentAnswer?.answer_text ?? ''} onChange={(event) => updateAnswer(currentQuestionIndex, 'answer_text', event.target.value)} className="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Écrivez votre réponse ici…" />}</fieldset>}
                            <div className="flex items-center justify-between gap-3"><button type="button" disabled={currentQuestionIndex === 0} onClick={() => setCurrentQuestionIndex((index) => Math.max(0, index - 1))} className="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 disabled:cursor-not-allowed disabled:opacity-40">Question précédente</button>{currentQuestionIndex < questions.length - 1 ? <button type="button" onClick={() => setCurrentQuestionIndex((index) => Math.min(questions.length - 1, index + 1))} className="rounded-lg bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white">Question suivante</button> : <button disabled={submitting || secondsLeft <= 0} className="rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">{submitting ? 'Remise en cours…' : 'Remettre ma copie'}</button>}</div>
                        </form>
                    </> : <section className="rounded-xl border bg-white p-6"><h2 className="font-semibold">Copie remise</h2><p className="mt-2 text-sm text-slate-600">{attempt.submission_reason === 'timeout' ? 'Le temps imparti est écoulé. Votre copie a été remise automatiquement.' : ['focus_lost', 'tab_hidden', 'navigation'].includes(attempt.submission_reason) ? 'Soumission automatique : la page d’évaluation a perdu le focus ou a été quittée.' : ''}</p>{['focus_lost', 'tab_hidden', 'navigation'].includes(attempt.submission_reason) && <p className="mt-2 rounded-lg bg-red-50 p-3 text-sm font-semibold text-red-800">La règle anti-triche a attribué automatiquement la note de 0 / 10.</p>}<p className="mt-2 text-sm text-slate-600">{attempt.status === 'corrected' ? `Note : ${attempt.score ?? '—'} / 10` : attempt.score !== null ? `Note automatique provisoire : ${attempt.score} / 10. Les réponses écrites restent à corriger par l’enseignant.` : 'Correction écrite en attente par l’enseignant.'}</p></section>}
        </main>
    </AuthenticatedLayout>;
}
