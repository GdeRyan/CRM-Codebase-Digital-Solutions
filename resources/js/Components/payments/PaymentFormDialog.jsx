import { useEffect, useMemo, useState } from 'react';
import { useForm } from '@inertiajs/react';
import { Check, LoaderCircle } from 'lucide-react';
import { Button } from '@/Components/ui/Button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/Dialog';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/Select';
import { ConfirmDialog } from '@/Components/shared/ConfirmDialog';
import { useTranslation } from '@/hooks/useTranslation';

/**
 * Dialog tambah/edit pembayaran.
 */
export function PaymentFormDialog({
    open,
    onClose,
    contracts = [],
    payment = null,
    preselectedContractId = null,
    paymentTypes = [],
    storeUrl,
}) {
    const { t } = useTranslation();
    const isEdit = Boolean(payment?.id);
    const [confirmClose, setConfirmClose] = useState(false);
    const [fileKey, setFileKey] = useState(0);

    const initialData = useMemo(
        () => ({
            contract_id: payment
                ? String(payment.contract_id)
                : preselectedContractId
                  ? String(preselectedContractId)
                  : '',
            milestone_id: payment?.milestone_id ? String(payment.milestone_id) : 'none',
            payment_type: payment?.payment_type || 'dp',
            amount: payment ? String(payment.amount ?? '') : '',
            proof_file: null,
        }),
        [payment, preselectedContractId],
    );

    const form = useForm({ ...initialData });

    const isDirty = useMemo(() => {
        if (form.data.proof_file) {
            return true;
        }

        return (
            form.data.contract_id !== initialData.contract_id ||
            form.data.milestone_id !== initialData.milestone_id ||
            form.data.payment_type !== initialData.payment_type ||
            form.data.amount !== initialData.amount
        );
    }, [form.data, initialData]);

    useEffect(() => {
        if (open) {
            setConfirmClose(false);
            setFileKey((value) => value + 1);
            form.setData({ ...initialData });
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, initialData]);

    const selectedContract = contracts.find(
        (item) => String(item.id) === String(form.data.contract_id),
    );
    const milestones = selectedContract?.milestones || [];
    const contractLocked = isEdit || Boolean(preselectedContractId);

    function requestClose() {
        if (form.processing) {
            return;
        }

        if (isDirty) {
            setConfirmClose(true);
            return;
        }

        onClose();
    }

    function changeContract(value) {
        form.setData({
            ...form.data,
            contract_id: value,
            milestone_id: 'none',
        });
    }

    function submit(event) {
        event.preventDefault();

        const payload = {
            milestone_id: form.data.milestone_id === 'none' ? null : form.data.milestone_id,
            payment_type: form.data.payment_type,
            amount: form.data.amount,
        };

        if (!isEdit) {
            payload.contract_id = form.data.contract_id;
        }

        if (form.data.proof_file) {
            payload.proof_file = form.data.proof_file;
        }

        if (isEdit) {
            payload._method = 'put';
        }

        form.transform(() => payload);
        form.post(isEdit ? payment.update_url : storeUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    }

    const errors = form.errors;

    return (
        <>
            <Dialog
                open={open}
                onOpenChange={(value) => {
                    if (!value) {
                        requestClose();
                    }
                }}
            >
                <DialogContent
                    closeLabel={t('common.close')}
                    className="flex max-h-[92dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-xl"
                >
                    <DialogHeader className="border-b border-border px-6 py-5 pr-14 text-left">
                        <DialogTitle>
                            {isEdit
                                ? t('payments.form.editTitle')
                                : t('payments.form.createTitle')}
                        </DialogTitle>
                        <DialogDescription>{t('payments.form.subtitle')}</DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                        <div className="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
                            <div className="space-y-2">
                                <Label htmlFor="payment-contract">{t('payments.form.contract')}</Label>
                                <Select
                                    value={form.data.contract_id}
                                    onValueChange={changeContract}
                                    disabled={contractLocked}
                                >
                                    <SelectTrigger
                                        id="payment-contract"
                                        aria-invalid={Boolean(errors.contract_id) || undefined}
                                    >
                                        <SelectValue placeholder={t('payments.form.selectContract')} />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {contracts.map((contract) => (
                                            <SelectItem key={contract.id} value={String(contract.id)}>
                                                {contract.contract_number}
                                                {contract.project_name
                                                    ? ` · ${contract.project_name}`
                                                    : ''}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.contract_id && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.contract_id}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="payment-milestone">
                                    {t('payments.card.milestone')}
                                </Label>
                                <Select
                                    value={form.data.milestone_id}
                                    onValueChange={(value) => form.setData('milestone_id', value)}
                                    disabled={!selectedContract}
                                >
                                    <SelectTrigger id="payment-milestone">
                                        <SelectValue placeholder={t('payments.form.selectMilestone')} />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            {t('payments.form.noMilestone')}
                                        </SelectItem>
                                        {milestones.map((milestone) => (
                                            <SelectItem key={milestone.id} value={String(milestone.id)}>
                                                {milestone.sequence_no}. {milestone.title}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.milestone_id && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.milestone_id}
                                    </p>
                                )}
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="payment-type">{t('payments.card.type')}</Label>
                                    <Select
                                        value={form.data.payment_type}
                                        onValueChange={(value) => form.setData('payment_type', value)}
                                    >
                                        <SelectTrigger id="payment-type">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {paymentTypes.map((type) => (
                                                <SelectItem key={type.value} value={type.value}>
                                                    {type.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {errors.payment_type && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.payment_type}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="payment-amount">{t('payments.card.amount')}</Label>
                                    <Input
                                        id="payment-amount"
                                        type="number"
                                        min="1"
                                        step="0.01"
                                        value={form.data.amount}
                                        onChange={(event) =>
                                            form.setData('amount', event.target.value)
                                        }
                                        error={Boolean(errors.amount)}
                                        required
                                    />
                                    {errors.amount && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.amount}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="payment-proof">{t('payments.form.proof')}</Label>
                                <Input
                                    key={fileKey}
                                    id="payment-proof"
                                    type="file"
                                    accept="application/pdf,image/*"
                                    onChange={(event) =>
                                        form.setData('proof_file', event.target.files?.[0] || null)
                                    }
                                    error={Boolean(errors.proof_file)}
                                />
                                <p className="text-xs text-muted-foreground">
                                    {t('payments.form.proofHint')}
                                </p>
                                {errors.proof_file && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.proof_file}
                                    </p>
                                )}
                                {isEdit && payment?.proof_file_url && (
                                    <a
                                        href={payment.proof_file_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex text-xs font-medium text-primary-strong hover:underline"
                                    >
                                        {t('payments.card.viewProof')}
                                    </a>
                                )}
                            </div>
                        </div>

                        <DialogFooter className="border-t border-border bg-muted/20 px-6 py-4">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={requestClose}
                                disabled={form.processing}
                            >
                                {t('payments.form.cancel')}
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? (
                                    <LoaderCircle className="size-4 animate-spin" />
                                ) : (
                                    <Check className="size-4" />
                                )}
                                {form.processing
                                    ? t('payments.form.saving')
                                    : t('payments.form.save')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={confirmClose}
                title={t('payments.form.discardTitle')}
                description={t('payments.form.discardDescription')}
                confirmLabel={t('payments.form.discardConfirm')}
                cancelLabel={t('payments.form.cancel')}
                confirmVariant="destructive"
                onConfirm={() => {
                    setConfirmClose(false);
                    onClose();
                }}
                onCancel={() => setConfirmClose(false)}
            />
        </>
    );
}
