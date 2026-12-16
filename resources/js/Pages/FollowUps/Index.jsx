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
import { Tabs, TabsList, TabsTrigger } from '@/Components/ui/Tabs';
import { ConfirmDialog } from '@/Components/shared/ConfirmDialog';
import { EmptyState } from '@/Components/shared/EmptyState';
import { PageHeader } from '@/Components/shared/PageHeader';
import { FollowUpFormDialog } from '@/Components/followups/FollowUpFormDialog';
import { FollowUpList } from '@/Components/followups/FollowUpList';
import { WhatsAppDialog } from '@/Components/shared/WhatsAppDialog';
import { useTranslation } from '@/hooks/useTranslation';

export default function FollowUpsIndex({
    followUps,
    filters = {},
    counts = {},
    companies = [],
    triggerModes = [],
    topics = [],
    followUpStatuses = [],
    storeUrl,
    openCreate = false,
    preselectedCompanyId = null,
    preselectedProjectId = null,
}) {
    const { routes } = usePage().props;
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.q || '');
    const [dialog, setDialog] = useState(openCreate ? { followUp: null } : null);
    const [toDelete, setToDelete] = useState(null);
    const [deleting, setDeleting] = useState(false);
    const [whatsApp, setWhatsApp] = useState(null);

    useEffect(() => {
        setDialog(openCreate ? { followUp: null } : null);
    }, [openCreate]);

    useEffect(() => {
        const timer = setTimeout(() => {
            if (search === (filters.q || '')) {
                return;
            }

            router.get(
                routes.followUps.index,
                {
                    tab: filters.tab || 'today',
                    q: search || undefined,
                    company_id: filters.company_id || undefined,
                    page: undefined,
                },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);

        return () => clearTimeout(timer);
    }, [search, filters.q, filters.tab, filters.company_id, routes.followUps.index]);

    function updateQuery(overrides = {}) {
        router.get(
            routes.followUps.index,
            {
                tab: overrides.tab ?? filters.tab ?? 'today',
                q: overrides.q !== undefined ? overrides.q : search || undefined,
                company_id:
                    overrides.company_id !== undefined
                        ? overrides.company_id || undefined
                        : filters.company_id || undefined,
                page: undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function resetFilters() {
        setSearch('');
        router.get(
            routes.followUps.index,
            { tab: filters.tab || 'today' },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function visitPage(url) {
        if (!url) {
            return;
        }

        router.visit(url, { preserveScroll: true });
    }

    function openCreateDialog() {
        setDialog({ followUp: null });
    }

    function closeDialog() {
        setDialog(null);

        if (typeof window !== 'undefined') {
            const params = new URLSearchParams(window.location.search);

            if (params.has('create') || window.location.pathname.endsWith('/follow-ups/create')) {
                router.get(
                    routes.followUps.index,
                    { tab: filters.tab || 'today' },
                    { replace: true, preserveState: true, preserveScroll: true },
                );
            }
        }
    }

    function deleteFollowUp() {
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

    function openWhatsApp(followUp) {
        setWhatsApp({
            defaultCategory: 'follow_up',
            recipient: {
                name: followUp.pic?.name || '',
                phone: followUp.pic?.phone || '',
            },
            context: {
                company: followUp.company?.name || '',
                project: followUp.project?.name || '',
                pic: followUp.pic?.name || '',
            },
        });
    }

    const tabs = [
        { key: 'today', label: t('followUps.tabs.today') },
        { key: 'overdue', label: t('followUps.tabs.overdue') },
        { key: 'upcoming', label: t('followUps.tabs.upcoming') },
        { key: 'history', label: t('followUps.tabs.history') },
    ];

    return (
        <AppLayout>
            <Head title={t('followUps.title')} />

            <PageHeader
                title={t('followUps.title')}
                description={t('followUps.subtitle')}
                actions={
                    <Button type="button" onClick={openCreateDialog}>
                        <Plus className="size-4" />
                        {t('followUps.add')}
                    </Button>
                }
            />

            <div className="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <Tabs
                    value={filters.tab || 'today'}
                    onValueChange={(value) => updateQuery({ tab: value })}
                >
                    <TabsList className="max-w-full overflow-x-auto">
                        {tabs.map((tab) => (
                            <TabsTrigger key={tab.key} value={tab.key}>
                                {tab.label}
                                <span className="ml-1 font-mono text-[10px] text-muted-foreground">
                                    {counts[tab.key] ?? 0}
                                </span>
                            </TabsTrigger>
                        ))}
                    </TabsList>
                </Tabs>

                <div className="grid gap-3 sm:grid-cols-[minmax(0,1fr)_200px_auto] lg:w-[640px]">
                    <div className="relative">
                        <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder={t('followUps.searchPlaceholder')}
                            className="pl-9"
                            aria-label={t('followUps.searchPlaceholder')}
                        />
                    </div>

                    <Select
                        value={filters.company_id ? String(filters.company_id) : 'all'}
                        onValueChange={(value) =>
                            updateQuery({ company_id: value === 'all' ? '' : value })
                        }
                    >
                        <SelectTrigger aria-label={t('followUps.filterCompany')}>
                            <SelectValue placeholder={t('followUps.filterCompany')} />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{t('followUps.filterCompany')}</SelectItem>
                            {companies.map((company) => (
                                <SelectItem key={company.id} value={String(company.id)}>
                                    {company.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Button type="button" variant="outline" onClick={resetFilters}>
                        <RotateCcw className="size-4" />
                        {t('followUps.reset')}
                    </Button>
                </div>
            </div>

            {followUps.data.length === 0 ? (
                <EmptyState
                    icon="calendar-check"
                    title={t('followUps.emptyTitle')}
                    description={t('followUps.emptyDescription')}
                    action={
                        <Button type="button" onClick={openCreateDialog}>
                            <Plus className="size-4" />
                            {t('followUps.add')}
                        </Button>
                    }
                />
            ) : (
                <Card className="gap-0">
                    <div className="p-5">
                        <FollowUpList
                            followUps={followUps.data}
                            onEdit={(followUp) => setDialog({ followUp })}
                            onDelete={setToDelete}
                            onWhatsApp={openWhatsApp}
                        />
                    </div>
                    <div className="flex flex-col gap-3 border-t border-border px-4 py-3 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                        <span>
                            {t('followUps.pagination.showing', {
                                from: followUps.from || 0,
                                to: followUps.to || 0,
                                total: followUps.total,
                            })}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!followUps.prev_page_url}
                                onClick={() => visitPage(followUps.prev_page_url)}
                            >
                                {t('followUps.pagination.previous')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!followUps.next_page_url}
                                onClick={() => visitPage(followUps.next_page_url)}
                            >
                                {t('followUps.pagination.next')}
                            </Button>
                        </div>
                    </div>
                </Card>
            )}

            <FollowUpFormDialog
                open={Boolean(dialog)}
                onClose={closeDialog}
                companies={companies}
                triggerModes={triggerModes}
                topics={topics}
                statuses={followUpStatuses}
                followUp={dialog?.followUp || null}
                preselectedCompanyId={dialog?.followUp ? null : preselectedCompanyId}
                preselectedProjectId={dialog?.followUp ? null : preselectedProjectId}
                storeUrl={storeUrl}
            />

            <WhatsAppDialog
                open={Boolean(whatsApp)}
                onClose={() => setWhatsApp(null)}
                recipient={whatsApp?.recipient || {}}
                context={whatsApp?.context || {}}
                defaultCategory={whatsApp?.defaultCategory || 'follow_up'}
            />

            <ConfirmDialog
                open={Boolean(toDelete)}
                title={t('followUps.deleteConfirm.title')}
                description={t('followUps.deleteConfirm.description')}
                confirmLabel={t('followUps.deleteConfirm.confirm')}
                cancelLabel={t('followUps.deleteConfirm.cancel')}
                processing={deleting}
                onConfirm={deleteFollowUp}
                onCancel={() => setToDelete(null)}
            />
        </AppLayout>
    );
}
