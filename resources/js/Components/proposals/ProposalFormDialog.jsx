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
 * Dialog tambah/edit proposal.
 */
export function ProposalFormDialog({
    open,
    onClose,
    projects = [],
    proposal = null,
    preselectedProjectId = null,
    storeUrl,
}) {
    const { t } = useTranslation();
    const isEdit = Boolean(proposal?.id);
    const [confirmClose, setConfirmClose] = useState(false);
    const [fileKey, setFileKey] = useState(0);

    const initialData = useMemo(() => {
        const preselectedProject = projects.find(
            (project) => String(project.id) === String(preselectedProjectId),
        );

        return {
            project_id: proposal
                ? String(proposal.project_id)
                : preselectedProjectId
                  ? String(preselectedProjectId)
                  : '',
            snapshot_total_cost: proposal
                ? String(proposal.snapshot_total_cost ?? '')
                : preselectedProject?.estimated_cost
                  ? String(preselectedProject.estimated_cost)
                  : '',
            revision_notes: proposal?.revision_notes || '',
            file: null,
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [proposal, preselectedProjectId]);

    const form = useForm({ ...initialData });

    const isDirty = useMemo(() => {
        if (form.data.file) {
            return true;
        }

        return (
            form.data.project_id !== initialData.project_id ||
            form.data.snapshot_total_cost !== initialData.snapshot_total_cost ||
            form.data.revision_notes !== initialData.revision_notes
        );
    }, [form.data, initialData]);

    useEffect(() => {
        if (open) {
            setConfirmClose(false);
            setFileKey((value) => value + 1);
            form.setData({ ...initialData });
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, initialData]);

    const projectLocked = isEdit || Boolean(preselectedProjectId);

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

    function changeProject(value) {
        const project = projects.find((item) => String(item.id) === String(value));

        form.setData({
            ...form.data,
            project_id: value,
            snapshot_total_cost:
                project && project.estimated_cost > 0
                    ? String(project.estimated_cost)
                    : '',
        });
    }

    function submit(event) {
        event.preventDefault();

        const payload = {
            project_id: form.data.project_id,
            snapshot_total_cost: form.data.snapshot_total_cost,
            revision_notes: form.data.revision_notes,
        };

        if (form.data.file) {
            payload.file = form.data.file;
        }

        if (isEdit) {
            payload._method = 'put';
            form.transform(() => payload);
            form.post(proposal.update_url, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => onClose(),
            });
            return;
        }

        form.transform(() => payload);
        form.post(storeUrl, {
            forceFormData: true,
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
                    className="flex max-h-[92dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-xl"
                >
                    <DialogHeader className="border-b border-border px-6 py-5 pr-14 text-left">
                        <DialogTitle>
                            {isEdit
                                ? t('proposals.form.editTitle')
                                : t('proposals.form.createTitle')}
                        </DialogTitle>
                        <DialogDescription>{t('proposals.form.subtitle')}</DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                        <div className="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
                            <div className="space-y-2">
                                <Label htmlFor="proposal-project">{t('proposals.form.project')}</Label>
                                <Select
                                    value={form.data.project_id}
                                    onValueChange={changeProject}
                                    disabled={projectLocked}
                                >
                                    <SelectTrigger
                                        id="proposal-project"
                                        aria-invalid={Boolean(errors.project_id) || undefined}
                                    >
                                        <SelectValue placeholder={t('proposals.form.selectProject')} />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {projects.map((project) => (
                                            <SelectItem key={project.id} value={String(project.id)}>
                                                {project.name}
                                                {project.company_name
                                                    ? ` · ${project.company_name}`
                                                    : ''}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {!isEdit && (
                                    <p className="text-xs text-muted-foreground">
                                        {t('proposals.form.versionHint')}
                                    </p>
                                )}
                                {errors.project_id && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.project_id}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="proposal-cost">{t('proposals.form.cost')}</Label>
                                <Input
                                    id="proposal-cost"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={form.data.snapshot_total_cost}
                                    onChange={(event) =>
                                        form.setData('snapshot_total_cost', event.target.value)
                                    }
                                    error={Boolean(errors.snapshot_total_cost)}
                                />
                                <p className="text-xs text-muted-foreground">
                                    {t('proposals.form.costHint')}
                                </p>
                                {errors.snapshot_total_cost && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.snapshot_total_cost}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="proposal-notes">{t('proposals.form.notes')}</Label>
                                <Textarea
                                    id="proposal-notes"
                                    rows={3}
                                    value={form.data.revision_notes}
                                    onChange={(event) =>
                                        form.setData('revision_notes', event.target.value)
                                    }
                                    placeholder={t('proposals.form.notesPlaceholder')}
                                    error={Boolean(errors.revision_notes)}
                                />
                                {errors.revision_notes && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.revision_notes}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="proposal-file">{t('proposals.form.file')}</Label>
                                <Input
                                    key={fileKey}
                                    id="proposal-file"
                                    type="file"
                                    accept="application/pdf"
                                    onChange={(event) =>
                                        form.setData('file', event.target.files?.[0] || null)
                                    }
                                    error={Boolean(errors.file)}
                                />
                                <p className="text-xs text-muted-foreground">
                                    {t('proposals.form.fileHint')}
                                </p>
                                {errors.file && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.file}
                                    </p>
                                )}
                                {isEdit && proposal?.file_url && (
                                    <a
                                        href={proposal.file_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex text-xs font-medium text-primary-strong hover:underline"
                                    >
                                        {t('proposals.card.viewFile')}
                                    </a>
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
                                {t('proposals.form.cancel')}
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? (
                                    <LoaderCircle className="size-4 animate-spin" />
                                ) : (
                                    <Check className="size-4" />
                                )}
                                {form.processing
                                    ? t('proposals.form.saving')
                                    : t('proposals.form.save')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={confirmClose}
                title={t('proposals.form.discardTitle')}
                description={t('proposals.form.discardDescription')}
                confirmLabel={t('proposals.form.discardConfirm')}
                cancelLabel={t('proposals.form.cancel')}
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
