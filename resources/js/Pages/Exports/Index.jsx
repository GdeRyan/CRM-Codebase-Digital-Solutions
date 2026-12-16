import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { AppLayout } from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/Card';
import { Icon } from '@/Components/ui/Icon';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/Select';
import { PageHeader } from '@/Components/shared/PageHeader';
import { StatCard } from '@/Components/shared/StatCard';
import { useTranslation } from '@/hooks/useTranslation';
import { formatNumber } from '@/lib/format';

export default function ExportsIndex({
    summary = {
        companies: 0,
        projects: 0,
        proposals: 0,
        contracts: 0,
        invoices: 0,
        payments: 0,
        total: 0,
    },
    filters = {},
    statuses = [],
    sources = [],
    exportUrl,
    filename,
    zipAvailable = true,
}) {
    const { t } = useTranslation();
    const { routes } = usePage().props;

    const form = useForm({
        period_from: filters.period_from || '',
        period_to: filters.period_to || '',
        status: filters.status || '',
        source_id: filters.source_id || '',
    });

    function submit(event) {
        event.preventDefault();
        form.get(routes.exports, { preserveState: true, preserveScroll: true });
    }

    function reset() {
        router.get(routes.exports, {}, { preserveScroll: true });
    }

    function downloadUrl() {
        const params = new URLSearchParams();

        Object.entries(filters).forEach(([key, value]) => {
            if (value !== null && value !== undefined && value !== '') {
                params.set(key, value);
            }
        });

        const query = params.toString();

        return query ? `${exportUrl}?${query}` : exportUrl;
    }

    return (
        <AppLayout>
            <Head title={t('exports.title')} />

            <PageHeader
                title={t('exports.title')}
                description={t('exports.subtitle')}
                actions={
                    <Button asChild variant="secondary">
                        <Link href={routes?.clients?.index || '/clients'}>
                            <Icon name="arrow-left" size={18} />
                            {t('exports.back')}
                        </Link>
                    </Button>
                }
            />

            {!zipAvailable && (
                <div
                    role="alert"
                    className="mb-4 flex items-start gap-2 rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
                >
                    <Icon name="circle-alert" size={18} className="mt-0.5" />
                    <span>{t('exports.download.zipMissing')}</span>
                </div>
            )}

            <div className="grid gap-4 xl:grid-cols-[1.1fr_0.9fr]">
                <Card>
                    <CardHeader>
                        <CardTitle>{t('exports.form.title')}</CardTitle>
                        <CardDescription>{t('exports.form.description')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-2">
                                <Label htmlFor="export-from">{t('exports.form.periodFrom')}</Label>
                                <Input
                                    id="export-from"
                                    type="date"
                                    value={form.data.period_from}
                                    onChange={(event) =>
                                        form.setData('period_from', event.target.value)
                                    }
                                    error={Boolean(form.errors.period_from)}
                                />
                                {form.errors.period_from && (
                                    <p className="text-xs text-destructive">{form.errors.period_from}</p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="export-to">{t('exports.form.periodTo')}</Label>
                                <Input
                                    id="export-to"
                                    type="date"
                                    value={form.data.period_to}
                                    onChange={(event) =>
                                        form.setData('period_to', event.target.value)
                                    }
                                    error={Boolean(form.errors.period_to)}
                                />
                                {form.errors.period_to && (
                                    <p className="text-xs text-destructive">{form.errors.period_to}</p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="export-status">{t('exports.form.status')}</Label>
                                <Select
                                    value={form.data.status || 'all'}
                                    onValueChange={(value) =>
                                        form.setData('status', value === 'all' ? '' : value)
                                    }
                                >
                                    <SelectTrigger id="export-status">
                                        <SelectValue placeholder={t('exports.form.allStatuses')} />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">
                                            {t('exports.form.allStatuses')}
                                        </SelectItem>
                                        {statuses.map((status) => (
                                            <SelectItem key={status.value} value={status.value}>
                                                {status.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="export-source">{t('exports.form.source')}</Label>
                                <Select
                                    value={form.data.source_id ? String(form.data.source_id) : 'all'}
                                    onValueChange={(value) =>
                                        form.setData('source_id', value === 'all' ? '' : value)
                                    }
                                >
                                    <SelectTrigger id="export-source">
                                        <SelectValue placeholder={t('exports.form.allSources')} />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">
                                            {t('exports.form.allSources')}
                                        </SelectItem>
                                        {sources.map((source) => (
                                            <SelectItem key={source.id} value={String(source.id)}>
                                                {source.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <p className="text-xs leading-relaxed text-muted-foreground sm:col-span-2">
                                {t('exports.form.periodNote')}
                            </p>

                            <div className="flex flex-wrap justify-end gap-2 sm:col-span-2">
                                <Button type="button" variant="secondary" onClick={reset}>
                                    <Icon name="rotate-ccw" size={18} />
                                    {t('exports.form.reset')}
                                </Button>
                                <Button type="submit" disabled={form.processing}>
                                    <Icon name="filter" size={18} />
                                    {form.processing
                                        ? t('exports.form.applying')
                                        : t('exports.form.apply')}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <div className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <StatCard
                            label={t('exports.summary.companies')}
                            value={formatNumber(summary.companies)}
                            icon="building-2"
                            tone="primary"
                        />
                        <StatCard
                            label={t('exports.summary.projects')}
                            value={formatNumber(summary.projects)}
                            icon="folder-kanban"
                        />
                        <StatCard
                            label={t('exports.summary.proposals')}
                            value={formatNumber(summary.proposals)}
                            icon="layers"
                        />
                        <StatCard
                            label={t('exports.summary.contracts')}
                            value={formatNumber(summary.contracts)}
                            icon="handshake"
                        />
                        <StatCard
                            label={t('exports.summary.invoices')}
                            value={formatNumber(summary.invoices)}
                            icon="wallet"
                        />
                        <StatCard
                            label={t('exports.summary.payments')}
                            value={formatNumber(summary.payments)}
                            icon="circle-check"
                        />
                    </div>

                    <Card>
                        <CardHeader>
                            <CardTitle>{t('exports.download.title')}</CardTitle>
                            <CardDescription>{t('exports.download.description')}</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="flex items-center justify-between gap-3 rounded-lg border border-border bg-muted/50 px-3 py-2">
                                <span className="text-xs text-muted-foreground">{t('exports.summary.total')}</span>
                                <span className="font-mono text-sm font-semibold text-foreground">
                                    {formatNumber(summary.total)}
                                </span>
                            </div>

                            <div className="space-y-1">
                                <p className="font-mono text-[10px] uppercase tracking-wider text-muted-foreground">
                                    {t('exports.download.filename')}
                                </p>
                                <p className="break-all font-mono text-xs text-foreground">
                                    {filename}
                                </p>
                            </div>

                            {summary.total === 0 && (
                                <p className="rounded-lg border border-warning/30 bg-warning/10 px-3 py-2 text-xs leading-relaxed text-warning">
                                    {t('exports.download.empty')}
                                </p>
                            )}

                            {zipAvailable ? (
                                <Button asChild className="w-full">
                                    <a href={downloadUrl()} download>
                                        <Icon name="download" size={18} />
                                        {t('exports.download.button')}
                                    </a>
                                </Button>
                            ) : (
                                <Button type="button" className="w-full" disabled>
                                    <Icon name="download" size={18} />
                                    {t('exports.download.button')}
                                </Button>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
