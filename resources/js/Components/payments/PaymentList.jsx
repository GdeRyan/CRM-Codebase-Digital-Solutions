import { Link } from '@inertiajs/react';
import { Check, FileText, Pencil, Trash2, X } from 'lucide-react';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { useTranslation } from '@/hooks/useTranslation';
import { formatCurrency, formatDate } from '@/lib/format';
import { paymentVerificationTone } from '@/lib/status';

/**
 * Daftar pembayaran yang dipakai di halaman pembayaran dan detail kontrak.
 */
export function PaymentList({ payments = [], onEdit, onVerify, onReject, onDelete }) {
    const { t, locale } = useTranslation();

    return (
        <div className="divide-y divide-border">
            {payments.map((payment) => (
                <div key={payment.id} className="py-4 first:pt-0 last:pb-0">
                    <div className="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                        <div className="min-w-0 space-y-2">
                            <div className="flex flex-wrap items-center gap-2">
                                <Badge variant="outline">{payment.payment_type_label}</Badge>
                                <StatusBadge
                                    tone={
                                        paymentVerificationTone[payment.verification_status] ||
                                        'secondary'
                                    }
                                >
                                    {payment.verification_status_label}
                                </StatusBadge>
                                {payment.milestone && (
                                    <Badge variant="secondary">
                                        {payment.milestone.sequence_no}. {payment.milestone.title}
                                    </Badge>
                                )}
                            </div>

                            <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                                {payment.contract && (
                                    <Link
                                        href={payment.contract.show_url}
                                        className="font-medium text-foreground hover:text-primary-strong"
                                    >
                                        {payment.contract.contract_number}
                                    </Link>
                                )}
                                {payment.contract?.project_name && (
                                    <span className="text-xs text-muted-foreground">
                                        {payment.contract.project_name}
                                        {payment.contract.company_name
                                            ? ` · ${payment.contract.company_name}`
                                            : ''}
                                    </span>
                                )}
                            </div>

                            <p className="font-mono text-lg font-semibold tracking-tight text-foreground">
                                {formatCurrency(payment.amount)}
                            </p>

                            <div className="flex flex-wrap items-center gap-x-4 gap-y-1 font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                {payment.proof_file_url ? (
                                    <a
                                        href={payment.proof_file_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-1 text-primary-strong hover:underline"
                                    >
                                        <FileText className="size-3.5" />
                                        {t('payments.card.viewProof')}
                                    </a>
                                ) : (
                                    <span>{t('payments.card.noProof')}</span>
                                )}
                                {payment.paid_at && (
                                    <span>
                                        {t('payments.card.paidAt')}:{' '}
                                        {formatDate(payment.paid_at, locale)}
                                    </span>
                                )}
                            </div>
                        </div>

                        <div className="flex shrink-0 flex-wrap items-center gap-1.5">
                            {payment.verification_status === 'pending' && (
                                <>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        disabled={!payment.proof_file_url}
                                        title={
                                            !payment.proof_file_url
                                                ? t('payments.card.verifyDisabledHint')
                                                : undefined
                                        }
                                        onClick={() => onVerify?.(payment)}
                                    >
                                        <Check className="size-3.5" />
                                        {t('payments.card.verify')}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => onReject?.(payment)}
                                    >
                                        <X className="size-3.5" />
                                        {t('payments.card.reject')}
                                    </Button>
                                </>
                            )}
                            {onEdit && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={() => onEdit(payment)}
                                >
                                    <Pencil className="size-3.5" />
                                    {t('payments.card.edit')}
                                </Button>
                            )}
                            {onDelete && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    onClick={() => onDelete(payment)}
                                    aria-label={t('payments.card.delete')}
                                >
                                    <Trash2 className="size-3.5" />
                                </Button>
                            )}
                        </div>
                    </div>
                </div>
            ))}
        </div>
    );
}
