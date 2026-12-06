import React, { useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import { ShieldCheck, UserPlus } from 'lucide-react';

type RightKey = 'can_view_grades' | 'can_view_payments' | 'can_view_documents';
type ConsentStatus = 'pending' | 'valid' | 'expired' | 'revoked';

export interface GuardianLink {
    id: number;
    guardian: { name: string; email: string };
    relationship: string;
    can_view_grades: boolean;
    can_view_payments: boolean;
    can_view_documents: boolean;
    consent_status: ConsentStatus;
    consent_given_by: 'student' | 'guardian' | null;
    consent_recorded_at: string | null;
    consent_recorded_by: string | null;
    consent_reference: string | null;
    revoked_at: string | null;
}

const relationshipLabels: Record<string, string> = {
    father: 'Père',
    mother: 'Mère',
    legal_guardian: 'Tuteur légal',
    other: 'Autre',
};

const rights: Array<{ key: RightKey; label: string }> = [
    { key: 'can_view_grades', label: 'Notes publiées' },
    { key: 'can_view_payments', label: 'Paiements' },
    { key: 'can_view_documents', label: 'Documents' },
];

const statusStyles: Record<ConsentStatus, [string, string]> = {
    pending: ['En attente de consentement', 'bg-amber-100 text-amber-800'],
    valid: ['Consentement valide', 'bg-emerald-100 text-emerald-800'],
    expired: ['Consentement à renouveler', 'bg-orange-100 text-orange-800'],
    revoked: ['Révoqué', 'bg-slate-200 text-slate-700'],
};

const formatDate = (value: string | null) => (value ? new Date(value).toLocaleDateString('fr-FR') : '—');

function GuardianRow({ studentId, link }: { studentId: number; link: GuardianLink }) {
    const [reference, setReference] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [label, style] = statusStyles[link.consent_status];
    const isRevoked = link.consent_status === 'revoked';
    const needsConsent = link.consent_status === 'pending' || link.consent_status === 'expired';

    const options = {
        preserveScroll: true,
        onStart: () => { setBusy(true); setError(null); },
        onFinish: () => setBusy(false),
        onError: (errors: Record<string, string>) => setError(Object.values(errors)[0] ?? 'Action refusée.'),
        onSuccess: () => setReference(''),
    };

    const toggleRight = (key: RightKey) => router.patch(route('admin.students.guardians.update', [studentId, link.id]), {
        can_view_grades: link.can_view_grades,
        can_view_payments: link.can_view_payments,
        can_view_documents: link.can_view_documents,
        [key]: !link[key],
    }, options);

    const saveConsent = () => router.post(route('admin.students.guardians.consent', [studentId, link.id]), { consent_reference: reference }, options);

    const revoke = () => {
        if (window.confirm(`Révoquer l’accès de ${link.guardian.name} ? Il ne verra plus aucune donnée de cet étudiant.`)) {
            router.post(route('admin.students.guardians.revoke', [studentId, link.id]), {}, options);
        }
    };

    return (
        <article className="rounded-xl border border-slate-200 p-4">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 className="font-semibold text-slate-900">{link.guardian.name}</h3>
                    <p className="text-xs text-slate-500">{relationshipLabels[link.relationship] ?? link.relationship} · {link.guardian.email}</p>
                </div>
                <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${style}`}>{label}</span>
            </div>

            {link.consent_recorded_at && (
                <p className="mt-2 text-xs text-slate-500">
                    Consentement donné par {link.consent_given_by === 'student' ? 'l’étudiant' : 'le parent/tuteur'} · enregistré le {formatDate(link.consent_recorded_at)}
                    {link.consent_recorded_by ? ` par ${link.consent_recorded_by}` : ''}
                    {link.consent_reference ? ` · réf. ${link.consent_reference}` : ''}
                </p>
            )}
            {isRevoked && <p className="mt-2 text-xs text-slate-500">Révoqué le {formatDate(link.revoked_at)}.</p>}
            {link.consent_status === 'expired' && (
                <p className="mt-2 text-xs text-orange-800">L’étudiant est devenu majeur : l’ancien consentement du parent ne suffit plus, l’étudiant doit consentir lui-même.</p>
            )}

            {!isRevoked && (
                <>
                    <div className="mt-3 flex flex-wrap gap-4">
                        {rights.map(right => (
                            <label key={right.key} className="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" disabled={busy} checked={link[right.key]} onChange={() => toggleRight(right.key)} />
                                {right.label}
                            </label>
                        ))}
                    </div>
                    <div className="mt-3 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-3">
                        {needsConsent && (
                            <>
                                <label className="text-xs font-medium text-slate-700">Référence du formulaire signé
                                    <input value={reference} onChange={event => setReference(event.target.value)} maxLength={255} className="mt-1 block w-56 rounded-lg border-slate-300 text-sm" />
                                </label>
                                <button type="button" disabled={busy || !reference.trim()} onClick={saveConsent} className="inline-flex items-center gap-1 rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white disabled:opacity-50">
                                    <ShieldCheck className="h-4 w-4" />Enregistrer le consentement
                                </button>
                            </>
                        )}
                        <button type="button" disabled={busy} onClick={revoke} className="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-700 disabled:opacity-50">Révoquer l’accès</button>
                    </div>
                </>
            )}
            {error && <p role="alert" className="mt-2 text-xs text-red-700">{error}</p>}
        </article>
    );
}

/**
 * Section de la fiche étudiant : rattachement des parents/tuteurs, droits accordés et consentement.
 */
export default function StudentGuardiansSection({ studentId, links, studentIsMinor }: { studentId: number; links: GuardianLink[]; studentIsMinor: boolean }) {
    const form = useForm({
        name: '',
        email: '',
        relationship: 'father',
        can_view_grades: false,
        can_view_payments: false,
        can_view_documents: false,
        consent_received: false,
        consent_reference: '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post(route('admin.students.guardians.store', studentId), { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <p className="text-xs font-semibold uppercase tracking-[0.14em] text-blue-700">Scolarité · Famille</p>
            <h2 className="mt-1 text-lg font-bold text-slate-900">Parents et tuteurs</h2>
            <p className="mt-1 text-sm text-slate-500">
                {studentIsMinor
                    ? 'Étudiant mineur : le consentement est donné par le parent ou tuteur.'
                    : 'Étudiant majeur : le consentement est donné par l’étudiant lui-même.'}
                {' '}Aucun droit n’est actif tant que le consentement n’est pas enregistré.
            </p>

            <div className="mt-4 space-y-3">
                {links.length === 0
                    ? <p className="text-sm text-slate-500">Aucun parent ou tuteur rattaché.</p>
                    : links.map(link => <GuardianRow key={link.id} studentId={studentId} link={link} />)}
            </div>

            <form onSubmit={submit} className="mt-5 grid gap-4 rounded-xl border border-blue-100 bg-blue-50/50 p-4 md:grid-cols-2">
                <h3 className="font-semibold text-slate-900 md:col-span-2">Rattacher un parent ou tuteur</h3>
                <label className="text-sm font-medium text-slate-700">Nom complet
                    <input required maxLength={255} value={form.data.name} onChange={event => form.setData('name', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                    {form.errors.name && <span className="text-xs text-red-700">{form.errors.name}</span>}
                </label>
                <label className="text-sm font-medium text-slate-700">Adresse e-mail
                    <input required type="email" maxLength={255} value={form.data.email} onChange={event => form.setData('email', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                    {form.errors.email && <span className="text-xs text-red-700">{form.errors.email}</span>}
                </label>
                <label className="text-sm font-medium text-slate-700">Lien de parenté
                    <select value={form.data.relationship} onChange={event => form.setData('relationship', event.target.value)} className="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        {Object.entries(relationshipLabels).map(([value, text]) => <option key={value} value={value}>{text}</option>)}
                    </select>
                </label>
                <fieldset className="text-sm text-slate-700">
                    <legend className="font-medium">Droits à accorder</legend>
                    <div className="mt-1 flex flex-wrap gap-4">
                        {rights.map(right => (
                            <label key={right.key} className="flex items-center gap-2">
                                <input type="checkbox" checked={form.data[right.key]} onChange={event => form.setData(right.key, event.target.checked)} />
                                {right.label}
                            </label>
                        ))}
                    </div>
                </fieldset>
                <label className="flex items-center gap-2 text-sm text-slate-700 md:col-span-2">
                    <input type="checkbox" checked={form.data.consent_received} onChange={event => form.setData('consent_received', event.target.checked)} />
                    Le formulaire de consentement signé a été reçu
                </label>
                {form.data.consent_received && (
                    <label className="text-sm font-medium text-slate-700 md:col-span-2">Référence du formulaire signé
                        <input value={form.data.consent_reference} onChange={event => form.setData('consent_reference', event.target.value)} maxLength={255} className="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                        {form.errors.consent_reference && <span className="text-xs text-red-700">{form.errors.consent_reference}</span>}
                    </label>
                )}
                <div className="flex justify-end md:col-span-2">
                    <button disabled={form.processing || !form.data.name.trim() || !form.data.email.trim()} className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">
                        <UserPlus className="h-4 w-4" />{form.processing ? 'Enregistrement…' : 'Rattacher le parent'}
                    </button>
                </div>
            </form>
        </section>
    );
}

