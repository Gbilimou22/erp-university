import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

type ResourceItem = { id: number; title: string; type: 'pdf' | 'link'; url: string; subject: { code: string; name: string } | null; group: { code: string; name: string } | null };
type Announcement = { id: number; title: string; body: string; published_at: string; subject: { code: string; name: string } | null; group: { code: string; name: string } | null };

export default function StudentCourses({ resources, announcements }: { resources: ResourceItem[]; announcements: Announcement[] }) {
    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-wider text-indigo-600">Espace étudiant</p><h1 className="mt-1 text-2xl font-bold text-slate-900">Cours, supports et annonces</h1></div>}>
        <Head title="Mes cours" />
        <main className="min-h-screen bg-slate-50 px-4 py-7 sm:px-6"><div className="mx-auto max-w-5xl space-y-6">
            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 className="font-bold text-slate-900">Annonces de mes cours</h2>{announcements.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucune annonce pour vos matières actuellement.</p> : <div className="mt-3 divide-y divide-slate-100">{announcements.map(item => <article key={item.id} className="py-4"><h3 className="font-semibold text-slate-900">{item.title}</h3><p className="mt-1 text-xs text-slate-500">{item.subject?.code} · {item.group ? item.group.name : 'Tous les groupes'} · {new Date(item.published_at).toLocaleString('fr-FR')}</p><p className="mt-3 whitespace-pre-wrap text-sm leading-6 text-slate-700">{item.body}</p></article>)}</div>}</section>
            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 className="font-bold text-slate-900">Ressources pédagogiques</h2>{resources.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucun support disponible.</p> : <div className="mt-3 divide-y divide-slate-100">{resources.map(item => <article key={item.id} className="flex flex-wrap items-center justify-between gap-3 py-3"><div><p className="font-semibold text-slate-800">{item.title}</p><p className="text-xs text-slate-500">{item.subject?.code} · {item.group ? item.group.name : 'Tous les groupes'}</p></div><a href={item.url} target={item.type === 'link' ? '_blank' : undefined} rel={item.type === 'link' ? 'noreferrer' : undefined} className="rounded-lg border border-indigo-200 px-3 py-2 text-sm font-semibold text-indigo-700">{item.type === 'pdf' ? 'Télécharger le PDF' : 'Ouvrir le lien'}</a></article>)}</div>}</section>
        </div></main>
    </AuthenticatedLayout>;
}
