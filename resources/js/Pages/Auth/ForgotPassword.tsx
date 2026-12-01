/* Rôle du fichier : resources/js/Pages/Auth/ForgotPassword.tsx — fournir une interface React, ses types et ses interactions avec Laravel. */
/* MAINTENANCE : préserver les libellés français, l’accès clavier, les erreurs Inertia et les types de données. */
import GuestLayout from '@/Layouts/GuestLayout';
import { FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';

// Rôle du composant : ForgotPassword — afficher les données reçues et coordonner les actions utilisateur avec les réponses Inertia.
export default function ForgotPassword({ status }: { status?: string }) {
    const { data, setData, post, processing, errors } = useForm({ email: '' });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post(route('password.email'));
    };

    return (
        <GuestLayout title="Mot de passe oublié ?" description="Recevez un lien sécurisé pour choisir un nouveau mot de passe.">
            <Head title="Mot de passe oublié" />
            <form onSubmit={submit} className="space-y-5">
                <p className="text-sm leading-6 text-slate-600">Indiquez l’adresse e-mail associée à votre compte. Si un compte correspondant existe, un lien sécurisé vous sera envoyé.</p>
                {status && <p role="status" className="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{status}</p>}
                <div>
                    <label htmlFor="email" className="mb-1.5 block text-sm font-medium text-slate-700">Adresse e-mail</label>
                    <input id="email" type="email" name="email" autoComplete="email" autoFocus required value={data.email} onChange={(event) => setData('email', event.target.value)} aria-invalid={Boolean(errors.email)} aria-describedby={errors.email ? 'email-error' : undefined} className="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-100" />
                    {errors.email && <p id="email-error" className="mt-1.5 text-sm text-red-600">{errors.email}</p>}
                </div>
                <button type="submit" disabled={processing} className="w-full rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-800 disabled:cursor-not-allowed disabled:opacity-60">
                    {processing ? 'Envoi en cours…' : 'Envoyer le lien'}
                </button>
                <Link href={route('login')} className="inline-flex text-sm font-medium text-indigo-700 hover:text-indigo-900">Retour à la connexion</Link>
            </form>
        </GuestLayout>
    );
}
