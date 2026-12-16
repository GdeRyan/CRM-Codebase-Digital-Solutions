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
 * Dialog tambah/edit aktivitas retensi dan monitoring.
 */
export function RetentionFormDialog({
    open,
    onClose,
    companies = [],
    activityTypes = [],
    statuses = [],
    activity = null,
    preselectedCompanyId = null,
    preselectedProjectId = null,
    storeUrl,
}) {
    const { t } = useTranslation();
    const isEdit = Boolean(activity?.id);
    const [confirmClose, setConfirmClose] = useState(false);

    const initialData = useMemo(() => {
        if (activity) {
            return {
                company_id: activity.company_id ? String(activity.company_id) : '',
                project_id: activity.project_id ? String(activity.project_id) : 'none',
                activity_type: activity.activity_type || 'monitoring',
                title: activity.title || '',
                activity_date: activity.activity_date || '',
                status: activity.status || 'selesai',
                next_follow_up_at: activity.next_follow_up_at || '',
                notes: activity.notes || '',
            };
        }

        return {
            company_id: preselectedCompanyId
                ? String(preselectedCompanyId)
                : companies.length === 1
                  ? String(companies[0].id)
                  : '',
            project_id: preselectedProjectId ? String(preselectedProjectId) : 'none',
            activity_type: 'monitoring',
            title: '',
            activity_date: new Date().toISOString().slice(0, 10),
            status: 'selesai',
            next_follow_up_at: '',
            notes: '',
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [activity, preselectedCompanyId, preselectedProjectId]);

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

    const selectedCompany = companies.find(
        (item) => String(item.id) === String(form.data.company_id),
    );
    const projects = selectedCompany?.projects || [];
    const companyLocked = Boolean(preselectedCompanyId);
    const projectLocked = Boolean(preselectedProjectId);
    const requiresFollowUp = form.data.status === 'tindak_lanjut';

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

    function changeCompany(value) {
        form.setData({
            ...form.data,
            company_id: value,
            project_id: 'none',
        });
    }

    function submit(event) {
        event.preventDefault();

        const payload = {
            ...form.data,
            project_id: form.data.project_id === 'none' ? null : form.data.project_id,
            next_follow_up_at: form.data.next_follow_up_at || null,
        };

        form.transform(() => payload);

        const options = {
            preserveScroll: true,
            onSuccess: () => onClose(),
        };

        if (isEdit) {
            form.put(activity.update_url, options);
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
                                ? t('retentions.form.editTitle')
                                : t('retentions.form.createTitle')}
                        </DialogTitle>
                        <DialogDescription>{t('retentions.form.subtitle')}</DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                        <div className="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
                            {companies.length === 0 && (
                                <p className="rounded-lg border border-warning/30 bg-warning/10 px-3 py-2 text-xs leading-relaxed text-warning">
                                    {t('retentions.form.noCompany')}
                                </p>
                            )}

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="retention-company">
                                        {t('retentions.form.company')}
                                    </Label>
                                    <Select
                                        value={form.data.company_id}
                                        onValueChange={changeCompany}
                                        disabled={companyLocked || isEdit}
                                    >
                                        <SelectTrigger
                                            id="retention-company"
                                            aria-invalid={Boolean(errors.company_id) || undefined}
                                        >
                                            <SelectValue
                                                placeholder={t('retentions.form.selectCompany')}
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {companies.map((item) => (
                                                <SelectItem key={item.id} value={String(item.id)}>
                                                    {item.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {errors.company_id ? (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.company_id}
                                        </p>
                                    ) : (
                                        <p className="text-xs text-muted-foreground">
                                            {t('retentions.form.companyHint')}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="retention-project">
                                        {t('retentions.form.project')}
                                    </Label>
                                    <Select
                                        value={form.data.project_id}
                                        onValueChange={(value) =>
                                            form.setData('project_id', value)
                                        }
                                        disabled={!selectedCompany || projectLocked}
                                    >
                                        <SelectTrigger
                                            id="retention-project"
                                            aria-invalid={Boolean(errors.project_id) || undefined}
                                        >
                                            <SelectValue
                                                placeholder={t('retentions.form.selectProject')}
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="none">
                                                {t('retentions.form.noProject')}
                                            </SelectItem>
                                            {projects.map((project) => (
                                                <SelectItem
                                                    key={project.id}
                                                    value={String(project.id)}
                                                >
                                                    {project.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {errors.project_id && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.project_id}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="retention-type">
                                        {t('retentions.form.activityType')}
                                    </Label>
                                    <Select
                                        value={form.data.activity_type}
                                        onValueChange={(value) =>
                                            form.setData('activity_type', value)
                                        }
                                    >
                                        <SelectTrigger
                                            id="retention-type"
                                            aria-invalid={Boolean(errors.activity_type) || undefined}
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {activityTypes.map((type) => (
                                                <SelectItem key={type.value} value={type.value}>
                                                    {type.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {errors.activity_type && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.activity_type}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="retention-date">
                                        {t('retentions.form.activityDate')}
                                    </Label>
                                    <Input
                                        id="retention-date"
                                        type="date"
                                        value={form.data.activity_date}
                                        onChange={(event) =>
                                            form.setData('activity_date', event.target.value)
                                        }
                                        error={Boolean(errors.activity_date)}
                                        required
                                    />
                                    {errors.activity_date && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.activity_date}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="retention-title">
                                    {t('retentions.form.title')}
                                </Label>
                                <Input
                                    id="retention-title"
                                    value={form.data.title}
                                    onChange={(event) =>
                                        form.setData('title', event.target.value)
                                    }
                                    placeholder={t('retentions.form.titlePlaceholder')}
                                    error={Boolean(errors.title)}
                                    maxLength={150}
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
                                    <Label htmlFor="retention-status">
                                        {t('retentions.form.status')}
                                    </Label>
                                    <Select
                                        value={form.data.status}
                                        onValueChange={(value) => form.setData('status', value)}
                                    >
                                        <SelectTrigger
                                            id="retention-status"
                                            aria-invalid={Boolean(errors.status) || undefined}
                                        >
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
                                    {errors.status && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.status}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="retention-next-follow-up">
                                        {t('retentions.form.nextFollowUp')}
                                    </Label>
                                    <Input
                                        id="retention-next-follow-up"
                                        type="date"
                                        value={form.data.next_follow_up_at}
                                        onChange={(event) =>
                                            form.setData('next_follow_up_at', event.target.value)
                                        }
                                        error={Boolean(errors.next_follow_up_at)}
                                        required={requiresFollowUp}
                                    />
                                    {errors.next_follow_up_at ? (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.next_follow_up_at}
                                        </p>
                                    ) : (
                                        <p className="text-xs text-muted-foreground">
                                            {t('retentions.form.nextFollowUpHint')}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="retention-notes">{t('retentions.form.notes')}</Label>
                                <Textarea
                                    id="retention-notes"
                                    rows={4}
                                    value={form.data.notes}
                                    onChange={(event) => form.setData('notes', event.target.value)}
                                    placeholder={t('retentions.form.notesPlaceholder')}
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
                                {t('retentions.form.cancel')}
                            </Button>
                            <Button
                                type="submit"
                                disabled={form.processing || companies.length === 0}
                            >
                                {form.processing ? (
                                    <LoaderCircle className="size-4 animate-spin" />
                                ) : (
                                    <Check className="size-4" />
                                )}
                                {form.processing
                                    ? t('retentions.form.saving')
                                    : t('retentions.form.save')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={confirmClose}
                title={t('retentions.form.discardTitle')}
                description={t('retentions.form.discardDescription')}
                confirmLabel={t('retentions.form.discardConfirm')}
                cancelLabel={t('retentions.form.cancel')}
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
