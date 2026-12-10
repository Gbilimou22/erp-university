import { Head, Link } from '@inertiajs/react';
import { ArrowRight, Clock, GraduationCap, LogOut } from 'lucide-react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

interface StudentCard {
    id: number;
    name: string;
    registration_number: string;
    faculty?: string | null;
    program?: string | null;
    level?: string | null;
    academic_year?: string | null;
    relationship: string;
    rights: { grades: boolean; payments: boolean; documents: boolean };
}

interface PendingLink {
    name: string;
    status: 'pending' | 'expired';
}

const relationshipLabels: Record<string, string> = { father: 'Père', mother: 'Mère', legal_guardian: 'Tuteur légal', other: 'Autre' };
const rightLabels: Array<[keyof StudentCard['rights'], string]> = [['grades', 'Notes'], ['payments', 'Paiements'], ['documents', 'Documents']];

/**
 * Affiche les étudiants rattachés au compte parent et les accès en attente de consentement.
 */
export default function ParentDashboard({ students, pending }: { students: StudentCard[]; pending: PendingLink[] }) {
    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between gap-4">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-[0.14em] text-indigo-700">Portail parent</p>
                        <h1 className="mt-1 text-2xl font-semibold text-slate-900">Bienvenue</h1>
                    </div>
                    <Link href={route('logout')} method="post" as="button" className="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                        <LogOut className="h-4 w-4" />
                        Déconnexion
                    </Link>
                </div>
            }
        >
            <Head title="Portail parent" />
            <main className="min-h-[calc(100vh-4rem)] bg-slate-50 px-4 py-6 sm:px-6 lg:px-8">
                <div className="mx-auto max-w-5xl space-y-6">
                    <header className="rounded-2xl bg-gradient-to-r from-indigo-700 to-violet-700 p-6 text-white shadow-sm">
                        <p className="text-sm text-indigo-100">Espace parent</p>
                        <h2 className="mt-1 text-2xl font-bold">Suivi scolaire de vos enfants</h2>
                        <p className="mt-2 text-sm text-indigo-100">Vous ne voyez que les informations que l’étudiant ou son tuteur a autorisées auprès de la scolarité.</p>
                    </header>

                    {students.length === 0 ? (
                        <section className="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-600 shadow-sm">
                            Aucun étudiant n’est rattaché à votre compte pour le moment. Si vous attendez un accès, rapprochez-vous de la scolarité.
                        </section>
                    ) : (
                        <section className="grid gap-4 md:grid-cols-2">
                            {students.map(student => (
                                <Link key={student.id} href={route('parent.children.show', student.id)} className="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-violet-200 hover:shadow-md">
                                    <div className="flex items-center justify-between">
                                        <div className="rounded-xl bg-indigo-50 p-2.5 text-indigo-700"><GraduationCap className="h-5 w-5" /></div>
                                        <ArrowRight className="h-4 w-4 text-violet-700 transition group-hover:translate-x-1" />
                                    </div>
                                    <h3 className="mt-4 text-lg font-semibold text-slate-900">{student.name}</h3>
                                    <p className="text-xs text-slate-500">{relationshipLabels[student.relationship] ?? student.relationship} · {student.registration_number}</p>
                                    <p className="mt-2 text-sm text-slate-600">
                                        {[student.program, student.level, student.academic_year].filter(Boolean).join(' · ') || 'Inscription non renseignée'}
                                    </p>
                                    <div className="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                                        {rightLabels.map(([key, label]) => (
                                            <span key={key} className={`rounded-full px-2.5 py-1 text-xs font-medium ${student.rights[key] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-400'}`}>
                                                {label}{student.rights[key] ? '' : ' · non autorisé'}
                                            </span>
                                        ))}
                                    </div>
                                </Link>
                            ))}
                        </section>
                    )}

                    {pending.length > 0 && (
                        <section className="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                            <h3 className="flex items-center gap-2 font-semibold"><Clock className="h-4 w-4" />Accès en attente</h3>
                            <ul className="mt-2 space-y-1">
                                {pending.map(item => (
                                    <li key={item.name}>
                                        {item.name} : {item.status === 'expired'
                                            ? 'l’étudiant est devenu majeur, son propre consentement est nécessaire. Contactez la scolarité.'
                                            : 'en attente de validation par la scolarité.'}
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                </div>
            </main>
        </AuthenticatedLayout>
    );
}
