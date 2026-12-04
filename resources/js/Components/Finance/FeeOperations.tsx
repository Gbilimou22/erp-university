import { Link, useForm } from '@inertiajs/react';
import { Banknote, CheckCircle2, Percent, Printer, RotateCcw, XCircle } from 'lucide-react';
import { FormEvent, useState } from 'react';

export type FinancePayment = {
    id: number;
    receipt_number?: string | null;
    reference_number: string;
    amount: string | number;
    payment_method: string;
    paid_at: string | null;
    status?: 'confirmed' | 'cancelled' | 'refunded';
    recorder?: { name: string } | null;
    canceller?: { name: string } | null;
    cancellation_reason?: string | null;
    cancelled_at?: string | null;
    refunder?: { name: string } | null;
    refund_reason?: string | null;
    refund_reference?: string | null;
    refunded_at?: string | null;
};

export type FinanceFee = {
    id: number;
    title: string;
    fee_type: string;
    installment_number: number | null;
    amount: string | number;
    discount_amount: string | number;
    discount_type?: string | null;
    discount_reason?: string | null;
    discount_applier?: { name: string } | null;
    net_amount: string | number;
    due_date: string | null;
    paid_amount: string | number;
    balance: string | number;
    computed_status: 'paid' | 'overdue' | 'partial' | 'due';
    academic_year?: string | null;
    program_code?: string | null;
    enrollment?: {
        student: { id: number; registration_number: string; first_name: string; last_name: string; email: string };
        academic_year: { name: string };
        program?: { code: string; name: string } | null;
    };
    enrollment_settlement?: EnrollmentSettlement | null;
    payments: FinancePayment[];
};

export type EnrollmentSettlement = {
    enrollment_id: number;
    academic_year: string | null;
    program_code: string | null;
    total_fees_count?: number;
    unpaid_fees_count: number;
    all_paid?: boolean;
    manual_discount_fees?: Array<{
        id: number;
        title: string;
        fee_type: string;
        balance_amount: string;
        current_discount_amount: string;
        max_discount_amount: string;
        discount_type: string | null;
        discount_reason: string | null;
    }>;
    tuition_payment_exists?: boolean;
    enrollment_net_amount?: string;
    enrollment_paid_amount?: string;
    total_remaining_cents?: number;
    total_remaining_amount: string;
    tuition_remaining_amount?: string;
    discount_available: boolean;
    discount_ineligible_reason?: string | null;
    discount_type: string;
    discount_value: string;
    discount_amount: string;
    net_payable_amount: string;
};

export type FinancialSummary = {
    fees_count: number;
    overdue_count: number;
    total_gross_amount: number;
    total_discount_amount: number;
    total_net_amount: number;
    total_paid_amount: number;
    total_balance: number;
    overdue_balance: number;
};

/**
 * Expose les libellés et styles visuels utilisés pour présenter les données financières.
 */
export const feeStatusStyles = {
    paid: ['Soldé', 'bg-emerald-50 text-emerald-800'],
    overdue: ['En retard', 'bg-red-50 text-red-800'],
    partial: ['Partiel', 'bg-amber-50 text-amber-800'],
    due: ['À payer', 'bg-slate-100 text-slate-700'],
} as const;

export const paymentMethodLabels: Record<string, string> = {
    cash: 'Espèces',
    bank_transfer: 'Virement',
    mobile_money: 'Mobile money',
    card: 'Carte bancaire',
    other: 'Autre',
};

export const discountTypeLabels: Record<string, string> = {
    discount: 'Remise',
    scholarship: 'Bourse',
    exemption: 'Exonération',
};

/**
 * Expose les libellés et styles visuels utilisés pour présenter les données financières.
 */
export const paymentStatusStyles = {
    confirmed: ['Confirmé', 'bg-emerald-50 text-emerald-800'],
    cancelled: ['Annulé', 'bg-slate-200 text-slate-700'],
    refunded: ['Remboursé', 'bg-amber-50 text-amber-800'],
} as const;

/**
 * Formate une valeur financière selon les conventions d’affichage françaises.
 */
