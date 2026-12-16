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
import { Textarea } from '@/Components/ui/Textarea';
import { ConfirmDialog } from '@/Components/shared/ConfirmDialog';
import { useTranslation } from '@/hooks/useTranslation';

/**
 * Dialog tambah/edit invoice.
 */
export function InvoiceFormDialog({
    open,
    onClose,
    contracts = [],
    invoice = null,
    preselectedContractId = null,
    storeUrl,
}) {
    const { t } = useTranslation();
    const isEdit = Boolean(invoice?.id);
    const [confirmClose, setConfirmClose] = useState(false);

    const initialData = useMemo(() => {
        const preselected = contracts.find(
            (contract) => String(contract.id) === String(preselectedContractId),
        );

        return {
            contract_id: invoice
                ? String(invoice.contract_id)
                : preselectedContractId
                  ? String(preselectedContractId)
                  : '',
            milestone_id: invoice?.milestone_id ? String(invoice.milestone_id) : 'none',
            issue_date: invoice?.issue_date || new Date().toISOString().slice(0, 10),
            due_date: invoice?.due_date || '',
            amount: invoice
                ? String(invoice.amount ?? '')
                : preselected
                  ? String(preselected.base_contract_value ?? '')
                  : '',
            notes: invoice?.notes || '',
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [invoice, preselectedContractId]);

    const form = useForm({ ...initialData });

    const isDirty = useMemo(
        () => JSON.stringify(form.data) !== JSON.stringify(initialData),
        [form.data, initialData],
    );

    useEffect(() => {
        if (open) {
            setConfirmClose(false);
            form.setData({ ...initialData });
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, initialData]);

    const selectedContract = contracts.find(
        (contract) => String(contract.id) === String(form.data.contract_id),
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
        const contract = contracts.find((item) => String(item.id) === String(value));

        form.setData({
            ...form.data,
            contract_id: value,
            milestone_id: 'none',
            amount: contract ? String(contract.base_contract_value ?? '') : '',
        });
    }

    function changeMilestone(value) {
        const milestone = milestones.find((item) => String(item.id) === String(value));

        form.setData({
            ...form.data,
            milestone_id: value,
            amount:
                milestone && milestone.termin_amount > 0
                    ? String(milestone.termin_amount)
                    : form.data.amount,
        });
    }

    function submit(event) {
        event.preventDefault();

        const payload = {
            milestone_id: form.data.milestone_id === 'none' ? null : form.data.milestone_id,
            issue_date: form.data.issue_date,
            due_date: form.data.due_date || null,
            amount: form.data.amount,
            notes: form.data.notes,
        };

        if (!isEdit) {
            payload.contract_id = form.data.contract_id;
        }

        if (isEdit) {
            payload._method = 'put';
        }

        form.transform(() => payload);
        form.post(isEdit ? invoice.update_url : storeUrl, {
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
                                ? t('invoices.form.editTitle')
                                : t('invoices.form.createTitle')}
                        </DialogTitle>
                        <DialogDescription>{t('invoices.form.subtitle')}</DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                        <div className="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
                            <div className="space-y-2">
                                <Label htmlFor="invoice-contract">{t('invoices.form.contract')}</Label>
                                <Select
                                    value={form.data.contract_id}
                                    onValueChange={changeContract}
                                    disabled={contractLocked}
                                >
                                    <SelectTrigger
                                        id="invoice-contract"
                                        aria-invalid={Boolean(errors.contract_id) || undefined}
                                    >
                                        <SelectValue placeholder={t('invoices.form.selectContract')} />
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
                                <Label htmlFor="invoice-milestone">
                                    {t('invoices.form.milestone')}
                                </Label>
                                <Select
                                    value={form.data.milestone_id}
                                    onValueChange={changeMilestone}
                                    disabled={!selectedContract}
                                >
                                    <SelectTrigger id="invoice-milestone">
                                        <SelectValue placeholder={t('invoices.form.selectMilestone')} />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            {t('invoices.form.noMilestone')}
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
                                    <Label htmlFor="invoice-issue">
                                        {t('invoices.form.issueDate')}
                                    </Label>
                                    <Input
                                        id="invoice-issue"
                                        type="date"
                                        value={form.data.issue_date}
                                        onChange={(event) =>
                                            form.setData('issue_date', event.target.value)
                                        }
                                        error={Boolean(errors.issue_date)}
                                        required
                                    />
                                    {errors.issue_date && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.issue_date}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="invoice-due">{t('invoices.form.dueDate')}</Label>
                                    <Input
                                        id="invoice-due"
                                        type="date"
                                        value={form.data.due_date}
                                        onChange={(event) =>
                                            form.setData('due_date', event.target.value)
                                        }
                                        error={Boolean(errors.due_date)}
                                    />
                                    {errors.due_date && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.due_date}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="invoice-amount">{t('invoices.card.amount')}</Label>
                                <Input
                                    id="invoice-amount"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={form.data.amount}
                                    onChange={(event) =>
                                        form.setData('amount', event.target.value)
                                    }
                                    error={Boolean(errors.amount)}
                                />
                                <p className="text-xs text-muted-foreground">
                                    {t('invoices.form.amountHint')}
                                </p>
                                {errors.amount && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.amount}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="invoice-notes">{t('invoices.card.notes')}</Label>
                                <Textarea
                                    id="invoice-notes"
                                    rows={3}
                                    value={form.data.notes}
                                    onChange={(event) => form.setData('notes', event.target.value)}
                                    placeholder={t('invoices.form.notesPlaceholder')}
                                    error={Boolean(errors.notes)}
                                />
                                {errors.notes && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.notes}
                                    </p>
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
                                {t('invoices.form.cancel')}
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? (
                                    <LoaderCircle className="size-4 animate-spin" />
                                ) : (
                                    <Check className="size-4" />
                                )}
                                {form.processing
                                    ? t('invoices.form.saving')
                                    : t('invoices.form.save')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={confirmClose}
                title={t('invoices.form.discardTitle')}
                description={t('invoices.form.discardDescription')}
                confirmLabel={t('invoices.form.discardConfirm')}
                cancelLabel={t('invoices.form.cancel')}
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
