/* Rôle du fichier : resources/js/Layouts/AuthenticatedLayout.tsx — fournir une interface React, ses types et ses interactions avec Laravel. */
/* MAINTENANCE : préserver les libellés français, l’accès clavier, les erreurs Inertia et les types de données. */
import UniversityLogo from '@/Components/UniversityLogo';
import BackButton from '@/Components/BackButton';
import { Link, usePage } from '@inertiajs/react';
import { PropsWithChildren, ReactNode, useEffect, useState } from 'react';
import {
    BookMarked, BookOpen, Building2, CalendarDays, ChevronDown, ClipboardCheck, ClipboardList,
    DoorOpen, FileBarChart2, GraduationCap, LayoutDashboard, LogOut, Menu, Plus, School, Settings, ShieldCheck,
    Users, UsersRound, CreditCard,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import FlashNotifications from '@/Components/FlashNotifications';
import ThemeToggle from '@/Components/ThemeToggle';

// Contrat TypeScript : NavItem — décrire uniquement les champs réellement exploités par cet écran.
type NavItem = { label: string; href: string; active: boolean; icon: LucideIcon };

// Rôle du composant : Authenticated — afficher les données reçues et coordonner les actions utilisateur avec les réponses Inertia.
export default function Authenticated({ header, children }: PropsWithChildren<{ header?: ReactNode }>) {
    const page = usePage();
    const user = page.props.auth.user;
    const platformName = page.props.platformSettings?.platform_name || 'Université';
    const role = (user.role ?? 'admin').toLowerCase();
    const isAdmin = ['admin', 'registrar', 'faculty_head', 'department_head', 'finance', 'hr', 'librarian', 'auditor'].includes(role);
    const isStudent = role === 'student';
    const isTeacher = role === 'teacher';
    const isParent = role === 'parent';

    const navItems: NavItem[] = [
        ...(isAdmin ? [
            { label: 'Tableau de bord', href: route('admin.dashboard'), active: route().current('admin.dashboard'), icon: LayoutDashboard },
            { label: 'Structure académique', href: route('admin.academic.index'), active: route().current('admin.academic.*'), icon: Building2 },
            { label: 'Années universitaires', href: route('admin.academic-years.index'), active: route().current('admin.academic-years.*'), icon: CalendarDays },
            { label: 'Programmes et maquettes', href: route('admin.curricula.index'), active: route().current('admin.curricula.*'), icon: BookMarked },
            { label: 'Groupes pédagogiques', href: route('admin.academic-groups.index'), active: route().current('admin.academic-groups.*'), icon: School },
            { label: 'Admissions', href: route('admin.admissions.index'), active: route().current('admin.admissions.*'), icon: ClipboardCheck },
            { label: 'Étudiants', href: route('admin.students.index'), active: route().current('admin.students.*'), icon: Users },
            { label: 'Service scolarité', href: route('admin.finance.index'), active: route().current('admin.finance.*'), icon: CreditCard },
            { label: 'Enseignants', href: route('admin.teachers.index'), active: route().current('admin.teachers.*'), icon: GraduationCap },
            { label: 'Unités d’enseignement', href: route('admin.teaching.index'), active: route().current('admin.teaching.index'), icon: BookMarked },
            { label: 'Matières', href: route('admin.teaching.subjects.index'), active: route().current('admin.teaching.subjects.index'), icon: BookOpen },
            { label: 'Affectations enseignants', href: route('admin.teaching.assignments'), active: route().current('admin.teaching.assignments'), icon: GraduationCap },
            { label: 'Emploi du temps', href: route('admin.timetable.index'), active: route().current('admin.timetable.index'), icon: CalendarDays },
            { label: 'Salles', href: route('admin.timetable.rooms.index'), active: route().current('admin.timetable.rooms.*'), icon: DoorOpen },
            { label: 'Séances planifiées', href: route('admin.timetable.entries.index'), active: route().current('admin.timetable.entries.*'), icon: ClipboardList },
            { label: 'Publication des notes', href: route('admin.grades.index'), active: route().current('admin.grades.*'), icon: ClipboardList },
            { label: 'Paramètres', href: route('admin.settings.index'), active: route().current('admin.settings.*'), icon: Settings },
            { label: 'Récupération des comptes', href: route('admin.account-recovery.index'), active: route().current('admin.account-recovery.*'), icon: ShieldCheck },
        ] : []),
        ...(isStudent ? [
            { label: 'Tableau de bord', href: route('student.dashboard'), active: route().current('student.dashboard'), icon: LayoutDashboard },
            { label: 'Mon groupe', href: route('student.group'), active: route().current('student.group'), icon: UsersRound },
            { label: 'Mon emploi du temps', href: route('student.timetable'), active: route().current('student.timetable'), icon: CalendarDays },
            { label: 'Mes évaluations', href: route('student.assessments.index'), active: route().current('student.assessments.*'), icon: ClipboardList },
            { label: 'Mes résultats', href: route('student.grades.index'), active: route().current('student.grades.*'), icon: ClipboardList },
            { label: 'Frais et paiements', href: route('student.finance.index'), active: route().current('student.finance.*'), icon: CreditCard },
        ] : []),
        ...(isTeacher ? [
            { label: 'Tableau de bord', href: route('teacher.dashboard'), active: route().current('teacher.dashboard'), icon: LayoutDashboard },
            { label: 'Mes matières', href: route('teacher.subjects.index'), active: route().current('teacher.subjects.*'), icon: BookOpen },
            { label: 'Mes groupes', href: route('teacher.groups.index'), active: route().current('teacher.groups.*'), icon: UsersRound },
            { label: 'Mon emploi du temps', href: route('teacher.timetable'), active: route().current('teacher.timetable'), icon: CalendarDays },
            { label: 'Saisie des notes', href: route('teacher.grades.index'), active: route().current('teacher.grades.*'), icon: ClipboardList },
        ] : []),
        ...(isParent ? [
            { label: 'Tableau de bord', href: route('parent.dashboard'), active: route().current('parent.dashboard'), icon: LayoutDashboard },
            { label: 'Suivi élève', href: route('parent.tracking'), active: route().current('parent.tracking'), icon: ShieldCheck },
            { label: 'Documents', href: route('parent.documents'), active: route().current('parent.documents'), icon: BookOpen },
        ] : []),
    ];

    const adminGroups = [
        { title: 'Vue générale', labels: ['Tableau de bord'] },
        { title: 'Organisation académique', labels: ['Structure académique', 'Années universitaires', 'Programmes et maquettes', 'Groupes pédagogiques'] },
        { title: 'Scolarité', labels: ['Admissions', 'Étudiants', 'Service scolarité'] },
        { title: 'Enseignements', labels: ['Enseignants', 'Unités d’enseignement', 'Matières', 'Affectations enseignants'] },
        { title: 'Planning', labels: ['Emploi du temps', 'Salles', 'Séances planifiées'] },
        { title: 'Évaluations et résultats', labels: ['Publication des notes'] },
        { title: 'Administration', labels: ['Paramètres', 'Récupération des comptes'] },
    ].map(group => ({ ...group, items: navItems.filter(item => group.labels.includes(item.label)) }));
    const activeGroup = adminGroups.find(group => group.items.some(item => item.active))?.title ?? 'Vue générale';
    const [expandedGroup, setExpandedGroup] = useState(activeGroup);
    const [teacherAssessmentsOpen, setTeacherAssessmentsOpen] = useState(route().current('teacher.assessments.*'));
    const [mobileNavOpen, setMobileNavOpen] = useState(false);
    // Effet React : synchroniser l’état de l’écran avec ses dépendances et nettoyer les ressources temporaires.
    useEffect(() => setExpandedGroup(activeGroup), [activeGroup]);
    // Effet React : synchroniser l’état de l’écran avec ses dépendances et nettoyer les ressources temporaires.
    useEffect(() => { if (route().current('teacher.assessments.*')) setTeacherAssessmentsOpen(true); }, [route().current('teacher.assessments.*')]);

    const hasContextualBack = [
        'admin.academic.index', 'admin.academic-groups.index', 'admin.academic-groups.show', 'admin.curricula.index',
        'admin.students.create', 'admin.students.show', 'admin.students.edit', 'admin.teachers.index', 'admin.teachers.create',
        'admin.teaching.index', 'admin.teaching.subjects.index', 'admin.teaching.assignments', 'admin.timetable.index',
        'admin.timetable.rooms.index', 'admin.timetable.entries.index', 'student.group', 'student.timetable',
        'parent.tracking', 'parent.documents', 'teacher.assessments.create', 'teacher.assessments.to-launch', 'teacher.assessments.active',
        'teacher.assessments.completed', 'teacher.assessments.result-sheets', 'teacher.assessments.students', 'teacher.assessments.results',
    ].some(name => route().current(name));

    const renderNavItem = (item: NavItem) => {
        const Icon = item.icon;
        return <Link key={item.label} href={item.href} onClick={() => setMobileNavOpen(false)} className={`flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition lg:shrink ${item.active ? 'bg-white/10 text-white shadow-sm ring-1 ring-white/10' : 'text-slate-300 hover:bg-white/10 hover:text-white'}`}>
            <Icon className="h-4 w-4 shrink-0" /><span>{item.label}</span>
        </Link>;
    };

    const sidebarColor = isTeacher ? 'from-slate-950 via-indigo-950 to-slate-950' : isStudent ? 'from-slate-950 via-emerald-950 to-slate-950' : isParent ? 'from-slate-950 via-violet-950 to-slate-950' : 'from-slate-950 via-blue-950 to-slate-950';
    const portalLabel = isAdmin ? 'Administration' : isTeacher ? 'Espace pédagogique' : isStudent ? 'Espace étudiant' : 'Espace parent';

    return <>
        <FlashNotifications />
        <div className="min-h-screen min-w-0 max-w-full overflow-x-clip bg-slate-100 lg:flex">
        <aside className={`sticky top-0 z-30 w-full bg-gradient-to-b ${sidebarColor} text-slate-100 lg:sticky lg:flex lg:h-screen lg:w-72 lg:shrink-0 lg:flex-col lg:overflow-hidden`}>
            <div className="flex shrink-0 items-center justify-between border-b border-white/10 px-4 py-3 sm:py-4 lg:block">
                <Link href={route('dashboard')} className="flex min-w-0 items-center gap-3">
                    <div className="shrink-0 rounded-xl bg-white/10 p-2"><UniversityLogo compact /></div>
                    <div className="min-w-0 leading-tight"><p className="text-[10px] uppercase tracking-[0.2em] text-slate-400">ERP</p><p className="truncate text-sm font-semibold text-white">{platformName}</p></div>
                </Link>
                <button type="button" aria-label={mobileNavOpen ? 'Fermer le menu' : 'Ouvrir le menu'} aria-expanded={mobileNavOpen} aria-controls="authenticated-navigation" onClick={() => setMobileNavOpen(open => !open)} className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-100 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/60 lg:hidden">
                    {mobileNavOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
                </button>
            </div>
            <nav id="authenticated-navigation" className={`${mobileNavOpen ? 'block' : 'hidden'} max-h-[calc(100dvh-5rem)] overflow-y-auto px-3 py-3 lg:block lg:min-h-0 lg:flex-1 lg:overflow-y-auto lg:py-4`}><p className="hidden px-3 pb-2 text-[10px] font-semibold uppercase tracking-[0.18em] text-indigo-200/70 lg:block">{portalLabel}</p>
                {isAdmin ? <div className="space-y-1">{adminGroups.map(group => {
                    const open = expandedGroup === group.title;
                    if (group.title === 'Vue générale') return <div key={group.title}>{group.items.map(renderNavItem)}</div>;
                    return <section key={group.title}><button type="button" aria-expanded={open} onClick={() => setExpandedGroup(open ? '' : group.title)} className="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-300 transition hover:bg-white/10 hover:text-white"><span>{group.title}</span><ChevronDown className={`h-4 w-4 transition-transform ${open ? 'rotate-180' : ''}`} /></button>{open && <div className="ml-2 space-y-1 border-l border-white/10 py-1 pl-2">{group.items.map(renderNavItem)}</div>}</section>;
                })}</div> : isTeacher ? <div className="flex gap-1 overflow-x-auto lg:block lg:space-y-1 lg:overflow-visible">{navItems.map(renderNavItem)}<section className="min-w-[220px]"><button type="button" aria-expanded={teacherAssessmentsOpen} onClick={() => setTeacherAssessmentsOpen(!teacherAssessmentsOpen)} className={`flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition ${route().current('teacher.assessments.*') ? 'bg-white/10 text-white ring-1 ring-white/10' : 'text-slate-300 hover:bg-white/10 hover:text-white'}`}><span className="flex items-center gap-3"><ClipboardList className="h-4 w-4" />Évaluations</span><ChevronDown className={`h-4 w-4 transition-transform ${teacherAssessmentsOpen ? 'rotate-180' : ''}`} /></button>{teacherAssessmentsOpen && <div className="ml-3 mt-1 space-y-1 border-l border-white/10 py-1 pl-2">{[
                    { label: 'Vue d’ensemble', href: route('teacher.assessments.index'), active: route().current('teacher.assessments.index'), icon: LayoutDashboard },
                    { label: 'Créer une évaluation', href: route('teacher.assessments.create'), active: route().current('teacher.assessments.create'), icon: Plus },
                    { label: 'Évaluations à lancer', href: route('teacher.assessments.to-launch'), active: route().current('teacher.assessments.to-launch'), icon: ClipboardList },
                    { label: 'Évaluations en cours', href: route('teacher.assessments.active'), active: route().current('teacher.assessments.active'), icon: ClipboardList },
                    { label: 'Évaluations terminées', href: route('teacher.assessments.completed'), active: route().current('teacher.assessments.completed'), icon: ClipboardCheck },
                    { label: 'Fiches de résultats', href: route('teacher.assessments.result-sheets'), active: route().current('teacher.assessments.result-sheets') || route().current('teacher.assessments.results'), icon: FileBarChart2 },
                    { label: 'Étudiants et notes', href: route('teacher.assessments.students'), active: route().current('teacher.assessments.students'), icon: UsersRound },
                ].map(renderNavItem)}</div>}</section></div> : <div className="flex gap-1 overflow-x-auto lg:block lg:space-y-1 lg:overflow-visible">{navItems.map(renderNavItem)}</div>}
            </nav>
            <div className={`${mobileNavOpen ? 'block' : 'hidden'} shrink-0 border-t border-white/10 p-4 lg:mt-auto lg:block`}>
                <div className="rounded-xl bg-white/10 p-3">
                    <p className="text-[10px] uppercase tracking-[0.16em] text-slate-400">Connecté</p>
                    <p className="mt-1 truncate text-sm font-semibold text-white">{user.name}</p>
                    <p className="truncate text-xs text-slate-400">{user.email}</p>
                </div>
                <div className="mt-3 grid grid-cols-2 gap-2">
                    <Link href={route('profile.edit')} aria-label="Modifier le profil" title="Profil" onClick={() => setMobileNavOpen(false)} className="flex items-center justify-center gap-2 rounded-xl border border-white/15 px-2 py-2 text-sm font-medium text-slate-200 transition hover:bg-white/10">
                        <ShieldCheck className="h-4 w-4" /><span className="hidden xl:inline">Profil</span>
                    </Link>
                    <Link href={route('logout')} method="post" as="button" aria-label="Se déconnecter" title="Déconnexion" onClick={() => setMobileNavOpen(false)} className="flex items-center justify-center gap-2 rounded-xl bg-red-600 px-2 py-2 text-sm font-semibold text-white transition hover:bg-red-500">
                        <LogOut className="h-4 w-4" /><span className="hidden xl:inline">Sortir</span>
                    </Link>
                </div>
                <div className="mt-2">
                    <ThemeToggle />
                </div>
            </div>
        </aside>

        <div className="flex min-w-0 flex-1 flex-col">{header && <header className={`min-w-0 border-b border-slate-200 bg-white ${isAdmin ? 'border-t-4 border-t-blue-700' : ''}`}><div className="mx-auto flex min-w-0 max-w-7xl flex-col gap-4 px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8"><div className="min-w-0 flex-1">{header}</div>{!route().current('admin.dashboard') && !route().current('student.dashboard') && !route().current('teacher.dashboard') && !route().current('parent.dashboard') && !route().current('student.assessments.show') && <div id="page-back-button" className="flex shrink-0 self-start sm:self-center">{!hasContextualBack && <Link href={route(isAdmin ? 'admin.dashboard' : isTeacher ? 'teacher.dashboard' : isStudent ? 'student.dashboard' : 'parent.dashboard')} className="group inline-flex items-center gap-2 rounded-xl border border-indigo-100 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100"><span aria-hidden="true">←</span><span>Retour au tableau de bord</span></Link>}</div>}</div></header>}{children}
        </div>
        </div>
    </>;
}
