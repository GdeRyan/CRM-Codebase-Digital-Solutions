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
import { ConfirmDialog } from '@/Components/shared/ConfirmDialog';
import { useTranslation } from '@/hooks/useTranslation';

/**
 * Dialog tambah/edit kontrak/SPK.
 */
export function ContractFormDialog({
    open,
    onClose,
    projects = [],
    contract = null,
    preselectedProjectId = null,
    storeUrl,
}) {
    const { t } = useTranslation();
    const isEdit = Boolean(contract?.id);
    const [confirmClose, setConfirmClose] = useState(false);
    const [fileKey, setFileKey] = useState(0);

    const initialData = useMemo(
        () => ({
            project_id: contract
                ? String(contract.project_id)
                : preselectedProjectId
                  ? String(preselectedProjectId)
                  : '',
            base_contract_value: contract ? String(contract.base_contract_value ?? '') : '',
            approved_by_name: contract?.approved_by_name || '',
            signed_at: contract?.signed_at ? contract.signed_at.slice(0, 10) : '',
            contract_file: null,
            signed_file: null,
        }),
        [contract, preselectedProjectId],
    );

    const form = useForm({ ...initialData });

    const isDirty = useMemo(() => {
        if (form.data.contract_file || form.data.signed_file) {
            return true;
        }

        return (
            form.data.project_id !== initialData.project_id ||
            form.data.base_contract_value !== initialData.base_contract_value ||
            form.data.approved_by_name !== initialData.approved_by_name ||
            form.data.signed_at !== initialData.signed_at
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

    function submit(event) {
        event.preventDefault();

        const payload = {
            base_contract_value: form.data.base_contract_value,
            approved_by_name: form.data.approved_by_name,
            signed_at: form.data.signed_at || null,
        };

        if (!isEdit) {
            payload.project_id = form.data.project_id;
        }

        if (form.data.contract_file) {
            payload.contract_file = form.data.contract_file;
        }

        if (form.data.signed_file) {
            payload.signed_file = form.data.signed_file;
        }

        if (isEdit) {
            payload._method = 'put';
        }

        form.transform(() => payload);
        form.post(isEdit ? contract.update_url : storeUrl, {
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
                                ? t('contracts.form.editTitle')
                                : t('contracts.form.createTitle')}
                        </DialogTitle>
                        <DialogDescription>{t('contracts.form.subtitle')}</DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                        <div className="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
                            <div className="space-y-2">
                                <Label htmlFor="contract-project">{t('contracts.form.project')}</Label>
                                <Select
                                    value={form.data.project_id}
                                    onValueChange={(value) => form.setData('project_id', value)}
                                    disabled={projectLocked}
                                >
                                    <SelectTrigger
                                        id="contract-project"
                                        aria-invalid={Boolean(errors.project_id) || undefined}
                                    >
                                        <SelectValue placeholder={t('contracts.form.selectProject')} />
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
                                        {t('contracts.form.numberHint')}
                                    </p>
                                )}
                                {errors.project_id && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.project_id}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="contract-value">{t('contracts.form.value')}</Label>
                                <Input
                                    id="contract-value"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={form.data.base_contract_value}
                                    onChange={(event) =>
                                        form.setData('base_contract_value', event.target.value)
                                    }
                                    error={Boolean(errors.base_contract_value)}
                                    required
                                />
                                {errors.base_contract_value && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.base_contract_value}
                                    </p>
                                )}
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="contract-signer">
                                        {t('contracts.form.signedBy')}
                                    </Label>
                                    <Input
                                        id="contract-signer"
                                        value={form.data.approved_by_name}
                                        onChange={(event) =>
                                            form.setData('approved_by_name', event.target.value)
                                        }
                                        error={Boolean(errors.approved_by_name)}
                                    />
                                    {errors.approved_by_name && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.approved_by_name}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="contract-signed-at">
                                        {t('contracts.form.signedAt')}
                                    </Label>
                                    <Input
                                        id="contract-signed-at"
                                        type="date"
                                        value={form.data.signed_at}
                                        onChange={(event) =>
                                            form.setData('signed_at', event.target.value)
                                        }
                                        error={Boolean(errors.signed_at)}
                                    />
                                    {errors.signed_at && (
                                        <p className="text-xs font-medium text-destructive">
                                            {errors.signed_at}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="contract-file">{t('contracts.form.contractFile')}</Label>
                                <Input
                                    key={`contract-${fileKey}`}
                                    id="contract-file"
                                    type="file"
                                    accept="application/pdf"
                                    onChange={(event) =>
                                        form.setData('contract_file', event.target.files?.[0] || null)
                                    }
                                    error={Boolean(errors.contract_file)}
                                />
                                {errors.contract_file && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.contract_file}
                                    </p>
                                )}
                                {isEdit && contract?.contract_file_url && (
                                    <a
                                        href={contract.contract_file_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex text-xs font-medium text-primary-strong hover:underline"
                                    >
                                        {t('contracts.detail.contractFile')}
                                    </a>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="contract-signed-file">
                                    {t('contracts.form.signedFile')}
                                </Label>
                                <Input
                                    key={`signed-${fileKey}`}
                                    id="contract-signed-file"
                                    type="file"
                                    accept="application/pdf"
                                    onChange={(event) =>
                                        form.setData('signed_file', event.target.files?.[0] || null)
                                    }
                                    error={Boolean(errors.signed_file)}
                                />
                                <p className="text-xs text-muted-foreground">
                                    {t('contracts.form.fileHint')}
                                </p>
                                {errors.signed_file && (
                                    <p className="text-xs font-medium text-destructive">
                                        {errors.signed_file}
                                    </p>
                                )}
                                {isEdit && contract?.signed_file_url && (
                                    <a
                                        href={contract.signed_file_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex text-xs font-medium text-primary-strong hover:underline"
                                    >
                                        {t('contracts.detail.signedFile')}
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
                                {t('contracts.form.cancel')}
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? (
                                    <LoaderCircle className="size-4 animate-spin" />
                                ) : (
                                    <Check className="size-4" />
                                )}
                                {form.processing
                                    ? t('contracts.form.saving')
                                    : t('contracts.form.save')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={confirmClose}
                title={t('contracts.form.discardTitle')}
                description={t('contracts.form.discardDescription')}
                confirmLabel={t('contracts.form.discardConfirm')}
                cancelLabel={t('contracts.form.cancel')}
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
