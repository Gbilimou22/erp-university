import { Head, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

type Group = { id: string; code: string; name: string };
type Assignment = { id: number; subject: { code: string; name: string } | null; groups: Group[] };
type Proposal = { id: number; weekday: number; start_time: string; end_time: string; status: string; reason: string | null; subject: { code: string; name: string } | null; group: Group | null; room: { code: string; name: string } | null };
const days = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

export default function TimetableProposalsIndex({ academicYear, assignments, rooms, proposals }: {
    academicYear: { id: number; name: string } | null;
    assignments: Assignment[];
    rooms: { id: number; code: string; name: string }[];
    proposals: Proposal[];
}) {
    const form = useForm({ assignment_id: '', class_id: '', room_id: '', weekday: '1', start_time: '08:00', end_time: '10:00' });
    const assignment = assignments.find(item => String(item.id) === form.data.assignment_id);

    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-indigo-600">Espace enseignant</p><h1 className="mt-1 text-2xl font-bold text-slate-900">Proposer un créneau récurrent</h1></div>}>
        <Head title="Propositions de planning" />
        <main className="min-h-screen bg-slate-50 px-4 py-7 sm:px-6"><div className="mx-auto max-w-5xl space-y-5">
            <p className="rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900">Une proposition crée un créneau hebdomadaire uniquement après validation par l’administration. Les conflits d’enseignant, de salle et de groupe sont revérifiés lors de l’approbation.</p>
            <form onSubmit={event => { event.preventDefault(); form.post(route('teacher.timetable-proposals.store'), { preserveScroll: true, onSuccess: () => form.reset() }); }} className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
                <p className="text-sm text-slate-500 sm:col-span-2">Année universitaire : {academicYear?.name ?? 'non définie'}</p>
                <label className="text-sm font-medium text-slate-700">Matière
                    <select required value={form.data.assignment_id} onChange={event => form.setData(data => ({ ...data, assignment_id: event.target.value, class_id: '' }))} className="mt-1 block w-full rounded-lg border-slate-300"><option value="">Choisir</option>{assignments.map(item => <option key={item.id} value={item.id}>{item.subject?.code} · {item.subject?.name}</option>)}</select>
                </label>
                <label className="text-sm font-medium text-slate-700">Groupe
                    <select value={form.data.class_id} onChange={event => form.setData('class_id', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300"><option value="">Cours commun aux groupes concernés</option>{assignment?.groups.map(group => <option key={group.id} value={group.id}>{group.code} · {group.name}</option>)}</select>
                </label>
                <label className="text-sm font-medium text-slate-700">Jour
                    <select value={form.data.weekday} onChange={event => form.setData('weekday', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300">{days.map((day, index) => <option key={day} value={index + 1}>{day}</option>)}</select>
                </label>
                <label className="text-sm font-medium text-slate-700">Salle
                    <select required value={form.data.room_id} onChange={event => form.setData('room_id', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300"><option value="">Choisir une salle</option>{rooms.map(room => <option key={room.id} value={room.id}>{room.code} · {room.name}</option>)}</select>
                </label>
                <label className="text-sm font-medium text-slate-700">Début<input required type="time" value={form.data.start_time} onChange={event => form.setData('start_time', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300" /></label>
                <label className="text-sm font-medium text-slate-700">Fin<input required type="time" value={form.data.end_time} onChange={event => form.setData('end_time', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300" /></label>
                {form.errors.assignment_id && <p className="text-sm text-red-600">{form.errors.assignment_id}</p>}{form.errors.room_id && <p className="text-sm text-red-600">{form.errors.room_id}</p>}{form.errors.class_id && <p className="text-sm text-red-600">{form.errors.class_id}</p>}
                <div className="sm:col-span-2"><button disabled={form.processing || assignments.length === 0} className="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Envoyer la proposition</button></div>
            </form>
            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 className="font-bold text-slate-900">Historique des propositions</h2>{proposals.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucune proposition envoyée.</p> : <div className="mt-3 divide-y divide-slate-100">{proposals.map(item => <article key={item.id} className="flex flex-wrap items-center justify-between gap-3 py-3"><div><p className="font-semibold text-slate-800">{item.subject?.code} · {days[item.weekday - 1]} {item.start_time}–{item.end_time} · {item.room?.code}</p><p className="text-sm text-slate-500">{item.group?.name ?? 'Cours commun'}{item.reason ? ` · ${item.reason}` : ''}</p></div><span className={`rounded-full px-3 py-1 text-xs font-semibold ${item.status === 'approved' ? 'bg-green-100 text-green-800' : item.status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800'}`}>{item.status === 'approved' ? 'Approuvée' : item.status === 'rejected' ? 'Refusée' : 'En attente'}</span></article>)}</div>}</section>
        </div></main>
    </AuthenticatedLayout>;
}
