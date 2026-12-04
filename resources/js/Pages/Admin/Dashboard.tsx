import { Head, Link, usePage } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    BarChart3,
    BookOpen,
    Building2,
    CalendarDays,
    Folder,
    GraduationCap,
    Users,
    UserRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Bar, Doughnut } from 'react-chartjs-2';
import {
    ArcElement,
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Legend,
    LinearScale,
    Tooltip,
    type ChartData,
    type Plugin,
    type ScriptableContext,
    type ChartOptions,
} from 'chart.js';
import { useTheme } from '@/Components/ThemeProvider';

ChartJS.register(
    ArcElement,
    BarElement,
    CategoryScale,
    Legend,
    LinearScale,
    Tooltip,
);

interface FacultyEnrollment {
    name: string;
    count: number;
}

interface MonthlyStudentCount {
    month: string;
    count: number;
}

interface Student {
    id: number | string;
    first_name?: string | null;
    last_name?: string | null;
    registration_number?: string | null;
    status?: string | null;
    user?: { name?: string | null } | null;
    department?: { faculty?: { name?: string | null } | null } | null;
    enrollments?: Array<{ faculty?: { name?: string | null } | null }>;
}

interface DashboardStats {
    total_students: number;
    active_students: number;
    total_teachers: number;
    total_programs: number;
    total_enrollments: number;
    total_faculties: number;
    total_departments: number;
}

interface DashboardProps {
    stats: DashboardStats;
    enrollmentsByFaculty: FacultyEnrollment[];
    monthlyNewStudents: MonthlyStudentCount[];
    recentStudents: Student[];
    today: string;
}

interface MetricCard {
    title: string;
    value: number;
    description: string;
    icon: LucideIcon;
    iconBackground: string;
    iconColor: string;
}

const statusLabels: Record<string, string> = {
    active: 'Actif',
    pending: 'En attente',
    suspended: 'Suspendu',
    graduated: 'Diplômé',
    archived: 'Archivé',
};

const statusStyles: Record<string, string> = {
    active: 'bg-emerald-50 text-emerald-700',
    pending: 'bg-amber-50 text-amber-700',
    suspended: 'bg-rose-50 text-rose-700',
    graduated: 'bg-blue-50 text-blue-700',
    archived: 'bg-slate-100 text-slate-600',
};

/**
 * Présente les indicateurs administratifs et les données récentes de la plateforme.
 */
