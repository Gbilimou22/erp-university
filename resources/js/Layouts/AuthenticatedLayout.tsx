import UniversityLogo from '@/Components/UniversityLogo';
import VerifiedAccountBadge from '@/Components/VerifiedAccountBadge';
import NotificationCenter from '@/Components/NotificationCenter';
import BackButton from '@/Components/BackButton';
import { Link, usePage } from '@inertiajs/react';
import { PropsWithChildren, ReactNode, useEffect, useState } from 'react';
import {
    ArrowLeft, BookMarked, BookOpen, Building2, CalendarDays, ChevronDown, CircleUserRound, ClipboardCheck, ClipboardList,
    DoorOpen, Download, FileBarChart2, FileText, GraduationCap, History, LayoutDashboard, LogOut, Menu, Plus, School, Settings, ShieldCheck,
    Users, UsersRound, CreditCard,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import FlashNotifications from '@/Components/FlashNotifications';
import ThemeToggle from '@/Components/ThemeToggle';
type NavItem = { label: string; href: string; active: boolean; icon: LucideIcon; permission?: string; download?: boolean };
/**
 * Compose la navigation privée commune, le menu utilisateur et l’en-tête des écrans authentifiés.
 */
export default function Authenticated({ header, children }: PropsWithChildren<{ header?: ReactNode }>) {
    const page = usePage();
    const user = page.props.auth.user;
    const platformName = page.props.platformSettings?.platform_name || 'Université';
    const role = (user.role ?? 'admin').toLowerCase();
    const isAdmin = ['admin', 'registrar', 'faculty_head', 'department_head', 'finance', 'hr', 'librarian', 'auditor'].includes(role);
    const canViewAdminDashboard = ['admin', 'registrar', 'faculty_head', 'department_head'].includes(role);
    const permissions = page.props.auth.permissions ?? [];
    const canView = (permission: string) => role === 'admin' || permissions.includes(permission);
    const isStudent = role === 'student';
    const isTeacher = role === 'teacher';
    const isParent = role === 'parent';

    const navItems: NavItem[] = [
        ...(isAdmin ? [
            ...(canViewAdminDashboard ? [{ label: 'Tableau de bord', href: route('admin.dashboard'), active: route().current('admin.dashboard'), icon: LayoutDashboard }] : []),
            { label: 'Structure académique', href: route('admin.academic.index'), active: route().current('admin.academic.*'), icon: Building2, permission: 'institution.manage' },
            { label: 'Années universitaires', href: route('admin.academic-years.index'), active: route().current('admin.academic-years.*'), icon: CalendarDays, permission: 'institution.manage' },
            { label: 'Programmes et maquettes', href: route('admin.curricula.index'), active: route().current('admin.curricula.*'), icon: BookMarked, permission: 'academic.manage' },
            { label: 'Groupes pédagogiques', href: route('admin.academic-groups.index'), active: route().current('admin.academic-groups.*'), icon: School, permission: 'academic.manage' },
            { label: 'Admissions', href: route('admin.admissions.index'), active: route().current('admin.admissions.*'), icon: ClipboardCheck, permission: 'admissions.view' },
            { label: 'Demandes d’actes étudiants', href: route('admin.student-document-requests.index'), active: route().current('admin.student-document-requests.*'), icon: FileText, permission: 'student_documents.manage' },
            { label: 'Étudiants', href: route('admin.students.index'), active: route().current('admin.students.*'), icon: Users, permission: 'students.view' },
            { label: canView('finance.manage') ? 'Frais et règlements' : 'Consultation financière', href: route('admin.finance.index'), active: route().current('admin.finance.index'), icon: CreditCard, permission: 'finance.view' },
            { label: 'Relances d’impayés', href: route('admin.finance.follow-ups'), active: route().current('admin.finance.follow-ups*'), icon: ClipboardList, permission: 'finance.view' },
            { label: 'Clôture de caisse', href: route('admin.finance.cash-closings'), active: route().current('admin.finance.cash-closings*'), icon: CreditCard, permission: 'finance.manage' },
            { label: 'Rapprochement de relevé CSV', href: route('admin.finance.reconciliations.index'), active: route().current('admin.finance.reconciliations.*'), icon: FileText, permission: 'finance.view' },
            { label: 'Rapports financiers', href: route('admin.finance.reports'), active: route().current('admin.finance.reports*'), icon: FileBarChart2, permission: 'finance.view' },
            { label: 'Exporter CSV', href: route('admin.finance.export'), active: route().current('admin.finance.export'), icon: Download, permission: 'finance.view', download: true },
            { label: 'Enseignants', href: route('admin.teachers.index'), active: route().current('admin.teachers.*'), icon: GraduationCap, permission: 'teachers.view' },
            { label: 'Unités d’enseignement', href: route('admin.teaching.index'), active: route().current('admin.teaching.index'), icon: BookMarked, permission: 'academic.manage' },
            { label: 'Matières', href: route('admin.teaching.subjects.index'), active: route().current('admin.teaching.subjects.index'), icon: BookOpen, permission: 'academic.manage' },
            { label: 'Affectations enseignants', href: route('admin.teaching.assignments'), active: route().current('admin.teaching.assignments'), icon: GraduationCap, permission: 'academic.manage' },
            { label: 'Emploi du temps', href: route('admin.timetable.index'), active: route().current('admin.timetable.index'), icon: CalendarDays, permission: 'scheduling.manage' },
            { label: 'Salles', href: route('admin.timetable.rooms.index'), active: route().current('admin.timetable.rooms.*'), icon: DoorOpen, permission: 'scheduling.manage' },
            { label: 'Séances planifiées', href: route('admin.timetable.entries.index'), active: route().current('admin.timetable.entries.*'), icon: ClipboardList, permission: 'scheduling.manage' },
            { label: 'Propositions de planning', href: route('admin.timetable-proposals.index'), active: route().current('admin.timetable-proposals.*'), icon: CalendarDays, permission: 'scheduling.manage' },
            { label: 'Corrections de présence', href: route('admin.attendance.corrections.index'), active: route().current('admin.attendance.*'), icon: ClipboardCheck, permission: 'attendance.correct' },
            ...(role === 'admin' ? [{ label: 'Évaluations des enseignements', href: route('admin.teaching-evaluations.index'), active: route().current('admin.teaching-evaluations.*'), icon: FileBarChart2 }] : []),
            ...(['admin', 'department_head'].includes(role) ? [{ label: 'Aménagements anti-triche', href: route('admin.assessment-attempts.anti-cheat.index'), active: route().current('admin.assessment-attempts.anti-cheat.*'), icon: ShieldCheck }] : []),
            { label: 'Publication des notes', href: route('admin.grades.index'), active: route().current('admin.grades.*'), icon: ClipboardList, permission: 'grades.view' },
            { label: 'Paramètres', href: route('admin.settings.index'), active: route().current('admin.settings.*'), icon: Settings, permission: 'settings.manage' },
            ...(role === 'admin' ? [{ label: 'Périmètres académiques', href: route('admin.scopes.index'), active: route().current('admin.scopes.*'), icon: ShieldCheck }] : []),
            ...(role === 'admin' ? [{ label: 'Responsables scolarité', href: route('admin.registrars.index'), active: route().current('admin.registrars.*'), icon: Users }] : []),
            { label: 'Récupération des comptes', href: route('admin.account-recovery.index'), active: route().current('admin.account-recovery.*'), icon: ShieldCheck, permission: 'settings.manage' },
        ].filter(item => !item.permission || canView(item.permission)) : []),
        ...(isStudent ? [
            { label: 'Tableau de bord', href: route('student.dashboard'), active: route().current('student.dashboard'), icon: LayoutDashboard },
            { label: 'Mon groupe', href: route('student.group'), active: route().current('student.group'), icon: UsersRound },
            { label: 'Mon emploi du temps', href: route('student.timetable'), active: route().current('student.timetable'), icon: CalendarDays },
            { label: 'Mes présences', href: route('student.attendance.index'), active: route().current('student.attendance.*'), icon: ClipboardCheck },
            { label: 'Mes cours', href: route('student.courses.index'), active: route().current('student.courses.*'), icon: BookOpen },
            { label: 'Mes évaluations', href: route('student.assessments.index'), active: route().current('student.assessments.*'), icon: ClipboardList },
            { label: 'Mes résultats', href: route('student.grades.index'), active: route().current('student.grades.*'), icon: ClipboardList },
            { label: 'Frais et paiements', href: route('student.finance.index'), active: route().current('student.finance.*'), icon: CreditCard },
            { label: 'Mon parcours', href: route('student.history.index'), active: route().current('student.history.*'), icon: History },
            { label: 'Mes documents', href: route('student.documents.index'), active: route().current('student.documents.*') || route().current('student.certificates.*'), icon: FileText },
            { label: 'Évaluer les enseignements', href: route('student.teaching-evaluations.index'), active: route().current('student.teaching-evaluations.*'), icon: FileBarChart2 },
        ] : []),
        ...(isTeacher ? [
            { label: 'Tableau de bord', href: route('teacher.dashboard'), active: route().current('teacher.dashboard'), icon: LayoutDashboard },
            { label: 'Mes matières', href: route('teacher.subjects.index'), active: route().current('teacher.subjects.*'), icon: BookOpen },
            { label: 'Mes groupes', href: route('teacher.groups.index'), active: route().current('teacher.groups.*'), icon: UsersRound },
            { label: 'Supports et annonces', href: route('teacher.course-content.index'), active: route().current('teacher.course-content.*'), icon: BookOpen },
            { label: 'Mon emploi du temps', href: route('teacher.timetable'), active: route().current('teacher.timetable'), icon: CalendarDays },
            { label: 'Proposer un créneau', href: route('teacher.timetable-proposals.index'), active: route().current('teacher.timetable-proposals.*'), icon: CalendarDays },
            { label: 'Présences', href: route('teacher.attendance.index'), active: route().current('teacher.attendance.*'), icon: ClipboardCheck },
            { label: 'Statistiques pédagogiques', href: route('teacher.statistics.index'), active: route().current('teacher.statistics.*'), icon: FileBarChart2 },
            { label: 'Saisie des notes', href: route('teacher.grades.index'), active: route().current('teacher.grades.*'), icon: ClipboardList },
            { label: 'Retours pédagogiques', href: route('teacher.teaching-evaluations.index'), active: route().current('teacher.teaching-evaluations.*'), icon: ClipboardCheck },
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
        { title: 'Scolarité', labels: ['Admissions', 'Demandes d’actes étudiants', 'Étudiants'] },
        { title: 'Finance', labels: ['Frais et règlements', 'Consultation financière', 'Relances d’impayés', 'Clôture de caisse', 'Rapprochement de relevé CSV', 'Rapports financiers', 'Exporter CSV'] },
        { title: 'Enseignements', labels: ['Enseignants', 'Unités d’enseignement', 'Matières', 'Affectations enseignants'] },
        { title: 'Planning', labels: ['Emploi du temps', 'Salles', 'Séances planifiées', 'Propositions de planning'] },
        { title: 'Présences', labels: ['Corrections de présence'] },
        { title: 'Évaluations et résultats', labels: ['Publication des notes', 'Évaluations des enseignements', 'Aménagements anti-triche'] },
        { title: 'Administration', labels: ['Paramètres', 'Périmètres académiques', 'Responsables scolarité', 'Récupération des comptes'] },
    ].map(group => ({ ...group, items: navItems.filter(item => group.labels.includes(item.label)) }))
        .filter(group => group.items.length > 0);
    const financeMenuSections = [
        { title: 'Gestion', labels: ['Frais et règlements', 'Consultation financière', 'Relances d’impayés', 'Clôture de caisse'] },
        { title: 'Contrôle et rapports', labels: ['Rapprochement de relevé CSV', 'Rapports financiers', 'Exporter CSV'] },
    ].map(section => ({ ...section, items: navItems.filter(item => section.labels.includes(item.label)) }))
        .filter(section => section.items.length > 0);
    const teacherGroups = [
        { title: 'Vue générale', labels: ['Tableau de bord'] },
        { title: 'Enseignements', labels: ['Mes matières', 'Mes groupes', 'Supports et annonces'] },
        { title: 'Planning', labels: ['Mon emploi du temps', 'Proposer un créneau'] },
        { title: 'Suivi pédagogique', labels: ['Présences', 'Statistiques pédagogiques'] },
        { title: 'Évaluations et résultats', labels: ['Saisie des notes', 'Retours pédagogiques'] },
    ].map(group => ({ ...group, items: navItems.filter(item => group.labels.includes(item.label)) }));
    const activeGroup = adminGroups.find(group => group.items.some(item => item.active))?.title ?? 'Vue générale';
    const activeTeacherGroup = teacherGroups.find(group => group.items.some(item => item.active)
        || (group.title === 'Évaluations et résultats' && route().current('teacher.assessments.*')))
        ?.title ?? 'Vue générale';
    const [expandedGroup, setExpandedGroup] = useState(activeGroup);
    const [expandedTeacherGroup, setExpandedTeacherGroup] = useState(activeTeacherGroup);
    const [teacherAssessmentsOpen, setTeacherAssessmentsOpen] = useState(route().current('teacher.assessments.*'));
    const [mobileNavOpen, setMobileNavOpen] = useState(false);
    useEffect(() => setExpandedGroup(activeGroup), [activeGroup]);
    useEffect(() => setExpandedTeacherGroup(activeTeacherGroup), [activeTeacherGroup]);
    useEffect(() => { if (route().current('teacher.assessments.*')) setTeacherAssessmentsOpen(true); }, [route().current('teacher.assessments.*')]);

    const hasContextualBack = [
        'admin.academic.index', 'admin.academic-groups.index', 'admin.academic-groups.show', 'admin.curricula.index',
        'admin.students.create', 'admin.students.show', 'admin.students.edit', 'admin.teachers.index', 'admin.teachers.create', 'admin.teachers.show',
        'admin.teaching.index', 'admin.teaching.subjects.index', 'admin.teaching.assignments', 'admin.timetable.index',
        'admin.timetable.rooms.index', 'admin.timetable.entries.index', 'student.group', 'student.timetable',
        'admin.attendance.corrections.index', 'admin.timetable-proposals.index', 'admin.teaching-evaluations.index', 'admin.assessment-attempts.anti-cheat.index',
        'teacher.attendance.index', 'teacher.course-content.index', 'teacher.timetable-proposals.index',
        'teacher.statistics.index', 'teacher.teaching-evaluations.index', 'student.courses.index',
        'parent.tracking', 'parent.documents', 'teacher.assessments.create', 'teacher.assessments.to-launch', 'teacher.assessments.active',
        'teacher.assessments.completed', 'teacher.assessments.result-sheets', 'teacher.assessments.students', 'teacher.assessments.results',
    ].some(name => route().current(name));

    const renderNavItem = (item: NavItem) => {
        const Icon = item.icon;
        const className = `flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 lg:shrink ${item.active ? 'bg-blue-50 text-blue-700 shadow-sm ring-1 ring-blue-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'}`;
        if (item.download) {
            return <a key={item.label} href={item.href} download onClick={() => setMobileNavOpen(false)} className={className}>
                <Icon className="h-4 w-4 shrink-0" aria-hidden="true" /><span>{item.label}</span>
            </a>;
        }
        return <Link key={item.label} href={item.href} onClick={() => setMobileNavOpen(false)} className={className}>
            <Icon className="h-4 w-4 shrink-0" aria-hidden="true" /><span>{item.label}</span>
        </Link>;
    };
    const teacherAssessmentItems: NavItem[] = [
        { label: 'Vue d’ensemble', href: route('teacher.assessments.index'), active: route().current('teacher.assessments.index'), icon: LayoutDashboard },
        { label: 'Créer une évaluation', href: route('teacher.assessments.create'), active: route().current('teacher.assessments.create'), icon: Plus },
        { label: 'Évaluations à lancer', href: route('teacher.assessments.to-launch'), active: route().current('teacher.assessments.to-launch'), icon: ClipboardList },
        { label: 'Évaluations en cours', href: route('teacher.assessments.active'), active: route().current('teacher.assessments.active'), icon: ClipboardList },
        { label: 'Évaluations terminées', href: route('teacher.assessments.completed'), active: route().current('teacher.assessments.completed'), icon: ClipboardCheck },
        { label: 'Fiches de résultats', href: route('teacher.assessments.result-sheets'), active: route().current('teacher.assessments.result-sheets') || route().current('teacher.assessments.results'), icon: FileBarChart2 },
        { label: 'Étudiants et notes', href: route('teacher.assessments.students'), active: route().current('teacher.assessments.students'), icon: UsersRound },
    ];

    const portalLabel = role === 'registrar' ? 'Espace scolarité' : isAdmin ? 'Administration' : isTeacher ? 'Espace pédagogique' : isStudent ? 'Espace étudiant' : 'Espace parent';

    return <>
        <FlashNotifications />
        <div className="min-h-screen min-w-0 max-w-full overflow-x-clip bg-slate-50 lg:flex">
        <aside className="sticky top-0 z-30 w-full border-r border-slate-200 bg-white text-slate-800 lg:sticky lg:flex lg:h-screen lg:w-72 lg:shrink-0 lg:flex-col lg:overflow-hidden">
            <div className="flex shrink-0 items-center justify-between border-b border-slate-200 px-4 py-3 sm:py-4 lg:block">
                <Link href={route('dashboard')} className="flex min-w-0 items-center gap-3">
                    <div className="shrink-0 rounded-xl bg-slate-100 p-2"><UniversityLogo compact size="large" /></div>
                    <div className="min-w-0 leading-tight"><p className="text-[10px] uppercase tracking-[0.2em] text-slate-500">ERP</p><p className="truncate text-sm font-semibold text-slate-900">{platformName}</p></div>
                </Link>
                <button type="button" aria-label={mobileNavOpen ? 'Fermer le menu' : 'Ouvrir le menu'} aria-expanded={mobileNavOpen} aria-controls="authenticated-navigation" onClick={() => setMobileNavOpen(open => !open)} className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500 lg:hidden">
                    {mobileNavOpen ? <X className="h-5 w-5" aria-hidden="true" /> : <Menu className="h-5 w-5" aria-hidden="true" />}
                </button>
            </div>
            <nav id="authenticated-navigation" className={`${mobileNavOpen ? 'block' : 'hidden'} max-h-[calc(100dvh-5rem)] overflow-y-auto px-3 py-3 lg:block lg:min-h-0 lg:flex-1 lg:overflow-y-auto lg:py-4`}><p className="hidden px-3 pb-2 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500 lg:block">{portalLabel}</p>
                {isAdmin ? <div className="space-y-1">{adminGroups.map(group => {
                    const open = expandedGroup === group.title;
                    if (group.title === 'Vue générale') return <div key={group.title}>{group.items.map(renderNavItem)}</div>;
                    return <section key={group.title}><button type="button" aria-expanded={open} onClick={() => setExpandedGroup(open ? '' : group.title)} className="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-500 transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500"><span>{group.title}</span><ChevronDown className={`h-4 w-4 transition-transform ${open ? 'rotate-180' : ''}`} aria-hidden="true" /></button>{open && <div className="ml-2 space-y-2 border-l border-slate-200 py-1 pl-2">{group.title === 'Finance' ? financeMenuSections.map(section => <div key={section.title} className="space-y-1"><p className="px-3 pt-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400">{section.title}</p>{section.items.map(renderNavItem)}</div>) : group.items.map(renderNavItem)}</div>}</section>;
                })}</div> : isTeacher ? <div className="space-y-1">{teacherGroups.map(group => {
                    const open = expandedTeacherGroup === group.title;
                    if (group.title === 'Vue générale') return <div key={group.title}>{group.items.map(renderNavItem)}</div>;
                    return <section key={group.title}>
                        <button type="button" aria-expanded={open} onClick={() => setExpandedTeacherGroup(open ? '' : group.title)} className="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-500 transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span>{group.title}</span><ChevronDown className={`h-4 w-4 transition-transform ${open ? 'rotate-180' : ''}`} aria-hidden="true" />
                        </button>
                        {open && <div className="ml-2 space-y-1 border-l border-slate-200 py-1 pl-2">
                            {group.title === 'Évaluations et résultats' && <>
                                <button type="button" aria-expanded={teacherAssessmentsOpen} onClick={() => setTeacherAssessmentsOpen(!teacherAssessmentsOpen)} className={`flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-left text-sm font-medium transition ${route().current('teacher.assessments.*') ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'}`}>
                                    <span className="flex items-center gap-3"><ClipboardList className="h-4 w-4" aria-hidden="true" />Évaluations</span>
                                    <ChevronDown className={`h-4 w-4 transition-transform ${teacherAssessmentsOpen ? 'rotate-180' : ''}`} aria-hidden="true" />
                                </button>
                                {teacherAssessmentsOpen && <div className="ml-2 space-y-1 border-l border-slate-200 py-1 pl-2">{teacherAssessmentItems.map(renderNavItem)}</div>}
                            </>}
                            {group.items.map(renderNavItem)}
                        </div>}
                    </section>;
                })}</div> : <div className="flex gap-1 overflow-x-auto lg:block lg:space-y-1 lg:overflow-visible">{navItems.map(renderNavItem)}</div>}
            </nav>
            <div className={`${mobileNavOpen ? 'block' : 'hidden'} shrink-0 border-t border-slate-200 p-4 lg:mt-auto lg:block`}>
                <div className="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                    <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-700" aria-hidden="true">{user.name.trim().charAt(0).toUpperCase()}</div>
                    <div className="min-w-0">
                        <p className="text-[10px] uppercase tracking-[0.16em] text-slate-500">Connecté</p>
                        <p className="mt-1 flex min-w-0 items-center gap-1.5 truncate text-sm font-semibold text-slate-900">
                            <VerifiedAccountBadge
                                verified={isStudent ? page.props.auth.tuitionSettled : Boolean(user.email_verified_at)}
                                label={isStudent ? 'Scolarité soldée' : undefined}
                            />
                            <span className="truncate">{user.name}</span>
                        </p>
                        <p className="truncate text-xs text-slate-500">{user.email}</p>
                    </div>
                </div>
                <div className="mt-3 grid grid-cols-2 gap-2">
                    <Link href={route('profile.edit')} aria-label="Modifier le profil" title="Profil" onClick={() => setMobileNavOpen(false)} className="flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-2 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <CircleUserRound className="h-4 w-4" aria-hidden="true" /><span className="hidden xl:inline">Profil</span>
                    </Link>
                    <Link href={route('logout')} method="post" as="button" aria-label="Se déconnecter" title="Déconnexion" onClick={() => setMobileNavOpen(false)} className="flex items-center justify-center gap-2 rounded-xl bg-red-600 px-2 py-2 text-sm font-semibold text-white transition hover:bg-red-500">
                        <LogOut className="h-4 w-4" aria-hidden="true" /><span className="hidden xl:inline">Sortir</span>
                    </Link>
                </div>
                <div className="mt-2">
                    <ThemeToggle />
                </div>
            </div>
        </aside>

        <div className="flex min-w-0 flex-1 flex-col">
            {header ? <header className="min-w-0 border-b border-slate-200 bg-white">
                <div className="mx-auto flex min-w-0 max-w-7xl flex-col gap-4 px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                    <div className="min-w-0 flex-1">{header}</div>
                    <div className="flex shrink-0 items-center gap-3 self-start sm:self-center">
                        <NotificationCenter />
                        {!route().current('admin.dashboard') && !route().current('student.dashboard') && !route().current('teacher.dashboard') && !route().current('parent.dashboard') && !route().current('student.assessments.show') && <div id="page-back-button">
                            {!hasContextualBack && <Link href={route(isAdmin ? 'admin.dashboard' : isTeacher ? 'teacher.dashboard' : isStudent ? 'student.dashboard' : 'parent.dashboard')} className="group inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100"><ArrowLeft className="h-4 w-4" aria-hidden="true" /><span>Retour au tableau de bord</span></Link>}
                        </div>}
                    </div>
                </div>
            </header> : <div className="flex justify-end border-b border-slate-200 bg-white px-4 py-2 sm:px-6 lg:px-8">
                <NotificationCenter />
            </div>}
            {children}
        </div>
        </div>
    </>;
}
