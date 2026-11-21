/* FICHIER MAINTENABLE : resources/js/Pages/Auth/ConfirmPassword.tsx */
/* Rôle : fournir une interface ou une logique frontend liée au ERP University. */
/* Maintenance : conserver les types, les états Inertia et les interactions accessibles. */

import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

// SECTION FRANCAISE : fonction ConfirmPassword — prepare les donnees ou gere une interaction utilisateur de cet ecran.
export default function ConfirmPassword() {
    const { data, setData, post, processing, errors, reset } = useForm({
        password: '',
    });

    // SECTION FRANCAISE : action submit — gere un calcul, un envoi ou une mise a jour locale de l interface.
    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('password.confirm'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout title="Confirmer votre identité" description="Saisissez votre mot de passe pour continuer vers cet espace sécurisé.">
            <Head title="Confirmer votre identité" />

            <form onSubmit={submit} className="space-y-4">
                <div>
                    <InputLabel htmlFor="password" value="Mot de passe" />

                    <TextInput
                        id="password"
                        type="password"
                        name="password"
                        value={data.password}
                        className="mt-1 block w-full"
                        isFocused={true}
                        onChange={(e) => setData('password', e.target.value)}
                    />

                    <InputError message={errors.password} className="mt-2" />
                </div>

                <div className="pt-1">
                    <PrimaryButton className="w-full justify-center bg-indigo-700 text-sm normal-case tracking-normal hover:bg-indigo-800" disabled={processing}>
                        {processing ? 'Vérification…' : 'Confirmer'}
                    </PrimaryButton>
                </div>
            </form>
        </GuestLayout>
    );
}
