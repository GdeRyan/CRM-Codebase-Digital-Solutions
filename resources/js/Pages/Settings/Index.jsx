import { useEffect, useState } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { AppLayout } from '@/Layouts/AppLayout';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/Card';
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
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/Table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/Components/ui/Tabs';
import { ComplexityRateDialog } from '@/Components/settings/ComplexityRateDialog';
import { SourceDialog } from '@/Components/settings/SourceDialog';
import { WhatsAppTemplateDialog } from '@/Components/settings/WhatsAppTemplateDialog';
import { ConfirmDialog } from '@/Components/shared/ConfirmDialog';
import { EmptyState } from '@/Components/shared/EmptyState';
import { PageHeader } from '@/Components/shared/PageHeader';
import { useTranslation } from '@/hooks/useTranslation';
import { formatCurrency } from '@/lib/format';

export default function SettingsIndex({
    user,
    sources = [],
    complexityRates = [],
    whatsAppTemplates = [],
    whatsAppCategories = [],
    tab = 'profile',
    profileUpdateUrl,
    passwordUpdateUrl,
    preferencesUpdateUrl,
    sourceStoreUrl,
    whatsAppTemplateStoreUrl,
    locales = [],
    themes = [],
    timezone,
    currency,
}) {
    const { t } = useTranslation();
    const { routes } = usePage().props;

    const [activeTab, setActiveTab] = useState(tab);
    const [sourceDialog, setSourceDialog] = useState(null);
    const [complexityDialog, setComplexityDialog] = useState(null);
    const [sourceToDelete, setSourceToDelete] = useState(null);
    const [deletingSource, setDeletingSource] = useState(false);
    const [sourceError, setSourceError] = useState(null);
    const [templateDialog, setTemplateDialog] = useState(null);
    const [templateToDelete, setTemplateToDelete] = useState(null);
    const [deletingTemplate, setDeletingTemplate] = useState(false);
    const [templateError, setTemplateError] = useState(null);

    useEffect(() => {
        setActiveTab(tab);
    }, [tab]);

    const profileForm = useForm({
        name: user.name || '',
        email: user.email || '',
    });

    const passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const preferencesForm = useForm({
        locale: user.locale || 'id',
        theme: user.theme || 'dark',
    });

    const tabs = [
        { key: 'profile', label: t('settings.tabs.profile'), icon: 'user' },
        { key: 'password', label: t('settings.tabs.password'), icon: 'lock' },
        { key: 'sources', label: t('settings.tabs.sources'), icon: 'database' },
        { key: 'complexity-rates', label: t('settings.tabs.complexityRates'), icon: 'layers' },
        {
            key: 'whatsapp-templates',
            label: t('settings.tabs.whatsappTemplates'),
            icon: 'message-circle',
        },
        { key: 'preferences', label: t('settings.tabs.preferences'), icon: 'sliders-horizontal' },
    ];

    function switchTab(nextTab) {
        setActiveTab(nextTab);
        router.get(
            routes?.settings || '/settings',
            { tab: nextTab },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function submitProfile(event) {
        event.preventDefault();
        profileForm.put(profileUpdateUrl, { preserveScroll: true });
    }

    function submitPassword(event) {
        event.preventDefault();
        passwordForm.put(passwordUpdateUrl, {
            preserveScroll: true,
            onSuccess: () => passwordForm.reset(),
        });
    }

    function submitPreferences(event) {
        event.preventDefault();
        preferencesForm.put(preferencesUpdateUrl, {
            preserveScroll: true,
            onSuccess: () => {
                localStorage.setItem('theme', preferencesForm.data.theme);
                document.documentElement.classList.toggle(
                    'dark',
                    preferencesForm.data.theme === 'dark',
                );
            },
        });
    }

    function toggleSource(source) {
        setSourceError(null);
        router.put(
            source.update_url,
            {
                name: source.name,
                sort_order: source.sort_order,
                is_active: !source.is_active,
            },
            {
                preserveScroll: true,
                onError: (errors) => {
                    setSourceError(errors.source || errors.name || t('settings.sources.saveError'));
                },
            },
        );
    }

    function deleteSource() {
        if (!sourceToDelete) {
            return;
        }

        setDeletingSource(true);
        setSourceError(null);
        router.delete(sourceToDelete.delete_url, {
            preserveScroll: true,
            onFinish: () => setDeletingSource(false),
            onSuccess: () => setSourceToDelete(null),
            onError: (errors) => {
                setSourceToDelete(null);
                setSourceError(errors.source || t('settings.sources.deleteError'));
            },
        });
    }

    function toggleTemplate(template) {
        setTemplateError(null);
        router.put(
            template.update_url,
            {
                name: template.name,
                category: template.category,
                message: template.message,
                sort_order: template.sort_order,
                is_active: !template.is_active,
            },
            {
                preserveScroll: true,
                onError: (errors) => {
                    setTemplateError(
                        errors.message ||
                            errors.name ||
                            t('settings.whatsappTemplates.saveError'),
                    );
                },
            },
        );
    }

    function deleteTemplate() {
        if (!templateToDelete) {
            return;
        }

        setDeletingTemplate(true);
        setTemplateError(null);
        router.delete(templateToDelete.delete_url, {
            preserveScroll: true,
            onFinish: () => setDeletingTemplate(false),
            onSuccess: () => setTemplateToDelete(null),
            onError: (errors) => {
                setTemplateToDelete(null);
                setTemplateError(
                    errors.template || t('settings.whatsappTemplates.deleteError'),
                );
            },
        });
    }

    return (
        <AppLayout>
            <Head title={t('settings.title')} />

            <PageHeader title={t('settings.title')} description={t('settings.subtitle')} />

            <Tabs value={activeTab} onValueChange={switchTab}>
                <TabsList className="mb-4 max-w-full overflow-x-auto">
                    {tabs.map((item) => (
                        <TabsTrigger key={item.key} value={item.key}>
                            <Icon name={item.icon} size={16} />
                            {item.label}
                        </TabsTrigger>
                    ))}
                </TabsList>

            <TabsContent value="profile">
                <Card>
                    <CardHeader>
                        <CardTitle>{t('settings.profile.title')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitProfile} className="grid max-w-2xl gap-4 sm:grid-cols-2">
                            <div className="space-y-2">
                                <Label htmlFor="profile-name">{t('settings.profile.name')}</Label>
                                <Input
                                    id="profile-name"
                                    value={profileForm.data.name}
                                    onChange={(event) =>
                                        profileForm.setData('name', event.target.value)
                                    }
                                    error={Boolean(profileForm.errors.name)}
                                    required
                                />
                                {profileForm.errors.name && (
                                    <p className="text-xs text-destructive">
                                        {profileForm.errors.name}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="profile-email">{t('settings.profile.email')}</Label>
                                <Input
                                    id="profile-email"
                                    type="email"
                                    value={profileForm.data.email}
                                    onChange={(event) =>
                                        profileForm.setData('email', event.target.value)
                                    }
                                    error={Boolean(profileForm.errors.email)}
                                    required
                                />
                                {profileForm.errors.email && (
                                    <p className="text-xs text-destructive">
                                        {profileForm.errors.email}
                                    </p>
                                )}
                            </div>

                            <div className="sm:col-span-2">
                                <Button type="submit" disabled={profileForm.processing}>
                                    {profileForm.processing
                                        ? t('settings.profile.saving')
                                        : t('settings.profile.save')}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </TabsContent>

            <TabsContent value="password">
                <Card>
                    <CardHeader>
                        <CardTitle>{t('settings.password.title')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submitPassword}
                            className="grid max-w-2xl gap-4 sm:grid-cols-2"
                        >
                            <div className="space-y-2 sm:col-span-2">
                                <Label htmlFor="current-password">
                                    {t('settings.password.current')}
                                </Label>
                                <Input
                                    id="current-password"
                                    type="password"
                                    value={passwordForm.data.current_password}
                                    onChange={(event) =>
                                        passwordForm.setData('current_password', event.target.value)
                                    }
                                    error={Boolean(passwordForm.errors.current_password)}
                                    autoComplete="current-password"
                                    required
                                />
                                {passwordForm.errors.current_password && (
                                    <p className="text-xs text-destructive">
                                        {passwordForm.errors.current_password}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="new-password">{t('settings.password.new')}</Label>
                                <Input
                                    id="new-password"
                                    type="password"
                                    value={passwordForm.data.password}
                                    onChange={(event) =>
                                        passwordForm.setData('password', event.target.value)
                                    }
                                    error={Boolean(passwordForm.errors.password)}
                                    autoComplete="new-password"
                                    required
                                />
                                {passwordForm.errors.password && (
                                    <p className="text-xs text-destructive">
                                        {passwordForm.errors.password}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="password-confirmation">
                                    {t('settings.password.confirm')}
                                </Label>
                                <Input
                                    id="password-confirmation"
                                    type="password"
                                    value={passwordForm.data.password_confirmation}
                                    onChange={(event) =>
                                        passwordForm.setData(
                                            'password_confirmation',
                                            event.target.value,
                                        )
                                    }
                                    autoComplete="new-password"
                                    required
                                />
                            </div>

                            <div className="sm:col-span-2">
                                <Button type="submit" disabled={passwordForm.processing}>
                                    {passwordForm.processing
                                        ? t('settings.password.saving')
                                        : t('settings.password.save')}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </TabsContent>

            <TabsContent value="sources">
                <Card>
                    <CardHeader className="flex-row items-center justify-between gap-3">
                        <CardTitle>{t('settings.sources.title')}</CardTitle>
                        <Button type="button" size="sm" onClick={() => setSourceDialog({ source: null })}>
                            <Icon name="plus" size={18} />
                            {t('settings.sources.add')}
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {sourceError && (
                            <div
                                role="alert"
                                className="mb-3 rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
                            >
                                {sourceError}
                            </div>
                        )}

                        {sources.length === 0 ? (
                            <EmptyState
                                icon="database"
                                title={t('settings.sources.empty')}
                                description={t('settings.sources.emptyDescription')}
                                action={
                                    <Button
                                        type="button"
                                        onClick={() => setSourceDialog({ source: null })}
                                    >
                                        <Icon name="plus" size={18} />
                                        {t('settings.sources.add')}
                                    </Button>
                                }
                            />
                        ) : (
                            <Table className="min-w-[760px]">
                                <TableHeader className="bg-muted/40">
                                    <TableRow className="hover:bg-transparent">
                                        <TableHead className="pl-4">{t('settings.sources.name')}</TableHead>
                                        <TableHead>{t('settings.sources.status')}</TableHead>
                                        <TableHead>{t('settings.sources.sortOrder')}</TableHead>
                                        <TableHead>{t('settings.sources.used')}</TableHead>
                                        <TableHead className="pr-4 text-right">
                                            {t('settings.sources.actions')}
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {sources.map((source) => (
                                        <TableRow key={source.id}>
                                            <TableCell className="pl-4 font-medium text-foreground">
                                                {source.name}
                                            </TableCell>
                                            <TableCell>
                                                <Badge
                                                    variant={
                                                        source.is_active ? 'success' : 'secondary'
                                                    }
                                                >
                                                    {source.is_active
                                                        ? t('settings.sources.active')
                                                        : t('settings.sources.inactive')}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="font-mono text-xs text-muted-foreground">
                                                {source.sort_order}
                                            </TableCell>
                                            <TableCell className="font-mono text-xs text-muted-foreground">
                                                {source.companies_count}
                                            </TableCell>
                                            <TableCell className="pr-4">
                                                <div className="flex justify-end gap-1">
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() => toggleSource(source)}
                                                    >
                                                        {source.is_active
                                                            ? t('settings.sources.deactivate')
                                                            : t('settings.sources.activate')}
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() => setSourceDialog({ source })}
                                                    >
                                                        {t('settings.sources.edit')}
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        disabled={source.companies_count > 0}
                                                        title={
                                                            source.companies_count > 0
                                                                ? t('settings.sources.usedHint')
                                                                : undefined
                                                        }
                                                        onClick={() => setSourceToDelete(source)}
                                                    >
                                                        {t('settings.sources.delete')}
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
            </TabsContent>

            <TabsContent value="complexity-rates">
                <Card>
                    <CardHeader className="border-b border-border">
                        <CardTitle>{t('settings.complexity.title')}</CardTitle>
                        <p className="text-sm text-muted-foreground">
                            {t('settings.complexity.subtitle')}
                        </p>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table className="min-w-[640px]">
                            <TableHeader className="bg-muted/40">
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="pl-5">
                                        {t('settings.complexity.level')}
                                    </TableHead>
                                    <TableHead>{t('settings.complexity.cost')}</TableHead>
                                    <TableHead>{t('settings.complexity.status')}</TableHead>
                                    <TableHead className="pr-5 text-right">
                                        {t('settings.complexity.actions')}
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {complexityRates.map((rate) => (
                                    <TableRow key={rate.id}>
                                        <TableCell className="pl-5 font-medium text-foreground">
                                            {rate.label}
                                        </TableCell>
                                        <TableCell className="font-mono text-xs text-foreground">
                                            {formatCurrency(rate.default_cost)}
                                        </TableCell>
                                        <TableCell>
                                            <Badge variant={rate.is_active ? 'success' : 'secondary'}>
                                                {rate.is_active
                                                    ? t('settings.complexity.active')
                                                    : t('settings.complexity.inactive')}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="pr-5 text-right">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => setComplexityDialog(rate)}
                                            >
                                                {t('settings.complexity.edit')}
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </TabsContent>

            <TabsContent value="whatsapp-templates">
                <Card>
                    <CardHeader className="flex-row items-start justify-between gap-3 border-b border-border">
                        <div>
                            <CardTitle>{t('settings.whatsappTemplates.title')}</CardTitle>
                            <p className="mt-1 text-sm leading-relaxed text-muted-foreground">
                                {t('settings.whatsappTemplates.subtitle')}
                            </p>
                        </div>
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => setTemplateDialog({ template: null })}
                        >
                            <Icon name="plus" size={16} />
                            {t('settings.whatsappTemplates.add')}
                        </Button>
                    </CardHeader>
                    <CardContent className="p-0">
                        {templateError && (
                            <p className="border-b border-destructive/30 bg-destructive/10 px-5 py-2.5 text-xs text-destructive">
                                {templateError}
                            </p>
                        )}
                        {whatsAppTemplates.length === 0 ? (
                            <div className="p-5">
                                <EmptyState
                                    icon="message-circle"
                                    title={t('settings.whatsappTemplates.empty')}
                                    description={t('settings.whatsappTemplates.emptyDescription')}
                                    action={
                                        <Button
                                            type="button"
                                            onClick={() => setTemplateDialog({ template: null })}
                                        >
                                            <Icon name="plus" size={16} />
                                            {t('settings.whatsappTemplates.add')}
                                        </Button>
                                    }
                                />
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <Table className="min-w-[860px]">
                                    <TableHeader className="bg-muted/40">
                                        <TableRow className="hover:bg-transparent">
                                            <TableHead className="pl-5">
                                                {t('settings.whatsappTemplates.name')}
                                            </TableHead>
                                            <TableHead>
                                                {t('settings.whatsappTemplates.category')}
                                            </TableHead>
                                            <TableHead>
                                                {t('settings.whatsappTemplates.message')}
                                            </TableHead>
                                            <TableHead>
                                                {t('settings.whatsappTemplates.status')}
                                            </TableHead>
                                            <TableHead className="pr-5 text-right">
                                                {t('settings.whatsappTemplates.actions')}
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {whatsAppTemplates.map((template) => (
                                            <TableRow key={template.id}>
                                                <TableCell className="pl-5 align-top font-medium text-foreground">
                                                    <p>{template.name}</p>
                                                    <p className="mt-0.5 font-mono text-[10px] text-muted-foreground">
                                                        #{template.sort_order}
                                                    </p>
                                                </TableCell>
                                                <TableCell className="align-top">
                                                    <Badge variant="outline">
                                                        {template.category_label}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="max-w-md align-top text-xs leading-relaxed text-muted-foreground">
                                                    <p className="line-clamp-2 whitespace-pre-line">
                                                        {template.message}
                                                    </p>
                                                </TableCell>
                                                <TableCell className="align-top">
                                                    <Badge
                                                        variant={
                                                            template.is_active
                                                                ? 'success'
                                                                : 'secondary'
                                                        }
                                                    >
                                                        {template.is_active
                                                            ? t('settings.whatsappTemplates.active')
                                                            : t(
                                                                  'settings.whatsappTemplates.inactive',
                                                              )}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="pr-5 align-top">
                                                    <div className="flex justify-end gap-1">
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() => toggleTemplate(template)}
                                                        >
                                                            {template.is_active
                                                                ? t(
                                                                      'settings.whatsappTemplates.deactivate',
                                                                  )
                                                                : t(
                                                                      'settings.whatsappTemplates.activate',
                                                                  )}
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                setTemplateDialog({ template })
                                                            }
                                                        >
                                                            {t('settings.whatsappTemplates.edit')}
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                setTemplateToDelete(template)
                                                            }
                                                        >
                                                            {t('settings.whatsappTemplates.delete')}
                                                        </Button>
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </TabsContent>

            <TabsContent value="preferences">
                <Card>
                    <CardHeader>
                        <CardTitle>{t('settings.preferences.title')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submitPreferences}
                            className="grid max-w-2xl gap-4 sm:grid-cols-2"
                        >
                            <div className="space-y-2">
                                <Label htmlFor="preference-locale">
                                    {t('settings.preferences.language')}
                                </Label>
                                <Select
                                    value={preferencesForm.data.locale}
                                    onValueChange={(value) =>
                                        preferencesForm.setData('locale', value)
                                    }
                                >
                                    <SelectTrigger
                                        id="preference-locale"
                                        aria-invalid={
                                            Boolean(preferencesForm.errors.locale) || undefined
                                        }
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {locales.map((locale) => (
                                            <SelectItem key={locale.value} value={locale.value}>
                                                {locale.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="preference-theme">
                                    {t('settings.preferences.theme')}
                                </Label>
                                <Select
                                    value={preferencesForm.data.theme}
                                    onValueChange={(value) =>
                                        preferencesForm.setData('theme', value)
                                    }
                                >
                                    <SelectTrigger
                                        id="preference-theme"
                                        aria-invalid={
                                            Boolean(preferencesForm.errors.theme) || undefined
                                        }
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {themes.map((theme) => (
                                            <SelectItem key={theme.value} value={theme.value}>
                                                {t(`settings.themes.${theme.value}`)}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="grid gap-3 rounded-lg border border-border bg-muted/50 p-3 text-sm sm:col-span-2 sm:grid-cols-2">
                                <div>
                                    <p className="font-mono text-[10px] uppercase tracking-wider text-muted-foreground">
                                        {t('settings.preferences.timezone')}
                                    </p>
                                    <p className="mt-1 text-foreground">{timezone}</p>
                                </div>
                                <div>
                                    <p className="font-mono text-[10px] uppercase tracking-wider text-muted-foreground">
                                        {t('settings.preferences.currency')}
                                    </p>
                                    <p className="mt-1 text-foreground">{currency}</p>
                                </div>
                            </div>

                            <div className="sm:col-span-2">
                                <Button type="submit" disabled={preferencesForm.processing}>
                                    {preferencesForm.processing
                                        ? t('settings.preferences.saving')
                                        : t('settings.preferences.save')}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </TabsContent>
            </Tabs>

            {complexityDialog && (
                <ComplexityRateDialog
                    rate={complexityDialog}
                    onClose={() => setComplexityDialog(null)}
                />
            )}

            {sourceDialog && (
                <SourceDialog
                    key={sourceDialog.source?.id ?? 'new-source'}
                    source={sourceDialog.source}
                    storeUrl={sourceStoreUrl}
                    updateUrl={sourceDialog.source?.update_url}
                    onClose={() => setSourceDialog(null)}
                />
            )}

            {templateDialog && (
                <WhatsAppTemplateDialog
                    key={templateDialog.template?.id ?? 'new-template'}
                    template={templateDialog.template}
                    categories={whatsAppCategories}
                    storeUrl={whatsAppTemplateStoreUrl}
                    updateUrl={templateDialog.template?.update_url}
                    onClose={() => setTemplateDialog(null)}
                />
            )}

            <ConfirmDialog
                open={Boolean(templateToDelete)}
                title={t('settings.whatsappTemplates.deleteConfirm.title')}
                description={t('settings.whatsappTemplates.deleteConfirm.description', {
                    name: templateToDelete?.name || '',
                })}
                confirmLabel={t('settings.whatsappTemplates.deleteConfirm.confirm')}
                cancelLabel={t('settings.whatsappTemplates.deleteConfirm.cancel')}
                processing={deletingTemplate}
                onConfirm={deleteTemplate}
                onCancel={() => setTemplateToDelete(null)}
            />

            <ConfirmDialog
                open={Boolean(sourceToDelete)}
                title={t('settings.sources.deleteConfirm.title')}
                description={t('settings.sources.deleteConfirm.description', {
                    name: sourceToDelete?.name || '',
                })}
                confirmLabel={t('settings.sources.deleteConfirm.confirm')}
                cancelLabel={t('settings.sources.deleteConfirm.cancel')}
                processing={deletingSource}
                onConfirm={deleteSource}
                onCancel={() => setSourceToDelete(null)}
            />
        </AppLayout>
    );
}
