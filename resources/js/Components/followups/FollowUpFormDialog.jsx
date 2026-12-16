import { useEffect, useMemo, useState } from 'react';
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
import { ConfirmDialog } from '@/Components/shared/ConfirmDialog';
import { useTranslation } from '@/hooks/useTranslation';
import { toDateTimeLocal } from '@/lib/format';

const EMPTY_FORM = {
    company_id: '',
    project_id: 'none',
    pic_id: 'none',
    trigger_mode: 'outbound',
    topic_type: 'negosiasi',
    scheduled_at: '',
    status: 'pending',
    summary_notes: '',
    next_follow_up_at: '',
    is_project_updated: false,
};

/**
 * Dialog tambah/edit follow-up/meeting.
 */
export function FollowUpFormDialog({
    open,
    onClose,
    companies = [],
    triggerModes = [],
    topics = [],
    statuses = [],
    followUp = null,
    preselectedCompanyId = null,
    preselectedProjectId = null,
    storeUrl,
}) {
    const { t } = useTranslation();
    const [confirmClose, setConfirmClose] = useState(false);
    const isEdit = Boolean(followUp?.id);

    const initialData = useMemo(
        () => ({
            ...EMPTY_FORM,
            ...(followUp
                ? {
                      company_id: String(followUp.company_id || ''),
                      project_id: followUp.project_id ? String(followUp.project_id) : 'none',
                      pic_id: followUp.pic_id ? String(followUp.pic_id) : 'none',
                      trigger_mode: followUp.trigger_mode || 'outbound',
                      topic_type: followUp.topic_type || 'negosiasi',
                      scheduled_at: toDateTimeLocal(followUp.scheduled_at),
                      status: followUp.status || 'pending',
                      summary_notes: followUp.summary_notes || '',
                      next_follow_up_at: toDateTimeLocal(followUp.next_follow_up_at),
                      is_project_updated: Boolean(followUp.is_project_updated),
                  }
                : {
                      company_id: preselectedCompanyId ? String(preselectedCompanyId) : '',
                      project_id: preselectedProjectId ? String(preselectedProjectId) : 'none',
                  }),
        }),
        [followUp, preselectedCompanyId, preselectedProjectId],
    );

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

    const company = companies.find((item) => String(item.id) === String(form.data.company_id));
    const projects = company?.projects || [];
    const pics = company?.pics || [];
    const companyLocked = Boolean(preselectedCompanyId);
    const projectLocked = Boolean(preselectedProjectId);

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
            pic_id: 'none',
        });
    }

    function submit(event) {
        event.preventDefault();

        const payload = {
            ...form.data,
            project_id: form.data.project_id === 'none' ? null : form.data.project_id,
            pic_id: form.data.pic_id === 'none' ? null : form.data.pic_id,
        };

        form.transform(() => payload);

        const options = {
            preserveScroll: true,
            onSuccess: () => onClose(),
        };

        if (isEdit) {
            form.put(followUp.update_url, options);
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
                                ? t('followUps.form.editTitle')
                                : t('followUps.form.createTitle')}
                        </DialogTitle>
                        <DialogDescription>{t('followUps.form.subtitle')}</DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                        <div className="min-h-0 flex-1 overflow-y-auto px-6 py-5">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="follow-up-company">{t('followUps.form.company')}</Label>
                                    <Select
                                        value={form.data.company_id}
                                        onValueChange={changeCompany}
                                        disabled={companyLocked}
                                    >
                                        <SelectTrigger
                                            id="follow-up-company"
                                            aria-invalid={Boolean(errors.company_id) || undefined}
                                        >
                                            <SelectValue placeholder={t('followUps.form.selectCompany')} />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {companies.map((item) => (
                                                <SelectItem key={item.id} value={String(item.id)}>
                                                    {item.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {errors.company_id && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.company_id}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="follow-up-project">{t('followUps.form.project')}</Label>
                                    <Select
                                        value={form.data.project_id}
                                        onValueChange={(value) => form.setData('project_id', value)}
                                        disabled={!company || projectLocked}
                                    >
                                        <SelectTrigger id="follow-up-project">
                                            <SelectValue placeholder={t('followUps.form.selectProject')} />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="none">
                                                {t('followUps.form.noProject')}
                                            </SelectItem>
                                            {projects.map((project) => (
                                                <SelectItem key={project.id} value={String(project.id)}>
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

                                <div className="space-y-2">
                                    <Label htmlFor="follow-up-pic">{t('followUps.form.pic')}</Label>
                                    <Select
                                        value={form.data.pic_id}
                                        onValueChange={(value) => form.setData('pic_id', value)}
                                        disabled={!company}
                                    >
                                        <SelectTrigger id="follow-up-pic">
                                            <SelectValue placeholder={t('followUps.form.selectPic')} />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="none">
                                                {t('followUps.form.noPic')}
                                            </SelectItem>
                                            {pics.map((pic) => (
                                                <SelectItem key={pic.id} value={String(pic.id)}>
                                                    {pic.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {errors.pic_id && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.pic_id}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="follow-up-trigger">
                                        {t('followUps.form.triggerMode')}
                                    </Label>
                                    <Select
                                        value={form.data.trigger_mode}
                                        onValueChange={(value) => form.setData('trigger_mode', value)}
                                    >
                                        <SelectTrigger id="follow-up-trigger">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {triggerModes.map((mode) => (
                                                <SelectItem key={mode.value} value={mode.value}>
                                                    {mode.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {errors.trigger_mode && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.trigger_mode}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="follow-up-topic">{t('followUps.form.topicType')}</Label>
                                    <Select
                                        value={form.data.topic_type}
                                        onValueChange={(value) => form.setData('topic_type', value)}
                                    >
                                        <SelectTrigger id="follow-up-topic">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {topics.map((topic) => (
                                                <SelectItem key={topic.value} value={topic.value}>
                                                    {topic.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {errors.topic_type && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.topic_type}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="follow-up-status">{t('followUps.form.status')}</Label>
                                    <Select
                                        value={form.data.status}
                                        onValueChange={(value) => form.setData('status', value)}
                                    >
                                        <SelectTrigger id="follow-up-status">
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
                                    <Label htmlFor="follow-up-schedule">
                                        {t('followUps.form.scheduledAt')}
                                    </Label>
                                    <Input
                                        id="follow-up-schedule"
                                        type="datetime-local"
                                        value={form.data.scheduled_at}
                                        onChange={(event) =>
                                            form.setData('scheduled_at', event.target.value)
                                        }
                                        error={Boolean(errors.scheduled_at)}
                                        required
                                    />
                                    {errors.scheduled_at && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.scheduled_at}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="follow-up-next">
                                        {t('followUps.form.nextFollowUp')}
                                    </Label>
                                    <Input
                                        id="follow-up-next"
                                        type="datetime-local"
                                        value={form.data.next_follow_up_at}
                                        onChange={(event) =>
                                            form.setData('next_follow_up_at', event.target.value)
                                        }
                                        error={Boolean(errors.next_follow_up_at)}
                                    />
                                    {errors.next_follow_up_at && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.next_follow_up_at}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2 sm:col-span-2">
                                    <Label htmlFor="follow-up-summary">{t('followUps.form.summary')}</Label>
                                    <Textarea
                                        id="follow-up-summary"
                                        rows={4}
                                        value={form.data.summary_notes}
                                        onChange={(event) =>
                                            form.setData('summary_notes', event.target.value)
                                        }
                                        placeholder={t('followUps.form.summaryPlaceholder')}
                                        error={Boolean(errors.summary_notes)}
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        {t('followUps.form.summaryHint')}
                                    </p>
                                    {errors.summary_notes && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.summary_notes}
                                        </p>
                                    )}
                                </div>

                                <label className="flex items-center gap-2.5 text-sm text-foreground sm:col-span-2">
                                    <Checkbox
                                        checked={form.data.is_project_updated}
                                        onCheckedChange={(checked) =>
                                            form.setData('is_project_updated', Boolean(checked))
                                        }
                                    />
                                    {t('followUps.form.projectUpdated')}
                                </label>
                            </div>
                        </div>

                        <DialogFooter className="border-t border-border bg-muted/20 px-6 py-4">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={requestClose}
                                disabled={form.processing}
                            >
                                {t('followUps.form.cancel')}
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? (
                                    <LoaderCircle className="size-4 animate-spin" />
                                ) : (
                                    <Check className="size-4" />
                                )}
                                {form.processing
                                    ? t('followUps.form.saving')
                                    : t('followUps.form.save')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={confirmClose}
                title={t('followUps.form.discardTitle')}
                description={t('followUps.form.discardDescription')}
                confirmLabel={t('followUps.form.discardConfirm')}
                cancelLabel={t('followUps.form.cancel')}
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