export const formatMoney = (value: number | string): string =>
    new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(Number(value || 0));

/**
 * Transforme une date d’échéance en texte lisible ou signale une date invalide.
 */
export function formatDueDate(value: string | null): string {
    if (!value) return 'Non définie';
    const datePart = value.slice(0, 10);
    const date = new Date(`${datePart}T00:00:00Z`);
    if (Number.isNaN(date.getTime()) || date.toISOString().slice(0, 10) !== datePart) return 'Date invalide';
    return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', timeZone: 'UTC' }).format(date);
}

/**
 * Transforme une date complète en date et heure lisibles, avec gestion des valeurs absentes.
 */
export function formatDateTime(value: string | null | undefined): string {
    if (!value) return '—';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '—';
    return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }).format(date);
}

/**
 * Crée une clé UUID cryptographiquement aléatoire pour rendre un envoi rejouable sans doublon.
 */
function createIdempotencyKey(): string {
    const bytes = new Uint8Array(16);
    window.crypto.getRandomValues(bytes);
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');

    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

/**
 * Permet d’enregistrer un paiement pour une échéance avec méthode et référence.
 */
export function PaymentEntry({ fee }: { fee: FinanceFee }) {
    const [open, setOpen] = useState(false);
    const balance = Number(fee.balance);
    const { data, setData, post, processing, errors, reset } = useForm({
        amount: '',
        payment_method: 'cash',
        reference_number: '',
        idempotency_key: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post(route('admin.finance.payments.store', fee.id), {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    };

    if (balance <= 0) {
        return (
            <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                <CheckCircle2 className="h-3.5 w-3.5" />
                Échéance soldée
            </span>
        );
    }

    return (
        <div>
            {!open ? (
                <button
                    type="button"
                    onClick={() => {
                        setData('idempotency_key', createIdempotencyKey());
                        setOpen(true);
                    }}
                    className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-800"
                >
                    <Banknote className="h-4 w-4" />
                    Enregistrer un paiement
                </button>
            ) : (
                <form onSubmit={submit} className="grid gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-2">
                    <input type="hidden" name="idempotency_key" value={data.idempotency_key} />
                    {errors.idempotency_key && <p className="text-xs text-red-600 sm:col-span-2">{errors.idempotency_key}</p>}
                    <label className="text-xs font-medium text-slate-600">
                        Montant (solde : {formatMoney(balance)})
                        <input
                            required
                            type="number"
                            min="0.01"
                            max={balance}
                            step="0.01"
                            value={data.amount}
                            onChange={e => setData('amount', e.target.value)}
                            className="mt-1 w-full rounded-lg border-slate-300 text-sm"
                        />
                        {errors.amount && <span className="mt-1 block text-xs text-red-600">{errors.amount}</span>}
                    </label>
                    <label className="text-xs font-medium text-slate-600">
                        Mode de paiement
                        <select
                            value={data.payment_method}
                            onChange={e => setData('payment_method', e.target.value)}
                            className="mt-1 w-full rounded-lg border-slate-300 text-sm"
                        >
                            <option value="cash">Espèces</option>
                            <option value="bank_transfer">Virement</option>
                            <option value="mobile_money">Mobile money</option>
                            <option value="card">Carte bancaire</option>
                            <option value="other">Autre</option>
                        </select>
                    </label>
                    <label className="text-xs font-medium text-slate-600 sm:col-span-2">
                        Référence (facultative)
                        <input
                            value={data.reference_number}
                            onChange={e => setData('reference_number', e.target.value)}
                            className="mt-1 w-full rounded-lg border-slate-300 text-sm"
                        />
                        {errors.reference_number && <span className="mt-1 block text-xs text-red-600">{errors.reference_number}</span>}
                    </label>
                    <div className="flex gap-2 sm:col-span-2">
                        <button
                            disabled={processing}
                            className="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white disabled:opacity-50"
                        >
                            {processing ? 'Enregistrement…' : 'Confirmer le règlement'}
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                reset();
                                setOpen(false);
                            }}
                            className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs"
                        >
                            Annuler
                        </button>
                    </div>
                </form>
            )}
        </div>
    );
}

/**
 * Permet de solder entièrement une inscription à partir de ses montants calculés.
 */
export function FullBalancePaymentEntry({ settlement }: { settlement: EnrollmentSettlement }) {
    const [open, setOpen] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({
        payment_method: 'cash',
        reference_number: '',
        idempotency_key: '',
        apply_schedule_discount: settlement.discount_available,
        manual_discounts: [] as Array<{
            student_fee_id: string;
            discount_amount: string;
            discount_type: string;
            discount_reason: string;
        }>,
    });

    if (settlement.unpaid_fees_count <= 0 || Number(settlement.total_remaining_amount) <= 0) {
        return null;
    }

    const manualDiscountFees = settlement.manual_discount_fees ?? [];
    const manualTuitionDiscountCents = data.manual_discounts.reduce((total, adjustment) => {
        const fee = manualDiscountFees.find(item => item.id === Number(adjustment.student_fee_id));
        if (!fee) return total;

        return total + Math.max(
            0,
            Math.round((Number(adjustment.discount_amount || 0) - Number(fee.current_discount_amount)) * 100),
        ) * (fee.fee_type === 'tuition' ? 1 : 0);
    }, 0);
    const manualDiscountCents = data.manual_discounts.reduce((total, adjustment) => {
        const fee = manualDiscountFees.find(item => item.id === Number(adjustment.student_fee_id));
        if (!fee) return total;

        return total + Math.max(
            0,
            Math.round((Number(adjustment.discount_amount || 0) - Number(fee.current_discount_amount)) * 100),
        );
    }, 0);
    const willApplyDiscount = settlement.discount_available && data.apply_schedule_discount;
    const tuitionRemainingCents = Math.max(
        0,
        Math.round(Number(settlement.tuition_remaining_amount || 0) * 100) - manualTuitionDiscountCents,
    );
    const scheduleDiscountCents = willApplyDiscount
        ? settlement.discount_type === 'percentage'
            ? Math.min(tuitionRemainingCents, Math.round(tuitionRemainingCents * Math.min(100, Number(settlement.discount_value)) / 100))
            : Math.min(tuitionRemainingCents, Math.round(Number(settlement.discount_value) * 100))
        : 0;
    const netAmount = Math.max(
        0,
        Math.round(Number(settlement.total_remaining_amount) * 100) - manualDiscountCents - scheduleDiscountCents,
    ) / 100;
    const discountLabel =
        settlement.discount_type === 'percentage'
            ? `${Number(settlement.discount_value).toLocaleString('fr-FR', { maximumFractionDigits: 2 })} %`
            : formatMoney(settlement.discount_value);

    const addManualAdjustment = () => {
        const assignedFeeIds = new Set(data.manual_discounts.map(item => Number(item.student_fee_id)));
        const fee = manualDiscountFees.find(item => !assignedFeeIds.has(item.id));
        if (!fee) return;

        setData('manual_discounts', [
            ...data.manual_discounts,
            {
                student_fee_id: String(fee.id),
                discount_amount: Number(fee.current_discount_amount) > 0 ? String(fee.current_discount_amount) : '',
                discount_type: fee.discount_type || 'discount',
                discount_reason: fee.discount_reason || '',
            },
        ]);
    };

    const updateManualAdjustment = (
        index: number,
        changes: Partial<(typeof data.manual_discounts)[number]>,
    ) => {
        setData(
            'manual_discounts',
            data.manual_discounts.map((adjustment, itemIndex) =>
                itemIndex === index ? { ...adjustment, ...changes } : adjustment,
            ),
        );
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post(route('admin.finance.enrollments.pay-full', settlement.enrollment_id), {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    };

    return (
        <div className="mt-2">
            {!open ? (
                <button
                    type="button"
                    onClick={() => {
                        setData('idempotency_key', createIdempotencyKey());
                        setOpen(true);
                    }}
                    className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800"
                >
                    <CheckCircle2 className="h-3.5 w-3.5" />
                    Payer la totalité ({formatMoney(settlement.total_remaining_amount)})
                    {settlement.discount_available && (
                        <span className="rounded bg-white/20 px-1.5 py-0.5 text-[10px]">-{discountLabel}</span>
                    )}
                </button>
            ) : (
                <form onSubmit={submit} className="grid gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/60 p-3 sm:grid-cols-2">
                    <input type="hidden" name="idempotency_key" value={data.idempotency_key} />
                    <div className="sm:col-span-2">
                        <p className="text-xs font-semibold text-emerald-950">
                            Règlement intégral de l’inscription ({settlement.unpaid_fees_count} échéance(s))
                            {settlement.academic_year ? ` · ${settlement.academic_year}` : ''}
                        </p>
                        <p className="mt-1 text-xs text-slate-700">
                            Solde brut restant : <strong>{formatMoney(settlement.total_remaining_amount)}</strong>
                            {' · '}Net à payer : <strong className="text-emerald-800">{formatMoney(netAmount)}</strong>
                        </p>
                    </div>
                    {errors.idempotency_key && <p className="text-xs text-red-600 sm:col-span-2">{errors.idempotency_key}</p>}
                    {settlement.discount_available ? (
                        <label className="flex items-start gap-2 rounded-lg border border-emerald-200 bg-white p-2 text-xs text-slate-700 sm:col-span-2">
                            <input
                                type="checkbox"
                                checked={data.apply_schedule_discount}
                                disabled={data.manual_discounts.length > 0}
                                onChange={e => setData('apply_schedule_discount', e.target.checked)}
                                className="mt-0.5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600"
                            />
                            <span>
                                Appliquer la remise paiement intégral du barème ({discountLabel}, soit{' '}
                                <strong className="text-indigo-700">-{formatMoney(settlement.discount_amount)}</strong>)
                            </span>
                            {data.manual_discounts.length > 0 && (
                                <span className="mt-1 block text-[11px] text-slate-500">
                                    Retirez les ajustements manuels pour choisir la remise du barème.
                                </span>
                            )}
                        </label>
                    ) : (
                        <p className="text-[11px] text-slate-600 sm:col-span-2">
                            {settlement.discount_ineligible_reason || 'Aucune remise paiement intégral configurée dans le barème de ce département.'}
                        </p>
                    )}
                    {settlement.tuition_payment_exists ? (
                        <p className="text-[11px] text-amber-800 sm:col-span-2">
                            Les remises, bourses et exonérations ne sont plus disponibles après le début du paiement de la scolarité par tranches.
                        </p>
                    ) : manualDiscountFees.length > 0 ? (
                        <div className="space-y-2 sm:col-span-2">
                            <p className="text-xs font-semibold text-slate-800">
                                Choisissez des ajustements manuels pour ce règlement intégral ; ils ne se cumulent pas avec la remise du barème.
                            </p>
                            {data.manual_discounts.map((adjustment, index) => {
                                const fee = manualDiscountFees.find(item => item.id === Number(adjustment.student_fee_id));
                                const availableFees = manualDiscountFees.filter(
                                    item =>
                                        item.id === Number(adjustment.student_fee_id) ||
                                        !data.manual_discounts.some(
                                            (other, otherIndex) =>
                                                otherIndex !== index && Number(other.student_fee_id) === item.id,
                                        ),
                                );

                                return (
                                    <fieldset key={`${index}-${adjustment.student_fee_id}`} className="grid gap-2 rounded-lg border border-indigo-100 bg-white p-2 sm:grid-cols-2">
                                        <label className="text-xs font-medium text-slate-700 sm:col-span-2">
                                            Frais concernés
                                            <select
                                                required
                                                value={adjustment.student_fee_id}
                                                onChange={event => {
                                                    const selectedFee = manualDiscountFees.find(item => item.id === Number(event.target.value));
                                                    updateManualAdjustment(index, {
                                                        student_fee_id: event.target.value,
                                                        discount_amount:
                                                            selectedFee && Number(selectedFee.current_discount_amount) > 0
                                                                ? String(selectedFee.current_discount_amount)
                                                                : '',
                                                        discount_type: selectedFee?.discount_type || 'discount',
                                                        discount_reason: selectedFee?.discount_reason || '',
                                                    });
                                                }}
                                                className="mt-1 w-full rounded-lg border-slate-300 text-sm"
                                            >
                                                {availableFees.map(item => (
                                                    <option key={item.id} value={item.id}>
                                                        {item.title} · solde {formatMoney(item.balance_amount)}
                                                    </option>
                                                ))}
                                            </select>
                                            {errors[`manual_discounts.${index}.student_fee_id`] && (
                                                <span className="mt-1 block text-xs text-red-600">
                                                    {errors[`manual_discounts.${index}.student_fee_id`]}
                                                </span>
                                            )}
                                        </label>
                                        <label className="text-xs font-medium text-slate-700">
                                            Montant final de l’ajustement
                                            <input
                                                required
                                                type="number"
                                                min={Number(fee?.current_discount_amount ?? 0)}
                                                max={Number(fee?.max_discount_amount ?? 0)}
                                                step="0.01"
                                                value={adjustment.discount_amount}
                                                onChange={event => updateManualAdjustment(index, { discount_amount: event.target.value })}
                                                className="mt-1 w-full rounded-lg border-slate-300 text-sm"
                                            />
                                            {errors[`manual_discounts.${index}.discount_amount`] && (
                                                <span className="mt-1 block text-xs text-red-600">
                                                    {errors[`manual_discounts.${index}.discount_amount`]}
                                                </span>
                                            )}
                                        </label>
                                        <label className="text-xs font-medium text-slate-700">
                                            Type
                                            <select
                                                value={adjustment.discount_type}
                                                onChange={event => updateManualAdjustment(index, { discount_type: event.target.value })}
                                                className="mt-1 w-full rounded-lg border-slate-300 text-sm"
                                            >
                                                <option value="discount">Remise</option>
                                                <option value="scholarship">Bourse</option>
                                                <option value="exemption">Exonération</option>
                                            </select>
                                            {errors[`manual_discounts.${index}.discount_type`] && (
                                                <span className="mt-1 block text-xs text-red-600">
                                                    {errors[`manual_discounts.${index}.discount_type`]}
                                                </span>
                                            )}
                                        </label>
                                        <label className="text-xs font-medium text-slate-700 sm:col-span-2">
                                            Motif justificatif
                                            <input
                                                required
                                                minLength={3}
                                                maxLength={500}
                                                value={adjustment.discount_reason}
                                                onChange={event => updateManualAdjustment(index, { discount_reason: event.target.value })}
                                                placeholder="Ex. Bourse d’excellence, prise en charge…"
                                                className="mt-1 w-full rounded-lg border-slate-300 text-sm"
                                            />
                                            {errors[`manual_discounts.${index}.discount_reason`] && (
                                                <span className="mt-1 block text-xs text-red-600">
                                                    {errors[`manual_discounts.${index}.discount_reason`]}
                                                </span>
                                            )}
                                        </label>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setData(
                                                    'manual_discounts',
                                                    data.manual_discounts.filter((_, itemIndex) => itemIndex !== index),
                                                )
                                            }
                                            className="justify-self-start text-xs font-medium text-red-700 hover:underline sm:col-span-2"
                                        >
                                            Retirer cet ajustement
                                        </button>
                                    </fieldset>
                                );
                            })}
                            <button
                                type="button"
                                disabled={
                                    manualDiscountFees.length <= data.manual_discounts.length ||
                                    (settlement.discount_available && data.apply_schedule_discount)
                                }
                                onClick={addManualAdjustment}
                                className="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-indigo-800 disabled:opacity-50"
                            >
                                <Percent className="h-3.5 w-3.5" />
                                Ajouter un ajustement
                            </button>
                            {errors.manual_discounts && (
                                <p className="text-xs text-red-600">{errors.manual_discounts}</p>
                            )}
                            {settlement.discount_available && data.apply_schedule_discount && (
                                <p className="text-[11px] text-slate-500">
                                    Décochez la remise du barème pour ajouter un ajustement manuel.
                                </p>
                            )}
                        </div>
                    ) : null}
                    {errors.apply_schedule_discount && (
                        <span className="text-xs text-red-600 sm:col-span-2">{errors.apply_schedule_discount}</span>
                    )}
                    <label className="text-xs font-medium text-slate-700">
                        Mode de paiement
                        <select
                            value={data.payment_method}
                            onChange={e => setData('payment_method', e.target.value)}
                            className="mt-1 w-full rounded-lg border-slate-300 text-sm"
                        >
                            <option value="cash">Espèces</option>
                            <option value="bank_transfer">Virement</option>
                            <option value="mobile_money">Mobile money</option>
                            <option value="card">Carte bancaire</option>
                            <option value="other">Autre</option>
                        </select>
                        {errors.payment_method && <span className="mt-1 block text-xs text-red-600">{errors.payment_method}</span>}
                    </label>
                    <label className="text-xs font-medium text-slate-700">
                        Référence (facultative)
                        <input
                            value={data.reference_number}
                            onChange={e => setData('reference_number', e.target.value)}
                            className="mt-1 w-full rounded-lg border-slate-300 text-sm"
                        />
                        {errors.reference_number && <span className="mt-1 block text-xs text-red-600">{errors.reference_number}</span>}
                    </label>
                    <div className="flex gap-2 sm:col-span-2">
                        <button
                            disabled={processing}
                            className="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white disabled:opacity-50"
                        >
                            {processing ? 'Règlement…' : `Confirmer (${formatMoney(netAmount)})`}
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                reset();
                                setOpen(false);
                            }}
                            className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs"
                        >
                            Annuler
                        </button>
                    </div>
                </form>
            )}
        </div>
    );
}
/**
 * Affiche le formulaire de remboursement ou annulation d’un paiement et soumet la décision.
 */

function PaymentReversalForm({
    payment,
    mode,
    onClose,
}: {
    payment: FinancePayment;
    mode: 'cancel' | 'refund';
    onClose: () => void;
}) {
    const { data, setData, post, processing, errors } = useForm({
        reason: '',
        refund_reference: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const routeName = mode === 'cancel' ? 'admin.finance.payments.cancel' : 'admin.finance.payments.refund';
        post(route(routeName, payment.id), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <form onSubmit={submit} className="mt-2 space-y-2 rounded-lg border border-amber-200 bg-amber-50/70 p-2.5">
            <p className="text-xs font-semibold text-amber-950">
                {mode === 'cancel' ? 'Annuler ce règlement' : 'Rembourser ce règlement'}
            </p>
            <label className="block text-xs text-slate-700">
                Motif obligatoire
                <input
                    required
                    value={data.reason}
                    onChange={e => setData('reason', e.target.value)}
                    placeholder="Erreur de saisie, chèque rejeté, trop-perçu…"
                    className="mt-1 w-full rounded-md border-slate-300 text-xs"
                />
                {errors.reason && <span className="mt-1 block text-xs text-red-600">{errors.reason}</span>}
            </label>
            {mode === 'refund' && (
                <label className="block text-xs text-slate-700">
                    Référence de remboursement (facultative)
                    <input
                        value={data.refund_reference}
                        onChange={e => setData('refund_reference', e.target.value)}
                        className="mt-1 w-full rounded-md border-slate-300 text-xs"
                    />
                    {errors.refund_reference && <span className="mt-1 block text-xs text-red-600">{errors.refund_reference}</span>}
                </label>
            )}
            <div className="flex gap-2">
                <button
                    disabled={processing}
                    className="rounded-md bg-amber-800 px-2.5 py-1 text-xs font-semibold text-white disabled:opacity-50"
                >
                    {processing ? 'Traitement…' : mode === 'cancel' ? 'Confirmer l’annulation' : 'Confirmer le remboursement'}
                </button>
                <button type="button" onClick={onClose} className="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs">
                    Fermer
                </button>
            </div>
        </form>
    );
}

/**
 * Présente l’historique des paiements et les actions disponibles pour chaque opération.
 */
export function PaymentHistoryList({
    payments,
    canManagePayments,
    defaultOpen = false,
}: {
    payments: FinancePayment[];
    canManagePayments: boolean;
    defaultOpen?: boolean;
}) {
    const [activeAction, setActiveAction] = useState<{ paymentId: number; mode: 'cancel' | 'refund' } | null>(null);

    if (payments.length === 0) return null;

    return (
        <details className="mt-2" open={defaultOpen}>
            <summary className="cursor-pointer text-xs font-semibold text-blue-700">
                {payments.length} règlement(s) enregistré(s)
            </summary>
            <ul className="mt-2 space-y-2 text-xs text-slate-700">
                {payments.map(payment => {
                    const status = payment.status ?? 'confirmed';
                    const [statusLabel, statusClass] = paymentStatusStyles[status] ?? paymentStatusStyles.confirmed;

                    return (
                        <li key={payment.id} className="rounded-lg border border-slate-200 bg-slate-50/70 p-2.5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span className="font-semibold text-slate-900">{formatMoney(payment.amount)}</span>
                                    <span className="mx-1.5 text-slate-400">·</span>
                                    <span>{paymentMethodLabels[payment.payment_method] ?? payment.payment_method}</span>
                                    <span className="mx-1.5 text-slate-400">·</span>
                                    <span className="font-mono text-slate-600">{payment.receipt_number || payment.reference_number}</span>
                                </div>
                                <span className={`inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold ${statusClass}`}>
                                    {statusLabel}
                                </span>
                            </div>
                            <p className="mt-1 text-[11px] text-slate-500">
                                {formatDateTime(payment.paid_at)} · Réf. {payment.reference_number}
                                {payment.recorder?.name ? ` · Par ${payment.recorder.name}` : ''}
                            </p>
                            {status === 'cancelled' && payment.cancellation_reason && (
                                <p className="mt-1 text-[11px] text-slate-600">
                                    Annulé : {payment.cancellation_reason}
                                    {payment.canceller?.name ? ` (${payment.canceller.name})` : ''}
                                </p>
                            )}
                            {status === 'refunded' && payment.refund_reason && (
                                <p className="mt-1 text-[11px] text-amber-800">
                                    Remboursé ({payment.refund_reference || 'sans réf.'}) : {payment.refund_reason}
                                    {payment.refunder?.name ? ` (${payment.refunder.name})` : ''}
                                </p>
                            )}
                            <div className="mt-2 flex flex-wrap items-center gap-2">
                                <Link
                                    href={route('admin.finance.payments.receipt', payment.id)}
                                    className="inline-flex items-center gap-1 rounded-md border border-slate-300 bg-white px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100"
                                >
                                    <Printer className="h-3 w-3" />
                                    Reçu
                                </Link>
                                {canManagePayments && status === 'confirmed' && (
                                    <>
                                        <button
                                            type="button"
                                            onClick={() => setActiveAction(
                                                activeAction?.paymentId === payment.id && activeAction.mode === 'cancel'
                                                    ? null
                                                    : { paymentId: payment.id, mode: 'cancel' },
                                            )}
                                            className="inline-flex items-center gap-1 rounded-md border border-slate-300 bg-white px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100"
                                        >
                                            <XCircle className="h-3 w-3" />
                                            Annuler
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setActiveAction(
                                                activeAction?.paymentId === payment.id && activeAction.mode === 'refund'
                                                    ? null
                                                    : { paymentId: payment.id, mode: 'refund' },
                                            )}
                                            className="inline-flex items-center gap-1 rounded-md border border-amber-300 bg-white px-2 py-1 text-[11px] font-medium text-amber-800 hover:bg-amber-50"
                                        >
                                            <RotateCcw className="h-3 w-3" />
                                            Rembourser
                                        </button>
                                    </>
                                )}
                            </div>
                            {activeAction?.paymentId === payment.id && (
                                <PaymentReversalForm
                                    payment={payment}
                                    mode={activeAction.mode}
                                    onClose={() => setActiveAction(null)}
                                />
                            )}
                        </li>
                    );
                })}
            </ul>
        </details>
    );
}
