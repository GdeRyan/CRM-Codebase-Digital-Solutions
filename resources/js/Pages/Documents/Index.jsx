import { useEffect, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { FileText, RotateCcw, Search } from 'lucide-react';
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
import { EmptyState } from '@/Components/shared/EmptyState';
import { PageHeader } from '@/Components/shared/PageHeader';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { useTranslation } from '@/hooks/useTranslation';
import { formatCurrency, formatDateOnly } from '@/lib/format';
import { contractStatusTone, invoiceStatusTone, proposalStatusTone } from '@/lib/status';

function statusTone(type, status) {
    if (type === 'proposal') return proposalStatusTone[status] || 'secondary';
    if (type === 'contract') return contractStatusTone[status] || 'secondary';
    return invoiceStatusTone[status] || 'secondary';
}

export default function DocumentsIndex({
    documents,
    filters = {},
    types = [],
    statuses = [],
}) {
    const { t, locale } = useTranslation();
    const [search, setSearch] = useState(filters.q || '');
    const visibleStatuses = statuses.filter(
        (status) => !filters.type || status.type === filters.type,
    );

    useEffect(() => {
        const timer = setTimeout(() => {
            if (search === (filters.q || '')) {
                return;
            }

            router.get(
                '/documents',
                {
                    q: search || undefined,
                    type: filters.type || undefined,
                    status: filters.status || undefined,
                    page: undefined,
                },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);

        return () => clearTimeout(timer);
    }, [search, filters.q, filters.type, filters.status]);

    function updateQuery(overrides = {}) {
        router.get(
            '/documents',
            {
                q: overrides.q !== undefined ? overrides.q : search || undefined,
                type:
                    overrides.type !== undefined
                        ? overrides.type || undefined
                        : filters.type || undefined,
                status:
                    overrides.status !== undefined
                        ? overrides.status || undefined
                        : filters.status || undefined,
                page: undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function changeType(value) {
        const nextType = value === 'all' ? '' : value;
        const currentStatus = filters.status || '';
        const nextStatus =
            nextType && currentStatus && !currentStatus.startsWith(`${nextType}:`)
                ? ''
                : currentStatus;

        updateQuery({ type: nextType, status: nextStatus });
    }

    function resetFilters() {
        setSearch('');
        router.get('/documents', {}, { preserveState: true, preserveScroll: true, replace: true });
    }

    function visitPage(url) {
        if (!url) {
            return;
        }

        router.visit(url, { preserveScroll: true });
    }

    return (
        <AppLayout>
            <Head title={t('documents.title')} />

            <PageHeader title={t('documents.title')} description={t('documents.subtitle')} />

            <div className="mb-4 grid gap-3 rounded-xl border border-border bg-card p-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_170px_220px_auto]">
                <div className="relative">
                    <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('documents.searchPlaceholder')}
                        className="pl-9"
                        aria-label={t('documents.searchPlaceholder')}
                    />
                </div>

                <Select
                    value={filters.type || 'all'}
                    onValueChange={changeType}
                >
                    <SelectTrigger aria-label={t('documents.filterType')}>
                        <SelectValue placeholder={t('documents.filterType')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('documents.filterType')}</SelectItem>
                        {types.map((type) => (
                            <SelectItem key={type.value} value={type.value}>
                                {type.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={filters.status || 'all'}
                    onValueChange={(value) => updateQuery({ status: value === 'all' ? '' : value })}
                >
                    <SelectTrigger aria-label={t('documents.filterStatus')}>
                        <SelectValue placeholder={t('documents.filterStatus')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('documents.filterStatus')}</SelectItem>
                        {visibleStatuses.map((status) => (
                            <SelectItem key={status.value} value={status.value}>
                                {status.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Button type="button" variant="outline" onClick={resetFilters}>
                    <RotateCcw className="size-4" />
                    {t('documents.reset')}
                </Button>
            </div>

            {documents.data.length === 0 ? (
                <EmptyState
                    icon="folder-kanban"
                    title={t('documents.emptyTitle')}
                    description={t('documents.emptyDescription')}
                />
            ) : (
                <Card className="gap-0">
                    <div className="divide-y divide-border">
                        {documents.data.map((document) => (
                            <div
                                key={document.id}
                                className="flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between"
                            >
                                <div className="min-w-0 flex-1 space-y-2">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge variant="outline">{document.type_label}</Badge>
                                        <StatusBadge
                                            tone={statusTone(document.type, document.status)}
                                        >
                                            {document.status_label}
                                        </StatusBadge>
                                        <span className="font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                            {formatDateOnly(document.date, locale)}
                                        </span>
                                    </div>
                                    <Link
                                        href={document.action_url}
                                        className="block truncate text-sm font-semibold text-foreground hover:text-primary-strong"
                                    >
                                        {document.title}
                                    </Link>
                                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                                        {document.company_url ? (
                                            <Link
                                                href={document.company_url}
                                                className="hover:text-foreground"
                                            >
                                                {document.company}
                                            </Link>
                                        ) : (
                                            <span>{document.company || '-'}</span>
                                        )}
                                        {document.project_url && (
                                            <>
                                                <span>·</span>
                                                <Link
                                                    href={document.project_url}
                                                    className="hover:text-foreground"
                                                >
                                                    {document.project}
                                                </Link>
                                            </>
                                        )}
                                    </div>
                                </div>

                                <div className="flex shrink-0 flex-wrap items-center gap-2">
                                    <span className="mr-2 font-mono text-sm font-semibold text-foreground">
                                        {formatCurrency(document.amount)}
                                    </span>
                                    {document.file_url && (
                                        <Button asChild variant="outline" size="sm">
                                            <a
                                                href={document.file_url}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <FileText className="size-3.5" />
                                                {t('documents.card.viewPdf')}
                                            </a>
                                        </Button>
                                    )}
                                    <Button asChild variant="ghost" size="sm">
                                        <Link href={document.action_url}>
                                            {t('documents.card.open')}
                                        </Link>
                                    </Button>
                                </div>
                            </div>
                        ))}
                    </div>

                    <div className="flex flex-col gap-3 border-t border-border px-4 py-3 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                        <span>
                            {t('documents.pagination.showing', {
                                from: documents.from || 0,
                                to: documents.to || 0,
                                total: documents.total,
                            })}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!documents.prev_page_url}
                                onClick={() => visitPage(documents.prev_page_url)}
                            >
                                {t('documents.pagination.previous')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!documents.next_page_url}
                                onClick={() => visitPage(documents.next_page_url)}
                            >
                                {t('documents.pagination.next')}
                            </Button>
                        </div>
                    </div>
                </Card>
            )}
        </AppLayout>
    );
}
