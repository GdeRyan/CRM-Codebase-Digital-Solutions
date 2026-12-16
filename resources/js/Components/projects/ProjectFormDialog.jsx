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

const EMPTY_FORM = {
    company_id: '',
    name: '',
    description: '',
    service_type: '',
    deadline: '',
    problem_solved: '',
    required_features: '',
    business_rules: '',
};

/**
 * Dialog tambah proyek. Perusahaan otomatis terpilih dan terkunci bila dibuka dari data klien.
 */
export function ProjectFormDialog({
    open,
    onClose,
    companies = [],
    serviceTypes = [],
    storeUrl,
    preselectedCompanyId = null,
}) {
    const { t } = useTranslation();
    const [confirmClose, setConfirmClose] = useState(false);

    const form = useForm({ ...EMPTY_FORM });

    const isLocked = Boolean(preselectedCompanyId);
    const isDirty = useMemo(
        () =>
            Object.entries(form.data).some(
                ([key, value]) => key !== 'company_id' && String(value || '').trim() !== '',
            ),
        [form.data],
    );

    useEffect(() => {
        if (open) {
            setConfirmClose(false);
            form.setData({
                ...EMPTY_FORM,
                company_id: preselectedCompanyId ? String(preselectedCompanyId) : '',
            });
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, preselectedCompanyId]);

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

    function submit(event) {
        event.preventDefault();

        form.post(storeUrl, {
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
                    className="flex max-h-[92dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-3xl"
                >
                    <DialogHeader className="border-b border-border px-6 py-5 pr-14 text-left">
                        <DialogTitle>{t('projects.create.title')}</DialogTitle>
                        <DialogDescription>{t('projects.create.subtitle')}</DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                        <div className="min-h-0 flex-1 space-y-6 overflow-y-auto px-6 py-5">
                            <section className="space-y-4">
                                <h3 className="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-muted-foreground">
                                    {t('projects.create.infoSection')}
                                </h3>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="space-y-2 sm:col-span-2">
                                        <Label htmlFor="project-name">{t('projects.create.name')}</Label>
                                        <Input
                                            id="project-name"
                                            value={form.data.name}
                                            onChange={(event) =>
                                                form.setData('name', event.target.value)
                                            }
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
                                        <Label htmlFor="project-company">
                                            {t('projects.create.company')}
                                        </Label>
                                        <Select
                                            value={form.data.company_id ? String(form.data.company_id) : ''}
                                            onValueChange={(value) => form.setData('company_id', value)}
                                            disabled={isLocked}
                                        >
                                            <SelectTrigger
                                                id="project-company"
                                                aria-invalid={Boolean(errors.company_id) || undefined}
                                                className="w-full"
                                            >
                                                <SelectValue
                                                    placeholder={t('projects.create.selectCompany')}
                                                />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {companies.map((company) => (
                                                    <SelectItem
                                                        key={company.id}
                                                        value={String(company.id)}
                                                    >
                                                        {company.name}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        {isLocked && (
                                            <p className="text-xs text-muted-foreground">
                                                {t('projects.create.companyLockedHint')}
                                            </p>
                                        )}
                                        {errors.company_id && (
                                            <p className="text-xs font-medium text-destructive">
                                                {errors.company_id}
                                            </p>
                                        )}
                                    </div>

                                    <div className="space-y-2">
                                        <Label htmlFor="project-service-type">
                                            {t('projects.create.serviceType')}
                                        </Label>
                                        <Select
                                            value={form.data.service_type}
                                            onValueChange={(value) =>
                                                form.setData('service_type', value)
                                            }
                                        >
                                            <SelectTrigger
                                                id="project-service-type"
                                                aria-invalid={Boolean(errors.service_type) || undefined}
                                                className="w-full"
                                            >
                                                <SelectValue
                                                    placeholder={t('projects.create.selectServiceType')}
                                                />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {serviceTypes.map((type) => (
                                                    <SelectItem key={type.value} value={type.value}>
                                                        {type.label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        {errors.service_type && (
                                            <p className="text-xs font-medium text-destructive">
                                                {errors.service_type}
                                            </p>
                                        )}
                                    </div>

                                    <div className="space-y-2">
                                        <Label htmlFor="project-deadline">
                                            {t('projects.create.deadline')}
                                        </Label>
                                        <Input
                                            id="project-deadline"
                                            type="date"
                                            value={form.data.deadline}
                                            onChange={(event) =>
                                                form.setData('deadline', event.target.value)
                                            }
                                            error={Boolean(errors.deadline)}
                                            required
                                        />
                                        {errors.deadline && (
                                            <p className="text-xs font-medium text-destructive">
                                                {errors.deadline}
                                            </p>
                                        )}
                                    </div>

                                    <div className="space-y-2 sm:col-span-2">
                                        <Label htmlFor="project-description">
                                            {t('projects.create.description')}
                                        </Label>
                                        <Textarea
                                            id="project-description"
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
                                </div>
                            </section>

                            <section className="space-y-4 border-t border-border pt-5">
                                <div>
                                    <h3 className="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-muted-foreground">
                                        {t('projects.create.detailSection')}
                                    </h3>
                                    <p className="mt-1.5 text-xs leading-relaxed text-muted-foreground">
                                        {t('projects.create.detailHint')}
                                    </p>
                                </div>

                                <div className="space-y-4">
                                    <div className="space-y-2">
                                        <Label htmlFor="project-problem">
                                            {t('projects.create.problemSolved')}
                                        </Label>
                                        <Textarea
                                            id="project-problem"
                                            rows={3}
                                            value={form.data.problem_solved}
                                            onChange={(event) =>
                                                form.setData('problem_solved', event.target.value)
                                            }
                                            error={Boolean(errors.problem_solved)}
                                        />
                                        {errors.problem_solved && (
                                            <p className="text-xs font-medium text-destructive">
                                                {errors.problem_solved}
                                            </p>
                                        )}
                                    </div>

                                    <div className="space-y-2">
                                        <Label htmlFor="project-features">
                                            {t('projects.create.requiredFeatures')}
                                        </Label>
                                        <Textarea
                                            id="project-features"
                                            rows={3}
                                            value={form.data.required_features}
                                            onChange={(event) =>
                                                form.setData('required_features', event.target.value)
                                            }
                                            error={Boolean(errors.required_features)}
                                        />
                                        {errors.required_features && (
                                            <p className="text-xs font-medium text-destructive">
                                                {errors.required_features}
                                            </p>
                                        )}
                                    </div>

                                    <div className="space-y-2">
                                        <Label htmlFor="project-rules">
                                            {t('projects.create.businessRules')}
                                        </Label>
                                        <Textarea
                                            id="project-rules"
                                            rows={3}
                                            value={form.data.business_rules}
                                            onChange={(event) =>
                                                form.setData('business_rules', event.target.value)
                                            }
                                            error={Boolean(errors.business_rules)}
                                        />
                                        {errors.business_rules && (
                                            <p className="text-xs font-medium text-destructive">
                                                {errors.business_rules}
                                            </p>
                                        )}
                                    </div>
                                </div>
                            </section>
                        </div>

                        <DialogFooter className="border-t border-border bg-muted/20 px-6 py-4">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={requestClose}
                                disabled={form.processing}
                            >
                                {t('projects.create.cancel')}
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? (
                                    <LoaderCircle className="size-4 animate-spin" />
                                ) : (
                                    <Check className="size-4" />
                                )}
                                {form.processing
                                    ? t('projects.create.processing')
                                    : t('projects.create.submit')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={confirmClose}
                title={t('projects.create.discardTitle')}
                description={t('projects.create.discardDescription')}
                confirmLabel={t('projects.create.discardConfirm')}
                cancelLabel={t('projects.create.cancel')}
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
