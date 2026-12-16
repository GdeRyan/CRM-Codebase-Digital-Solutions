import { useEffect, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    FileText,
    MessageCircle,
    Pencil,
    Plus,
    RotateCcw,
    Search,
    Trash2,
} from 'lucide-react';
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
import { WhatsAppDialog } from '@/Components/shared/WhatsAppDialog';
import { ProposalFormDialog } from '@/Components/proposals/ProposalFormDialog';
import { ProposalStatusDialog } from '@/Components/proposals/ProposalStatusDialog';
import { useTranslation } from '@/hooks/useTranslation';
import { formatCurrency, formatDate } from '@/lib/format';
import { proposalStatusTone } from '@/lib/status';

export default function ProposalsIndex({
    proposals,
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
    const [dialog, setDialog] = useState(openCreate ? { proposal: null } : null);
    const [statusProposal, setStatusProposal] = useState(null);
    const [toDelete, setToDelete] = useState(null);
    const [deleting, setDeleting] = useState(false);
    const [whatsApp, setWhatsApp] = useState(null);

    useEffect(() => {
        setDialog(openCreate ? { proposal: null } : null);
    }, [openCreate]);

    useEffect(() => {
        const timer = setTimeout(() => {
            if (search === (filters.q || '')) {
                return;
            }

            router.get(
                routes.proposals.index,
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
    }, [search, filters.q, filters.status, filters.project_id, routes.proposals.index]);

    function updateQuery(overrides = {}) {
        router.get(
            routes.proposals.index,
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
        router.get(routes.proposals.index, {}, { preserveState: true, preserveScroll: true, replace: true });
    }

    function closeDialog() {
        setDialog(null);

        if (typeof window !== 'undefined') {
            const params = new URLSearchParams(window.location.search);

            if (params.has('create') || window.location.pathname.endsWith('/proposals/create')) {
                router.get(
                    routes.proposals.index,
                    {},
                    { replace: true, preserveState: true, preserveScroll: true },
                );
            }
        }
    }

    function deleteProposal() {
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

    function openProposalWhatsApp(proposal) {
        const pic = proposal.project?.company?.primary_pic;

        if (!pic?.phone) {
            return;
        }

        setWhatsApp({
            defaultCategory: 'proposal',
            recipient: { name: pic.name, phone: pic.phone },
            context: {
                company: proposal.project?.company?.name || '',
                project: proposal.project?.name || '',
                pic: pic.name,
                amount: formatCurrency(proposal.snapshot_total_cost),
                proposal_version: proposal.version_label,
            },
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
            <Head title={t('proposals.title')} />

            <PageHeader
                title={t('proposals.title')}
                description={t('proposals.subtitle')}
                actions={
                    <Button type="button" onClick={() => setDialog({ proposal: null })}>
                        <Plus className="size-4" />
                        {t('proposals.add')}
                    </Button>
                }
            />

            <div className="mb-4 grid gap-3 rounded-xl border border-border bg-card p-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_190px_220px_auto]">
                <div className="relative">
                    <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('proposals.searchPlaceholder')}
                        className="pl-9"
                        aria-label={t('proposals.searchPlaceholder')}
                    />
                </div>

                <Select
                    value={filters.status || 'all'}
                    onValueChange={(value) => updateQuery({ status: value === 'all' ? '' : value })}
                >
                    <SelectTrigger aria-label={t('proposals.filterStatus')}>
                        <SelectValue placeholder={t('proposals.filterStatus')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('proposals.filterStatus')}</SelectItem>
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
                    <SelectTrigger aria-label={t('proposals.filterProject')}>
                        <SelectValue placeholder={t('proposals.filterProject')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('proposals.filterProject')}</SelectItem>
                        {projects.map((project) => (
                            <SelectItem key={project.id} value={String(project.id)}>
                                {project.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Button type="button" variant="outline" onClick={resetFilters}>
                    <RotateCcw className="size-4" />
                    {t('proposals.reset')}
                </Button>
            </div>

            {proposals.data.length === 0 ? (
                <EmptyState
                    icon="folder-kanban"
                    title={t('proposals.emptyTitle')}
                    description={t('proposals.emptyDescription')}
                    action={
                        <Button type="button" onClick={() => setDialog({ proposal: null })}>
                            <Plus className="size-4" />
                            {t('proposals.add')}
                        </Button>
                    }
                />
            ) : (
                <Card className="gap-0">
                    <div className="divide-y divide-border">
                        {proposals.data.map((proposal) => (
                            <div key={proposal.id} className="p-5">
                                <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                    <div className="min-w-0 flex-1 space-y-2.5">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge variant="outline">
                                                {t('proposals.card.version', {
                                                    version: proposal.version_label,
                                                })}
                                            </Badge>
                                            <StatusBadge
                                                tone={
                                                    proposalStatusTone[proposal.status] || 'secondary'
                                                }
                                            >
                                                {proposal.status_label}
                                            </StatusBadge>
                                            <span className="font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                                {formatDate(proposal.created_at, locale)}
                                            </span>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                                            {proposal.project ? (
                                                <>
                                                    <Link
                                                        href={proposal.project.show_url}
                                                        className="font-semibold text-foreground hover:text-primary-strong"
                                                    >
                                                        {proposal.project.name}
                                                    </Link>
                                                    {proposal.project.company && (
                                                        <>
                                                            <span className="text-muted-foreground">
                                                                ·
                                                            </span>
                                                            <Link
                                                                href={
                                                                    proposal.project.company.show_url
                                                                }
                                                                className="text-muted-foreground hover:text-foreground"
                                                            >
                                                                {proposal.project.company.name}
                                                            </Link>
                                                        </>
                                                    )}
                                                </>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    {t('proposals.card.noData')}
                                                </span>
                                            )}
                                        </div>

                                        <div className="flex flex-wrap items-baseline gap-x-6 gap-y-1">
                                            <div>
                                                <p className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                                    {t('proposals.card.cost')}
                                                </p>
                                                <p className="mt-0.5 font-mono text-lg font-semibold text-foreground">
                                                    {formatCurrency(proposal.snapshot_total_cost)}
                                                </p>
                                            </div>
                                            {proposal.uploaded_by && (
                                                <p className="text-xs text-muted-foreground">
                                                    {t('proposals.card.uploadedBy')}:{' '}
                                                    {proposal.uploaded_by}
                                                </p>
                                            )}
                                        </div>

                                        {proposal.revision_notes && (
                                            <div className="max-w-3xl rounded-lg border border-border bg-muted/30 px-3 py-2">
                                                <p className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                                    {t('proposals.card.notes')}
                                                </p>
                                                <p className="mt-1 text-sm leading-relaxed text-foreground">
                                                    {proposal.revision_notes}
                                                </p>
                                            </div>
                                        )}
                                    </div>

                                    <div className="flex shrink-0 flex-col gap-1.5 lg:w-44">
                                        <Button asChild variant="outline" size="sm">
                                            <a
                                                href={proposal.pdf_url}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <FileText className="size-3.5" />
                                                {t('proposals.card.templatePdf')}
                                            </a>
                                        </Button>
                                        {proposal.file_url && (
                                            <Button asChild variant="outline" size="sm">
                                                <a
                                                    href={proposal.file_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                >
                                                    <FileText className="size-3.5" />
                                                    {t('proposals.card.viewFile')}
                                                </a>
                                            </Button>
                                        )}
                                        {proposal.project?.company?.primary_pic?.phone && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                onClick={() => openProposalWhatsApp(proposal)}
                                            >
                                                <MessageCircle className="size-3.5" />
                                                {t('whatsapp.send')}
                                            </Button>
                                        )}
                                        <div className="flex flex-wrap gap-1">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => setDialog({ proposal })}
                                            >
                                                <Pencil className="size-3.5" />
                                                {t('proposals.card.edit')}
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => setStatusProposal(proposal)}
                                            >
                                                {t('proposals.card.changeStatus')}
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon-sm"
                                                onClick={() => setToDelete(proposal)}
                                                aria-label={t('proposals.card.delete')}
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
                            {t('proposals.pagination.showing', {
                                from: proposals.from || 0,
                                to: proposals.to || 0,
                                total: proposals.total,
                            })}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!proposals.prev_page_url}
                                onClick={() => visitPage(proposals.prev_page_url)}
                            >
                                {t('proposals.pagination.previous')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!proposals.next_page_url}
                                onClick={() => visitPage(proposals.next_page_url)}
                            >
                                {t('proposals.pagination.next')}
                            </Button>
                        </div>
                    </div>
                </Card>
            )}

            <ProposalFormDialog
                open={Boolean(dialog)}
                onClose={closeDialog}
                projects={projects}
                proposal={dialog?.proposal || null}
                preselectedProjectId={dialog?.proposal ? null : preselectedProjectId}
                storeUrl={storeUrl}
            />

            <ProposalStatusDialog
                open={Boolean(statusProposal)}
                onClose={() => setStatusProposal(null)}
                proposal={statusProposal}
                statuses={statuses}
            />

            <WhatsAppDialog
                open={Boolean(whatsApp)}
                onClose={() => setWhatsApp(null)}
                recipient={whatsApp?.recipient || {}}
                context={whatsApp?.context || {}}
                defaultCategory={whatsApp?.defaultCategory || 'proposal'}
            />

            <ConfirmDialog
                open={Boolean(toDelete)}
                title={t('proposals.deleteConfirm.title')}
                description={t('proposals.deleteConfirm.description')}
                confirmLabel={t('proposals.deleteConfirm.confirm')}
                cancelLabel={t('proposals.deleteConfirm.cancel')}
                processing={deleting}
                onConfirm={deleteProposal}
                onCancel={() => setToDelete(null)}
            />
        </AppLayout>
    );
}
