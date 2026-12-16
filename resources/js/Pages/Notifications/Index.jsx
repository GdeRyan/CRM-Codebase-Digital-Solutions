import { Head, Link } from '@inertiajs/react';
import { Bell, FileText, FolderKanban, LifeBuoy, MessageCircle, Wallet } from 'lucide-react';
import { AppLayout } from '@/Layouts/AppLayout';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { Card } from '@/Components/ui/Card';
import { EmptyState } from '@/Components/shared/EmptyState';
import { PageHeader } from '@/Components/shared/PageHeader';
import { StatCard } from '@/Components/shared/StatCard';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { useTranslation } from '@/hooks/useTranslation';
import { formatDate, formatNumber } from '@/lib/format';

const typeIcons = {
    follow_up: MessageCircle,
    proposal: FileText,
    contract: FolderKanban,
    payment: Wallet,
    deadline: Bell,
    retention: LifeBuoy,
};

const severityTone = {
    danger: 'danger',
    warning: 'warning',
    info: 'info',
};

export default function NotificationsIndex({ notifications = [], summary = {} }) {
    const { t, locale } = useTranslation();

    return (
        <AppLayout>
            <Head title={t('notifications.title')} />

            <PageHeader
                title={t('notifications.title')}
                description={t('notifications.subtitle')}
            />

            <div className="mb-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label={t('notifications.summary.total')}
                    value={formatNumber(summary.total ?? notifications.length)}
                    icon="bell"
                    tone="primary"
                />
                <StatCard
                    label={t('notifications.summary.danger')}
                    value={formatNumber(summary.danger ?? 0)}
                    icon="triangle-alert"
                />
                <StatCard
                    label={t('notifications.summary.warning')}
                    value={formatNumber(summary.warning ?? 0)}
                    icon="clock"
                />
                <StatCard
                    label={t('notifications.summary.info')}
                    value={formatNumber(summary.info ?? 0)}
                    icon="info"
                />
            </div>

            {notifications.length === 0 ? (
                <EmptyState
                    icon="bell"
                    title={t('notifications.emptyTitle')}
                    description={t('notifications.emptyDescription')}
                />
            ) : (
                <Card className="gap-0">
                    <div className="divide-y divide-border">
                        {notifications.map((item) => {
                            const TypeIcon = typeIcons[item.type] || Bell;

                            return (
                                <div
                                    key={item.key}
                                    className="flex flex-col gap-3 p-5 sm:flex-row sm:items-start sm:justify-between"
                                >
                                    <div className="flex min-w-0 items-start gap-3.5">
                                        <span className="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg border border-border bg-muted text-muted-foreground">
                                            <TypeIcon className="size-4" />
                                        </span>
                                        <div className="min-w-0 space-y-1.5">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <Badge variant="outline">
                                                    {t(`notifications.types.${item.type}`)}
                                                </Badge>
                                                <StatusBadge
                                                    tone={severityTone[item.severity] || 'info'}
                                                >
                                                    {t(`notifications.severity.${item.severity}`)}
                                                </StatusBadge>
                                                {item.due_at && (
                                                    <span className="font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                                        {formatDate(item.due_at, locale)}
                                                    </span>
                                                )}
                                            </div>
                                            <p className="text-sm font-medium leading-snug text-foreground">
                                                {item.title}
                                            </p>
                                            {item.description && (
                                                <p className="text-xs leading-relaxed text-muted-foreground">
                                                    {item.description}
                                                </p>
                                            )}
                                        </div>
                                    </div>

                                    <Button asChild variant="outline" size="sm" className="shrink-0">
                                        <Link href={item.url}>
                                            {t('notifications.viewAction')}
                                        </Link>
                                    </Button>
                                </div>
                            );
                        })}
                    </div>
                </Card>
            )}
        </AppLayout>
    );
}
