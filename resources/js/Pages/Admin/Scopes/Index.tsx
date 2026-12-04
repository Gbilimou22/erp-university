import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import VerifiedAccountBadge from '@/Components/VerifiedAccountBadge';
import { Head, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import { Copy, KeyRound, Save, ShieldCheck, UserPlus } from 'lucide-react';

type ScopeOption = {
    id: number;
    name: string;
    code: string;
    faculty?: { name: string };
};

type ScopeUser = {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
    role: 'faculty_head' | 'department_head';
    scope_ids: number[];
};

type FlashProps = {
    flash?: {
        success?: string;
        temporaryCredentials?: { email: string; password: string };
    };
};
/**
 * Affiche les rôles et périmètres attribués et permet de modifier leur affectation.
 */

function ScopeAssignmentCard({
    user,
    options,
}: {
    user: ScopeUser;
    options: ScopeOption[];
}) {
    const { data, setData, put, processing, errors } = useForm<{ scope_ids: number[] }>({
        scope_ids: user.scope_ids,
    });
    const isFacultyHead = user.role === 'faculty_head';

    const submit = (event: FormEvent) => {
        event.preventDefault();
        put(route('admin.scopes.update', user.id), { preserveScroll: true });
    };

    const toggleScope = (id: number, checked: boolean) => {
        setData('scope_ids', checked
            ? [...data.scope_ids, id]
            : data.scope_ids.filter(scopeId => scopeId !== id));
    };

    return (
        <form onSubmit={submit} className="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div className="min-w-0">
                <h2 className="flex items-center gap-1.5 break-words font-semibold text-slate-900">
                    <VerifiedAccountBadge verified={Boolean(user.email_verified_at)} />
                    {user.name}
                </h2>
                <p className="break-words text-sm text-slate-500">{user.email} · {isFacultyHead ? 'Responsable de faculté' : 'Responsable de département'}</p>
            </div>
            <fieldset>
                <legend className="mb-2 text-sm font-medium text-slate-700">
                    {isFacultyHead ? 'Facultés attribuées' : 'Départements attribués'}
                </legend>
                {options.length === 0 ? (
                    <p className="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                        {isFacultyHead ? 'Aucune faculté n’est encore créée.' : 'Aucun département n’est encore créé.'}
                    </p>
                ) : (
                    <div className="grid gap-2 sm:grid-cols-2">
                        {options.map(option => (
                            <label key={option.id} className="flex min-w-0 items-start gap-3 rounded-lg border border-slate-200 p-3 text-sm text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={data.scope_ids.includes(option.id)}
                                    onChange={event => toggleScope(option.id, event.target.checked)}
                                    className="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                />
                                <span className="min-w-0 break-words">
                                    <span className="font-medium">{option.name}</span>
                                    <span className="ml-1 text-slate-500">({option.code})</span>
                                    {option.faculty && <span className="block text-xs text-slate-500">{option.faculty.name}</span>}
                                </span>
                            </label>
                        ))}
                    </div>
                )}
                {errors.scope_ids && <p className="mt-2 text-sm text-red-600">{errors.scope_ids}</p>}
                {Object.entries(errors).filter(([field]) => field.startsWith('scope_ids.')).map(([field, message]) => (
                    <p key={field} className="mt-2 text-sm text-red-600">{message}</p>
                ))}
            </fieldset>
            <div className="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-xs text-slate-500">Sans affectation, cet utilisateur ne voit aucune donnée académique de ce périmètre.</p>
                <button disabled={processing} className="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 disabled:opacity-50">
                    <Save className="h-4 w-4" />
                    {processing ? 'Enregistrement…' : 'Enregistrer'}
                </button>
            </div>
        </form>
    );
}

/**
 * Affiche l’écran qui gère les périmètres d’accès des utilisateurs administratifs.
 */
export default function ScopeIndex({
    users = [],
    faculties = [],
    departments = [],
}: {
    users: ScopeUser[];
    faculties: ScopeOption[];
    departments: ScopeOption[];
}) {
    const { flash } = usePage().props as FlashProps;
    const [copied, setCopied] = useState(false);
    const [copyError, setCopyError] = useState('');
    const form = useForm({ name: '', email: '', department_id: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('admin.scopes.store'), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setCopied(false);
                setCopyError('');
            },
        });
    };

    const copyCredentials = async () => {
        if (!flash?.temporaryCredentials) return;
        try {
            await navigator.clipboard.writeText(
                `Identifiant : ${flash.temporaryCredentials.email}\nMot de passe temporaire : ${flash.temporaryCredentials.password}`,
            );
            setCopied(true);
            setCopyError('');
        } catch {
            setCopied(false);
            setCopyError('La copie a échoué. Sélectionnez les identifiants manuellement.');
        }
    };

    return (
        <AuthenticatedLayout header={
            <div>
                <p className="text-xs font-semibold uppercase tracking-[0.14em] text-indigo-600">Administration</p>
                <h1 className="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Périmètres académiques</h1>
                <p className="mt-1 text-sm text-slate-500">Attribuez les facultés et départements visibles par leurs responsables.</p>
            </div>
        }>
            <Head title="Périmètres académiques" />
            <main className="min-h-screen min-w-0 bg-slate-50 px-4 py-5 sm:px-6 sm:py-6 lg:px-8">
                <div className="mx-auto min-w-0 max-w-5xl space-y-5">
                    {flash?.success && <p role="status" className="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{flash.success}</p>}
                    {flash?.temporaryCredentials && <section className="rounded-xl border border-amber-300 bg-amber-50 p-5" role="alert">
                        <div className="flex items-center gap-2 font-semibold text-amber-950"><KeyRound className="h-5 w-5" />Identifiants temporaires — à communiquer une seule fois</div>
                        <p className="mt-1 text-sm text-amber-900">Transmettez-les au responsable par un canal sécurisé. Il devra vérifier son adresse e-mail et choisir un nouveau mot de passe à sa première connexion. Ces identifiants ne seront plus affichés après avoir quitté ou actualisé cette page.</p>
                        <dl className="mt-3 grid gap-2 text-sm sm:grid-cols-2"><div><dt className="text-amber-800">Identifiant</dt><dd className="font-medium text-slate-900">{flash.temporaryCredentials.email}</dd></div><div><dt className="text-amber-800">Mot de passe temporaire</dt><dd className="select-all font-mono font-semibold text-slate-900">{flash.temporaryCredentials.password}</dd></div></dl>
                        <button type="button" onClick={copyCredentials} className="mt-3 inline-flex items-center gap-2 rounded-lg bg-amber-900 px-3 py-2 text-sm font-medium text-white"><Copy className="h-4 w-4" />{copied ? 'Identifiants copiés' : 'Copier les identifiants'}</button>
                        {copyError && <p role="status" className="mt-2 text-sm text-red-700">{copyError}</p>}
                    </section>}
                    <section className="flex gap-3 rounded-2xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900">
                        <ShieldCheck className="mt-0.5 h-5 w-5 shrink-0" />
                        <p>Les responsables de faculté sont limités aux facultés sélectionnées. Les responsables de département sont limités aux départements sélectionnés. Les comptes admin et scolarité conservent leur accès global.</p>
                    </section>
                    <form onSubmit={submit} className="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                        <div>
                            <h2 className="font-semibold text-slate-900">Créer un responsable de département</h2>
                            <p className="mt-1 text-sm text-slate-500">Le compte sera actif et limité au département choisi. Un mot de passe temporaire sera généré et un lien de vérification envoyé par e-mail (la livraison nécessite un transport e-mail configuré).</p>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <label className="text-sm font-medium text-slate-700">Nom complet<input required maxLength={255} autoComplete="name" value={form.data.name} onChange={event => form.setData('name', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300" />{form.errors.name && <span className="mt-1 block text-xs text-red-600">{form.errors.name}</span>}</label>
                            <label className="text-sm font-medium text-slate-700">Adresse e-mail<input required type="email" maxLength={255} autoComplete="email" value={form.data.email} onChange={event => form.setData('email', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300" />{form.errors.email && <span className="mt-1 block text-xs text-red-600">{form.errors.email}</span>}</label>
                            <label className="text-sm font-medium text-slate-700 sm:col-span-2">Département<select required value={form.data.department_id} onChange={event => form.setData('department_id', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300"><option value="">Choisir un département</option>{departments.map(department => <option key={department.id} value={department.id}>{department.name} ({department.code}){department.faculty ? ` — ${department.faculty.name}` : ''}</option>)}</select>{form.errors.department_id && <span className="mt-1 block text-xs text-red-600">{form.errors.department_id}</span>}</label>
                        </div>
                        {departments.length === 0 && <p className="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Créez d’abord un département avant d’ajouter son responsable.</p>}
                        <button disabled={form.processing || departments.length === 0 || !form.data.name.trim() || !form.data.email.trim() || !form.data.department_id} className="inline-flex items-center gap-2 rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 disabled:cursor-not-allowed disabled:opacity-50">
                            <UserPlus className="h-4 w-4" />
                            {form.processing ? 'Création…' : 'Créer le compte et affecter le département'}
                        </button>
                    </form>
                    {users.length === 0 ? (
                        <p className="rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-600">Aucun responsable de faculté ou de département n’est encore enregistré.</p>
                    ) : users.map(user => (
                        <ScopeAssignmentCard
                            key={user.id}
                            user={user}
                            options={user.role === 'faculty_head' ? faculties : departments}
                        />
                    ))}
                </div>
            </main>
        </AuthenticatedLayout>
    );
}
