import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, CalendarDays, FileText, Pencil, Plus, Trash2 } from 'lucide-react';
import { AppLayout } from '@/Layouts/AppLayout';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/Card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/Table';
import { ConfirmDialog } from '@/Components/shared/ConfirmDialog';
import { EmptyState } from '@/Components/shared/EmptyState';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { ContractFormDialog } from '@/Components/contracts/ContractFormDialog';
import { ContractStatusDialog } from '@/Components/contracts/ContractStatusDialog';
import { MilestoneFormDialog } from '@/Components/contracts/MilestoneFormDialog';
import { PaymentFormDialog } from '@/Components/payments/PaymentFormDialog';
import { PaymentList } from '@/Components/payments/PaymentList';
import { useTranslation } from '@/hooks/useTranslation';
import { formatCurrency, formatDate, formatDateOnly } from '@/lib/format';
import {
    contractStatusTone,
    milestonePaymentTone,
    milestoneWorkTone,
} from '@/lib/status';

export default function ContractsShow({
    contract,
    milestones = [],
    payments = [],
    contractStatuses = [],
    milestoneWorkStatuses = [],
    milestonePaymentStatuses = [],
    paymentTypes = [],
    contractIndexUrl,
    paymentIndexUrl,
    invoiceIndexUrl,
    milestoneStoreUrl,
    paymentStoreUrl,
}) {
    const { t, locale } = useTranslation();
    const [editOpen, setEditOpen] = useState(false);
    const [statusOpen, setStatusOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleting, setDeleting] = useState(false);
    const [milestoneDialog, setMilestoneDialog] = useState(null);
    const [milestoneToDelete, setMilestoneToDelete] = useState(null);
    const [deletingMilestone, setDeletingMilestone] = useState(false);
    const [paymentDialog, setPaymentDialog] = useState(null);
    const [paymentToDelete, setPaymentToDelete] = useState(null);
    const [deletingPayment, setDeletingPayment] = useState(false);

    const projectOptions = contract.project
        ? [
              {
                  id: contract.project_id,
                  name: contract.project.name,
                  company_name: contract.company?.name,
              },
          ]
        : [];

    const paymentContracts = [
        {
            id: contract.id,
            contract_number: contract.contract_number,
            status: contract.status,
            status_label: contract.status_label,
            project_name: contract.project?.name,
            company_name: contract.company?.name,
            milestones: milestones.map((milestone) => ({
                id: milestone.id,
                sequence_no: milestone.sequence_no,
                title: milestone.title,
            })),
        },
    ];

    function deleteContract() {
        setDeleting(true);
        router.delete(contract.delete_url, {
            onFinish: () => setDeleting(false),
            onSuccess: () => setDeleteOpen(false),
        });
    }

    function deleteMilestone() {
        if (!milestoneToDelete) {
            return;
        }

        setDeletingMilestone(true);
        router.delete(milestoneToDelete.delete_url, {
            preserveScroll: true,
            onFinish: () => setDeletingMilestone(false),
            onSuccess: () => setMilestoneToDelete(null),
        });
    }

    function deletePayment() {
        if (!paymentToDelete) {
            return;
        }

        setDeletingPayment(true);
        router.delete(paymentToDelete.delete_url, {
            preserveScroll: true,
            onFinish: () => setDeletingPayment(false),
            onSuccess: () => setPaymentToDelete(null),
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

    return (
        <AppLayout>
            <Head title={contract.contract_number} />

            <div className="mb-6">
                <Link
                    href={contractIndexUrl}
                    className="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
                >
                    <ArrowLeft className="size-3.5" />
                    {t('contracts.detail.back')}
                </Link>

                <div className="mt-4 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div className="min-w-0">
                        <h1 className="font-mono text-2xl font-semibold tracking-tight text-foreground sm:text-[26px]">
                            {contract.contract_number}
                        </h1>
                        <div className="mt-2.5 flex flex-wrap items-center gap-2">
                            <StatusBadge
                                tone={contractStatusTone[contract.status] || 'secondary'}
                            >
                                {contract.status_label}
                            </StatusBadge>
                            {contract.project && (
                                <Badge variant="outline">{contract.project.name}</Badge>
                            )}
                            {contract.company && (
                                <Badge variant="secondary">{contract.company.name}</Badge>
                            )}
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Button type="button" variant="outline" onClick={() => setEditOpen(true)}>
                            <Pencil className="size-4" />
                            {t('contracts.detail.edit')}
                        </Button>
                        <Button type="button" onClick={() => setStatusOpen(true)}>
                            {t('contracts.detail.changeStatus')}
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            onClick={() => setDeleteOpen(true)}
                        >
                            <Trash2 className="size-4" />
                            {t('contracts.detail.delete')}
                        </Button>
                    </div>
                </div>
            </div>

            <div className="grid gap-4 lg:grid-cols-[0.85fr_1.15fr]">
                <div className="space-y-4">
                    <Card>
                        <CardHeader className="border-b border-border">
                            <CardTitle>{t('contracts.detail.infoTitle')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 pt-5 text-sm">
                            <div className="flex items-center justify-between gap-4">
                                <span className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                    {t('contracts.detail.value')}
                                </span>
                                <span className="font-mono text-lg font-semibold text-foreground">
                                    {formatCurrency(contract.base_contract_value)}
                                </span>
                            </div>
                            <div className="flex items-center justify-between gap-4 border-t border-border pt-3">
                                <span className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                    {t('contracts.detail.project')}
                                </span>
                                {contract.project ? (
                                    <Link
                                        href={contract.project.show_url}
                                        className="text-right font-medium text-foreground hover:text-primary-strong"
                                    >
                                        {contract.project.name}
                                    </Link>
                                ) : (
                                    '-'
                                )}
                            </div>
                            <div className="flex items-center justify-between gap-4 border-t border-border pt-3">
                                <span className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                    {t('contracts.detail.company')}
                                </span>
                                {contract.company ? (
                                    <Link
                                        href={contract.company.show_url}
                                        className="text-right font-medium text-foreground hover:text-primary-strong"
                                    >
                                        {contract.company.name}
                                    </Link>
                                ) : (
                                    '-'
                                )}
                            </div>
                            <div className="flex items-center justify-between gap-4 border-t border-border pt-3">
                                <span className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                    {t('contracts.detail.signedBy')}
                                </span>
                                <span className="text-right text-foreground">
                                    {contract.approved_by_name || '-'}
                                </span>
                            </div>
                            <div className="flex items-center justify-between gap-4 border-t border-border pt-3">
                                <span className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                    {t('contracts.detail.signedAt')}
                                </span>
                                <span className="inline-flex items-center gap-1.5 font-mono text-xs text-foreground">
                                    {contract.signed_at ? (
                                        <>
                                            <CalendarDays className="size-3.5 text-muted-foreground" />
                                            {formatDateOnly(contract.signed_at, locale)}
                                        </>
                                    ) : (
                                        '-'
                                    )}
                                </span>
                            </div>

                            <div className="space-y-2 border-t border-border pt-3">
                                <p className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                    {t('contracts.detail.files')}
                                </p>
                                <div className="flex flex-wrap gap-2">
                                    {contract.contract_file_url ? (
                                        <Button asChild variant="outline" size="sm">
                                            <a
                                                href={contract.contract_file_url}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <FileText className="size-3.5" />
                                                {t('contracts.detail.contractFile')}
                                            </a>
                                        </Button>
                                    ) : (
                                        <span className="text-xs text-muted-foreground">
                                            {t('contracts.detail.noFile')}
                                        </span>
                                    )}
                                    {contract.signed_file_url && (
                                        <Button asChild variant="outline" size="sm">
                                            <a
                                                href={contract.signed_file_url}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <FileText className="size-3.5" />
                                                {t('contracts.detail.signedFile')}
                                            </a>
                                        </Button>
                                    )}
                                    {contract.template_pdf_urls?.spk && (
                                        <Button asChild variant="outline" size="sm">
                                            <a
                                                href={contract.template_pdf_urls.spk}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <FileText className="size-3.5" />
                                                {t('contracts.detail.pdfSpk')}
                                            </a>
                                        </Button>
                                    )}
                                    {contract.template_pdf_urls?.nda && (
                                        <Button asChild variant="outline" size="sm">
                                            <a
                                                href={contract.template_pdf_urls.nda}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <FileText className="size-3.5" />
                                                {t('contracts.detail.pdfNda')}
                                            </a>
                                        </Button>
                                    )}
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex-row items-center justify-between gap-3 border-b border-border">
                            <CardTitle>{t('contracts.detail.milestonesTitle')}</CardTitle>
                            <Button
                                type="button"
                                size="sm"
                                onClick={() => setMilestoneDialog({ milestone: null })}
                            >
                                <Plus className="size-4" />
                                {t('contracts.detail.addMilestone')}
                            </Button>
                        </CardHeader>
                        <CardContent className="p-0">
                            {milestones.length === 0 ? (
                                <div className="p-5">
                                    <EmptyState
                                        icon="folder-kanban"
                                        title={t('contracts.detail.emptyMilestones')}
                                    />
                                </div>
                            ) : (
                                <Table className="min-w-[720px]">
                                    <TableHeader className="bg-muted/40">
                                        <TableRow className="hover:bg-transparent">
                                            <TableHead className="pl-5">#</TableHead>
                                            <TableHead>
                                                {t('contracts.detail.milestoneDialog.title')}
                                            </TableHead>
                                            <TableHead>
                                                {t('contracts.detail.milestoneDialog.workStatus')}
                                            </TableHead>
                                            <TableHead>
                                                {t('contracts.detail.milestoneDialog.paymentStatus')}
                                            </TableHead>
                                            <TableHead className="text-right">
                                                {t('contracts.detail.milestoneDialog.termAmount')}
                                            </TableHead>
                                            <TableHead className="pr-5 text-right">
                                                {t('clients.show.pics.actions')}
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {milestones.map((milestone) => (
                                            <TableRow key={milestone.id}>
                                                <TableCell className="pl-5 font-mono text-xs text-muted-foreground">
                                                    {milestone.sequence_no}
                                                </TableCell>
                                                <TableCell>
                                                    <p className="font-medium text-foreground">
                                                        {milestone.title}
                                                    </p>
                                                    {milestone.due_date && (
                                                        <p className="mt-0.5 font-mono text-[10px] text-muted-foreground">
                                                            {formatDateOnly(milestone.due_date, locale)}
                                                        </p>
                                                    )}
                                                </TableCell>
                                                <TableCell>
                                                    <StatusBadge
                                                        tone={
                                                            milestoneWorkTone[
                                                                milestone.work_status
                                                            ] || 'secondary'
                                                        }
                                                    >
                                                        {milestone.work_status_label}
                                                    </StatusBadge>
                                                </TableCell>
                                                <TableCell>
                                                    <StatusBadge
                                                        tone={
                                                            milestonePaymentTone[
                                                                milestone.payment_status
                                                            ] || 'secondary'
                                                        }
                                                    >
                                                        {milestone.payment_status_label}
                                                    </StatusBadge>
                                                </TableCell>
                                                <TableCell className="text-right font-mono text-xs text-foreground">
                                                    {formatCurrency(milestone.termin_amount)}
                                                </TableCell>
                                                <TableCell className="pr-5">
                                                    <div className="flex justify-end gap-1">
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-sm"
                                                            onClick={() =>
                                                                setMilestoneDialog({ milestone })
                                                            }
                                                            aria-label={t('contracts.detail.edit')}
                                                        >
                                                            <Pencil className="size-3.5" />
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-sm"
                                                            onClick={() =>
                                                                setMilestoneToDelete(milestone)
                                                            }
                                                            aria-label={t('contracts.detail.delete')}
                                                        >
                                                            <Trash2 className="size-3.5" />
                                                        </Button>
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            )}
                        </CardContent>
                    </Card>
                </div>

                <div className="space-y-4">
                    <Card>
                        <CardHeader className="flex-row items-center justify-between gap-3 border-b border-border">
                            <div>
                                <CardTitle>{t('contracts.detail.paymentsTitle')}</CardTitle>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    <Link
                                        href={`${paymentIndexUrl}?contract_id=${contract.id}`}
                                        className="font-medium text-primary-strong hover:underline"
                                    >
                                        {t('payments.title')}
                                    </Link>
                                </p>
                            </div>
                            <div className="flex flex-wrap items-center gap-2">
                                <Button asChild variant="outline" size="sm">
                                    <Link
                                        href={`${invoiceIndexUrl}?contract_id=${contract.id}&create=1`}
                                    >
                                        {t('invoices.add')}
                                    </Link>
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={() => setPaymentDialog({ payment: null })}
                                >
                                    <Plus className="size-4" />
                                    {t('contracts.detail.addPayment')}
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent className="pt-5">
                            {payments.length === 0 ? (
                                <EmptyState
                                    icon="wallet"
                                    title={t('contracts.detail.emptyPayments')}
                                />
                            ) : (
                                <PaymentList
                                    payments={payments}
                                    onEdit={(payment) => setPaymentDialog({ payment })}
                                    onVerify={verifyPayment}
                                    onReject={rejectPayment}
                                    onDelete={setPaymentToDelete}
                                />
                            )}
                        </CardContent>
                    </Card>

                    <p className="text-right font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                        {t('clients.show.created')} {formatDate(contract.created_at, locale)}
                    </p>
                </div>
            </div>

            <ContractFormDialog
                open={editOpen}
                onClose={() => setEditOpen(false)}
                projects={projectOptions}
                contract={contract}
                storeUrl={contract.update_url}
            />

            <ContractStatusDialog
                open={statusOpen}
                onClose={() => setStatusOpen(false)}
                contract={contract}
                statuses={contractStatuses}
            />

            <MilestoneFormDialog
                open={Boolean(milestoneDialog)}
                onClose={() => setMilestoneDialog(null)}
                milestone={milestoneDialog?.milestone || null}
                contractNumber={contract.contract_number}
                workStatuses={milestoneWorkStatuses}
                paymentStatuses={milestonePaymentStatuses}
                storeUrl={milestoneStoreUrl}
            />

            <PaymentFormDialog
                open={Boolean(paymentDialog)}
                onClose={() => setPaymentDialog(null)}
                contracts={paymentContracts}
                payment={paymentDialog?.payment || null}
                preselectedContractId={contract.id}
                paymentTypes={paymentTypes}
                storeUrl={paymentStoreUrl}
            />

            <ConfirmDialog
                open={Boolean(milestoneToDelete)}
                title={t('contracts.detail.milestoneDeleteConfirm.title')}
                description={t('contracts.detail.milestoneDeleteConfirm.description', {
                    title: milestoneToDelete?.title || '',
                })}
                confirmLabel={t('contracts.detail.milestoneDeleteConfirm.confirm')}
                cancelLabel={t('contracts.detail.milestoneDeleteConfirm.cancel')}
                processing={deletingMilestone}
                onConfirm={deleteMilestone}
                onCancel={() => setMilestoneToDelete(null)}
            />

            <ConfirmDialog
                open={Boolean(paymentToDelete)}
                title={t('payments.deleteConfirm.title')}
                description={t('payments.deleteConfirm.description')}
                confirmLabel={t('payments.deleteConfirm.confirm')}
                cancelLabel={t('payments.deleteConfirm.cancel')}
                processing={deletingPayment}
                onConfirm={deletePayment}
                onCancel={() => setPaymentToDelete(null)}
            />

            <ConfirmDialog
                open={deleteOpen}
                title={t('contracts.deleteConfirm.title')}
                description={t('contracts.deleteConfirm.description')}
                confirmLabel={t('contracts.deleteConfirm.confirm')}
                cancelLabel={t('contracts.deleteConfirm.cancel')}
                processing={deleting}
                onConfirm={deleteContract}
                onCancel={() => setDeleteOpen(false)}
            />
        </AppLayout>
    );
}
