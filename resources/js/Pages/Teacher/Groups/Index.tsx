/* FICHIER MAINTENABLE : resources/js/Pages/Teacher/Groups/Index.tsx */
/* Rôle : fournir une interface ou une logique frontend liée au ERP University. */
/* Maintenance : conserver les types, les états Inertia et les interactions accessibles. */

import { useState } from 'react';
import { Head } from '@inertiajs/react';
import { Search, UsersRound } from 'lucide-react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

// SECTION FRANCAISE : type Student — definit la structure TypeScript des informations utilisees dans cette partie.
type Student = { registration_number: string; first_name: string; last_name: string; email: string };
// SECTION FRANCAISE : type Group — definit la structure TypeScript des informations utilisees dans cette partie.
type Group = { id: string; code: string; name: string; level_code: string | null; program: string | null; students: Student[] };

// SECTION FRANCAISE : fonction TeacherGroups — prepare les donnees ou gere une interaction utilisateur de cet ecran.
export default function TeacherGroups({ academicYear, groups }: { academicYear: { id: number; name: string } | null; groups: Group[] }) {
    const [search, setSearch] = useState('');
    const filteredGroups = groups.map(group => ({ ...group, students: group.students.filter(student => `${student.registration_number} ${student.first_name} ${student.last_name}`.toLocaleLowerCase().includes(search.toLocaleLowerCase())) })).filter(group => !search || group.students.length > 0 || `${group.name} ${group.code} ${group.program ?? ''}`.toLocaleLowerCase().includes(search.toLocaleLowerCase()));
    const totalStudents = groups.reduce((total, group) => total + group.students.length, 0);
    return <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Espace pédagogique</p><h1 className="mt-1 text-2xl font-bold tracking-tight text-slate-900">Mes groupes</h1><p className="mt-1 text-sm text-slate-500">Groupes et étudiants associés à vos cours.</p></div>}>
        <Head title="Mes groupes" />
        <main className="min-h-[calc(100vh-4rem)] bg-slate-50 px-4 py-7 sm:px-6 lg:px-8"><div className="mx-auto max-w-6xl space-y-6">
            <section className="rounded-2xl bg-gradient-to-r from-slate-900 to-indigo-900 p-6 text-white shadow-sm sm:p-8"><div className="flex flex-wrap items-center justify-between gap-5"><div><p className="text-sm text-indigo-200">Année universitaire {academicYear?.name ?? 'non définie'}</p><h2 className="mt-2 text-3xl font-bold">Vos groupes de cours</h2><p className="mt-2 text-sm text-slate-300">{groups.length} groupe{groups.length === 1 ? '' : 's'} · {totalStudents} inscription{totalStudents === 1 ? '' : 's'} active{totalStudents === 1 ? '' : 's'}</p></div><div className="rounded-2xl bg-white/10 p-4"><UsersRound className="h-8 w-8" /></div></div></section>
            <label className="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm"><Search className="h-5 w-5 text-slate-400" /><input value={search} onChange={event => setSearch(event.target.value)} placeholder="Rechercher un groupe ou un étudiant…" className="w-full border-0 p-0 text-sm focus:ring-0" /></label>
            {filteredGroups.length === 0 ? <section className="rounded-xl border border-dashed border-slate-300 bg-white p-12 text-center"><UsersRound className="mx-auto h-10 w-10 text-slate-400" /><h2 className="mt-3 font-semibold text-slate-800">Aucun groupe trouvé</h2><p className="mt-1 text-sm text-slate-500">Les groupes apparaissent ici lorsqu’un cours vous y est affecté dans l’emploi du temps.</p></section> : <section className="grid gap-5 xl:grid-cols-2">{filteredGroups.map(group => <article key={group.id} className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><header className="flex items-start justify-between gap-4 border-b border-slate-100 p-5"><div><p className="font-mono text-xs font-semibold text-indigo-700">{group.code}</p><h2 className="mt-1 text-lg font-bold text-slate-900">{group.name}</h2><p className="mt-1 text-sm text-slate-500">{group.program ?? 'Programme non précisé'}{group.level_code ? ` · ${group.level_code}` : ''}</p></div><span className="shrink-0 rounded-full bg-indigo-50 px-3 py-1 text-sm font-semibold text-indigo-700">{group.students.length} étudiant{group.students.length === 1 ? '' : 's'}</span></header><div className="max-h-80 divide-y divide-slate-100 overflow-y-auto">{group.students.length === 0 ? <p className="p-5 text-sm text-slate-500">Aucune inscription active dans ce groupe.</p> : group.students.map(student => <div key={student.registration_number} className="flex items-center gap-3 px-5 py-3"><div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-600">{student.first_name.charAt(0)}{student.last_name.charAt(0)}</div><div className="min-w-0"><p className="truncate text-sm font-semibold text-slate-800">{student.first_name} {student.last_name}</p><p className="truncate text-xs text-slate-500">{student.registration_number} · {student.email}</p></div></div>)}</div></article>)}</section>}
        </div></main>
    </AuthenticatedLayout>;
}
