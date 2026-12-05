import { Head, router, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

type Group = { id: string; code: string; name: string };
type Assignment = { id: number; subject: { code: string; name: string } | null; groups: Group[] };
type ResourceItem = { id: number; title: string; type: 'pdf' | 'link'; url: string | null; subject: { code: string; name: string } | null; group: Group | null };
type Announcement = { id: number; title: string; body: string; published_at: string; subject: { code: string; name: string } | null; group: Group | null };

export default function CourseContentIndex({ assignments, resources, announcements }: { assignments: Assignment[]; resources: ResourceItem[]; announcements: Announcement[] }) {
    const resourceForm = useForm<{ assignment_id: string; class_id: string; title: string; file: File | null; url: string }>({ assignment_id: '', class_id: '', title: '', file: null, url: '' });
    const announcementForm = useForm({ assignment_id: '', class_id: '', title: '', body: '' });
    const selectedResourceAssignment = assignments.find(item => String(item.id) === resourceForm.data.assignment_id);
    const selectedAnnouncementAssignment = assignments.find(item => String(item.id) === announcementForm.data.assignment_id);

    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-indigo-600">Espace enseignant</p><h1 className="mt-1 text-2xl font-bold text-slate-900">Supports et annonces de cours</h1></div>}>
        <Head title="Supports et annonces" />
        <main className="min-h-screen bg-slate-50 px-4 py-7 sm:px-6"><div className="mx-auto max-w-6xl space-y-6">
            <p className="rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900">Les PDF sont stockés en privé. Les supports et annonces ne sont visibles qu’aux étudiants actifs inscrits à la matière ou au groupe sélectionné. Les annonces sont unidirectionnelles; aucun message privé n’est activé.</p>
            <div className="grid gap-5 lg:grid-cols-2">
                <form onSubmit={event => { event.preventDefault(); resourceForm.post(route('teacher.course-content.resources.store'), { forceFormData: true, preserveScroll: true, onSuccess: () => resourceForm.reset('title', 'file', 'url') }); }} className="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 className="font-bold text-slate-900">Ajouter un support</h2>
                    <label className="block text-sm font-medium text-slate-700">Matière
                        <select required value={resourceForm.data.assignment_id} onChange={event => resourceForm.setData(data => ({ ...data, assignment_id: event.target.value, class_id: '' }))} className="mt-1 block w-full rounded-lg border-slate-300">
                            <option value="">Choisir une matière</option>{assignments.map(item => <option key={item.id} value={item.id}>{item.subject?.code} · {item.subject?.name}</option>)}
                        </select>
                    </label>
                    {selectedResourceAssignment && <label className="block text-sm font-medium text-slate-700">Diffusion
                        <select value={resourceForm.data.class_id} onChange={event => resourceForm.setData('class_id', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300"><option value="">Tous les étudiants admissibles</option>{selectedResourceAssignment.groups.map(group => <option key={group.id} value={group.id}>{group.code} · {group.name}</option>)}</select>
                    </label>}
                    <label className="block text-sm font-medium text-slate-700">Titre<input required maxLength={160} value={resourceForm.data.title} onChange={event => resourceForm.setData('title', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300" /></label>
                    <label className="block text-sm font-medium text-slate-700">Fichier PDF (20 Mo maximum)<input type="file" accept="application/pdf,.pdf" onChange={event => resourceForm.setData('file', event.target.files?.[0] ?? null)} className="mt-1 block w-full text-sm" /></label>
                    <div className="text-center text-xs text-slate-400">ou</div>
                    <label className="block text-sm font-medium text-slate-700">Lien HTTP(S)<input type="url" value={resourceForm.data.url} onChange={event => resourceForm.setData('url', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300" /></label>
                    {resourceForm.errors.file && <p className="text-sm text-red-600">{resourceForm.errors.file}</p>}{resourceForm.errors.url && <p className="text-sm text-red-600">{resourceForm.errors.url}</p>}
                    <button disabled={resourceForm.processing || !resourceForm.data.assignment_id} className="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Ajouter le support</button>
                </form>

                <form onSubmit={event => { event.preventDefault(); announcementForm.post(route('teacher.course-content.announcements.store'), { preserveScroll: true, onSuccess: () => announcementForm.reset('title', 'body') }); }} className="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 className="font-bold text-slate-900">Publier une annonce</h2>
                    <label className="block text-sm font-medium text-slate-700">Matière
                        <select required value={announcementForm.data.assignment_id} onChange={event => announcementForm.setData(data => ({ ...data, assignment_id: event.target.value, class_id: '' }))} className="mt-1 block w-full rounded-lg border-slate-300">
                            <option value="">Choisir une matière</option>{assignments.map(item => <option key={item.id} value={item.id}>{item.subject?.code} · {item.subject?.name}</option>)}
                        </select>
                    </label>
                    {selectedAnnouncementAssignment && <label className="block text-sm font-medium text-slate-700">Destinataires
                        <select value={announcementForm.data.class_id} onChange={event => announcementForm.setData('class_id', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300"><option value="">Tous les étudiants admissibles</option>{selectedAnnouncementAssignment.groups.map(group => <option key={group.id} value={group.id}>{group.code} · {group.name}</option>)}</select>
                    </label>}
                    <label className="block text-sm font-medium text-slate-700">Objet<input required maxLength={160} value={announcementForm.data.title} onChange={event => announcementForm.setData('title', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300" /></label>
                    <label className="block text-sm font-medium text-slate-700">Message<textarea required maxLength={10000} rows={7} value={announcementForm.data.body} onChange={event => announcementForm.setData('body', event.target.value)} className="mt-1 block w-full rounded-lg border-slate-300" /></label>
                    {announcementForm.errors.title && <p className="text-sm text-red-600">{announcementForm.errors.title}</p>}{announcementForm.errors.body && <p className="text-sm text-red-600">{announcementForm.errors.body}</p>}
                    <button disabled={announcementForm.processing || !announcementForm.data.assignment_id} className="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Publier l’annonce</button>
                </form>
            </div>

            <section className="grid gap-5 lg:grid-cols-2">
                <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 className="font-bold text-slate-900">Supports publiés</h2>{resources.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucun support publié.</p> : <div className="mt-3 divide-y divide-slate-100">{resources.map(item => <article key={item.id} className="flex items-center justify-between gap-3 py-3"><div><p className="font-semibold text-slate-800">{item.title}</p><p className="text-xs text-slate-500">{item.subject?.code}{item.group ? ` · ${item.group.code}` : ' · Tous les groupes'}</p>{item.type === 'link' && item.url && <a href={item.url} target="_blank" rel="noreferrer" className="text-xs text-indigo-700">Ouvrir le lien</a>}</div><button type="button" onClick={() => router.delete(route('teacher.course-content.resources.destroy', item.id), { preserveScroll: true })} className="text-xs font-semibold text-red-700">Supprimer</button></article>)}</div>}</div>
                <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 className="font-bold text-slate-900">Annonces publiées</h2>{announcements.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucune annonce publiée.</p> : <div className="mt-3 divide-y divide-slate-100">{announcements.map(item => <article key={item.id} className="py-3"><div className="flex items-start justify-between gap-3"><div><p className="font-semibold text-slate-800">{item.title}</p><p className="text-xs text-slate-500">{item.subject?.code}{item.group ? ` · ${item.group.code}` : ' · Tous les groupes'} · {new Date(item.published_at).toLocaleString('fr-FR')}</p></div><button type="button" onClick={() => router.delete(route('teacher.course-content.announcements.destroy', item.id), { preserveScroll: true })} className="text-xs font-semibold text-red-700">Supprimer</button></div><p className="mt-2 whitespace-pre-wrap text-sm text-slate-600">{item.body}</p></article>)}</div>}</div>
            </section>
        </div></main>
    </AuthenticatedLayout>;
}
