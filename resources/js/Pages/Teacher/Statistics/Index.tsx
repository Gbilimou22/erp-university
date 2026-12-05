import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

type SubjectStats = {
    assignment_id: number;
    subject: { code: string; name: string } | null;
    planned_hours: number;
    completed_hours: number;
    active_students: number;
    published_grade_average: number | null;
    closed_attendance_records: number;
    attendance_rate: number | null;
};

export default function TeacherStatistics({ academicYear, subjects }: { academicYear: { id: number; name: string } | null; subjects: SubjectStats[] }) {
    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-indigo-600">Espace enseignant</p><h1 className="mt-1 text-2xl font-bold text-slate-900">Statistiques pédagogiques</h1></div>}>
        <Head title="Statistiques pédagogiques" />
        <main className="min-h-screen bg-slate-50 px-4 py-7 sm:px-6"><div className="mx-auto max-w-6xl space-y-5">
            <p className="text-sm text-slate-500">Indicateurs agrégés de l’année {academicYear?.name ?? 'en cours'}; aucune donnée individuelle supplémentaire n’est révélée sur cette page.</p>
            {subjects.length === 0 ? <p className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">Aucune matière affectée pour l’année universitaire en cours.</p> : <div className="grid gap-4 md:grid-cols-2">{subjects.map(item => {
                const progress = item.planned_hours > 0 ? Math.min(100, Math.round(item.completed_hours / item.planned_hours * 100)) : null;
                return <article key={item.assignment_id} className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div><p className="text-xs font-semibold uppercase tracking-wide text-indigo-600">{item.subject?.code}</p><h2 className="mt-1 font-bold text-slate-900">{item.subject?.name}</h2></div>
                    <div><div className="flex justify-between text-sm"><span className="text-slate-600">Progression du cours</span><strong className="text-slate-900">{progress === null ? 'Volume à définir' : `${progress} %`}</strong></div>{progress !== null && <div className="mt-2 h-2 rounded-full bg-slate-100"><div className="h-full rounded-full bg-indigo-600" style={{ width: `${progress}%` }} /></div>}<p className="mt-1 text-xs text-slate-500">{item.completed_hours} h dispensées / {item.planned_hours || '—'} h prévues</p></div>
                    <div className="grid grid-cols-2 gap-3"><div className="rounded-xl bg-slate-50 p-3"><p className="text-xs text-slate-500">Étudiants actifs</p><p className="mt-1 text-xl font-bold text-slate-900">{item.active_students}</p></div><div className="rounded-xl bg-slate-50 p-3"><p className="text-xs text-slate-500">Moyenne des notes publiées</p><p className="mt-1 text-xl font-bold text-slate-900">{item.published_grade_average === null ? '—' : `${item.published_grade_average} / 10`}</p></div><div className="rounded-xl bg-slate-50 p-3"><p className="text-xs text-slate-500">Présence (appels clôturés)</p><p className="mt-1 text-xl font-bold text-slate-900">{item.attendance_rate === null ? '—' : `${item.attendance_rate} %`}</p></div><div className="rounded-xl bg-slate-50 p-3"><p className="text-xs text-slate-500">Enregistrements d’appel</p><p className="mt-1 text-xl font-bold text-slate-900">{item.closed_attendance_records}</p></div></div>
                </article>;
            })}</div>}
        </div></main>
    </AuthenticatedLayout>;
}
