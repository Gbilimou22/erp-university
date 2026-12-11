import { Head, Link } from '@inertiajs/react';
import { Award } from 'lucide-react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import BackButton from '@/Components/BackButton';

interface Group {
    student: { id: number; name: string };
    certificates: Array<{ id: number; certificate_type: string; reference_number: string; issued_at?: string | null }>;
}

const formatDate = (value?: string | null) => (value ? new Date(value).toLocaleDateString('fr-FR') : '—');

/**
 * Liste les diplômes et attestations des étudiants pour lesquels le parent a le droit « Documents ».
 */
export default function ParentDocuments({ groups }: { groups: Group[] }) {
    return (
        <AuthenticatedLayout header={<div><p className="text-xs font-semibold uppercase tracking-[0.14em] text-indigo-700">Portail parent</p><h1 className="mt-1 text-2xl font-semibold text-slate-900">Documents</h1></div>}>
            <Head title="Documents · Portail parent" />
            <main className="min-h-[calc(100vh-4rem)] bg-slate-50 px-4 py-6 sm:px-6 lg:px-8">
                <div className="mx-auto max-w-4xl space-y-6">
                    {groups.length === 0 ? (
                        <section className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600 shadow-sm">
                            Aucun accès aux documents n’a été autorisé pour le moment. Rapprochez-vous de la scolarité si vous en avez besoin.
                        </section>
                    ) : groups.map(group => (
                        <section key={group.student.id} className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <h2 className="flex items-center gap-2 font-semibold text-slate-900"><Award className="h-4 w-4 text-amber-700" />{group.student.name}</h2>
                                <Link href={route('parent.children.show', group.student.id)} className="text-xs font-semibold text-indigo-700 hover:underline">Voir le suivi</Link>
                            </div>
                            {group.certificates.length === 0 ? <p className="mt-3 text-sm text-slate-500">Aucun document délivré pour le moment.</p> : (
                                <ul className="mt-3 space-y-2 text-sm">{group.certificates.map(certificate => (
                                    <li key={certificate.id} className="flex flex-wrap justify-between gap-2"><span className="font-medium">{certificate.certificate_type}</span><span className="text-xs text-slate-500">{certificate.reference_number} · {formatDate(certificate.issued_at)}</span></li>
                                ))}</ul>
                            )}
                        </section>
                    ))}
                    <BackButton href={route('parent.dashboard')} label="Retour au tableau de bord" />
                </div>
            </main>
        </AuthenticatedLayout>
    );
}

