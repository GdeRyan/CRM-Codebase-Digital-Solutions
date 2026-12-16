import { useEffect } from 'react';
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
import { Label } from '@/Components/ui/Label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/Select';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { useTranslation } from '@/hooks/useTranslation';
import { contractStatusTone } from '@/lib/status';

/**
 * Dialog perubahan status kontrak.
 */
export function ContractStatusDialog({ open, onClose, contract, statuses = [] }) {
    const { t } = useTranslation();
    const form = useForm({ status: '' });

    useEffect(() => {
        if (open) {
            form.setData('status', '');
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, contract?.id]);

    if (!contract) {
        return null;
    }

    const availableStatuses = statuses.filter((status) => status.value !== contract.status);
    const errors = form.errors;

    function submit(event) {
        event.preventDefault();

        form.patch(contract.status_url, {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    }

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
                    <DialogTitle>{t('contracts.statusDialog.title')}</DialogTitle>
                    <DialogDescription>
                        {t('contracts.statusDialog.subtitle', {
                            number: contract.contract_number,
                        })}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                    <div className="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5">
                        <div className="space-y-2">
                            <p className="font-mono text-[10px] uppercase tracking-[0.12em] text-muted-foreground">
                                {t('contracts.statusDialog.current')}
                            </p>
                            <StatusBadge
                                tone={contractStatusTone[contract.status] || 'secondary'}
                            >
                                {contract.status_label}
                            </StatusBadge>
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="contract-status-target">
                                {t('contracts.statusDialog.target')}
                            </Label>
                            <Select
                                value={form.data.status}
                                onValueChange={(value) => form.setData('status', value)}
                            >
                                <SelectTrigger
                                    id="contract-status-target"
                                    aria-invalid={Boolean(errors.status) || undefined}
                                >
                                    <SelectValue
                                        placeholder={t('contracts.statusDialog.selectTarget')}
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    {availableStatuses.map((status) => (
                                        <SelectItem key={status.value} value={status.value}>
                                            {status.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {errors.status && (
                                <p className="text-xs font-medium text-destructive">
                                    {errors.status}
                                </p>
                            )}
                        </div>

                        <p className="rounded-lg border border-border bg-muted/30 px-3 py-2 text-xs leading-relaxed text-muted-foreground">
                            {t('contracts.statusDialog.hint')}
                        </p>

                        {(errors.signed_file || errors.approved_by_name) && (
                            <div className="space-y-1 rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-2 text-xs font-medium text-destructive">
                                {errors.signed_file && <p>{errors.signed_file}</p>}
                                {errors.approved_by_name && <p>{errors.approved_by_name}</p>}
                            </div>
                        )}
                    </div>

                    <DialogFooter className="border-t border-border bg-muted/20 px-6 py-4">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                            disabled={form.processing}
                        >
                            {t('contracts.statusDialog.cancel')}
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? (
                                <LoaderCircle className="size-4 animate-spin" />
                            ) : (
                                <Check className="size-4" />
                            )}
                            {form.processing
                                ? t('contracts.statusDialog.saving')
                                : t('contracts.statusDialog.save')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
