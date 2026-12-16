import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import { Check, LoaderCircle } from 'lucide-react';
import { Button } from '@/Components/ui/Button';
import { Checkbox } from '@/Components/ui/Checkbox';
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
import { useTranslation } from '@/hooks/useTranslation';

/**
 * Dialog edit tarif kompleksitas fitur.
 */
export function ComplexityRateDialog({ rate, onClose }) {
    const { t } = useTranslation();

    const form = useForm({
        default_cost: rate ? String(rate.default_cost ?? '') : '',
        is_active: rate ? Boolean(rate.is_active) : true,
    });

    useEffect(() => {
        if (rate) {
            form.setData({
                default_cost: String(rate.default_cost ?? ''),
                is_active: Boolean(rate.is_active),
            });
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [rate?.id]);

    if (!rate) {
        return null;
    }

    function submit(event) {
        event.preventDefault();

        form.put(rate.update_url, {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    }

    return (
        <Dialog
            open
            onOpenChange={(value) => {
                if (!value && !form.processing) {
                    onClose();
                }
            }}
        >
            <DialogContent
                closeLabel={t('common.close')}
                className="flex max-h-[90dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-md"
            >
                <DialogHeader className="border-b border-border px-6 py-5 pr-14 text-left">
                    <DialogTitle>{t('settings.complexity.dialog.title')}</DialogTitle>
                    <DialogDescription>
                        {t('settings.complexity.dialog.subtitle', { level: rate.label })}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                    <div className="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <div className="space-y-2">
                            <Label htmlFor="complexity-cost">
                                {t('settings.complexity.dialog.cost')}
                            </Label>
                            <Input
                                id="complexity-cost"
                                type="number"
                                min="0"
                                step="0.01"
                                value={form.data.default_cost}
                                onChange={(event) =>
                                    form.setData('default_cost', event.target.value)
                                }
                                error={Boolean(form.errors.default_cost)}
                                autoFocus
                                required
                            />
                            {form.errors.default_cost && (
                                <p className="text-xs font-medium text-destructive">
                                    {form.errors.default_cost}
                                </p>
                            )}
                        </div>

                        <label className="flex items-center gap-2.5 text-sm text-foreground">
                            <Checkbox
                                checked={form.data.is_active}
                                onCheckedChange={(checked) =>
                                    form.setData('is_active', Boolean(checked))
                                }
                            />
                            {t('settings.complexity.dialog.active')}
                        </label>
                    </div>

                    <DialogFooter className="border-t border-border bg-muted/20 px-6 py-4">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                            disabled={form.processing}
                        >
                            {t('settings.complexity.dialog.cancel')}
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? (
                                <LoaderCircle className="size-4 animate-spin" />
                            ) : (
                                <Check className="size-4" />
                            )}
                            {form.processing
                                ? t('settings.complexity.dialog.saving')
                                : t('settings.complexity.dialog.save')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
