import { useEffect, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { CalendarDays, FileText, Pencil, Plus, RotateCcw, Search, Trash2 } from 'lucide-react';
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
import { ConfirmDialog } from '@/Components/shared/ConfirmDialog';
import { EmptyState } from '@/Components/shared/EmptyState';
import { PageHeader } from '@/Components/shared/PageHeader';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { ContractFormDialog } from '@/Components/contracts/ContractFormDialog';
import { ContractStatusDialog } from '@/Components/contracts/ContractStatusDialog';
import { useTranslation } from '@/hooks/useTranslation';
import { formatCurrency, formatDate, formatDateOnly } from '@/lib/format';
import { contractStatusTone } from '@/lib/status';

export default function ContractsIndex({
    contracts,
    filters = {},
    statuses = [],
    projects = [],
    storeUrl,
    openCreate = false,
    preselectedProjectId = null,
}) {
    const { routes } = usePage().props;
    const { t, locale } = useTranslation();
    const [search, setSearch] = useState(filters.q || '');
    const [dialog, setDialog] = useState(openCreate ? { contract: null } : null);
    const [statusContract, setStatusContract] = useState(null);
    const [toDelete, setToDelete] = useState(null);
    const [deleting, setDeleting] = useState(false);

    useEffect(() => {
        setDialog(openCreate ? { contract: null } : null);
    }, [openCreate]);

    useEffect(() => {
        const timer = setTimeout(() => {
            if (search === (filters.q || '')) {
                return;
            }

            router.get(
                routes.contracts.index,
                {
                    q: search || undefined,
                    status: filters.status || undefined,
                    project_id: filters.project_id || undefined,
                    page: undefined,
                },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);

        return () => clearTimeout(timer);
    }, [search, filters.q, filters.status, filters.project_id, routes.contracts.index]);

    function updateQuery(overrides = {}) {
        router.get(
            routes.contracts.index,
            {
                q: overrides.q !== undefined ? overrides.q : search || undefined,
                status:
                    overrides.status !== undefined
                        ? overrides.status || undefined
                        : filters.status || undefined,
                project_id:
                    overrides.project_id !== undefined
                        ? overrides.project_id || undefined
                        : filters.project_id || undefined,
                page: undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function resetFilters() {
        setSearch('');
        router.get(routes.contracts.index, {}, { preserveState: true, preserveScroll: true, replace: true });
    }

    function closeDialog() {
        setDialog(null);

        if (typeof window !== 'undefined') {
            const params = new URLSearchParams(window.location.search);

            if (params.has('create') || window.location.pathname.endsWith('/contracts/create')) {
                router.get(
                    routes.contracts.index,
                    {},
                    { replace: true, preserveState: true, preserveScroll: true },
                );
            }
        }
    }

    function deleteContract() {
        if (!toDelete) {
            return;
        }

        setDeleting(true);
        router.delete(toDelete.delete_url, {
            preserveScroll: true,
            onFinish: () => setDeleting(false),
            onSuccess: () => setToDelete(null),
        });
    }

    function visitPage(url) {
        if (!url) {
            return;
        }

        router.visit(url, { preserveScroll: true });
    }

    return (
        <AppLayout>
            <Head title={t('contracts.title')} />

            <PageHeader
                title={t('contracts.title')}
                description={t('contracts.subtitle')}
                actions={
                    <Button type="button" onClick={() => setDialog({ contract: null })}>
                        <Plus className="size-4" />
                        {t('contracts.add')}
                    </Button>
                }
            />

            <div className="mb-4 grid gap-3 rounded-xl border border-border bg-card p-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_190px_220px_auto]">
                <div className="relative">
                    <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('contracts.searchPlaceholder')}
                        className="pl-9"
                        aria-label={t('contracts.searchPlaceholder')}
                    />
                </div>

                <Select
                    value={filters.status || 'all'}
                    onValueChange={(value) => updateQuery({ status: value === 'all' ? '' : value })}
                >
                    <SelectTrigger aria-label={t('contracts.filterStatus')}>
                        <SelectValue placeholder={t('contracts.filterStatus')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('contracts.filterStatus')}</SelectItem>
                        {statuses.map((status) => (
                            <SelectItem key={status.value} value={status.value}>
                                {status.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={filters.project_id ? String(filters.project_id) : 'all'}
                    onValueChange={(value) =>
                        updateQuery({ project_id: value === 'all' ? '' : value })
                    }
                >
                    <SelectTrigger aria-label={t('contracts.filterProject')}>
                        <SelectValue placeholder={t('contracts.filterProject')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('contracts.filterProject')}</SelectItem>
                        {projects.map((project) => (
                            <SelectItem key={project.id} value={String(project.id)}>
                                {project.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Button type="button" variant="outline" onClick={resetFilters}>
                    <RotateCcw className="size-4" />
                    {t('contracts.reset')}
                </Button>
            </div>

            {contracts.data.length === 0 ? (
                <EmptyState
                    icon="folder-kanban"
                    title={t('contracts.emptyTitle')}
                    description={t('contracts.emptyDescription')}
                    action={
                        <Button type="button" onClick={() => setDialog({ contract: null })}>
                            <Plus className="size-4" />
                            {t('contracts.add')}
                        </Button>
                    }
                />
            ) : (
                <Card className="gap-0">
                    <div className="divide-y divide-border">
                        {contracts.data.map((contract) => (
                            <div key={contract.id} className="p-5">
                                <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                    <div className="min-w-0 flex-1 space-y-2.5">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Link
                                                href={contract.show_url}
                                                className="font-mono text-sm font-semibold text-foreground hover:text-primary-strong"
                                            >
                                                {contract.contract_number}
                                            </Link>
                                            <StatusBadge
                                                tone={contractStatusTone[contract.status] || 'secondary'}
                                            >
                                                {contract.status_label}
                                            </StatusBadge>
                                            <Badge variant="outline">
                                                {t('contracts.card.milestones', {
                                                    count: contract.milestones_count ?? 0,
                                                })}
                                            </Badge>
                                            <Badge variant="outline">
                                                {t('contracts.card.payments', {
                                                    count: contract.payments_count ?? 0,
                                                })}
                                            </Badge>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                                            {contract.project && (
                                                <Link
                                                    href={contract.project.show_url}
                                                    className="font-medium text-foreground hover:text-primary-strong"
                                                >
                                                    {contract.project.name}
                                                </Link>
                                            )}
                                            {contract.company && (
                                                <>
                                                    <span className="text-muted-foreground">·</span>
                                                    <Link
                                                        href={contract.company.show_url}
                                                        className="text-muted-foreground hover:text-foreground"
                                                    >
                                                        {contract.company.name}
                                                    </Link>
                                                </>
                                            )}
                                        </div>

                                        <div className="flex flex-wrap items-baseline gap-x-6 gap-y-2">
                                            <div>
                                                <p className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                                    {t('contracts.card.value')}
                                                </p>
                                                <p className="mt-0.5 font-mono text-lg font-semibold text-foreground">
                                                    {formatCurrency(contract.base_contract_value)}
                                                </p>
                                            </div>
                                            {contract.approved_by_name && (
                                                <p className="text-xs text-muted-foreground">
                                                    {t('contracts.card.signedBy')}:{' '}
                                                    <span className="text-foreground">
                                                        {contract.approved_by_name}
                                                    </span>
                                                </p>
                                            )}
                                            {contract.signed_at && (
                                                <span className="inline-flex items-center gap-1.5 font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                                    <CalendarDays className="size-3.5" />
                                                    {formatDateOnly(contract.signed_at, locale)}
                                                </span>
                                            )}
                                        </div>

                                        <div className="flex flex-wrap items-center gap-3 text-xs">
                                            {contract.contract_file_url ? (
                                                <a
                                                    href={contract.contract_file_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex items-center gap-1 font-medium text-primary-strong hover:underline"
                                                >
                                                    <FileText className="size-3.5" />
                                                    {t('contracts.card.contractFile')}
                                                </a>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    {t('contracts.card.noFile')}
                                                </span>
                                            )}
                                            {contract.signed_file_url && (
                                                <a
                                                    href={contract.signed_file_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex items-center gap-1 font-medium text-primary-strong hover:underline"
                                                >
                                                    <FileText className="size-3.5" />
                                                    {t('contracts.card.signedFile')}
                                                </a>
                                            )}
                                            {contract.template_pdf_urls?.spk && (
                                                <a
                                                    href={contract.template_pdf_urls.spk}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex items-center gap-1 font-medium text-primary-strong hover:underline"
                                                >
                                                    <FileText className="size-3.5" />
                                                    {t('contracts.card.pdfSpk')}
                                                </a>
                                            )}
                                            {contract.template_pdf_urls?.nda && (
                                                <a
                                                    href={contract.template_pdf_urls.nda}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex items-center gap-1 font-medium text-primary-strong hover:underline"
                                                >
                                                    <FileText className="size-3.5" />
                                                    {t('contracts.card.pdfNda')}
                                                </a>
                                            )}
                                        </div>
                                    </div>

                                    <div className="flex shrink-0 flex-wrap items-center gap-1.5 lg:flex-col lg:items-stretch">
                                        <Button asChild variant="outline" size="sm">
                                            <Link href={contract.show_url}>
                                                {t('contracts.card.viewDetail')}
                                            </Link>
                                        </Button>
                                        <div className="flex gap-1">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => setDialog({ contract })}
                                            >
                                                <Pencil className="size-3.5" />
                                                {t('contracts.card.edit')}
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => setStatusContract(contract)}
                                            >
                                                {t('contracts.card.changeStatus')}
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon-sm"
                                                onClick={() => setToDelete(contract)}
                                                aria-label={t('contracts.card.delete')}
                                            >
                                                <Trash2 className="size-3.5" />
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>

                    <div className="flex flex-col gap-3 border-t border-border px-4 py-3 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                        <span>
                            {t('payments.pagination.showing', {
                                from: contracts.from || 0,
                                to: contracts.to || 0,
                                total: contracts.total,
                            })}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!contracts.prev_page_url}
                                onClick={() => visitPage(contracts.prev_page_url)}
                            >
                                {t('payments.pagination.previous')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!contracts.next_page_url}
                                onClick={() => visitPage(contracts.next_page_url)}
                            >
                                {t('payments.pagination.next')}
                            </Button>
                        </div>
                    </div>
                </Card>
            )}

            <ContractFormDialog
                open={Boolean(dialog)}
                onClose={closeDialog}
                projects={projects}
                contract={dialog?.contract || null}
                preselectedProjectId={dialog?.contract ? null : preselectedProjectId}
                storeUrl={storeUrl}
            />

            <ContractStatusDialog
                open={Boolean(statusContract)}
                onClose={() => setStatusContract(null)}
                contract={statusContract}
                statuses={statuses}
            />

            <ConfirmDialog
                open={Boolean(toDelete)}
                title={t('contracts.deleteConfirm.title')}
                description={t('contracts.deleteConfirm.description')}
                confirmLabel={t('contracts.deleteConfirm.confirm')}
                cancelLabel={t('contracts.deleteConfirm.cancel')}
                processing={deleting}
                onConfirm={deleteContract}
                onCancel={() => setToDelete(null)}
            />
        </AppLayout>
    );
}
