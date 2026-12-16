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
import { proposalStatusTone } from '@/lib/status';

/**
 * Dialog perubahan status proposal.
 */
export function ProposalStatusDialog({ open, onClose, proposal, statuses = [] }) {
    const { t } = useTranslation();
    const form = useForm({ status: '', revision_notes: '' });

    useEffect(() => {
        if (open) {
            form.setData({ status: '', revision_notes: '' });
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, proposal?.id]);

    if (!proposal) {
        return null;
    }

    const availableStatuses = statuses.filter((status) => status.value !== proposal.status);

    function submit(event) {
        event.preventDefault();

        form.patch(proposal.status_url, {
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
                    <DialogTitle>{t('proposals.statusDialog.title')}</DialogTitle>
                    <DialogDescription>
                        {t('proposals.statusDialog.subtitle', {
                            version: proposal.version_label,
                        })}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                    <div className="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5">
                        <div className="space-y-2">
                            <p className="font-mono text-[10px] uppercase tracking-[0.12em] text-muted-foreground">
                                {t('proposals.statusDialog.current')}
                            </p>
                            <StatusBadge
                                tone={proposalStatusTone[proposal.status] || 'secondary'}
                            >
                                {proposal.status_label}
                            </StatusBadge>
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="proposal-status-target">
                                {t('proposals.statusDialog.target')}
                            </Label>
                            <Select
                                value={form.data.status}
                                onValueChange={(value) => form.setData('status', value)}
                            >
                                <SelectTrigger
                                    id="proposal-status-target"
                                    aria-invalid={Boolean(form.errors.status) || undefined}
                                >
                                    <SelectValue
                                        placeholder={t('proposals.statusDialog.selectTarget')}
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
                            {form.errors.status && (
                                <p className="text-xs font-medium text-destructive">
                                    {form.errors.status}
                                </p>
                            )}
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="proposal-status-notes">
                                {t('proposals.statusDialog.notes')}
                            </Label>
                            <Textarea
                                id="proposal-status-notes"
                                rows={4}
                                value={form.data.revision_notes}
                                onChange={(event) =>
                                    form.setData('revision_notes', event.target.value)
                                }
                                placeholder={t('proposals.statusDialog.notesPlaceholder')}
                                error={Boolean(form.errors.revision_notes)}
                            />
                            <p className="text-xs leading-relaxed text-muted-foreground">
                                {t('proposals.statusDialog.notesHint')}
                            </p>
                            {form.errors.revision_notes && (
                                <p className="text-xs font-medium text-destructive">
                                    {form.errors.revision_notes}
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
                            {t('proposals.statusDialog.cancel')}
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? (
                                <LoaderCircle className="size-4 animate-spin" />
                            ) : (
                                <Check className="size-4" />
                            )}
                            {form.processing
                                ? t('proposals.statusDialog.saving')
                                : t('proposals.statusDialog.save')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
