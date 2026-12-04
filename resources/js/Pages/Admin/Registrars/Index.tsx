import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import VerifiedAccountBadge from '@/Components/VerifiedAccountBadge';
import { Head, useForm, usePage } from '@inertiajs/react';
import { FormEvent } from 'react';
import { UserPlus } from 'lucide-react';

type Registrar = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    email_verified_at: string | null;
    must_change_password: boolean;
};

type FlashProps = {
    flash?: {
        success?: string;
        error?: string;
    };
};

/**
 * Affiche l’écran qui gère les comptes des agents du secrétariat.
 */
export default function RegistrarIndex({ registrars }: { registrars: Registrar[] }) {
    const { flash } = usePage().props as FlashProps;
    const form = useForm({ name: '', email: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('admin.registrars.store'), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
            },
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <p className="text-xs font-semibold uppercase tracking-[0.14em] text-indigo-600">Administration · Scolarité</p>
                    <h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Responsables du service scolarité</h1>
                    <p className="mt-1 text-sm text-slate-500">Créez et suivez les comptes qui gèrent les admissions et les dossiers étudiants.</p>
                </div>
            }
        >
            <Head title="Responsables scolarité" />
            <main className="min-h-[calc(100vh-4rem)] bg-slate-50 px-4 py-6 sm:px-6 lg:px-8">
                <div className="mx-auto max-w-5xl space-y-5">
                    {flash?.success && (
                        <p role="status" className="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                            {flash.success}
                        </p>
                    )}
                    {flash?.error && (
                        <p role="alert" className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                            {flash.error}
                        </p>
                    )}

                    <section className="rounded-2xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-950">
                        Le rôle scolarité peut gérer les admissions et les dossiers étudiants à l’échelle de l’établissement, consulter les opérations financières et publier les résultats. Il ne donne pas accès aux paramètres ni à l’administration des comptes.
                    </section>

                    <form onSubmit={submit} className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div>
                            <h2 className="font-semibold text-slate-900">Créer un compte responsable</h2>
                            <p className="mt-1 text-sm text-slate-500">Un lien sécurisé sera envoyé par e-mail pour vérifier l’adresse et définir le mot de passe. Aucun mot de passe n’est communiqué à l’admin.</p>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <label className="text-sm font-medium text-slate-700">
                                Nom complet
                                <input required maxLength={255} autoComplete="name" value={form.data.name} onChange={event => form.setData('name', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300" />
                                {form.errors.name && <span className="mt-1 block text-xs text-red-600">{form.errors.name}</span>}
                            </label>
                            <label className="text-sm font-medium text-slate-700">
                                Adresse e-mail
                                <input required type="email" maxLength={255} autoComplete="email" value={form.data.email} onChange={event => form.setData('email', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300" />
                                {form.errors.email && <span className="mt-1 block text-xs text-red-600">{form.errors.email}</span>}
                            </label>
                        </div>
                        <button disabled={form.processing || !form.data.name.trim() || !form.data.email.trim()} className="inline-flex items-center gap-2 rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 disabled:cursor-not-allowed disabled:opacity-50">
                            <UserPlus className="h-4 w-4" />
                            {form.processing ? 'Création…' : 'Créer le compte'}
                        </button>
                    </form>

                    <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div className="border-b border-slate-100 p-4">
                            <h2 className="font-semibold text-slate-800">Comptes enregistrés <span className="ml-1 text-sm font-normal text-slate-500">({registrars.length})</span></h2>
                        </div>
                        {registrars.length === 0 ? (
                            <p className="p-8 text-center text-sm text-slate-500">Aucun responsable du service scolarité n’est encore enregistré.</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th scope="col" className="p-4">Responsable</th>
                                            <th scope="col" className="p-4">Compte</th>
                                            <th scope="col" className="p-4">Vérification e-mail</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {registrars.map(registrar => (
                                            <tr key={registrar.id}>
                                                <td className="p-4">
                                                    <p className="flex items-center gap-1.5 font-medium text-slate-800">
                                                        <VerifiedAccountBadge verified={Boolean(registrar.email_verified_at)} />
                                                        {registrar.name}
                                                    </p>
                                                    <p className="text-xs text-slate-500">{registrar.email}</p>
                                                </td>
                                                <td className="p-4">
                                                    <span className={`rounded-full px-2 py-1 text-xs ${registrar.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'}`}>
                                                        {registrar.is_active ? 'Actif' : 'Désactivé'}
                                                    </span>
                                                    {registrar.must_change_password && <p className="mt-1 text-xs text-amber-700">Mot de passe à changer</p>}
                                                </td>
                                                <td className="p-4 text-slate-600">{registrar.email_verified_at ? 'Vérifié' : 'En attente'}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </section>
                </div>
            </main>
        </AuthenticatedLayout>
    );
}
