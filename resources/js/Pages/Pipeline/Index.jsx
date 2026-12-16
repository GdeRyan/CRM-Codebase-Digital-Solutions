import { useEffect, useMemo, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowRightLeft, Building2, Plus, RotateCcw, Search } from 'lucide-react';
import { AppLayout } from '@/Layouts/AppLayout';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { Card } from '@/Components/ui/Card';
import { Input } from '@/Components/ui/Input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/Select';
import { PageHeader } from '@/Components/shared/PageHeader';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { StatusChangeDialog } from '@/Components/clients/StatusChangeDialog';
import { useTranslation } from '@/hooks/useTranslation';
import { companyStatusTone } from '@/lib/status';

export default function PipelineIndex({
    companies = [],
    filters = {},
    statuses = [],
    sources = [],
}) {
    const { routes } = usePage().props;
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.q || '');
    const [dialogCompany, setDialogCompany] = useState(null);

    useEffect(() => {
        const timer = setTimeout(() => {
            if (search === (filters.q || '')) {
                return;
            }

            router.get(
                routes.pipeline,
                {
                    q: search || undefined,
                    source_id: filters.source_id || undefined,
                },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);

        return () => clearTimeout(timer);
    }, [search, filters.q, filters.source_id, routes.pipeline]);

    const grouped = useMemo(() => {
        return statuses.reduce((result, status) => {
            result[status.value] = companies.filter((company) => company.status === status.value);
            return result;
        }, {});
    }, [companies, statuses]);

    function applySource(value) {
        router.get(
            routes.pipeline,
            {
                q: search || undefined,
                source_id: value === 'all' ? undefined : value || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function resetFilters() {
        setSearch('');
        router.get(routes.pipeline, {}, { preserveState: true, preserveScroll: true, replace: true });
    }

    return (
        <AppLayout>
            <Head title={t('pipeline.title')} />

            <PageHeader
                title={t('pipeline.title')}
                description={t('pipeline.subtitle')}
                actions={
                    <Button asChild>
                        <Link href={routes?.clients?.create || '/clients/create'}>
                            <Plus className="size-4" />
                            {t('pipeline.addClient')}
                        </Link>
                    </Button>
                }
            />

            <div className="mb-4 grid gap-3 rounded-xl border border-border bg-card p-3 sm:grid-cols-[minmax(0,1fr)_200px_auto]">
                <div className="relative">
                    <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('pipeline.searchPlaceholder')}
                        className="pl-9"
                        aria-label={t('pipeline.searchPlaceholder')}
                    />
                </div>

                <Select
                    value={filters.source_id ? String(filters.source_id) : 'all'}
                    onValueChange={applySource}
                >
                    <SelectTrigger aria-label={t('pipeline.filterSource')}>
                        <SelectValue placeholder={t('pipeline.filterSource')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('pipeline.filterSource')}</SelectItem>
                        {sources.map((source) => (
                            <SelectItem key={source.id} value={String(source.id)}>
                                {source.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Button type="button" variant="outline" onClick={resetFilters}>
                    <RotateCcw className="size-4" />
                    {t('pipeline.reset')}
                </Button>
            </div>

            <div className="mb-3 flex items-center justify-between text-xs text-muted-foreground">
                <span className="font-mono uppercase tracking-[0.08em]">
                    {t('pipeline.board.total', { count: companies.length })}
                </span>
            </div>

            <div className="grid auto-cols-[280px] grid-flow-col gap-4 overflow-x-auto pb-2 xl:auto-cols-auto xl:grid-flow-row xl:grid-cols-5">
                {statuses.map((status) => {
                    const items = grouped[status.value] || [];

                    return (
                        <div
                            key={status.value}
                            className="flex min-h-[320px] flex-col rounded-xl border border-border bg-card"
                        >
                            <div className="flex items-center justify-between gap-2 border-b border-border px-4 py-3">
                                <StatusBadge tone={companyStatusTone[status.value] || 'secondary'}>
                                    {status.label}
                                </StatusBadge>
                                <span className="font-mono text-xs text-muted-foreground">
                                    {items.length}
                                </span>
                            </div>

                            <div className="flex flex-1 flex-col gap-3 p-3">
                                {items.length === 0 ? (
                                    <div className="flex flex-1 items-center justify-center rounded-lg border border-dashed border-border px-3 py-8 text-center text-xs text-muted-foreground">
                                        {t('pipeline.board.emptyColumn')}
                                    </div>
                                ) : (
                                    items.map((company) => (
                                        <Card
                                            key={company.id}
                                            className="gap-0 p-4 transition-colors hover:border-primary/50"
                                        >
                                            <div className="flex items-start justify-between gap-2">
                                                <Link
                                                    href={company.show_url}
                                                    className="line-clamp-2 text-sm font-semibold leading-snug text-foreground hover:text-primary-strong"
                                                >
                                                    {company.name}
                                                </Link>
                                                <Building2 className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                            </div>

                                            <p className="mt-1 truncate text-xs text-muted-foreground">
                                                {[company.sector, company.source]
                                                    .filter(Boolean)
                                                    .join(' · ') || '-'}
                                            </p>

                                            <div className="mt-3 space-y-1.5 text-xs text-muted-foreground">
                                                <p className="truncate">
                                                    {company.primary_pic?.name || t('pipeline.card.noPic')}
                                                </p>
                                                {company.primary_pic?.phone && (
                                                    <p className="font-mono text-[10px]">
                                                        {company.primary_pic.phone}
                                                    </p>
                                                )}
                                            </div>

                                            <div className="mt-3 flex items-center justify-between gap-2 border-t border-border pt-3">
                                                <Badge variant="outline">
                                                    {t('pipeline.card.projects', {
                                                        count: company.projects_count,
                                                    })}
                                                </Badge>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() => setDialogCompany(company)}
                                                >
                                                    <ArrowRightLeft className="size-3.5" />
                                                    {t('pipeline.card.move')}
                                                </Button>
                                            </div>
                                        </Card>
                                    ))
                                )}
                            </div>
                        </div>
                    );
                })}
            </div>

            <StatusChangeDialog
                open={Boolean(dialogCompany)}
                onClose={() => setDialogCompany(null)}
                company={dialogCompany}
                statuses={statuses}
            />
        </AppLayout>
    );
}
