import { useEffect, useMemo } from 'react';
import { useForm } from '@inertiajs/react';
import { Check, LoaderCircle } from 'lucide-react';
import { Badge } from '@/Components/ui/Badge';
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
import { useTranslation } from '@/hooks/useTranslation';

/**
 * Dialog tambah/edit milestone kontrak.
 */
export function MilestoneFormDialog({
    open,
    onClose,
    milestone = null,
    contractNumber,
    workStatuses = [],
    paymentStatuses = [],
    storeUrl,
}) {
    const { t } = useTranslation();
    const isEdit = Boolean(milestone?.id);

    const initialData = useMemo(
        () => ({
            title: milestone?.title || '',
            due_date: milestone?.due_date || '',
            work_status: milestone?.work_status || 'belum_mulai',
            termin_amount: milestone ? String(milestone.termin_amount ?? '') : '',
            payment_status: milestone?.payment_status || 'pending',
        }),
        [milestone],
    );

    const form = useForm({ ...initialData });

    useEffect(() => {
        if (open) {
            form.setData({ ...initialData });
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, initialData]);

    function submit(event) {
        event.preventDefault();

        if (isEdit) {
            form.put(milestone.update_url, {
                preserveScroll: true,
                onSuccess: () => onClose(),
            });
            return;
        }

        form.post(storeUrl, {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    }

    const errors = form.errors;

    return (
        <Dialog
            open={open}
            onOpenChange={(value) => {
                if (!value && !form.processing) {
                    onClose();
                }
            }}
        >
            <DialogContent
                closeLabel={t('common.close')}
                className="flex max-h-[90dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-lg"
            >
                <DialogHeader className="border-b border-border px-6 py-5 pr-14 text-left">
                    <DialogTitle>
                        {isEdit
                            ? t('contracts.detail.milestoneDialog.editTitle')
                            : t('contracts.detail.milestoneDialog.createTitle')}
                    </DialogTitle>
                    <DialogDescription>
                        {t('contracts.detail.milestoneDialog.subtitle', {
                            number: contractNumber || '',
                        })}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                    <div className="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        {isEdit && (
                            <Badge variant="outline">
                                {t('contracts.detail.milestoneDialog.sequence', {
                                    no: milestone.sequence_no,
                                })}
                            </Badge>
                        )}

                        <div className="space-y-2">
                            <Label htmlFor="milestone-title">
                                {t('contracts.detail.milestoneDialog.title')}
                            </Label>
                            <Input
                                id="milestone-title"
                                value={form.data.title}
                                onChange={(event) => form.setData('title', event.target.value)}
                                error={Boolean(errors.title)}
                                required
                            />
                            {errors.title && (
                                <p className="text-xs font-medium text-destructive">
                                    {errors.title}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-2">
                                <Label htmlFor="milestone-due">
                                    {t('contracts.detail.milestoneDialog.dueDate')}
                                </Label>
                                <Input
                                    id="milestone-due"
                                    type="date"
                                    value={form.data.due_date}
                                    onChange={(event) =>
                                        form.setData('due_date', event.target.value)
                                    }
                                    error={Boolean(errors.due_date)}
                                />
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="milestone-amount">
                                    {t('contracts.detail.milestoneDialog.termAmount')}
                                </Label>
                                <Input
                                    id="milestone-amount"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={form.data.termin_amount}
                                    onChange={(event) =>
                                        form.setData('termin_amount', event.target.value)
                                    }
                                    error={Boolean(errors.termin_amount)}
                                />
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="milestone-work">
                                    {t('contracts.detail.milestoneDialog.workStatus')}
                                </Label>
                                <Select
                                    value={form.data.work_status}
                                    onValueChange={(value) => form.setData('work_status', value)}
                                >
                                    <SelectTrigger id="milestone-work">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {workStatuses.map((status) => (
                                            <SelectItem key={status.value} value={status.value}>
                                                {status.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="milestone-payment">
                                    {t('contracts.detail.milestoneDialog.paymentStatus')}
                                </Label>
                                <Select
                                    value={form.data.payment_status}
                                    onValueChange={(value) => form.setData('payment_status', value)}
                                >
                                    <SelectTrigger id="milestone-payment">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {paymentStatuses.map((status) => (
                                            <SelectItem key={status.value} value={status.value}>
                                                {status.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                    </div>

                    <DialogFooter className="border-t border-border bg-muted/20 px-6 py-4">
                        <Button type="button" variant="outline" onClick={onClose}>
                            {t('contracts.detail.milestoneDialog.cancel')}
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? (
                                <LoaderCircle className="size-4 animate-spin" />
                            ) : (
                                <Check className="size-4" />
                            )}
                            {form.processing
                                ? t('contracts.detail.milestoneDialog.saving')
                                : t('contracts.detail.milestoneDialog.save')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
