import { useEffect, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { MoreHorizontal, Plus, RotateCcw, Search } from 'lucide-react';
import { AppLayout } from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import { Icon } from '@/Components/ui/Icon';
import { Input } from '@/Components/ui/Input';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/Components/ui/DropdownMenu';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/Select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/Table';
import { EmptyState } from '@/Components/shared/EmptyState';
import { PageHeader } from '@/Components/shared/PageHeader';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { ClientFormDialog } from '@/Components/clients/ClientFormDialog';
import { useTranslation } from '@/hooks/useTranslation';
import { companyStatusTone } from '@/lib/status';

export default function ClientsIndex({
    companies,
    filters = {},
    sources = [],
    statuses = [],
    openCreate = false,
    storeUrl,
    checkDuplicateUrl,
}) {
    const { routes } = usePage().props;
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.q || '');
    const [createOpen, setCreateOpen] = useState(Boolean(openCreate));

    useEffect(() => {
        setCreateOpen(Boolean(openCreate));
    }, [openCreate]);

    useEffect(() => {
        const timer = setTimeout(() => {
            if (search === (filters.q || '')) {
                return;
            }

            router.get(
                routes.clients.index,
                {
                    q: search || undefined,
                    status: filters.status || undefined,
                    source_id: filters.source_id || undefined,
                    page: undefined,
                },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);

        return () => clearTimeout(timer);
    }, [search, filters.q, filters.status, filters.source_id, routes.clients.index]);

    function applyFilter(key, value) {
        router.get(
            routes.clients.index,
            {
                q: search || undefined,
                status: key === 'status' ? value || undefined : filters.status || undefined,
                source_id: key === 'source_id' ? value || undefined : filters.source_id || undefined,
                page: undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function resetFilters() {
        setSearch('');
        router.get(routes.clients.index, {}, { preserveState: true, preserveScroll: true, replace: true });
    }

    function visitPage(url) {
        if (!url) {
            return;
        }

        router.visit(url, { preserveScroll: true });
    }

    function closeCreate() {
        setCreateOpen(false);

        if (typeof window !== 'undefined') {
            const createPath = new URL(routes.clients.create, window.location.origin).pathname;

            if (window.location.pathname === createPath) {
                router.get(routes.clients.index, {}, { replace: true, preserveState: true, preserveScroll: true });
            }
        }
    }

    return (
        <AppLayout>
            <Head title={t('clients.title')} />

            <PageHeader
                title={t('clients.title')}
                description={t('clients.subtitle')}
                actions={
                    <>
                        <Button asChild variant="outline">
                            <Link href={routes.exports}>
                                <Icon name="download" size={16} />
                                {t('exports.short')}
                            </Link>
                        </Button>
                        <Button type="button" onClick={() => setCreateOpen(true)}>
                            <Plus className="size-4" />
                            {t('clients.add')}
                        </Button>
                    </>
                }
            />

            <div className="mb-4 grid gap-3 rounded-xl border border-border bg-card p-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_190px_190px_auto]">
                <div className="relative">
                    <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('clients.searchPlaceholder')}
                        className="pl-9"
                        aria-label={t('clients.searchPlaceholder')}
                    />
                </div>

                <Select
                    value={filters.status || 'all'}
                    onValueChange={(value) => applyFilter('status', value === 'all' ? '' : value)}
                >
                    <SelectTrigger aria-label={t('clients.filterStatus')}>
                        <SelectValue placeholder={t('clients.filterStatus')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('clients.filterStatus')}</SelectItem>
                        {statuses.map((status) => (
                            <SelectItem key={status.value} value={status.value}>
                                {status.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={filters.source_id ? String(filters.source_id) : 'all'}
                    onValueChange={(value) => applyFilter('source_id', value === 'all' ? '' : value)}
                >
                    <SelectTrigger aria-label={t('clients.filterSource')}>
                        <SelectValue placeholder={t('clients.filterSource')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('clients.filterSource')}</SelectItem>
                        {sources.map((source) => (
                            <SelectItem key={source.id} value={String(source.id)}>
                                {source.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Button type="button" variant="outline" onClick={resetFilters}>
                    <RotateCcw className="size-4" />
                    {t('clients.reset')}
                </Button>
            </div>

            {companies.data.length === 0 ? (
                <EmptyState
                    icon="users"
                    title={t('clients.emptyTitle')}
                    description={t('clients.emptyDescription')}
                    action={
                        <Button type="button" onClick={() => setCreateOpen(true)}>
                            <Plus className="size-4" />
                            {t('clients.add')}
                        </Button>
                    }
                />
            ) : (
                <div className="overflow-hidden rounded-xl border border-border bg-card">
                    <Table className="min-w-[1040px]">
                        <TableHeader className="bg-muted/40">
                            <TableRow className="hover:bg-transparent">
                                <TableHead className="w-14 pl-4">{t('clients.table.number')}</TableHead>
                                <TableHead>{t('clients.table.company')}</TableHead>
                                <TableHead>{t('clients.table.pic')}</TableHead>
                                <TableHead>{t('clients.table.contact')}</TableHead>
                                <TableHead>{t('clients.table.source')}</TableHead>
                                <TableHead>{t('clients.table.status')}</TableHead>
                                <TableHead className="text-center">
                                    {t('clients.table.projects')}
                                </TableHead>
                                <TableHead className="pr-4 text-right">
                                    {t('clients.table.actions')}
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {companies.data.map((company) => (
                                <TableRow key={company.id}>
                                    <TableCell className="pl-4 font-mono text-xs text-muted-foreground">
                                        {String(company.row_number).padStart(2, '0')}
                                    </TableCell>
                                    <TableCell>
                                        <Link
                                            href={company.show_url}
                                            className="font-medium text-foreground transition-colors hover:text-primary-strong"
                                        >
                                            {company.name}
                                        </Link>
                                        <p className="mt-0.5 max-w-64 truncate text-xs text-muted-foreground">
                                            {[company.sector, company.address]
                                                .filter(Boolean)
                                                .join(' · ') || t('clients.table.noData')}
                                        </p>
                                    </TableCell>
                                    <TableCell>
                                        {company.primary_pic ? (
                                            <div>
                                                <p className="text-foreground">
                                                    {company.primary_pic.name}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {company.primary_pic.position ||
                                                        company.primary_pic.email ||
                                                        t('clients.table.noData')}
                                                </p>
                                            </div>
                                        ) : (
                                            <span className="text-muted-foreground">
                                                {t('clients.table.noData')}
                                            </span>
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        {company.primary_pic?.phone ? (
                                            <a
                                                href={`https://wa.me/${company.primary_pic.phone}`}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="font-mono text-xs text-foreground hover:text-primary-strong"
                                            >
                                                {company.primary_pic.phone}
                                            </a>
                                        ) : (
                                            <span className="text-muted-foreground">
                                                {t('clients.table.noData')}
                                            </span>
                                        )}
                                        <p className="mt-0.5 text-xs text-muted-foreground">
                                            {company.primary_pic?.email ||
                                                company.email ||
                                                t('clients.table.noData')}
                                        </p>
                                    </TableCell>
                                    <TableCell>
                                        <span className="text-xs text-muted-foreground">
                                            {company.source || t('clients.table.noData')}
                                        </span>
                                    </TableCell>
                                    <TableCell>
                                        <StatusBadge
                                            tone={companyStatusTone[company.status] || 'secondary'}
                                        >
                                            {company.status_label}
                                        </StatusBadge>
                                    </TableCell>
                                    <TableCell className="text-center font-mono text-xs text-muted-foreground">
                                        {company.projects_count}
                                    </TableCell>
                                    <TableCell className="pr-4">
                                        <div className="flex items-center justify-end gap-1">
                                            <Button asChild variant="ghost" size="sm">
                                                <Link href={company.show_url}>
                                                    {t('clients.table.view')}
                                                </Link>
                                            </Button>
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon-sm"
                                                        aria-label={t('clients.table.actions')}
                                                    >
                                                        <MoreHorizontal className="size-4" />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent align="end" className="w-48">
                                                    <DropdownMenuItem asChild>
                                                        <Link href={company.show_url}>
                                                            <Icon name="eye" size={16} />
                                                            {t('clients.table.view')}
                                                        </Link>
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem asChild>
                                                        <Link href={company.edit_url}>
                                                            <Icon name="pencil" size={16} />
                                                            {t('clients.table.edit')}
                                                        </Link>
                                                    </DropdownMenuItem>
                                                    <DropdownMenuSeparator />
                                                    <DropdownMenuItem asChild>
                                                        <Link href={company.project_create_url}>
                                                            <Icon name="folder-kanban" size={16} />
                                                            {t('clients.table.addProject')}
                                                        </Link>
                                                    </DropdownMenuItem>
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>

                    <div className="flex flex-col gap-3 border-t border-border px-4 py-3 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                        <span>
                            {t('clients.pagination.showing', {
                                from: companies.from || 0,
                                to: companies.to || 0,
                                total: companies.total,
                            })}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!companies.prev_page_url}
                                onClick={() => visitPage(companies.prev_page_url)}
                            >
                                {t('clients.pagination.previous')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!companies.next_page_url}
                                onClick={() => visitPage(companies.next_page_url)}
                            >
                                {t('clients.pagination.next')}
                            </Button>
                        </div>
                    </div>
                </div>
            )}

            <ClientFormDialog
                open={createOpen}
                onClose={closeCreate}
                sources={sources}
                storeUrl={storeUrl}
                checkDuplicateUrl={checkDuplicateUrl}
            />
        </AppLayout>
    );
}
