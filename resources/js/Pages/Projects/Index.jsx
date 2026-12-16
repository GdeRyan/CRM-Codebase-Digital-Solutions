import { useEffect, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import { Plus, RotateCcw, Search } from 'lucide-react';
import { AppLayout } from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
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
import { ProjectCard } from '@/Components/projects/ProjectCard';
import { ProjectFormDialog } from '@/Components/projects/ProjectFormDialog';
import { useTranslation } from '@/hooks/useTranslation';

export default function ProjectsIndex({
    projects,
    filters = {},
    companies = [],
    statuses = [],
    serviceTypes = [],
    storeUrl,
    openCreate = false,
    preselectedCompanyId = null,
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
                routes.projects.index,
                {
                    q: search || undefined,
                    status: filters.status || undefined,
                    company_id: filters.company_id || undefined,
                    page: undefined,
                },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);

        return () => clearTimeout(timer);
    }, [search, filters.q, filters.status, filters.company_id, routes.projects.index]);

    function applyFilter(key, value) {
        router.get(
            routes.projects.index,
            {
                q: search || undefined,
                status: key === 'status' ? value || undefined : filters.status || undefined,
                company_id:
                    key === 'company_id' ? value || undefined : filters.company_id || undefined,
                page: undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function resetFilters() {
        setSearch('');
        router.get(routes.projects.index, {}, { preserveState: true, preserveScroll: true, replace: true });
    }

    function visitPage(url) {
        if (!url) {
            return;
        }

        router.visit(url, { preserveScroll: true });
    }

    function closeCreate() {
        setCreateOpen(false);

        if (typeof window !== 'undefined' && new URLSearchParams(window.location.search).has('create')) {
            router.get(routes.projects.index, {}, { replace: true, preserveState: true, preserveScroll: true });
        }
    }

    const lockedCompanyId = preselectedCompanyId || null;

    return (
        <AppLayout>
            <Head title={t('projects.title')} />

            <PageHeader
                title={t('projects.title')}
                description={t('projects.subtitle')}
                actions={
                    <Button type="button" onClick={() => setCreateOpen(true)}>
                        <Plus className="size-4" />
                        {t('projects.add')}
                    </Button>
                }
            />

            <div className="mb-4 grid gap-3 rounded-xl border border-border bg-card p-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_190px_220px_auto]">
                <div className="relative">
                    <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('projects.searchPlaceholder')}
                        className="pl-9"
                        aria-label={t('projects.searchPlaceholder')}
                    />
                </div>

                <Select
                    value={filters.status || 'all'}
                    onValueChange={(value) => applyFilter('status', value === 'all' ? '' : value)}
                >
                    <SelectTrigger aria-label={t('projects.filterStatus')}>
                        <SelectValue placeholder={t('projects.filterStatus')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('projects.filterStatus')}</SelectItem>
                        {statuses.map((status) => (
                            <SelectItem key={status.value} value={status.value}>
                                {status.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={filters.company_id ? String(filters.company_id) : 'all'}
                    onValueChange={(value) => applyFilter('company_id', value === 'all' ? '' : value)}
                >
                    <SelectTrigger aria-label={t('projects.filterCompany')}>
                        <SelectValue placeholder={t('projects.filterCompany')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('projects.filterCompany')}</SelectItem>
                        {companies.map((company) => (
                            <SelectItem key={company.id} value={String(company.id)}>
                                {company.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Button type="button" variant="outline" onClick={resetFilters}>
                    <RotateCcw className="size-4" />
                    {t('projects.reset')}
                </Button>
            </div>

            {projects.data.length === 0 ? (
                <EmptyState
                    icon="folder-kanban"
                    title={t('projects.emptyTitle')}
                    description={t('projects.emptyDescription')}
                    action={
                        <Button type="button" onClick={() => setCreateOpen(true)}>
                            <Plus className="size-4" />
                            {t('projects.add')}
                        </Button>
                    }
                />
            ) : (
                <>
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {projects.data.map((project) => (
                            <ProjectCard key={project.id} project={project} />
                        ))}
                    </div>

                    <div className="mt-4 flex flex-col gap-3 rounded-xl border border-border bg-card px-4 py-3 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                        <span>
                            {t('projects.pagination.showing', {
                                from: projects.from || 0,
                                to: projects.to || 0,
                                total: projects.total,
                            })}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!projects.prev_page_url}
                                onClick={() => visitPage(projects.prev_page_url)}
                            >
                                {t('projects.pagination.previous')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={!projects.next_page_url}
                                onClick={() => visitPage(projects.next_page_url)}
                            >
                                {t('projects.pagination.next')}
                            </Button>
                        </div>
                    </div>
                </>
            )}

            <ProjectFormDialog
                open={createOpen}
                onClose={closeCreate}
                companies={companies}
                serviceTypes={serviceTypes}
                storeUrl={storeUrl}
                preselectedCompanyId={lockedCompanyId}
            />
        </AppLayout>
    );
}