export default function Dashboard({
    stats,
    enrollmentsByFaculty,
    monthlyNewStudents,
    recentStudents,
    today,
}: DashboardProps) {
    const user = usePage().props.auth.user;
    const isRegistrar = user.role === 'registrar';
    const { theme } = useTheme();
    const isDark = theme === 'dark';
    const chartTextColor = isDark ? '#cbd5e1' : '#64748b';
    const chartGridColor = isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(148, 163, 184, 0.18)';
    const totalNewStudents = monthlyNewStudents.reduce((total, month) => total + month.count, 0);
    const totalFacultyEnrollments = enrollmentsByFaculty.reduce((total, faculty) => total + faculty.count, 0);
    const facultyPalette = [
        '#2563eb',
        '#06b6d4',
        '#8b5cf6',
        '#10b981',
        '#f59e0b',
        '#f43f5e',
        '#14b8a6',
        '#6366f1',
        '#84cc16',
        '#f97316',
        '#0ea5e9',
        '#a855f7',
        '#22c55e',
        '#eab308',
        '#ec4899',
        '#64748b',
        '#0f766e',
        '#7c3aed',
        '#b45309',
        '#0891b2',
    ];
    const chartCardClass = isDark ? 'border-slate-800 bg-slate-900' : 'border-slate-200/80 bg-white';
    const chartSurfaceClass = isDark ? 'border-slate-800 bg-slate-950/60' : 'border-slate-100 bg-slate-50/80';
    const chartHeadingClass = isDark ? 'text-slate-100' : 'text-slate-900';
    const chartSubtitleClass = isDark ? 'text-slate-400' : 'text-slate-500';

    const metricCards: MetricCard[] = [
        {
            title: 'Étudiants',
            value: stats.total_students,
            description: `${stats.active_students} actifs`,
            icon: GraduationCap,
            iconBackground: 'bg-blue-50',
            iconColor: 'text-blue-700',
        },
        {
            title: 'Enseignants',
            value: stats.total_teachers,
            description: 'Comptes enseignants',
            icon: UserRound,
            iconBackground: 'bg-violet-50',
            iconColor: 'text-violet-700',
        },
        {
            title: 'Filières et programmes',
            value: stats.total_programs,
            description: 'Offre de formation',
            icon: BookOpen,
            iconBackground: 'bg-emerald-50',
            iconColor: 'text-emerald-700',
        },
        {
            title: 'Inscriptions enregistrées',
            value: stats.total_enrollments,
            description: 'Tous statuts confondus',
            icon: Users,
            iconBackground: 'bg-indigo-50',
            iconColor: 'text-indigo-700',
        },
        {
            title: 'Facultés',
            value: stats.total_faculties,
            description: 'Unités de formation',
            icon: Building2,
            iconBackground: 'bg-amber-50',
            iconColor: 'text-amber-700',
        },
        {
            title: 'Départements',
            value: stats.total_departments,
            description: 'Organisation académique',
            icon: Folder,
            iconBackground: 'bg-slate-100',
            iconColor: 'text-slate-700',
        },
    ];

    const studentChartData: ChartData<'bar'> = {
        labels: monthlyNewStudents.map((item) => item.month),
        datasets: [
            {
                label: 'Nouveaux dossiers étudiants',
                data: monthlyNewStudents.map((item) => item.count),
                backgroundColor: (context: ScriptableContext<'bar'>) => {
                    const { chart } = context;
                    const { ctx, chartArea } = chart;

                    if (!chartArea) {
                        return isDark ? '#3b82f6' : '#2563eb';
                    }

                    const gradient = ctx.createLinearGradient(0, chartArea.bottom, 0, chartArea.top);
                    gradient.addColorStop(0, isDark ? 'rgba(37, 99, 235, 0.6)' : 'rgba(37, 99, 235, 0.72)');
                    gradient.addColorStop(1, isDark ? '#93c5fd' : '#60a5fa');

                    return gradient;
                },
                hoverBackgroundColor: isDark ? '#bfdbfe' : '#1d4ed8',
                borderRadius: 9,
                borderSkipped: 'bottom',
                maxBarThickness: 40,
                categoryPercentage: 0.72,
                barPercentage: 0.78,
            },
        ],
    };

    const facultyChartData = {
        labels: enrollmentsByFaculty.map((faculty) => faculty.name),
        datasets: [
            {
                data: enrollmentsByFaculty.map((faculty) => faculty.count),
                backgroundColor: enrollmentsByFaculty.map((_, index) => facultyPalette[index % facultyPalette.length]),
                borderColor: isDark ? '#0f172a' : '#ffffff',
                borderWidth: 4,
                borderRadius: 6,
                spacing: 3,
                hoverOffset: 8,
            },
        ],
    };

    const facultyCenterTextPlugin: Plugin<'doughnut'> = {
        id: 'facultyCenterText',
        afterDraw: (chart) => {
            const { ctx, chartArea } = chart;

            if (!chartArea) {
                return;
            }

            const centerX = (chartArea.left + chartArea.right) / 2;
            const centerY = (chartArea.top + chartArea.bottom) / 2;
            const value = totalFacultyEnrollments.toLocaleString('fr-FR');

            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = chartTextColor;
            ctx.font = '600 10px Inter, sans-serif';
            ctx.fillText('INSCRIPTIONS', centerX, centerY - 17);
            ctx.fillStyle = isDark ? '#f8fafc' : '#0f172a';
            ctx.font = '700 25px Inter, sans-serif';
            ctx.fillText(value, centerX, centerY + 10);
            ctx.restore();
        },
    };

    const studentChartOptions: ChartOptions<'bar'> = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { intersect: false, mode: 'index' },
        animation: { duration: 850, easing: 'easeOutQuart' },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: isDark ? '#020617' : '#0f172a',
                borderColor: isDark ? 'rgba(148, 163, 184, 0.22)' : 'rgba(255, 255, 255, 0.12)',
                borderWidth: 1,
                titleColor: '#f8fafc',
                bodyColor: '#cbd5e1',
                padding: 12,
                cornerRadius: 12,
                displayColors: false,
                callbacks: {
                    label: (context) => `${Number(context.parsed.y).toLocaleString('fr-FR')} nouveau(x) dossier(s)`,
                },
            },
        },
        scales: {
            x: {
                grid: { display: false },
                border: { display: false },
                ticks: {
                    color: chartTextColor,
                    maxRotation: 0,
                    font: { size: 11, weight: 600 },
                },
            },
            y: {
                beginAtZero: true,
                border: { display: false },
                grid: { color: chartGridColor, drawTicks: false },
                ticks: {
                    color: chartTextColor,
                    precision: 0,
                    maxTicksLimit: 5,
                    padding: 10,
                    font: { size: 11 },
                    callback: (value) => Number(value).toLocaleString('fr-FR'),
                },
            },
        },
    };

    const facultyChartOptions: ChartOptions<'doughnut'> = {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '76%',
        rotation: -90,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: isDark ? '#020617' : '#0f172a',
                borderColor: isDark ? 'rgba(148, 163, 184, 0.22)' : 'rgba(255, 255, 255, 0.12)',
                borderWidth: 1,
                titleColor: '#f8fafc',
                bodyColor: '#cbd5e1',
                padding: 12,
                cornerRadius: 12,
                callbacks: {
                    label: (context) => {
                        const count = Number(context.raw ?? 0);
                        const share = totalFacultyEnrollments > 0
                            ? `${((count / totalFacultyEnrollments) * 100).toLocaleString('fr-FR', { maximumFractionDigits: 1 })}%`
                            : '0%';

                        return `${count.toLocaleString('fr-FR')} inscriptions · ${share}`;
                    },
                },
            },
        },
    };

    const userInitial = user.name.trim().charAt(0).toUpperCase() || 'U';

    return (
        <>
            <Head title="Tableau de bord" />
            <AuthenticatedLayout
                header={
                    <div className="flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700">{isRegistrar ? 'Service scolarité' : 'Administration'}</p>
                            <h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{isRegistrar ? 'Espace scolarité' : 'Tableau de bord'}</h1>
                            <p className="mt-1 text-sm text-slate-500">{isRegistrar ? 'Suivi global des admissions, des étudiants et des opérations de scolarité.' : 'Vue d’ensemble des données universitaires.'}</p>
                        </div>
                        <div className="flex flex-wrap items-center gap-3">
                            <p className="inline-flex items-center gap-2 text-sm text-slate-500">
                                <CalendarDays className="h-4 w-4" aria-hidden="true" />
                                <time>{today}</time>
                            </p>
                            <Link
                                href={route('profile.edit')}
                                aria-label="Ouvrir mon profil"
                                title="Mon profil"
                                className="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-sm font-semibold text-slate-700 shadow-sm transition hover:border-blue-200 hover:text-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >
                                {userInitial}
                            </Link>
                        </div>
                    </div>
                }
            >
                <main className="min-h-full bg-slate-50 px-4 py-6 sm:px-6 lg:px-8">
                    <div className="mx-auto max-w-7xl space-y-6">
                        <section aria-label="Indicateurs universitaires" className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            {metricCards.map(({ title, value, description, icon: Icon, iconBackground, iconColor }) => (
                                <article key={title} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
                                    <div className="flex items-start justify-between gap-4">
                                        <div>
                                            <h2 className="text-sm font-medium text-slate-500">{title}</h2>
                                            <p className="mt-2 text-3xl font-semibold tracking-tight text-slate-900">{value.toLocaleString('fr-FR')}</p>
                                            <p className="mt-1 text-xs text-slate-500">{description}</p>
                                        </div>
                                        <span className={`inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ${iconBackground} ${iconColor}`}>
                                            <Icon className="h-5 w-5" aria-hidden="true" />
                                        </span>
                                    </div>
                                </article>
                            ))}
                        </section>

                        <section aria-label="Analyses académiques" className="grid grid-cols-1 gap-5 xl:grid-cols-5">
                            <article className={`group relative overflow-hidden rounded-3xl border p-5 shadow-lg shadow-slate-900/5 transition-shadow hover:shadow-xl xl:col-span-3 ${chartCardClass}`}>
                                <div className="pointer-events-none absolute inset-x-10 top-0 h-px bg-gradient-to-r from-transparent via-blue-400/70 to-transparent" />
                                <div className="mb-5 flex items-start justify-between gap-4">
                                    <div className="flex min-w-0 items-start gap-3">
                                        <span className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white shadow-lg shadow-blue-500/25">
                                            <BarChart3 className="h-5 w-5" aria-hidden="true" />
                                        </span>
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h2 className={`text-base font-semibold tracking-tight ${chartHeadingClass}`}>Nouveaux dossiers étudiants</h2>
                                                <span className="rounded-full bg-blue-500/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.12em] text-blue-600 dark:text-blue-300">
                                                    Colonnes
                                                </span>
                                            </div>
                                            <p className={`mt-1 text-sm ${chartSubtitleClass}`}>Volumes mensuels des six derniers mois</p>
                                        </div>
                                    </div>
                                    <div className={`hidden shrink-0 rounded-2xl border px-3.5 py-2 text-right sm:block ${isDark ? 'border-blue-400/10 bg-blue-400/5' : 'border-blue-100 bg-blue-50/70'}`}>
                                        <p className={`text-[10px] font-bold uppercase tracking-[0.14em] ${chartSubtitleClass}`}>Sur 6 mois</p>
                                        <p className={`mt-0.5 text-lg font-bold tabular-nums ${chartHeadingClass}`}>{totalNewStudents.toLocaleString('fr-FR')}</p>
                                    </div>
                                </div>
                                <div className={`relative h-72 overflow-hidden rounded-2xl border px-3 py-4 ${chartSurfaceClass}`}>
                                    <div className="pointer-events-none absolute -right-12 -top-14 h-40 w-40 rounded-full bg-blue-400/10 blur-3xl" />
                                    {monthlyNewStudents.some((month) => month.count > 0) ? (
                                        <Bar
                                            data={studentChartData}
                                            options={studentChartOptions}
                                            aria-label="Graphique en colonnes des nouveaux dossiers étudiants sur six mois"
                                        />
                                    ) : (
                                        <div className={`relative flex h-full flex-col items-center justify-center gap-2 text-center ${chartSubtitleClass}`}>
                                            <BarChart3 className="h-8 w-8 opacity-40" aria-hidden="true" />
                                            <p className="text-sm">Aucune création de dossier sur cette période.</p>
                                        </div>
                                    )}
                                </div>
                            </article>

                            <article className={`group relative overflow-hidden rounded-3xl border p-5 shadow-lg shadow-slate-900/5 transition-shadow hover:shadow-xl xl:col-span-2 ${chartCardClass}`}>
                                <div className="pointer-events-none absolute inset-x-10 top-0 h-px bg-gradient-to-r from-transparent via-violet-400/70 to-transparent" />
                                <div className="mb-5 flex items-start gap-3">
                                    <span className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-violet-500 to-indigo-600 text-white shadow-lg shadow-violet-500/25">
                                        <Building2 className="h-5 w-5" aria-hidden="true" />
                                    </span>
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className={`text-base font-semibold tracking-tight ${chartHeadingClass}`}>Inscriptions par faculté</h2>
                                            <span className="rounded-full bg-violet-500/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.12em] text-violet-600 dark:text-violet-300">
                                                Répartition
                                            </span>
                                        </div>
                                        <p className={`mt-1 text-sm ${chartSubtitleClass}`}>Toutes les inscriptions enregistrées</p>
                                    </div>
                                </div>
                                {enrollmentsByFaculty.some((faculty) => faculty.count > 0) ? (
                                    <div className={`flex min-h-[18rem] flex-col items-center gap-3 rounded-2xl border p-3 sm:flex-row sm:gap-4 ${chartSurfaceClass}`}>
                                        <div className="h-52 w-full max-w-[13rem] shrink-0">
                                            <Doughnut
                                                data={facultyChartData}
                                                options={facultyChartOptions}
                                                plugins={[facultyCenterTextPlugin]}
                                                aria-label="Graphique de répartition des inscriptions par faculté"
                                            />
                                        </div>
                                        <ul className="max-h-56 w-full min-w-0 flex-1 space-y-1 overflow-y-auto sm:pr-1">
                                            {enrollmentsByFaculty.map((faculty, index) => {
                                                const share = totalFacultyEnrollments > 0
                                                    ? (faculty.count / totalFacultyEnrollments) * 100
                                                    : 0;

                                                return (
                                                    <li
                                                        key={`${faculty.name}-${index}`}
                                                        className={`flex items-center justify-between gap-3 rounded-xl px-2.5 py-2 transition-colors ${isDark ? 'hover:bg-slate-800/80' : 'hover:bg-white'}`}
                                                    >
                                                        <div className="flex min-w-0 items-center gap-2.5">
                                                            <span
                                                                className="h-2.5 w-2.5 shrink-0 rounded-full ring-4 ring-black/[0.03] dark:ring-white/[0.04]"
                                                                style={{ backgroundColor: facultyPalette[index % facultyPalette.length] }}
                                                                aria-hidden="true"
                                                            />
                                                            <span className={`truncate text-xs font-medium ${chartHeadingClass}`} title={faculty.name}>{faculty.name}</span>
                                                        </div>
                                                        <div className="shrink-0 text-right">
                                                            <span className={`block text-xs font-bold tabular-nums ${chartHeadingClass}`}>{faculty.count.toLocaleString('fr-FR')}</span>
                                                            <span className={`text-[10px] tabular-nums ${chartSubtitleClass}`}>{share.toLocaleString('fr-FR', { maximumFractionDigits: 1 })}%</span>
                                                        </div>
                                                    </li>
                                                );
                                            })}
                                        </ul>
                                    </div>
                                ) : (
                                    <div className={`flex min-h-[18rem] flex-col items-center justify-center gap-2 rounded-2xl border text-center ${chartSurfaceClass} ${chartSubtitleClass}`}>
                                        <Building2 className="h-8 w-8 opacity-40" aria-hidden="true" />
                                        <p className="text-sm">Aucune inscription enregistrée.</p>
                                    </div>
                                )}
                            </article>
                        </section>

                        <section aria-labelledby="recent-students-title" className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div className="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h2 id="recent-students-title" className="text-base font-semibold text-slate-900">Étudiants ajoutés récemment</h2>
                                    <p className="mt-1 text-sm text-slate-500">Derniers dossiers créés dans le système</p>
                                </div>
                                <Link
                                    href={route('admin.students.index')}
                                    className="inline-flex items-center gap-2 self-start rounded-lg px-3 py-2 text-sm font-semibold text-blue-700 transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-500 sm:self-center"
                                >
                                    Voir tous les étudiants
                                    <Users className="h-4 w-4" aria-hidden="true" />
                                </Link>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="min-w-[700px] w-full border-collapse text-left text-sm">
                                    <thead>
                                        <tr className="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                            <th scope="col" className="px-5 py-3">Matricule</th>
                                            <th scope="col" className="px-5 py-3">Étudiant</th>
                                            <th scope="col" className="px-5 py-3">Faculté</th>
                                            <th scope="col" className="px-5 py-3">Statut</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {recentStudents.length > 0 ? recentStudents.map((student) => {
                                            const status = student.status?.toLowerCase() ?? 'active';
                                            const name = [student.first_name, student.last_name].filter(Boolean).join(' ')
                                                || student.user?.name
                                                || 'Nom non renseigné';
                                            const facultyName = student.department?.faculty?.name
                                                || student.enrollments?.[0]?.faculty?.name
                                                || 'Non affecté';

                                            return (
                                                <tr key={student.id} className="transition-colors hover:bg-slate-50">
                                                    <td className="whitespace-nowrap px-5 py-3.5 font-mono text-xs font-medium text-slate-600">{student.registration_number || '—'}</td>
                                                    <td className="px-5 py-3.5 font-medium text-slate-800">{name}</td>
                                                    <td className="px-5 py-3.5 text-slate-600">{facultyName}</td>
                                                    <td className="px-5 py-3.5">
                                                        <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${statusStyles[status] ?? 'bg-slate-100 text-slate-600'}`}>
                                                            {statusLabels[status] ?? student.status ?? 'Statut inconnu'}
                                                        </span>
                                                    </td>
                                                </tr>
                                            );
                                        }) : (
                                            <tr>
                                                <td colSpan={4} className="px-5 py-10 text-center text-sm text-slate-500">
                                                    Aucun étudiant récent à afficher.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                </main>
            </AuthenticatedLayout>
        </>
    );
}
