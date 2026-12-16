import { useForm } from '@inertiajs/react';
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
 * Dialog tambah dan edit sumber klien.
 */
export function SourceDialog({ source = null, storeUrl, updateUrl, onClose }) {
    const { t } = useTranslation();
    const isEditing = Boolean(source?.id);

    const form = useForm({
        name: source?.name || '',
        sort_order: source?.sort_order ?? 0,
        is_active: source ? Boolean(source.is_active) : true,
    });

    function submit(event) {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => onClose(),
        };

        if (isEditing) {
            form.put(updateUrl, options);
            return;
        }

        form.post(storeUrl, options);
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
                className="flex max-h-[90dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-lg"
            >
                <DialogHeader className="border-b border-border px-6 py-5 pr-14 text-left">
                    <DialogTitle>
                        {isEditing
                            ? t('settings.sources.dialog.editTitle')
                            : t('settings.sources.dialog.createTitle')}
                    </DialogTitle>
                    <DialogDescription>{t('settings.sources.dialog.subtitle')}</DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                    <div className="grid min-h-0 flex-1 gap-4 overflow-y-auto px-6 py-5 sm:grid-cols-2">
                        <div className="space-y-2 sm:col-span-2">
                            <Label htmlFor="source-name">{t('settings.sources.dialog.name')}</Label>
                            <Input
                                id="source-name"
                                value={form.data.name}
                                onChange={(event) => form.setData('name', event.target.value)}
                                error={Boolean(form.errors.name)}
                                autoFocus
                                required
                            />
                            {form.errors.name && (
                                <p className="text-xs font-medium text-destructive">
                                    {form.errors.name}
                                </p>
                            )}
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="source-order">
                                {t('settings.sources.dialog.sortOrder')}
                            </Label>
                            <Input
                                id="source-order"
                                type="number"
                                min="0"
                                value={form.data.sort_order}
                                onChange={(event) => form.setData('sort_order', event.target.value)}
                                error={Boolean(form.errors.sort_order)}
                            />
                            {form.errors.sort_order && (
                                <p className="text-xs font-medium text-destructive">
                                    {form.errors.sort_order}
                                </p>
                            )}
                        </div>

                        <div className="flex items-end pb-1">
                            <label className="flex items-center gap-2.5 text-sm text-foreground">
                                <Checkbox
                                    checked={form.data.is_active}
                                    onCheckedChange={(checked) =>
                                        form.setData('is_active', Boolean(checked))
                                    }
                                />
                                {t('settings.sources.dialog.active')}
                            </label>
                        </div>
                    </div>

                    <DialogFooter className="border-t border-border bg-muted/20 px-6 py-4">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                            disabled={form.processing}
                        >
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing
                                ? t('settings.sources.dialog.saving')
                                : t('settings.sources.dialog.save')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
