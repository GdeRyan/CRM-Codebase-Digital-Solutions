import { useEffect, useMemo, useState } from 'react';
import { useForm } from '@inertiajs/react';
import { Check, LoaderCircle, Plus, Trash2 } from 'lucide-react';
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
import { ConfirmDialog } from '@/Components/shared/ConfirmDialog';
import { useTranslation } from '@/hooks/useTranslation';

const EMPTY_DATA = {
    name: '',
    description: '',
    complexity_rate_id: '',
    feature_cost: '',
    priority: 'sedang',
    change_origin: 'awal',
    status: 'pending',
    rules: [],
};

/**
 * Dialog tambah/edit fitur proyek beserta aturan bisnisnya.
 */
export function FeatureFormDialog({
    open,
    onClose,
    feature = null,
    complexityRates = [],
    priorities = [],
    statuses = [],
    changeOrigins = [],
    storeUrl,
}) {
    const { t } = useTranslation();
    const isEdit = Boolean(feature?.id);
    const [confirmClose, setConfirmClose] = useState(false);

    const initialData = useMemo(() => {
        if (feature) {
            return {
                name: feature.name || '',
                description: feature.description || '',
                complexity_rate_id: String(feature.complexity_rate_id || ''),
                feature_cost: String(feature.feature_cost ?? ''),
                priority: feature.priority || 'sedang',
                change_origin: feature.change_origin || 'awal',
                status: feature.status || 'pending',
                rules: (feature.rules || []).map((rule) => ({
                    rule_title: rule.rule_title || '',
                    rule_detail: rule.rule_detail || '',
                    is_active: Boolean(rule.is_active),
                })),
            };
        }

        return { ...EMPTY_DATA, rules: [] };
    }, [feature]);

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

    function changeComplexity(value) {
        const rate = complexityRates.find((item) => String(item.id) === String(value));

        form.setData({
            ...form.data,
            complexity_rate_id: value,
            feature_cost: rate ? String(rate.default_cost ?? '') : form.data.feature_cost,
        });
    }

    function updateRule(index, key, value) {
        const rules = form.data.rules.map((rule, ruleIndex) =>
            ruleIndex === index ? { ...rule, [key]: value } : rule,
        );
        form.setData('rules', rules);
    }

    function addRule() {
        form.setData('rules', [
            ...form.data.rules,
            { rule_title: '', rule_detail: '', is_active: true },
        ]);
    }

    function removeRule(index) {
        form.setData(
            'rules',
            form.data.rules.filter((_, ruleIndex) => ruleIndex !== index),
        );
    }

    function submit(event) {
        event.preventDefault();

        const rules = form.data.rules
            .map((rule) => ({
                rule_title: rule.rule_title.trim(),
                rule_detail: rule.rule_detail.trim(),
                is_active: Boolean(rule.is_active),
            }))
            .filter((rule) => rule.rule_title !== '' || rule.rule_detail !== '');

        const payload = {
            name: form.data.name,
            description: form.data.description,
            complexity_rate_id: form.data.complexity_rate_id,
            feature_cost: form.data.feature_cost === '' ? null : form.data.feature_cost,
            priority: form.data.priority,
            change_origin: form.data.change_origin,
            status: form.data.status,
            rules,
        };

        form.transform(() => payload);

        const options = {
            preserveScroll: true,
            onSuccess: () => onClose(),
        };

        if (isEdit) {
            form.put(feature.update_url, options);
            return;
        }

        form.post(storeUrl, options);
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
                    className="flex max-h-[92dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-2xl"
                >
                    <DialogHeader className="border-b border-border px-6 py-5 pr-14 text-left">
                        <DialogTitle>
                            {isEdit
                                ? t('features.dialog.editTitle')
                                : t('features.dialog.createTitle')}
                        </DialogTitle>
                        <DialogDescription>{t('features.dialog.subtitle')}</DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                        <div className="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
                            <div className="space-y-2">
                                <Label htmlFor="feature-name">{t('features.name')}</Label>
                                <Input
                                    id="feature-name"
                                    value={form.data.name}
                                    onChange={(event) => form.setData('name', event.target.value)}
                                    error={Boolean(errors.name)}
                                    autoFocus
                                    required
                                />
                                {errors.name && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.name}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="feature-description">
                                    {t('features.description')}
                                </Label>
                                <Textarea
                                    id="feature-description"
                                    rows={3}
                                    value={form.data.description}
                                    onChange={(event) =>
                                        form.setData('description', event.target.value)
                                    }
                                    error={Boolean(errors.description)}
                                />
                                {errors.description && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.description}
                                    </p>
                                )}
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="feature-complexity">
                                        {t('features.complexity')}
                                    </Label>
                                    <Select
                                        value={form.data.complexity_rate_id}
                                        onValueChange={changeComplexity}
                                    >
                                        <SelectTrigger
                                            id="feature-complexity"
                                            aria-invalid={Boolean(errors.complexity_rate_id) || undefined}
                                        >
                                            <SelectValue
                                                placeholder={t('features.selectComplexity')}
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {complexityRates.map((rate) => (
                                                <SelectItem key={rate.id} value={String(rate.id)}>
                                                    {rate.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {errors.complexity_rate_id && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.complexity_rate_id}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="feature-cost">{t('features.cost')}</Label>
                                    <Input
                                        id="feature-cost"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        value={form.data.feature_cost}
                                        onChange={(event) =>
                                            form.setData('feature_cost', event.target.value)
                                        }
                                        error={Boolean(errors.feature_cost)}
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        {t('features.costHint')}
                                    </p>
                                    {errors.feature_cost && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.feature_cost}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="feature-priority">{t('features.priority')}</Label>
                                    <Select
                                        value={form.data.priority}
                                        onValueChange={(value) => form.setData('priority', value)}
                                    >
                                        <SelectTrigger id="feature-priority">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {priorities.map((priority) => (
                                                <SelectItem key={priority.value} value={priority.value}>
                                                    {priority.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="feature-origin">
                                        {t('features.changeOrigin')}
                                    </Label>
                                    <Select
                                        value={form.data.change_origin}
                                        onValueChange={(value) =>
                                            form.setData('change_origin', value)
                                        }
                                    >
                                        <SelectTrigger id="feature-origin">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {changeOrigins.map((origin) => (
                                                <SelectItem key={origin.value} value={origin.value}>
                                                    {origin.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="feature-status">{t('features.status')}</Label>
                                    <Select
                                        value={form.data.status}
                                        onValueChange={(value) => form.setData('status', value)}
                                    >
                                        <SelectTrigger id="feature-status">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {statuses.map((status) => (
                                                <SelectItem key={status.value} value={status.value}>
                                                    {status.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <div className="space-y-3 border-t border-border pt-4">
                                <div className="flex items-center justify-between gap-3">
                                    <Label>{t('features.rules')}</Label>
                                    <Button type="button" variant="outline" size="sm" onClick={addRule}>
                                        <Plus className="size-3.5" />
                                        {t('features.addRule')}
                                    </Button>
                                </div>

                                {form.data.rules.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">
                                        {t('features.noRules')}
                                    </p>
                                ) : (
                                    <div className="space-y-3">
                                        {form.data.rules.map((rule, index) => (
                                            <div
                                                key={index}
                                                className="space-y-3 rounded-lg border border-border bg-muted/20 p-3"
                                            >
                                                <div className="flex items-start gap-2">
                                                    <div className="flex-1 space-y-2">
                                                        <Input
                                                            value={rule.rule_title}
                                                            onChange={(event) =>
                                                                updateRule(
                                                                    index,
                                                                    'rule_title',
                                                                    event.target.value,
                                                                )
                                                            }
                                                            placeholder={t('features.ruleTitle')}
                                                            error={Boolean(
                                                                errors[`rules.${index}.rule_title`],
                                                            )}
                                                        />
                                                        <Textarea
                                                            rows={2}
                                                            value={rule.rule_detail}
                                                            onChange={(event) =>
                                                                updateRule(
                                                                    index,
                                                                    'rule_detail',
                                                                    event.target.value,
                                                                )
                                                            }
                                                            placeholder={t('features.ruleDetail')}
                                                            error={Boolean(
                                                                errors[`rules.${index}.rule_detail`],
                                                            )}
                                                        />
                                                    </div>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon-sm"
                                                        onClick={() => removeRule(index)}
                                                        aria-label={t('features.removeRule')}
                                                    >
                                                        <Trash2 className="size-3.5" />
                                                    </Button>
                                                </div>
                                                <label className="flex items-center gap-2 text-xs text-muted-foreground">
                                                    <Checkbox
                                                        checked={rule.is_active}
                                                        onCheckedChange={(checked) =>
                                                            updateRule(
                                                                index,
                                                                'is_active',
                                                                Boolean(checked),
                                                            )
                                                        }
                                                    />
                                                    {t('features.ruleActive')}
                                                </label>
                                            </div>
                                        ))}
                                    </div>
                                )}
                                {errors.rules && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.rules}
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
                                {t('features.dialog.cancel')}
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? (
                                    <LoaderCircle className="size-4 animate-spin" />
                                ) : (
                                    <Check className="size-4" />
                                )}
                                {form.processing
                                    ? t('features.dialog.saving')
                                    : t('features.dialog.save')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={confirmClose}
                title={t('features.dialog.discardTitle')}
                description={t('features.dialog.discardDescription')}
                confirmLabel={t('features.dialog.discardConfirm')}
                cancelLabel={t('features.dialog.cancel')}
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
