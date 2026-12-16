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
import { RetentionFormDialog } from '@/Components/retentions/RetentionFormDialog';
import { RetentionList } from '@/Components/retentions/RetentionList';
import { useTranslation } from '@/hooks/useTranslation';

export default function RetentionsIndex({
    activities,
    filters = {},
    counts = {},
    companies = [],
    activityTypes = [],
    statuses = [],
    storeUrl,
    indexUrl,
    openCreate = false,
    preselectedCompanyId = null,
    preselectedProjectId = null,
}) {
    const { routes } = usePage().props;
    const { t } = useTranslation();
    const baseUrl = indexUrl || routes?.retentions?.index || '/retentions';
    const [search, setSearch] = useState(filters.q || '');
    const [dialog, setDialog] = useState(openCreate ? { activity: null } : null);
    const [toDelete, setToDelete] = useState(null);
    const [deleting, setDeleting] = useState(false);

    useEffect(() => {
        setDialog(openCreate ? { activity: null } : null);
    }, [openCreate]);

    useEffect(() => {
        const timer = setTimeout(() => {
            if (search === (filters.q || '')) {
                return;
            }

            router.get(
                baseUrl,
                {
                    tab: filters.tab || 'all',
                    q: search || undefined,
                    activity_type: filters.activity_type || undefined,
                    company_id: filters.company_id || undefined,
                    project_id: filters.project_id || undefined,
                    page: undefined,
                },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);

        return () => clearTimeout(timer);
    }, [
        search,
        filters.q,
        filters.tab,
        filters.activity_type,
        filters.company_id,
        filters.project_id,
        baseUrl,
    ]);

    function updateQuery(overrides = {}) {
        router.get(
            baseUrl,
            {
                tab: overrides.tab ?? filters.tab ?? 'all',
                q: overrides.q !== undefined ? overrides.q : search || undefined,
                activity_type:
                    overrides.activity_type !== undefined
                        ? overrides.activity_type || undefined
                        : filters.activity_type || undefined,
                company_id:
                    overrides.company_id !== undefined
                        ? overrides.company_id || undefined
                        : filters.company_id || undefined,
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
        router.get(
            baseUrl,
            { tab: filters.tab || 'all' },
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
        setDialog({ activity: null });
    }

    function closeDialog() {
        setDialog(null);

        if (typeof window !== 'undefined') {
            const params = new URLSearchParams(window.location.search);

            if (params.has('create') || window.location.pathname.endsWith('/retentions/create')) {
                router.get(
                    baseUrl,
                    { tab: filters.tab || 'all' },
                    { replace: true, preserveState: true, preserveScroll: true },
                );
            }
        }
    }

    function deleteActivity() {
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

    const tabs = [
        { key: 'all', label: t('retentions.tabs.all') },
        { key: 'follow_up', label: t('retentions.tabs.follow_up') },
        { key: 'done', label: t('retentions.tabs.done') },
    ];

    const hasNoRetensiCompany = companies.length === 0 && (counts.all ?? 0) === 0;

    return (
        <AppLayout>
            <Head title={t('retentions.title')} />

            <PageHeader
                title={t('retentions.title')}
                description={t('retentions.subtitle')}
                actions={
                    <Button
                        type="button"
                        onClick={openCreateDialog}
                        disabled={companies.length === 0}
                        title={
                            companies.length === 0 ? t('retentions.noRetensiCompany') : undefined
                        }
                    >
                        <Plus className="size-4" />
                        {t('retentions.add')}
                    </Button>
                }
            />

            {hasNoRetensiCompany && (
                <div className="mb-4 rounded-lg border border-warning/30 bg-warning/10 px-4 py-3 text-sm leading-relaxed text-warning">
                    {t('retentions.noRetensiCompany')}
                </div>
            )}

            <div className="mb-4 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <Tabs
                    value={filters.tab || 'all'}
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

                <div className="grid gap-3 sm:grid-cols-2 xl:w-[760px] xl:grid-cols-[minmax(0,1fr)_170px_220px_auto]">
                    <div className="relative sm:col-span-2 xl:col-span-1">
                        <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder={t('retentions.searchPlaceholder')}
                            className="pl-9"
                            aria-label={t('retentions.searchPlaceholder')}
                        />
                    </div>

                    <Select
                        value={filters.activity_type || 'all'}
                        onValueChange={(value) =>
                            updateQuery({ activity_type: value === 'all' ? '' : value })
                        }
                    >
                        <SelectTrigger aria-label={t('retentions.filterType')}>
                            <SelectValue placeholder={t('retentions.filterType')} />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{t('retentions.filterType')}</SelectItem>
                            {activityTypes.map((type) => (
                                <SelectItem key={type.value} value={type.value}>
                                    {type.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Select
                        value={filters.company_id ? String(filters.company_id) : 'all'}
                        onValueChange={(value) =>
                            updateQuery({
                                company_id: value === 'all' ? '' : value,
                                project_id: '',
                            })
                        }
                    >
                        <SelectTrigger aria-label={t('retentions.filterCompany')}>
                            <SelectValue placeholder={t('retentions.filterCompany')} />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{t('retentions.filterCompany')}</SelectItem>
                            {companies.map((company) => (
                                <SelectItem key={company.id} value={String(company.id)}>
                                    {company.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Button type="button" variant="outline" onClick={resetFilters}>
                        <RotateCcw className="size-4" />
                        {t('retentions.reset')}
                    </Button>
                </div>
            </div>

            {activities.data.length === 0 ? (
                <EmptyState
                    icon="life-buoy"
                    title={t('retentions.emptyTitle')}
                    description={t('retentions.emptyDescription')}
                    action={
                        companies.length > 0 ? (
                            <Button type="button" onClick={openCreateDialog}>
                                <Plus className="size-4" />
                                {t('retentions.add')}
                            </Button>
                        ) : undefined
                    }
                />
            ) : (
                <Card className="gap-0">
                    <div className="p-5">
                        <RetentionList
                            activities={activities.data}
                            onEdit={(activity) => setDialog({ activity })}
                            onDelete={setToDelete}
                        />
                    </div>

                    <div className="flex flex-col gap-3 border-t border-border px-4 py-3 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                        <span>
                            {t('retentions.pagination.showing', {
                                from: activities.from || 0,
                                to: activities.to || 0,
                                total: activities.total,
                            })}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!activities.prev_page_url}
                                onClick={() => visitPage(activities.prev_page_url)}
                            >
                                {t('retentions.pagination.previous')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!activities.next_page_url}
                                onClick={() => visitPage(activities.next_page_url)}
                            >
                                {t('retentions.pagination.next')}
                            </Button>
                        </div>
                    </div>
                </Card>
            )}

            <RetentionFormDialog
                open={Boolean(dialog)}
                onClose={closeDialog}
                companies={companies}
                activityTypes={activityTypes}
                statuses={statuses}
                activity={dialog?.activity || null}
                preselectedCompanyId={dialog?.activity ? null : preselectedCompanyId}
                preselectedProjectId={dialog?.activity ? null : preselectedProjectId}
                storeUrl={storeUrl}
            />

            <ConfirmDialog
                open={Boolean(toDelete)}
                title={t('retentions.deleteConfirm.title')}
                description={t('retentions.deleteConfirm.description')}
                confirmLabel={t('retentions.deleteConfirm.confirm')}
                cancelLabel={t('retentions.deleteConfirm.cancel')}
                processing={deleting}
                onConfirm={deleteActivity}
                onCancel={() => setToDelete(null)}
            />
        </AppLayout>
    );
}
