import { useEffect } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

type Entry = { id: number; weekday: number; start_time: string; end_time: string; subject: { code: string; name: string } | null; group: { code: string; name: string } | null };
type Student = { id: number; registration_number: string; name: string; status: string; justification: string | null };
type RecordInput = { enrollment_id: number; status: string; justification: string };
const days = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

export default function AttendanceIndex({ academicYear, entries, selectedEntryId, sessionDate, dateIsValid, session, students }: {
    academicYear: { id: number; name: string } | null;
    entries: Entry[];
    selectedEntryId: number | null;
    sessionDate: string;
    dateIsValid: boolean;
    session: { id: number; closed_at: string | null } | null;
    students: Student[];
}) {
    const form = useForm<{ session_date: string; records: RecordInput[] }>({
        session_date: sessionDate,
        records: students.map(student => ({ enrollment_id: student.id, status: student.status, justification: student.justification ?? '' })),
    });

    useEffect(() => {
        form.setData({
            session_date: sessionDate,
            records: students.map(student => ({ enrollment_id: student.id, status: student.status, justification: student.justification ?? '' })),
        });
    }, [sessionDate, students]);

    const reload = (entryId: string, date: string) => router.get(route('teacher.attendance.index'), {
        entry_id: entryId,
        session_date: date,
    }, { preserveState: true, replace: true });

    const updateRecord = (index: number, field: keyof RecordInput, value: string) => {
        const records = [...form.data.records];
        records[index] = { ...records[index], [field]: value };
        form.setData('records', records);
    };

    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-indigo-600">Espace enseignant</p><h1 className="mt-1 text-2xl font-bold text-slate-900">Présences aux séances</h1></div>}>
        <Head title="Présences" />
        <main className="min-h-screen bg-slate-50 px-4 py-7 sm:px-6"><div className="mx-auto max-w-5xl space-y-5">
            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p className="text-sm text-slate-600">Année universitaire : <strong>{academicYear?.name ?? 'non définie'}</strong></p>
                <div className="mt-4 grid gap-4 sm:grid-cols-2">
                    <label className="text-sm font-medium text-slate-700">Séance planifiée
                        <select value={selectedEntryId ?? ''} onChange={event => reload(event.target.value, sessionDate)} className="mt-1 block w-full rounded-lg border-slate-300">
                            {entries.map(entry => <option key={entry.id} value={entry.id}>{entry.subject?.code} · {entry.subject?.name} — {days[entry.weekday - 1]} {entry.start_time}–{entry.end_time}{entry.group ? ` · ${entry.group.code}` : ''}</option>)}
                        </select>
                    </label>
                    <label className="text-sm font-medium text-slate-700">Date de l’appel
                        <input type="date" value={sessionDate} onChange={event => reload(String(selectedEntryId ?? ''), event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300" />
                    </label>
                </div>
            </section>
            {!dateIsValid && <p className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Choisissez une date passée ou actuelle, dans l’année universitaire et correspondant au jour du créneau.</p>}
            {dateIsValid && session?.closed_at && <p className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Appel clôturé le {new Date(session.closed_at).toLocaleString('fr-FR')}. Pour le modifier, contactez le responsable habilité.</p>}
            {dateIsValid && students.length === 0 && <p className="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">Aucun étudiant actif n’est inscrit à ce cours pour cette séance.</p>}
            {dateIsValid && students.length > 0 && <form onSubmit={event => {
                event.preventDefault();
                if (selectedEntryId !== null) form.post(route('teacher.attendance.store', selectedEntryId), { preserveScroll: true });
            }} className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div><h2 className="font-bold text-slate-900">Liste d’appel</h2><p className="text-sm text-slate-500">{students.length} étudiant{students.length === 1 ? '' : 's'} actif{students.length === 1 ? '' : 's'}</p></div>
                    {session && !session.closed_at && <button type="button" onClick={() => router.post(route('teacher.attendance.close', session.id), {}, { preserveScroll: true })} className="rounded-lg border border-amber-300 px-3 py-2 text-sm font-semibold text-amber-900 hover:bg-amber-50">Clôturer l’appel</button>}
                </div>
                <div className="divide-y divide-slate-100">
                    {students.map((student, index) => <div key={student.id} className="grid gap-3 px-5 py-4 sm:grid-cols-[1fr_180px_1.2fr] sm:items-center">
                        <div><p className="font-semibold text-slate-900">{student.name}</p><p className="text-xs text-slate-500">{student.registration_number}</p></div>
                        <select disabled={Boolean(session?.closed_at)} value={form.data.records[index]?.status ?? student.status} onChange={event => updateRecord(index, 'status', event.target.value)} className="rounded-lg border-slate-300 text-sm">
                            <option value="present">Présent</option><option value="absent">Absent</option><option value="late">En retard</option><option value="justified">Absence justifiée</option>
                        </select>
                        {form.data.records[index]?.status === 'justified' && <input disabled={Boolean(session?.closed_at)} value={form.data.records[index]?.justification ?? ''} onChange={event => updateRecord(index, 'justification', event.target.value)} placeholder="Motif de justification" className="rounded-lg border-slate-300 text-sm sm:col-span-1" />}
                    </div>)}
                </div>
                {form.errors.records && <p className="px-5 pt-3 text-sm text-red-600">{form.errors.records}</p>}
                <div className="flex justify-end border-t border-slate-100 p-4"><button disabled={form.processing || Boolean(session?.closed_at)} className="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{form.processing ? 'Enregistrement…' : 'Enregistrer les présences'}</button></div>
            </form>}
        </div></main>
    </AuthenticatedLayout>;
}
