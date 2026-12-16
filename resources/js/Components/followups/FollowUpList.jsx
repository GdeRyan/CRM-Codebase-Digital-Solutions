import { Link } from '@inertiajs/react';
import { MessageCircle, Pencil, Trash2 } from 'lucide-react';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { useTranslation } from '@/hooks/useTranslation';
import { formatDate } from '@/lib/format';
import { followUpStatusTone } from '@/lib/followUp';

/**
 * Daftar follow-up yang dipakai di detail klien dan detail proyek.
 */
export function FollowUpList({ followUps = [], onEdit, onDelete, onWhatsApp }) {
    const { t, locale } = useTranslation();

    return (
        <div className="divide-y divide-border">
            {followUps.map((followUp) => (
                <div key={followUp.id} className="py-4 first:pt-0 last:pb-0">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div className="min-w-0 space-y-2">
                            <div className="flex flex-wrap items-center gap-2">
                                <Badge variant="secondary">
                                    {t('followUps.card.stage', { stage: followUp.stage_no })}
                                </Badge>
                                <StatusBadge
                                    tone={followUpStatusTone[followUp.status] || 'secondary'}
                                >
                                    {followUp.status_label}
                                </StatusBadge>
                                <Badge variant="outline">{followUp.topic_type_label}</Badge>
                                <Badge variant="outline">{followUp.trigger_mode_label}</Badge>
                                {followUp.is_project_updated && (
                                    <Badge variant="info">
                                        {t('followUps.card.projectUpdated')}
                                    </Badge>
                                )}
                            </div>

                            <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                                {followUp.company_url ? (
                                    <Link
                                        href={followUp.company_url}
                                        className="font-medium text-foreground hover:text-primary-strong"
                                    >
                                        {followUp.company?.name}
                                    </Link>
                                ) : (
                                    <span className="font-medium text-foreground">
                                        {followUp.company?.name}
                                    </span>
                                )}
                                {followUp.project ? (
                                    <Link
                                        href={followUp.project.show_url}
                                        className="text-xs text-muted-foreground hover:text-foreground"
                                    >
                                        {followUp.project.name}
                                    </Link>
                                ) : (
                                    <span className="text-xs text-muted-foreground">
                                        {t('followUps.card.noProject')}
                                    </span>
                                )}
                            </div>

                            {followUp.summary_notes && (
                                <p className="max-w-2xl text-sm leading-relaxed text-muted-foreground">
                                    {followUp.summary_notes}
                                </p>
                            )}

                            <div className="flex flex-wrap items-center gap-x-4 gap-y-1 font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                <span>{formatDate(followUp.scheduled_at, locale)}</span>
                                {followUp.pic && (
                                    <span>
                                        {followUp.pic.name}
                                        {followUp.pic.phone ? ` · ${followUp.pic.phone}` : ''}
                                    </span>
                                )}
                                {followUp.handled_by && (
                                    <span>
                                        {t('followUps.card.handledBy')}: {followUp.handled_by}
                                    </span>
                                )}
                                {followUp.next_follow_up_at && (
                                    <span>
                                        {t('followUps.card.nextFollowUp')}:{' '}
                                        {formatDate(followUp.next_follow_up_at, locale)}
                                    </span>
                                )}
                            </div>
                        </div>

                        {(onEdit || onDelete || onWhatsApp) && (
                            <div className="flex shrink-0 gap-1">
                                {onWhatsApp && followUp.pic?.phone && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        onClick={() => onWhatsApp(followUp)}
                                        aria-label={t('whatsapp.send')}
                                        title={t('whatsapp.send')}
                                    >
                                        <MessageCircle className="size-3.5" />
                                    </Button>
                                )}
                                {onEdit && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        onClick={() => onEdit(followUp)}
                                        aria-label={t('followUps.card.edit')}
                                    >
                                        <Pencil className="size-3.5" />
                                    </Button>
                                )}
                                {onDelete && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        onClick={() => onDelete(followUp)}
                                        aria-label={t('followUps.card.delete')}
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
