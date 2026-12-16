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
import { InvoiceFormDialog } from '@/Components/invoices/InvoiceFormDialog';
import { InvoiceStatusDialog } from '@/Components/invoices/InvoiceStatusDialog';
import { useTranslation } from '@/hooks/useTranslation';
import { formatCurrency, formatDateOnly } from '@/lib/format';
import { invoiceStatusTone } from '@/lib/status';

export default function InvoicesIndex({
    invoices,
    filters = {},
    statuses = [],
    contracts = [],
    storeUrl,
    openCreate = false,
    preselectedContractId = null,
}) {
    const { routes } = usePage().props;
    const { t, locale } = useTranslation();
    const [search, setSearch] = useState(filters.q || '');
    const [dialog, setDialog] = useState(openCreate ? { invoice: null } : null);
    const [statusInvoice, setStatusInvoice] = useState(null);
    const [toDelete, setToDelete] = useState(null);
    const [deleting, setDeleting] = useState(false);

    useEffect(() => {
        setDialog(openCreate ? { invoice: null } : null);
    }, [openCreate]);

    useEffect(() => {
        const timer = setTimeout(() => {
            if (search === (filters.q || '')) {
                return;
            }

            router.get(
                routes.invoices.index,
                {
                    q: search || undefined,
                    status: filters.status || undefined,
                    contract_id: filters.contract_id || undefined,
                    page: undefined,
                },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);

        return () => clearTimeout(timer);
    }, [search, filters.q, filters.status, filters.contract_id, routes.invoices.index]);

    function updateQuery(overrides = {}) {
        router.get(
            routes.invoices.index,
            {
                q: overrides.q !== undefined ? overrides.q : search || undefined,
                status:
                    overrides.status !== undefined
                        ? overrides.status || undefined
                        : filters.status || undefined,
                contract_id:
                    overrides.contract_id !== undefined
                        ? overrides.contract_id || undefined
                        : filters.contract_id || undefined,
                page: undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function resetFilters() {
        setSearch('');
        router.get(routes.invoices.index, {}, { preserveState: true, preserveScroll: true, replace: true });
    }

    function closeDialog() {
        setDialog(null);

        if (typeof window !== 'undefined') {
            const params = new URLSearchParams(window.location.search);

            if (params.has('create') || window.location.pathname.endsWith('/invoices/create')) {
                router.get(
                    routes.invoices.index,
                    {},
                    { replace: true, preserveState: true, preserveScroll: true },
                );
            }
        }
    }

    function deleteInvoice() {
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
            <Head title={t('invoices.title')} />

            <PageHeader
                title={t('invoices.title')}
                description={t('invoices.subtitle')}
                actions={
                    <Button type="button" onClick={() => setDialog({ invoice: null })}>
                        <Plus className="size-4" />
                        {t('invoices.add')}
                    </Button>
                }
            />

            <div className="mb-4 grid gap-3 rounded-xl border border-border bg-card p-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_190px_220px_auto]">
                <div className="relative">
                    <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('invoices.searchPlaceholder')}
                        className="pl-9"
                        aria-label={t('invoices.searchPlaceholder')}
                    />
                </div>

                <Select
                    value={filters.status || 'all'}
                    onValueChange={(value) => updateQuery({ status: value === 'all' ? '' : value })}
                >
                    <SelectTrigger aria-label={t('invoices.filterStatus')}>
                        <SelectValue placeholder={t('invoices.filterStatus')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('invoices.filterStatus')}</SelectItem>
                        {statuses.map((status) => (
                            <SelectItem key={status.value} value={status.value}>
                                {status.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={filters.contract_id ? String(filters.contract_id) : 'all'}
                    onValueChange={(value) =>
                        updateQuery({ contract_id: value === 'all' ? '' : value })
                    }
                >
                    <SelectTrigger aria-label={t('invoices.filterContract')}>
                        <SelectValue placeholder={t('invoices.filterContract')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('invoices.filterContract')}</SelectItem>
                        {contracts.map((contract) => (
                            <SelectItem key={contract.id} value={String(contract.id)}>
                                {contract.contract_number}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Button type="button" variant="outline" onClick={resetFilters}>
                    <RotateCcw className="size-4" />
                    {t('invoices.reset')}
                </Button>
            </div>

            {invoices.data.length === 0 ? (
                <EmptyState
                    icon="wallet"
                    title={t('invoices.emptyTitle')}
                    description={t('invoices.emptyDescription')}
                    action={
                        <Button type="button" onClick={() => setDialog({ invoice: null })}>
                            <Plus className="size-4" />
                            {t('invoices.add')}
                        </Button>
                    }
                />
            ) : (
                <Card className="gap-0">
                    <div className="divide-y divide-border">
                        {invoices.data.map((invoice) => (
                            <div key={invoice.id} className="p-5">
                                <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                    <div className="min-w-0 flex-1 space-y-2.5">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="font-mono text-sm font-semibold text-foreground">
                                                {invoice.invoice_number}
                                            </span>
                                            <StatusBadge
                                                tone={invoiceStatusTone[invoice.status] || 'secondary'}
                                            >
                                                {invoice.status_label}
                                            </StatusBadge>
                                            {invoice.milestone && (
                                                <Badge variant="outline">
                                                    {invoice.milestone.sequence_no}.{' '}
                                                    {invoice.milestone.title}
                                                </Badge>
                                            )}
                                        </div>

                                        <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                                            {invoice.contract && (
                                                <Link
                                                    href={invoice.contract.show_url}
                                                    className="font-medium text-foreground hover:text-primary-strong"
                                                >
                                                    {invoice.contract.contract_number}
                                                </Link>
                                            )}
                                            {invoice.contract?.project_name && (
                                                <span className="text-muted-foreground">
                                                    · {invoice.contract.project_name}
                                                </span>
                                            )}
                                            {invoice.contract?.company_name && (
                                                <span className="text-muted-foreground">
                                                    · {invoice.contract.company_name}
                                                </span>
                                            )}
                                        </div>

                                        <div className="flex flex-wrap items-baseline gap-x-6 gap-y-2">
                                            <div>
                                                <p className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                                    {t('invoices.card.amount')}
                                                </p>
                                                <p className="mt-0.5 font-mono text-lg font-semibold text-foreground">
                                                    {formatCurrency(invoice.amount)}
                                                </p>
                                            </div>
                                            <span className="inline-flex items-center gap-1.5 font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                                <CalendarDays className="size-3.5" />
                                                {t('invoices.card.issueDate')}:{' '}
                                                {formatDateOnly(invoice.issue_date, locale)}
                                            </span>
                                            {invoice.due_date && (
                                                <span className="inline-flex items-center gap-1.5 font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                                    {t('invoices.card.dueDate')}:{' '}
                                                    {formatDateOnly(invoice.due_date, locale)}
                                                </span>
                                            )}
                                        </div>

                                        {invoice.notes && (
                                            <p className="max-w-3xl text-xs leading-relaxed text-muted-foreground">
                                                {invoice.notes}
                                            </p>
                                        )}
                                    </div>

                                    <div className="flex shrink-0 flex-wrap items-center gap-1.5 lg:flex-col lg:items-stretch">
                                        <Button asChild variant="outline" size="sm">
                                            <a
                                                href={invoice.pdf_url}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <FileText className="size-3.5" />
                                                {t('invoices.card.viewPdf')}
                                            </a>
                                        </Button>
                                        <div className="flex gap-1">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => setDialog({ invoice })}
                                            >
                                                <Pencil className="size-3.5" />
                                                {t('invoices.card.edit')}
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => setStatusInvoice(invoice)}
                                            >
                                                {t('invoices.card.changeStatus')}
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon-sm"
                                                onClick={() => setToDelete(invoice)}
                                                aria-label={t('invoices.card.delete')}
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
                            {t('invoices.pagination.showing', {
                                from: invoices.from || 0,
                                to: invoices.to || 0,
                                total: invoices.total,
                            })}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!invoices.prev_page_url}
                                onClick={() => visitPage(invoices.prev_page_url)}
                            >
                                {t('invoices.pagination.previous')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!invoices.next_page_url}
                                onClick={() => visitPage(invoices.next_page_url)}
                            >
                                {t('invoices.pagination.next')}
                            </Button>
                        </div>
                    </div>
                </Card>
            )}

            <InvoiceFormDialog
                open={Boolean(dialog)}
                onClose={closeDialog}
                contracts={contracts}
                invoice={dialog?.invoice || null}
                preselectedContractId={dialog?.invoice ? null : preselectedContractId}
                storeUrl={storeUrl}
            />

            <InvoiceStatusDialog
                open={Boolean(statusInvoice)}
                onClose={() => setStatusInvoice(null)}
                invoice={statusInvoice}
                statuses={statuses}
            />

            <ConfirmDialog
                open={Boolean(toDelete)}
                title={t('invoices.deleteConfirm.title')}
                description={t('invoices.deleteConfirm.description')}
                confirmLabel={t('invoices.deleteConfirm.confirm')}
                cancelLabel={t('invoices.deleteConfirm.cancel')}
                processing={deleting}
                onConfirm={deleteInvoice}
                onCancel={() => setToDelete(null)}
            />
        </AppLayout>
    );
}
