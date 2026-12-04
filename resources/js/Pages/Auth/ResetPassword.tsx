import { FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import GuestLayout from '@/Layouts/GuestLayout';

/**
 * Affiche l’écran qui exécute le parcours d’authentification ou de récupération du compte.
 */
export default function ResetPassword({ email, token }: { email: string; token: string }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post(route('password.store'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <GuestLayout title="Définir votre mot de passe" description="Choisissez un mot de passe sécurisé pour votre compte.">
            <Head title="Définir le mot de passe" />
            <form onSubmit={submit} className="space-y-5">
                <div>
                    <label htmlFor="email" className="mb-1.5 block text-sm font-medium text-slate-700">Adresse e-mail</label>
                    <input id="email" type="email" autoComplete="email" required value={data.email} onChange={(event) => setData('email', event.target.value)} aria-invalid={Boolean(errors.email)} className="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-100" />
                    {errors.email && <p className="mt-1.5 text-sm text-red-600">{errors.email}</p>}
                </div>
                <div>
                    <label htmlFor="password" className="mb-1.5 block text-sm font-medium text-slate-700">Nouveau mot de passe</label>
                    <input id="password" type="password" autoComplete="new-password" required value={data.password} onChange={(event) => setData('password', event.target.value)} aria-invalid={Boolean(errors.password)} className="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-100" />
                    {errors.password && <p className="mt-1.5 text-sm text-red-600">{errors.password}</p>}
                </div>
                <div>
                    <label htmlFor="password_confirmation" className="mb-1.5 block text-sm font-medium text-slate-700">Confirmer le mot de passe</label>
                    <input id="password_confirmation" type="password" autoComplete="new-password" required value={data.password_confirmation} onChange={(event) => setData('password_confirmation', event.target.value)} className="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-100" />
                </div>
                <button type="submit" disabled={processing} className="w-full rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-800 disabled:cursor-not-allowed disabled:opacity-60">
                    {processing ? 'Enregistrement…' : 'Enregistrer mon mot de passe'}
                </button>
                <Link href={route('password.request')} className="inline-flex text-sm font-medium text-indigo-700 hover:text-indigo-900">Demander un nouveau lien</Link>
                <Link href={route('login')} className="inline-flex text-sm font-medium text-indigo-700 hover:text-indigo-900">Retour à la connexion</Link>
            </form>
        </GuestLayout>
    );
}
