import { Head, Link, usePage } from '@inertiajs/react';
import { FolderKanban, Plus } from 'lucide-react';
import { AppLayout } from '@/Layouts/AppLayout';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/Card';
import { Icon } from '@/Components/ui/Icon';
import { Separator } from '@/Components/ui/Separator';
import { EmptyState } from '@/Components/shared/EmptyState';
import { PageHeader } from '@/Components/shared/PageHeader';
import { StatCard } from '@/Components/shared/StatCard';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { useTranslation } from '@/hooks/useTranslation';
import { formatCurrency, formatDate, formatDateOnly, formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

function FollowUpPanel({ items, title, subtitle, emptyTitle, href, overdue = false }) {
    const { t, locale } = useTranslation();

    return (
        <Card>
            <CardHeader className="flex-row items-start justify-between gap-3 border-b border-border">
                <div>
                    <CardTitle>{title}</CardTitle>
                    <CardDescription>{subtitle}</CardDescription>
                </div>
                <Button asChild variant="ghost" size="sm">
                    <Link href={href}>{t('common.viewAll')}</Link>
                </Button>
            </CardHeader>
            <CardContent className="pt-5">
                {items.length === 0 ? (
                    <EmptyState icon="calendar-check" title={emptyTitle} description={subtitle} />
                ) : (
                    <div className="divide-y divide-border">
                        {items.map((item) => (
                            <Link
                                key={item.id}
                                href={item.company_url || '/'}
                                className="block py-3.5 first:pt-0 last:pb-0 transition-colors hover:text-primary-strong"
                            >
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-sm font-medium text-foreground">
                                        {item.company?.name}
                                    </span>
                                    <StatusBadge tone="warning">{item.topic_type_label}</StatusBadge>
                                    {overdue && (
                                        <StatusBadge tone="danger">
                                            {t('dashboard.followUps.overdueBadge')}
                                        </StatusBadge>
                                    )}
                                </div>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {item.project?.name || t('followUps.card.noProject')}
                                    {item.pic ? ` · ${item.pic.name}` : ''}
                                </p>
                                <div className="mt-2 flex flex-wrap items-center gap-2 font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                    <Icon name="calendar-clock" size={13} />
                                    <span>{formatDate(item.scheduled_at, locale)}</span>
                                    <span>· {item.trigger_mode_label}</span>
                                </div>
                            </Link>
                        ))}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

export default function Dashboard({
    stats = {},
    analytics = {},
    sourceAnalysis = [],
    companyStatuses = [],
    followUpsToday = [],
    followUpsOverdue = [],
    retentionSummary = {},
    retentionFollowUps = [],
    activity = [],
}) {
    const { t, locale } = useTranslation();
    const { routes } = usePage().props;
    const totalCompanies = companyStatuses.reduce((total, item) => total + item.count, 0);

    return (
        <AppLayout>
            <Head title={t('dashboard.title')} />

            <PageHeader
                title={t('dashboard.title')}
                description={t('dashboard.subtitle')}
                actions={
                    <>
                        <Button asChild variant="outline">
                            <Link href={routes?.projects?.index || '/projects'}>
                                <FolderKanban className="size-4" />
                                {t('dashboard.addProject')}
                            </Link>
                        </Button>
                        <Button asChild>
                            <Link href={routes?.clients?.create || '/clients/create'}>
                                <Plus className="size-4" />
                                {t('dashboard.addClient')}
                            </Link>
                        </Button>
                    </>
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label={t('dashboard.stats.companies')}
                    value={formatNumber(stats.companies)}
                    icon="building-2"
                    href={routes?.clients?.index}
                />
                <StatCard
                    label={t('dashboard.stats.projects')}
                    value={formatNumber(stats.projects)}
                    icon="folder-kanban"
                    href={routes?.projects?.index}
                />
                <StatCard
                    label={t('dashboard.stats.activeProjects')}
                    value={formatNumber(stats.active_projects)}
                    icon="layers"
                    href={routes?.projects?.index}
                />
                <StatCard
                    label={t('dashboard.stats.newCompanies')}
                    value={formatNumber(stats.new_companies_this_month)}
                    icon="building-2"
                    href={routes?.clients?.index}
                />
            </div>

            <div className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label={t('dashboard.analytics.pipelineValue')}
                    value={formatCurrency(analytics.pipeline_value)}
                    hint={t('dashboard.analytics.pipelineValueHint')}
                    icon="layers"
                    tone="primary"
                />
                <StatCard
                    label={t('dashboard.analytics.predicted')}
                    value={formatCurrency(analytics.weighted_pipeline_value)}
                    hint={t('dashboard.analytics.predictedHint')}
                    icon="trending-up"
                />
                <StatCard
                    label={t('dashboard.analytics.winRate')}
                    value={`${formatNumber(analytics.win_rate ?? 0)}%`}
                    hint={t('dashboard.analytics.winRateHint', {
                        deals: analytics.deals_total ?? 0,
                        decided: (analytics.deals_total ?? 0) + (analytics.lost_total ?? 0),
                    })}
                    icon="handshake"
                />
                <StatCard
                    label={t('dashboard.analytics.contractValue')}
                    value={formatCurrency(analytics.active_contract_value)}
                    hint={t('dashboard.analytics.contractValueHint')}
                    icon="wallet"
                />
            </div>

            <div className="mt-4 grid gap-4 xl:grid-cols-[1.35fr_0.65fr]">
                <Card>
                    <CardHeader className="flex-row items-start justify-between gap-4 border-b border-border">
                        <div>
                            <CardTitle>{t('dashboard.status.title')}</CardTitle>
                            <CardDescription>{t('dashboard.status.subtitle')}</CardDescription>
                        </div>
                        <div className="text-right">
                            <p className="font-mono text-2xl font-semibold tracking-tight text-foreground">
                                {formatNumber(totalCompanies)}
                            </p>
                            <p className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                {t('dashboard.stats.companies')}
                            </p>
                        </div>
                    </CardHeader>
                    <CardContent className="pt-5">
                        {companyStatuses.length === 0 ? (
                            <EmptyState
                                icon="inbox"
                                title={t('dashboard.status.empty')}
                                description={t('dashboard.status.subtitle')}
                            />
                        ) : (
                            <div className="space-y-4">
                                {companyStatuses.map((item) => (
                                    <div key={item.status} className="space-y-2">
                                        <div className="flex items-center justify-between gap-3 text-sm">
                                            <span className="font-medium text-foreground">
                                                {item.label}
                                            </span>
                                            <span className="font-mono text-xs text-muted-foreground">
                                                {formatNumber(item.count)}
                                            </span>
                                        </div>
                                        <div className="h-1.5 overflow-hidden rounded-full bg-muted">
                                            <div
                                                className="h-full rounded-full bg-primary transition-[width] duration-500"
                                                style={{
                                                    width: `${totalCompanies > 0 ? (item.count / totalCompanies) * 100 : 0}%`,
                                                }}
                                            />
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="border-b border-border">
                        <CardTitle>{t('dashboard.monthly.title')}</CardTitle>
                        <CardDescription>{t('dashboard.monthly.subtitle')}</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4 pt-5">
                        <div className="flex items-center justify-between gap-4">
                            <div>
                                <p className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                    {t('dashboard.stats.deal')}
                                </p>
                                <p className="mt-2 font-mono text-3xl font-semibold tracking-tight text-foreground">
                                    {formatNumber(stats.deal_this_month)}
                                </p>
                            </div>
                            <span className="flex size-10 items-center justify-center rounded-lg border border-primary/30 bg-primary/10 text-primary-strong">
                                <Icon name="handshake" size={18} />
                            </span>
                        </div>
                        <Separator />
                        <div className="flex items-center justify-between gap-4">
                            <div>
                                <p className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                    {t('dashboard.stats.lost')}
                                </p>
                                <p className="mt-2 font-mono text-3xl font-semibold tracking-tight text-foreground">
                                    {formatNumber(stats.lost_this_month)}
                                </p>
                            </div>
                            <span className="flex size-10 items-center justify-center rounded-lg border border-border bg-muted text-muted-foreground">
                                <Icon name="trending-down" size={18} />
                            </span>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <Card className="mt-4">
                <CardHeader className="border-b border-border">
                    <CardTitle>{t('dashboard.source.title')}</CardTitle>
                    <CardDescription>{t('dashboard.source.subtitle')}</CardDescription>
                </CardHeader>
                <CardContent className="pt-5">
                    {sourceAnalysis.length === 0 ? (
                        <EmptyState icon="inbox" title={t('dashboard.source.empty')} />
                    ) : (
                        <div className="overflow-x-auto">
                            <div className="min-w-[560px] space-y-1">
                                <div className="grid grid-cols-[minmax(0,1fr)_80px_80px_160px] gap-3 px-2 pb-2 font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                    <span>{t('dashboard.source.source')}</span>
                                    <span className="text-right">{t('dashboard.source.clients')}</span>
                                    <span className="text-right">{t('dashboard.source.deals')}</span>
                                    <span className="text-right">{t('dashboard.source.value')}</span>
                                </div>
                                <div className="divide-y divide-border rounded-lg border border-border">
                                    {sourceAnalysis.map((source) => (
                                        <div
                                            key={source.id}
                                            className="grid grid-cols-[minmax(0,1fr)_80px_80px_160px] items-center gap-3 px-3 py-3 text-sm"
                                        >
                                            <span className="truncate font-medium text-foreground">
                                                {source.name}
                                            </span>
                                            <span className="text-right font-mono text-xs text-muted-foreground">
                                                {formatNumber(source.companies_count)}
                                            </span>
                                            <span className="text-right font-mono text-xs text-muted-foreground">
                                                {formatNumber(source.deal_count)}
                                            </span>
                                            <span className="text-right font-mono text-xs font-medium text-foreground">
                                                {formatCurrency(source.contract_value)}
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>
                    )}
                </CardContent>
            </Card>

            <Card className="mt-4">
                <CardHeader className="flex-row items-start justify-between gap-4 border-b border-border">
                    <div>
                        <CardTitle>{t('dashboard.retention.title')}</CardTitle>
                        <CardDescription>{t('dashboard.retention.subtitle')}</CardDescription>
                    </div>
                    <Button asChild variant="ghost" size="sm">
                        <Link href={routes?.retentions?.index || '/retentions'}>
                            {t('dashboard.retention.viewAll')}
                        </Link>
                    </Button>
                </CardHeader>
                <CardContent className="grid gap-5 pt-5 lg:grid-cols-[320px_minmax(0,1fr)]">
                    <div className="grid grid-cols-2 gap-3">
                        <div className="rounded-lg border border-border bg-muted/20 p-3.5">
                            <p className="font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                {t('dashboard.retention.clients')}
                            </p>
                            <p className="mt-1.5 font-mono text-2xl font-semibold tracking-tight text-foreground">
                                {formatNumber(retentionSummary.clients ?? 0)}
                            </p>
                        </div>
                        <div className="rounded-lg border border-border bg-muted/20 p-3.5">
                            <p className="font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                {t('dashboard.retention.projects')}
                            </p>
                            <p className="mt-1.5 font-mono text-2xl font-semibold tracking-tight text-foreground">
                                {formatNumber(retentionSummary.projects ?? 0)}
                            </p>
                        </div>
                        <div className="rounded-lg border border-border bg-muted/20 p-3.5">
                            <p className="font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                {t('dashboard.retention.followUps')}
                            </p>
                            <p className="mt-1.5 font-mono text-2xl font-semibold tracking-tight text-foreground">
                                {formatNumber(retentionSummary.follow_ups ?? 0)}
                            </p>
                        </div>
                        <div className="rounded-lg border border-border bg-muted/20 p-3.5">
                            <p className="font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                {t('dashboard.retention.overdue')}
                            </p>
                            <p
                                className={cn(
                                    'mt-1.5 font-mono text-2xl font-semibold tracking-tight',
                                    (retentionSummary.overdue ?? 0) > 0
                                        ? 'text-destructive'
                                        : 'text-foreground',
                                )}
                            >
                                {formatNumber(retentionSummary.overdue ?? 0)}
                            </p>
                        </div>
                    </div>

                    <div className="min-w-0">
                        <p className="font-mono text-[10px] font-medium uppercase tracking-[0.12em] text-muted-foreground">
                            {t('dashboard.retention.upcomingTitle')}
                        </p>
                        {retentionFollowUps.length === 0 ? (
                            <EmptyState
                                icon="life-buoy"
                                title={t('dashboard.retention.empty')}
                            />
                        ) : (
                            <div className="mt-2 divide-y divide-border">
                                {retentionFollowUps.map((activity) => (
                                    <Link
                                        key={activity.id}
                                        href={`${routes?.retentions?.index || '/retentions'}?tab=follow_up&company_id=${activity.company_id}`}
                                        className="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0"
                                    >
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <Badge variant="outline">
                                                    {activity.activity_type_label}
                                                </Badge>
                                                {activity.is_overdue && (
                                                    <StatusBadge tone="danger">
                                                        {t('dashboard.retention.dueBadge')}
                                                    </StatusBadge>
                                                )}
                                                <span className="truncate text-sm font-medium text-foreground">
                                                    {activity.title}
                                                </span>
                                            </div>
                                            <p className="mt-1 truncate text-xs text-muted-foreground">
                                                {activity.company?.name}
                                                {' · '}
                                                {activity.project?.name ||
                                                    t('retentions.card.noProject')}
                                            </p>
                                        </div>
                                        <span className="shrink-0 font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                            {formatDateOnly(activity.next_follow_up_at, locale)}
                                        </span>
                                    </Link>
                                ))}
                            </div>
                        )}
                    </div>
                </CardContent>
            </Card>

            <div className="mt-4 grid gap-4 xl:grid-cols-2">
                <FollowUpPanel
                    items={followUpsToday}
                    title={t('dashboard.followUps.todayTitle')}
                    subtitle={t('dashboard.followUps.todaySubtitle')}
                    emptyTitle={t('dashboard.followUps.todayEmpty')}
                    href={`${routes?.followUps?.index || '/follow-ups'}?tab=today`}
                />
                <FollowUpPanel
                    items={followUpsOverdue}
                    title={t('dashboard.followUps.overdueTitle')}
                    subtitle={t('dashboard.followUps.overdueSubtitle')}
                    emptyTitle={t('dashboard.followUps.overdueEmpty')}
                    href={`${routes?.followUps?.index || '/follow-ups'}?tab=overdue`}
                    overdue
                />
            </div>

            <Card className="mt-4">
                <CardHeader className="border-b border-border">
                    <CardTitle>{t('dashboard.activity.title')}</CardTitle>
                    <CardDescription>{t('dashboard.activity.subtitle')}</CardDescription>
                </CardHeader>
                <CardContent className="pt-5">
                    {activity.length === 0 ? (
                        <EmptyState
                            icon="history"
                            title={t('dashboard.activity.empty')}
                            description={t('dashboard.activity.subtitle')}
                        />
                    ) : (
                        <div className="divide-y divide-border">
                            {activity.map((item, index) => (
                                <div
                                    key={`${item.type}-${index}`}
                                    className="flex items-start gap-3.5 py-3.5 first:pt-0 last:pb-0"
                                >
                                    <span className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg border border-border bg-muted text-muted-foreground">
                                        <Icon
                                            name={
                                                item.type === 'project_created'
                                                    ? 'folder-kanban'
                                                    : 'building-2'
                                            }
                                            size={15}
                                        />
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge
                                                variant={
                                                    item.type === 'project_created' ? 'info' : 'secondary'
                                                }
                                            >
                                                {item.type === 'project_created'
                                                    ? t('dashboard.activity.projectCreated')
                                                    : t('dashboard.activity.companyStatus')}
                                            </Badge>
                                            <span className="font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                                {formatDate(item.at, locale)}
                                            </span>
                                        </div>
                                        <p className="mt-1.5 truncate text-sm font-medium text-foreground">
                                            {item.title}
                                        </p>
                                        {item.description && (
                                            <p className="mt-0.5 text-xs text-muted-foreground">
                                                {item.description}
                                            </p>
                                        )}
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {[item.company, item.project]
                                                .filter(Boolean)
                                                .join(' · ') || '-'}
                                            {item.user
                                                ? ` ${t('dashboard.activity.by')} ${item.user}`
                                                : ''}
                                        </p>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>
        </AppLayout>
    );
}
