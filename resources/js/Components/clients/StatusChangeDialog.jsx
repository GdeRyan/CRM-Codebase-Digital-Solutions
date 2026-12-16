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
import { Textarea } from '@/Components/ui/Textarea';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { useTranslation } from '@/hooks/useTranslation';
import { companyStatusTone } from '@/lib/status';

/**
 * Dialog perubahan status pipeline klien.
 */
export function StatusChangeDialog({ open, onClose, company, statuses = [] }) {
    const { t } = useTranslation();
    const form = useForm({ status: '', reason: '' });

    useEffect(() => {
        if (open) {
            form.setData({ status: '', reason: '' });
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, company?.id]);

    if (!company) {
        return null;
    }

    const availableStatuses = statuses.filter((status) => status.value !== company.status);

    function submit(event) {
        event.preventDefault();

        form.patch(company.status_update_url, {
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
                    <DialogTitle>{t('pipeline.dialog.title')}</DialogTitle>
                    <DialogDescription>
                        {t('pipeline.dialog.subtitle', { company: company.name })}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                    <div className="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5">
                        <div className="space-y-2">
                            <p className="font-mono text-[10px] uppercase tracking-[0.12em] text-muted-foreground">
                                {t('pipeline.dialog.current')}
                            </p>
                            <StatusBadge tone={companyStatusTone[company.status] || 'secondary'}>
                                {company.status_label}
                            </StatusBadge>
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="status-target">{t('pipeline.dialog.target')}</Label>
                            <Select
                                value={form.data.status}
                                onValueChange={(value) => form.setData('status', value)}
                            >
                                <SelectTrigger
                                    id="status-target"
                                    aria-invalid={Boolean(form.errors.status) || undefined}
                                >
                                    <SelectValue placeholder={t('pipeline.dialog.selectTarget')} />
                                </SelectTrigger>
                                <SelectContent>
                                    {availableStatuses.map((status) => (
                                        <SelectItem key={status.value} value={status.value}>
                                            {status.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {form.errors.status && (
                                <p className="text-xs font-medium text-destructive">
                                    {form.errors.status}
                                </p>
                            )}
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="status-reason">{t('pipeline.dialog.reason')}</Label>
                            <Textarea
                                id="status-reason"
                                rows={4}
                                value={form.data.reason}
                                onChange={(event) => form.setData('reason', event.target.value)}
                                placeholder={t('pipeline.dialog.reasonPlaceholder')}
                                error={Boolean(form.errors.reason)}
                            />
                            <p className="text-xs leading-relaxed text-muted-foreground">
                                {t('pipeline.dialog.reasonHint')}
                            </p>
                            {form.errors.reason && (
                                <p className="text-xs font-medium text-destructive">
                                    {form.errors.reason}
                                </p>
                            )}
                        </div>
                    </div>

                    <DialogFooter className="border-t border-border bg-muted/20 px-6 py-4">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                            disabled={form.processing}
                        >
                            {t('pipeline.dialog.cancel')}
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? (
                                <LoaderCircle className="size-4 animate-spin" />
                            ) : (
                                <Check className="size-4" />
                            )}
                            {form.processing
                                ? t('pipeline.dialog.saving')
                                : t('pipeline.dialog.save')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
