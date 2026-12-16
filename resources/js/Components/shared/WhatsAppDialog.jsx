import { useEffect, useMemo, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { MessageCircle, Send } from 'lucide-react';
import { Button } from '@/Components/ui/Button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/Dialog';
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
import {
    buildWhatsAppUrl,
    normalizeWhatsAppPhone,
    renderWhatsAppMessage,
} from '@/lib/whatsapp';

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
 * Dialog pemilihan template pesan lalu membuka WhatsApp otomatis.
 */
export function WhatsAppDialog({
    open,
    onClose,
    recipient = {},
    context = {},
    defaultCategory = 'general',
}) {
    const { t } = useTranslation();
    const page = usePage();
    const templates = page.props.whatsAppTemplates || [];
    const authName = page.props.auth?.user?.name || '';
    const contextKey = JSON.stringify(context);
    const [templateId, setTemplateId] = useState('custom');
    const [message, setMessage] = useState('');

    const mergedContext = useMemo(
        () => ({
            user: authName,
            pic: recipient.name || '',
            ...context,
        }),
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [authName, recipient.name, contextKey],
    );

    useEffect(() => {
        if (!open) {
            return;
        }

        const preferred =
            templates.find((template) => template.category === defaultCategory) ||
            templates[0] ||
            null;

        setTemplateId(preferred ? String(preferred.id) : 'custom');
        setMessage(renderWhatsAppMessage(preferred?.message || '', mergedContext));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, contextKey, defaultCategory, templates.length]);

    const selectedTemplate = templates.find(
        (template) => String(template.id) === String(templateId),
    );
    const normalizedPhone = normalizeWhatsAppPhone(recipient.phone);
    const preview = renderWhatsAppMessage(selectedTemplate?.message || '', mergedContext);
    const waUrl = normalizedPhone ? buildWhatsAppUrl(normalizedPhone, message) : null;

    function handleTemplateChange(value) {
        setTemplateId(value);

        if (value === 'custom') {
            return;
        }

        const template = templates.find((item) => String(item.id) === String(value));

        if (template) {
            setMessage(renderWhatsAppMessage(template.message, mergedContext));
        }
    }

    function useTemplatePreview() {
        if (preview) {
            setMessage(preview);
        }
    }

    return (
        <Dialog
            open={open}
            onOpenChange={(value) => {
                if (!value) {
                    onClose();
                }
            }}
        >
            <DialogContent
                closeLabel={t('common.close')}
                className="flex max-h-[92dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-xl"
            >
                <DialogHeader className="border-b border-border px-6 py-5 pr-14 text-left">
                    <DialogTitle className="flex items-center gap-2">
                        <MessageCircle className="size-5 text-primary-strong" />
                        {t('whatsapp.dialogTitle')}
                    </DialogTitle>
                    <DialogDescription>{t('whatsapp.dialogSubtitle')}</DialogDescription>
                </DialogHeader>

                <div className="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
                    <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border bg-muted/30 px-3.5 py-3">
                        <div className="min-w-0">
                            <p className="truncate text-sm font-medium text-foreground">
                                {recipient.name || '-'}
                            </p>
                            {context.company && (
                                <p className="truncate text-xs text-muted-foreground">
                                    {context.company}
                                </p>
                            )}
                        </div>
                        <span className="font-mono text-xs text-muted-foreground">
                            {recipient.phone || t('whatsapp.noPhone')}
                        </span>
                    </div>

                    {!normalizedPhone && (
                        <p className="rounded-lg border border-destructive/30 bg-destructive/10 px-3 py-2 text-xs leading-relaxed text-destructive">
                            {t('whatsapp.noPhoneHint')}
                        </p>
                    )}

                    <div className="space-y-2">
                        <Label htmlFor="whatsapp-template">{t('whatsapp.template')}</Label>
                        <Select value={templateId} onValueChange={handleTemplateChange}>
                            <SelectTrigger id="whatsapp-template">
                                <SelectValue placeholder={t('whatsapp.selectTemplate')} />
                            </SelectTrigger>
                            <SelectContent>
                                {templates.map((template) => (
                                    <SelectItem key={template.id} value={String(template.id)}>
                                        {template.name}
                                    </SelectItem>
                                ))}
                                <SelectItem value="custom">{t('whatsapp.customTemplate')}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="space-y-2">
                        <div className="flex items-center justify-between gap-2">
                            <Label htmlFor="whatsapp-message">{t('whatsapp.message')}</Label>
                            {selectedTemplate && (
                                <button
                                    type="button"
                                    onClick={useTemplatePreview}
                                    className="text-xs font-medium text-primary-strong hover:underline"
                                >
                                    {t('whatsapp.resetTemplate')}
                                </button>
                            )}
                        </div>
                        <Textarea
                            id="whatsapp-message"
                            rows={7}
                            value={message}
                            onChange={(event) => setMessage(event.target.value)}
                            placeholder={t('whatsapp.messagePlaceholder')}
                        />
                        <p className="text-[11px] leading-relaxed text-muted-foreground">
                            {t('whatsapp.placeholdersHint')}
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
                </div>

                <DialogFooter className="border-t border-border bg-muted/20 px-6 py-4">
                    <Button type="button" variant="outline" onClick={onClose}>
                        {t('whatsapp.cancel')}
                    </Button>
                    {waUrl ? (
                        <Button asChild>
                            <a href={waUrl} target="_blank" rel="noreferrer" onClick={onClose}>
                                <Send className="size-4" />
                                {t('whatsapp.open')}
                            </a>
                        </Button>
                    ) : (
                        <Button type="button" disabled>
                            <Send className="size-4" />
                            {t('whatsapp.open')}
                        </Button>
                    )}
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
