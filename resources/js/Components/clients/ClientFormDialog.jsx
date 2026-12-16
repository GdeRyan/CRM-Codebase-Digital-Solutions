import { useEffect, useMemo, useState } from 'react';
import { useForm } from '@inertiajs/react';
import { Check, ChevronLeft, ChevronRight, LoaderCircle } from 'lucide-react';
import { Button } from '@/Components/ui/Button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/Dialog';
import { ConfirmDialog } from '@/Components/shared/ConfirmDialog';
import { CompanyFields } from '@/Components/clients/CompanyFields';
import { PicFields } from '@/Components/clients/PicFields';
import { useTranslation } from '@/hooks/useTranslation';
import { cn } from '@/lib/utils';

const EMPTY_FORM = {
    name: '',
    sector: '',
    address: '',
    website: '',
    phone: '',
    email: '',
    source_id: '',
    pic_name: '',
    pic_position: '',
    pic_phone: '',
    pic_email: '',
};

const COMPANY_FIELDS = ['name', 'sector', 'address', 'website', 'phone', 'email', 'source_id'];

/**
 * Dialog multi-step tambah klien: Profile Perusahaan lalu PIC.
 */
export function ClientFormDialog({ open, onClose, sources = [], storeUrl, checkDuplicateUrl }) {
    const { t } = useTranslation();
    const [step, setStep] = useState(1);
    const [checking, setChecking] = useState(false);
    const [stepErrors, setStepErrors] = useState({});
    const [confirmClose, setConfirmClose] = useState(false);

    const form = useForm({ ...EMPTY_FORM });

    const isDirty = useMemo(
        () => Object.values(form.data).some((value) => String(value || '').trim() !== ''),
        [form.data],
    );

    useEffect(() => {
        if (open) {
            setStep(1);
            setChecking(false);
            setStepErrors({});
            setConfirmClose(false);
            form.setData({ ...EMPTY_FORM });
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    function requestClose() {
        if (checking || form.processing) {
            return;
        }

        if (isDirty) {
            setConfirmClose(true);
            return;
        }

        onClose();
    }

    function payloadForStepOne() {
        return COMPANY_FIELDS.reduce((payload, key) => {
            payload[key] = form.data[key];
            return payload;
        }, {});
    }

    async function nextStep() {
        if (checking) {
            return;
        }

        setChecking(true);
        setStepErrors({});

        try {
            const token =
                document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            const response = await fetch(checkDuplicateUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify(payloadForStepOne()),
            });

            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                setStepErrors(payload.errors || { general: payload.message || t('errors.required') });
                return;
            }

            form.clearErrors();
            setStepErrors({});
            setStep(2);
        } catch {
            setStepErrors({ general: t('clients.create.checkError') });
        } finally {
            setChecking(false);
        }
    }

    function submit(event) {
        event.preventDefault();

        if (step === 1) {
            nextStep();
            return;
        }

        form.post(storeUrl, {
            preserveScroll: true,
            onError: (errors) => {
                if (COMPANY_FIELDS.some((key) => errors[key])) {
                    setStep(1);
                }
            },
            onSuccess: () => {
                onClose();
            },
        });
    }

    const errors = { ...form.errors, ...stepErrors };
    const steps = [
        { number: 1, label: t('clients.create.stepCompany') },
        { number: 2, label: t('clients.create.stepPic') },
    ];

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
                        <DialogTitle>{t('clients.create.title')}</DialogTitle>
                        <DialogDescription>{t('clients.create.subtitle')}</DialogDescription>
                    </DialogHeader>

                    <div className="border-b border-border bg-muted/30 px-6 py-4">
                        <ol className="flex items-center gap-3">
                            {steps.map((item, index) => {
                                const isActive = step === item.number;
                                const isComplete = step > item.number;

                                return (
                                    <li key={item.number} className="flex min-w-0 flex-1 items-center gap-3">
                                        <div className="flex min-w-0 items-center gap-2.5">
                                            <span
                                                className={cn(
                                                    'flex size-7 shrink-0 items-center justify-center rounded-full border font-mono text-xs font-semibold transition-colors',
                                                    isActive &&
                                                        'border-primary bg-primary text-primary-foreground',
                                                    isComplete &&
                                                        'border-primary/40 bg-primary/15 text-primary-strong',
                                                    !isActive &&
                                                        !isComplete &&
                                                        'border-border bg-card text-muted-foreground',
                                                )}
                                            >
                                                {isComplete ? <Check className="size-3.5" /> : item.number}
                                            </span>
                                            <span className="min-w-0">
                                                <span className="block font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                                    {t('clients.create.stepLabel', {
                                                        current: item.number,
                                                        total: steps.length,
                                                    })}
                                                </span>
                                                <span
                                                    className={cn(
                                                        'block truncate text-sm font-medium',
                                                        isActive || isComplete
                                                            ? 'text-foreground'
                                                            : 'text-muted-foreground',
                                                    )}
                                                >
                                                    {item.label}
                                                </span>
                                            </span>
                                        </div>
                                        {index < steps.length - 1 && (
                                            <span
                                                className={cn(
                                                    'hidden h-px flex-1 sm:block',
                                                    step > item.number ? 'bg-primary/50' : 'bg-border',
                                                )}
                                                aria-hidden="true"
                                            />
                                        )}
                                    </li>
                                );
                            })}
                        </ol>
                    </div>

                    <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                        <div className="min-h-0 flex-1 overflow-y-auto px-6 py-5">
                            {errors.general && (
                                <div
                                    role="alert"
                                    className="mb-4 flex items-start gap-2 rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
                                >
                                    <span>{errors.general}</span>
                                </div>
                            )}

                            {step === 1 ? (
                                <CompanyFields form={form} sources={sources} errors={errors} />
                            ) : (
                                <PicFields form={form} errors={errors} />
                            )}
                        </div>

                        <div className="flex items-center justify-between gap-2 border-t border-border bg-muted/20 px-6 py-4">
                            {step === 1 ? (
                                <>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={requestClose}
                                        disabled={checking}
                                    >
                                        {t('clients.create.cancel')}
                                    </Button>
                                    <Button type="button" onClick={nextStep} disabled={checking}>
                                        {checking ? (
                                            <LoaderCircle className="size-4 animate-spin" />
                                        ) : null}
                                        {checking
                                            ? t('clients.create.checking')
                                            : t('clients.create.next')}
                                        {!checking && <ChevronRight className="size-4" />}
                                    </Button>
                                </>
                            ) : (
                                <>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setStep(1)}
                                        disabled={form.processing}
                                    >
                                        <ChevronLeft className="size-4" />
                                        {t('clients.create.back')}
                                    </Button>
                                    <Button type="submit" disabled={form.processing}>
                                        {form.processing ? (
                                            <LoaderCircle className="size-4 animate-spin" />
                                        ) : (
                                            <Check className="size-4" />
                                        )}
                                        {form.processing
                                            ? t('clients.create.processing')
                                            : t('clients.create.submit')}
                                    </Button>
                                </>
                            )}
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={confirmClose}
                title={t('clients.create.discardTitle')}
                description={t('clients.create.discardDescription')}
                confirmLabel={t('clients.create.discardConfirm')}
                cancelLabel={t('clients.create.cancel')}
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
