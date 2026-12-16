import { Link } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { Button } from '@/Components/ui/Button';
import { Icon } from '@/Components/ui/Icon';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { useTranslation } from '@/hooks/useTranslation';
import { formatDateOnly } from '@/lib/format';
import { retentionStatusTone } from '@/lib/status';

/**
 * Daftar aktivitas retensi untuk halaman retensi, detail klien, dan detail proyek.
 */
export function RetentionList({
    activities = [],
    onEdit,
    onDelete,
    emptyLabel = null,
}) {
    const { t, locale } = useTranslation();

    if (activities.length === 0) {
        return emptyLabel ? (
            <p className="text-sm text-muted-foreground">{emptyLabel}</p>
        ) : null;
    }

    return (
        <div className="divide-y divide-border">
            {activities.map((activity) => (
                <div key={activity.id} className="py-4 first:pt-0 last:pb-0">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div className="flex min-w-0 items-start gap-3.5">
                            <span className="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg border border-border bg-muted text-muted-foreground">
                                <Icon name="life-buoy" size={16} />
                            </span>
                            <div className="min-w-0 space-y-2">
                                <div className="flex flex-wrap items-center gap-2">
                                    <StatusBadge
                                        tone={
                                            retentionStatusTone[activity.status] || 'secondary'
                                        }
                                    >
                                        {activity.status_label}
                                    </StatusBadge>
                                    <span className="inline-flex items-center rounded-full border border-border px-2.5 py-0.5 font-mono text-[10px] font-semibold uppercase tracking-[0.08em] text-muted-foreground">
                                        {activity.activity_type_label}
                                    </span>
                                    {activity.is_overdue && (
                                        <StatusBadge tone="danger">
                                            {t('retentions.card.overdue')}
                                        </StatusBadge>
                                    )}
                                    {activity.is_due_today && (
                                        <StatusBadge tone="warning">
                                            {t('retentions.card.dueToday')}
                                        </StatusBadge>
                                    )}
                                </div>

                                <p className="text-sm font-medium leading-snug text-foreground">
                                    {activity.title}
                                </p>

                                <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground">
                                    {activity.company?.show_url ? (
                                        <Link
                                            href={activity.company.show_url}
                                            className="font-medium text-foreground hover:text-primary-strong"
                                        >
                                            {activity.company.name}
                                        </Link>
                                    ) : (
                                        <span>{activity.company?.name || '-'}</span>
                                    )}
                                    <span>·</span>
                                    {activity.project?.show_url ? (
                                        <Link
                                            href={activity.project.show_url}
                                            className="hover:text-foreground"
                                        >
                                            {activity.project.name}
                                        </Link>
                                    ) : (
                                        <span>{t('retentions.card.noProject')}</span>
                                    )}
                                </div>

                                {activity.notes && (
                                    <p className="max-w-2xl whitespace-pre-line text-sm leading-relaxed text-muted-foreground">
                                        {activity.notes}
                                    </p>
                                )}

                                <div className="flex flex-wrap items-center gap-x-4 gap-y-1 font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                    <span>{formatDateOnly(activity.activity_date, locale)}</span>
                                    {activity.next_follow_up_at && (
                                        <span>
                                            {t('retentions.card.nextFollowUp')}:{' '}
                                            {formatDateOnly(activity.next_follow_up_at, locale)}
                                        </span>
                                    )}
                                    {activity.handled_by && (
                                        <span>
                                            {t('retentions.card.handledBy')}: {activity.handled_by}
                                        </span>
                                    )}
                                </div>
                            </div>
                        </div>

                        {(onEdit || onDelete) && (
                            <div className="flex shrink-0 gap-1 sm:pl-2">
                                {onEdit && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        onClick={() => onEdit(activity)}
                                        aria-label={t('retentions.card.edit')}
                                    >
                                        <Pencil className="size-3.5" />
                                    </Button>
                                )}
                                {onDelete && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        onClick={() => onDelete(activity)}
                                        aria-label={t('retentions.card.delete')}
                                    >
                                        <Trash2 className="size-3.5" />
                                    </Button>
                                )}
                            </div>
                        )}
                    </div>
                </div>
            ))}
        </div>
    );
}
