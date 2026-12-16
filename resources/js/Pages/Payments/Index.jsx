import { useEffect, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import { Plus, RotateCcw, Search } from 'lucide-react';
import { AppLayout } from '@/Layouts/AppLayout';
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
import { PaymentFormDialog } from '@/Components/payments/PaymentFormDialog';
import { PaymentList } from '@/Components/payments/PaymentList';
import { useTranslation } from '@/hooks/useTranslation';

export default function PaymentsIndex({
    payments,
    filters = {},
    statuses = [],
    paymentTypes = [],
    contracts = [],
    storeUrl,
    openCreate = false,
    preselectedContractId = null,
}) {
    const { routes } = usePage().props;
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.q || '');
    const [dialog, setDialog] = useState(openCreate ? { payment: null } : null);
    const [toDelete, setToDelete] = useState(null);
    const [deleting, setDeleting] = useState(false);

    useEffect(() => {
        setDialog(openCreate ? { payment: null } : null);
    }, [openCreate]);

    useEffect(() => {
        const timer = setTimeout(() => {
            if (search === (filters.q || '')) {
                return;
            }

            router.get(
                routes.payments.index,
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
    }, [search, filters.q, filters.status, filters.contract_id, routes.payments.index]);

    function updateQuery(overrides = {}) {
        router.get(
            routes.payments.index,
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
        router.get(routes.payments.index, {}, { preserveState: true, preserveScroll: true, replace: true });
    }

    function deletePayment() {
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

    function verifyPayment(payment) {
        router.patch(
            payment.verify_url,
            { verification_status: 'terverifikasi' },
            { preserveScroll: true },
        );
    }

    function rejectPayment(payment) {
        router.patch(
            payment.verify_url,
            { verification_status: 'ditolak' },
            { preserveScroll: true },
        );
    }

    function visitPage(url) {
        if (!url) {
            return;
        }

        router.visit(url, { preserveScroll: true });
    }

    return (
        <AppLayout>
            <Head title={t('payments.title')} />

            <PageHeader
                title={t('payments.title')}
                description={t('payments.subtitle')}
                actions={
                    <Button type="button" onClick={() => setDialog({ payment: null })}>
                        <Plus className="size-4" />
                        {t('payments.add')}
                    </Button>
                }
            />

            <div className="mb-4 grid gap-3 rounded-xl border border-border bg-card p-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_190px_220px_auto]">
                <div className="relative">
                    <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('payments.searchPlaceholder')}
                        className="pl-9"
                        aria-label={t('payments.searchPlaceholder')}
                    />
                </div>

                <Select
                    value={filters.status || 'all'}
                    onValueChange={(value) => updateQuery({ status: value === 'all' ? '' : value })}
                >
                    <SelectTrigger aria-label={t('payments.filterStatus')}>
                        <SelectValue placeholder={t('payments.filterStatus')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('payments.filterStatus')}</SelectItem>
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
                    <SelectTrigger aria-label={t('payments.filterContract')}>
                        <SelectValue placeholder={t('payments.filterContract')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('payments.filterContract')}</SelectItem>
                        {contracts.map((contract) => (
                            <SelectItem key={contract.id} value={String(contract.id)}>
                                {contract.contract_number}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Button type="button" variant="outline" onClick={resetFilters}>
                    <RotateCcw className="size-4" />
                    {t('payments.reset')}
                </Button>
            </div>

            {payments.data.length === 0 ? (
                <EmptyState
                    icon="wallet"
                    title={t('payments.emptyTitle')}
                    description={t('payments.emptyDescription')}
                    action={
                        <Button type="button" onClick={() => setDialog({ payment: null })}>
                            <Plus className="size-4" />
                            {t('payments.add')}
                        </Button>
                    }
                />
            ) : (
                <Card className="gap-0">
                    <div className="p-5">
                        <PaymentList
                            payments={payments.data}
                            onEdit={(payment) => setDialog({ payment })}
                            onVerify={verifyPayment}
                            onReject={rejectPayment}
                            onDelete={setToDelete}
                        />
                    </div>

                    <div className="flex flex-col gap-3 border-t border-border px-4 py-3 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                        <span>
                            {t('payments.pagination.showing', {
                                from: payments.from || 0,
                                to: payments.to || 0,
                                total: payments.total,
                            })}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!payments.prev_page_url}
                                onClick={() => visitPage(payments.prev_page_url)}
                            >
                                {t('payments.pagination.previous')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!payments.next_page_url}
                                onClick={() => visitPage(payments.next_page_url)}
                            >
                                {t('payments.pagination.next')}
                            </Button>
                        </div>
                    </div>
                </Card>
            )}

            <PaymentFormDialog
                open={Boolean(dialog)}
                onClose={() => setDialog(null)}
                contracts={contracts}
                payment={dialog?.payment || null}
                preselectedContractId={dialog?.payment ? null : preselectedContractId}
                paymentTypes={paymentTypes}
                storeUrl={storeUrl}
            />

            <ConfirmDialog
                open={Boolean(toDelete)}
                title={t('payments.deleteConfirm.title')}
                description={t('payments.deleteConfirm.description')}
                confirmLabel={t('payments.deleteConfirm.confirm')}
                cancelLabel={t('payments.deleteConfirm.cancel')}
                processing={deleting}
                onConfirm={deletePayment}
                onCancel={() => setToDelete(null)}
            />
        </AppLayout>
    );
}
