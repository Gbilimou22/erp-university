import { Head, Link, usePage } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    BarChart3,
    BookOpen,
    Building2,
    CalendarDays,
    Folder,
    GraduationCap,
    Search,
    Users,
    UserRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Doughnut, Line } from 'react-chartjs-2';
import {
    ArcElement,
    CategoryScale,
    Chart as ChartJS,
    Filler,
    Legend,
    LinearScale,
    LineElement,
    PointElement,
    Tooltip,
    type ChartOptions,
} from 'chart.js';
import { useTheme } from '@/Components/ThemeProvider';

ChartJS.register(
    ArcElement,
    CategoryScale,
    Filler,
    Legend,
    LinearScale,
    LineElement,
    PointElement,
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

export default function Dashboard({
    stats,
    enrollmentsByFaculty,
    monthlyNewStudents,
    recentStudents,
    today,
}: DashboardProps) {
    const user = usePage().props.auth.user;
    const { theme } = useTheme();
    const isDark = theme === 'dark';
    const chartTextColor = isDark ? '#cbd5e1' : '#64748b';
    const chartGridColor = isDark ? 'rgba(148, 163, 184, 0.16)' : 'rgba(148, 163, 184, 0.2)';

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

    const studentChartData = {
        labels: monthlyNewStudents.map((item) => item.month),
        datasets: [
            {
                label: 'Nouveaux dossiers étudiants',
                data: monthlyNewStudents.map((item) => item.count),
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                pointBackgroundColor: '#2563eb',
                pointBorderColor: isDark ? '#111827' : '#ffffff',
                pointRadius: 3,
                pointHoverRadius: 5,
                borderWidth: 2,
                tension: 0.35,
                fill: true,
            },
        ],
    };

    const facultyPalette = ['#2563eb', '#4f46e5', '#059669', '#d97706', '#0ea5e9', '#8b5cf6'];
    const facultyChartData = {
        labels: enrollmentsByFaculty.map((faculty) => faculty.name),
        datasets: [
            {
                data: enrollmentsByFaculty.map((faculty) => faculty.count),
                backgroundColor: enrollmentsByFaculty.map((_, index) => facultyPalette[index % facultyPalette.length]),
                borderColor: isDark ? '#111827' : '#ffffff',
                borderWidth: 3,
                hoverOffset: 5,
            },
        ],
    };

    const studentChartOptions: ChartOptions<'line'> = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: { intersect: false, mode: 'index' },
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { color: chartTextColor, maxRotation: 0 },
            },
            y: {
                beginAtZero: true,
                border: { display: false },
                grid: { color: chartGridColor },
                ticks: { color: chartTextColor, precision: 0 },
            },
        },
    };

    const facultyChartOptions: ChartOptions<'doughnut'> = {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    color: chartTextColor,
                    usePointStyle: true,
                    pointStyle: 'circle',
                    boxWidth: 8,
                    padding: 16,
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
                            <p className="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700">Administration</p>
                            <h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Tableau de bord</h1>
                            <p className="mt-1 text-sm text-slate-500">Vue d’ensemble des données universitaires.</p>
                        </div>
                        <div className="flex flex-wrap items-center gap-3">
                            <p className="inline-flex items-center gap-2 text-sm text-slate-500">
                                <CalendarDays className="h-4 w-4" aria-hidden="true" />
                                <time>{today}</time>
                            </p>
                            <form
                                action={route('admin.students.index')}
                                method="get"
                                role="search"
                                className="flex min-w-[14rem] flex-1 items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 p-1.5 focus-within:border-blue-400 focus-within:ring-2 focus-within:ring-blue-100 sm:flex-none"
                            >
                                <label className="sr-only" htmlFor="dashboard-student-search">Rechercher un étudiant</label>
                                <Search className="ml-2 h-4 w-4 shrink-0 text-slate-400" aria-hidden="true" />
                                <input
                                    id="dashboard-student-search"
                                    name="search"
                                    type="search"
                                    placeholder="Nom ou matricule"
                                    className="min-w-0 flex-1 border-0 bg-transparent px-1 py-2 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0"
                                />
                                <button
                                    type="submit"
                                    aria-label="Lancer la recherche"
                                    className="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-slate-600 shadow-sm transition hover:text-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                >
                                    <Search className="h-4 w-4" aria-hidden="true" />
                                </button>
                            </form>
                            <Link
                                href={route('profile.edit')}
                                aria-label="Ouvrir mon profil"
                                title="Mon profil"
                                className="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-sm font-semibold text-slate-700 shadow-sm transition hover:border-blue-200 hover:text-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >
                                {userInitial}
                            </Link>
                            <Link
                                href={route('admin.academic.index')}
                                className="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-100"
                            >
                                <Building2 className="h-4 w-4" aria-hidden="true" />
                                Structure académique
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
                            <article className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-3">
                                <div className="mb-5 flex items-start gap-3">
                                    <span className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                                        <BarChart3 className="h-5 w-5" aria-hidden="true" />
                                    </span>
                                    <div>
                                        <h2 className="text-base font-semibold text-slate-900">Nouveaux dossiers étudiants</h2>
                                        <p className="mt-1 text-sm text-slate-500">Évolution des créations sur les six derniers mois</p>
                                    </div>
                                </div>
                                <div className="h-72">
                                    {monthlyNewStudents.some((month) => month.count > 0) ? (
                                        <Line data={studentChartData} options={studentChartOptions} aria-label="Graphique des nouveaux dossiers étudiants sur six mois" />
                                    ) : (
                                        <div className="flex h-full flex-col items-center justify-center gap-2 text-center">
                                            <BarChart3 className="h-8 w-8 text-slate-300" aria-hidden="true" />
                                            <p className="text-sm text-slate-500">Aucune création de dossier sur cette période.</p>
                                        </div>
                                    )}
                                </div>
                            </article>

                            <article className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">
                                <div className="mb-5 flex items-start gap-3">
                                    <span className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700">
                                        <Building2 className="h-5 w-5" aria-hidden="true" />
                                    </span>
                                    <div>
                                        <h2 className="text-base font-semibold text-slate-900">Inscriptions par faculté</h2>
                                        <p className="mt-1 text-sm text-slate-500">Répartition de toutes les inscriptions enregistrées</p>
                                    </div>
                                </div>
                                <div className="h-72">
                                    {enrollmentsByFaculty.some((faculty) => faculty.count > 0) ? (
                                        <Doughnut data={facultyChartData} options={facultyChartOptions} aria-label="Graphique de répartition des inscriptions par faculté" />
                                    ) : (
                                        <div className="flex h-full flex-col items-center justify-center gap-2 text-center">
                                            <Building2 className="h-8 w-8 text-slate-300" aria-hidden="true" />
                                            <p className="text-sm text-slate-500">Aucune inscription enregistrée.</p>
                                        </div>
                                    )}
                                </div>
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
