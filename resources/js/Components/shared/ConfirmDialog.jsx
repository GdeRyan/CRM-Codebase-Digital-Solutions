import { CircleAlert } from 'lucide-react';
import { Button } from '@/Components/ui/Button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/Dialog';
import { useTranslation } from '@/hooks/useTranslation';

/**
 * Dialog konfirmasi aksi menggunakan komponen Dialog shadcn/ui.
 */
export function ConfirmDialog({
    open,
    title,
    description,
    confirmLabel = 'Hapus',
    cancelLabel = 'Batal',
    confirmVariant = 'destructive',
    processing = false,
    onConfirm,
    onCancel,
}) {
    const { t } = useTranslation();

    function handleOpenChange(value) {
        if (!value && !processing) {
            onCancel?.();
        }
    }

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            <DialogContent
                showCloseButton={false}
                className="max-w-md gap-0 p-0"
                closeLabel={t('common.close')}
            >
                <DialogHeader className="gap-3 p-6 pb-4">
                    <span className="flex size-10 items-center justify-center rounded-lg border border-primary/30 bg-primary/10 text-primary-strong">
                        <CircleAlert className="size-5" />
                    </span>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>
                <DialogFooter className="border-t border-border bg-muted/30 px-6 py-4">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={onCancel}
                        disabled={processing}
                    >
                        {cancelLabel}
                    </Button>
                    <Button
                        type="button"
                        variant={confirmVariant}
                        onClick={onConfirm}
                        disabled={processing}
                    >
                        {processing ? t('common.loading') : confirmLabel}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
