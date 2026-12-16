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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/Select';
import { Textarea } from '@/Components/ui/Textarea';
import { useTranslation } from '@/hooks/useTranslation';

const PLACEHOLDERS = [
    '{company}',
    '{pic}',
    '{project}',
    '{amount}',
    '{proposal_version}',
    '{contract_number}',
    '{due_date}',
    '{user}',
];

/**
 * Dialog tambah/edit template pesan WhatsApp.
 */
export function WhatsAppTemplateDialog({
    template = null,
    categories = [],
    storeUrl,
    updateUrl,
    onClose,
}) {
    const { t } = useTranslation();
    const isEditing = Boolean(template?.id);

    const form = useForm({
        name: template?.name || '',
        category: template?.category || categories[0]?.value || 'general',
        message: template?.message || '',
        sort_order: template?.sort_order ?? 0,
        is_active: template ? Boolean(template.is_active) : true,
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

    const errors = form.errors;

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
                className="flex max-h-[92dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-xl"
            >
                <DialogHeader className="border-b border-border px-6 py-5 pr-14 text-left">
                    <DialogTitle>
                        {isEditing
                            ? t('settings.whatsappTemplates.dialog.editTitle')
                            : t('settings.whatsappTemplates.dialog.createTitle')}
                    </DialogTitle>
                    <DialogDescription>
                        {t('settings.whatsappTemplates.dialog.subtitle')}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                    <div className="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-2">
                                <Label htmlFor="wa-template-name">
                                    {t('settings.whatsappTemplates.dialog.name')}
                                </Label>
                                <Input
                                    id="wa-template-name"
                                    value={form.data.name}
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
                                    }
                                    error={Boolean(errors.name)}
                                    autoFocus
                                    maxLength={100}
                                    required
                                />
                                {errors.name && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.name}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="wa-template-category">
                                    {t('settings.whatsappTemplates.dialog.category')}
                                </Label>
                                <Select
                                    value={form.data.category}
                                    onValueChange={(value) => form.setData('category', value)}
                                >
                                    <SelectTrigger
                                        id="wa-template-category"
                                        aria-invalid={Boolean(errors.category) || undefined}
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {categories.map((category) => (
                                            <SelectItem key={category.value} value={category.value}>
                                                {category.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.category && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.category}
                                    </p>
                                )}
                            </div>
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="wa-template-message">
                                {t('settings.whatsappTemplates.dialog.message')}
                            </Label>
                            <Textarea
                                id="wa-template-message"
                                rows={6}
                                value={form.data.message}
                                onChange={(event) => form.setData('message', event.target.value)}
                                placeholder={t('settings.whatsappTemplates.dialog.messagePlaceholder')}
                                error={Boolean(errors.message)}
                                maxLength={2000}
                                required
                            />
                            {errors.message && (
                                <p className="text-xs font-medium text-destructive">
                                    {errors.message}
                                </p>
                            )}
                            <p className="text-[11px] leading-relaxed text-muted-foreground">
                                {t('settings.whatsappTemplates.dialog.placeholdersHint')}
                            </p>
                            <div className="flex flex-wrap gap-1.5">
                                {PLACEHOLDERS.map((placeholder) => (
                                    <code
                                        key={placeholder}
                                        className="rounded-md border border-border bg-muted/40 px-1.5 py-0.5 font-mono text-[10px] text-muted-foreground"
                                    >
                                        {placeholder}
                                    </code>
                                ))}
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-2">
                                <Label htmlFor="wa-template-order">
                                    {t('settings.whatsappTemplates.dialog.sortOrder')}
                                </Label>
                                <Input
                                    id="wa-template-order"
                                    type="number"
                                    min="0"
                                    value={form.data.sort_order}
                                    onChange={(event) =>
                                        form.setData('sort_order', event.target.value)
                                    }
                                    error={Boolean(errors.sort_order)}
                                />
                                {errors.sort_order && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.sort_order}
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
                                    {t('settings.whatsappTemplates.dialog.active')}
                                </label>
                            </div>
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
                            {form.processing ? (
                                <LoaderCircle className="size-4 animate-spin" />
                            ) : (
                                <Check className="size-4" />
                            )}
                            {form.processing
                                ? t('settings.whatsappTemplates.dialog.saving')
                                : t('settings.whatsappTemplates.dialog.save')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
