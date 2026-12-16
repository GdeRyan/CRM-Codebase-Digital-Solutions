import { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, UserPlus } from 'lucide-react';
import { AppLayout } from '@/Layouts/AppLayout';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/Components/ui/Card';
import { Checkbox } from '@/Components/ui/Checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/Dialog';
import { Icon } from '@/Components/ui/Icon';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/Components/ui/Tabs';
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
import { FollowUpFormDialog } from '@/Components/followups/FollowUpFormDialog';
import { FollowUpList } from '@/Components/followups/FollowUpList';
import { RetentionFormDialog } from '@/Components/retentions/RetentionFormDialog';
import { RetentionList } from '@/Components/retentions/RetentionList';
import { WhatsAppDialog } from '@/Components/shared/WhatsAppDialog';
import { StatusChangeDialog } from '@/Components/clients/StatusChangeDialog';
import { useTranslation } from '@/hooks/useTranslation';
import { formatDate, formatDateOnly } from '@/lib/format';
import { companyStatusTone, projectOutcomeTone } from '@/lib/status';

function InfoRow({ label, children }) {
    return (
        <div className="flex flex-col gap-1 border-b border-border py-3 last:border-0 sm:flex-row sm:justify-between sm:gap-6">
            <span className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                {label}
            </span>
            <span className="min-w-0 text-sm text-foreground sm:text-right">{children || '-'}</span>
        </div>
    );
}

function PicDialog({ open, onClose, companyName, pic, storeUrl }) {
    const { t } = useTranslation();
    const isEdit = Boolean(pic?.id);

    const form = useForm({
        name: pic?.name || '',
        position: pic?.position || '',
        phone: pic?.phone || '',
        email: pic?.email || '',
        is_primary: pic?.is_primary ?? false,
        is_active: pic?.is_active ?? true,
    });

    function handleOpenChange(value) {
        if (!value && !form.processing) {
            onClose();
        }
    }

    function submit(event) {
        event.preventDefault();

        if (isEdit) {
            form.put(pic.update_url, {
                preserveScroll: true,
                onSuccess: () => onClose(),
            });
            return;
        }

        form.post(storeUrl, {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    }

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            <DialogContent
                closeLabel={t('common.close')}
                className="flex max-h-[90dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-lg"
            >
                <DialogHeader className="border-b border-border px-6 py-5 pr-14 text-left">
                    <DialogTitle>
                        {isEdit
                            ? t('clients.show.picDialog.editTitle')
                            : t('clients.show.picDialog.createTitle')}
                    </DialogTitle>
                    <DialogDescription>
                        {t('clients.show.picDialog.subtitle', { company: companyName })}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                    <div className="min-h-0 flex-1 overflow-y-auto px-6 py-5">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-2 sm:col-span-2">
                                <Label htmlFor="pic-dialog-name">{t('clients.create.picName')}</Label>
                                <Input
                                    id="pic-dialog-name"
                                    value={form.data.name}
                                    onChange={(event) => form.setData('name', event.target.value)}
                                    error={Boolean(form.errors.name)}
                                    autoFocus
                                    required
                                />
                                {form.errors.name && (
                                    <p className="text-xs font-medium text-destructive">
                                        {form.errors.name}
                                    </p>
                                )}
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="pic-dialog-position">
                                    {t('clients.create.picPosition')}
                                </Label>
                                <Input
                                    id="pic-dialog-position"
                                    value={form.data.position}
                                    onChange={(event) => form.setData('position', event.target.value)}
                                    error={Boolean(form.errors.position)}
                                    required
                                />
                                {form.errors.position && (
                                    <p className="text-xs font-medium text-destructive">
                                        {form.errors.position}
                                    </p>
                                )}
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="pic-dialog-phone">{t('clients.create.picPhone')}</Label>
                                <Input
                                    id="pic-dialog-phone"
                                    type="tel"
                                    value={form.data.phone}
                                    onChange={(event) => form.setData('phone', event.target.value)}
                                    error={Boolean(form.errors.phone)}
                                    required
                                />
                                {form.errors.phone && (
                                    <p className="text-xs font-medium text-destructive">
                                        {form.errors.phone}
                                    </p>
                                )}
                            </div>
                            <div className="space-y-2 sm:col-span-2">
                                <Label htmlFor="pic-dialog-email">{t('clients.create.picEmail')}</Label>
                                <Input
                                    id="pic-dialog-email"
                                    type="email"
                                    value={form.data.email}
                                    onChange={(event) => form.setData('email', event.target.value)}
                                    error={Boolean(form.errors.email)}
                                    required
                                />
                                {form.errors.email && (
                                    <p className="text-xs font-medium text-destructive">
                                        {form.errors.email}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-3 border-t border-border pt-4 sm:col-span-2">
                                <label className="flex items-center gap-2.5 text-sm text-foreground">
                                    <Checkbox
                                        checked={form.data.is_primary}
                                        onCheckedChange={(checked) =>
                                            form.setData('is_primary', Boolean(checked))
                                        }
                                    />
                                    {t('clients.show.picDialog.primary')}
                                </label>
                                <label className="flex items-center gap-2.5 text-sm text-foreground">
                                    <Checkbox
                                        checked={form.data.is_active}
                                        onCheckedChange={(checked) =>
                                            form.setData('is_active', Boolean(checked))
                                        }
                                    />
                                    {t('clients.show.picDialog.active')}
                                </label>
                            </div>
                        </div>
                    </div>

                    <DialogFooter className="border-t border-border bg-muted/20 px-6 py-4">
                        <Button type="button" variant="outline" onClick={onClose}>
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing
                                ? t('clients.show.picDialog.saving')
                                : t('clients.show.picDialog.save')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function ClientsShow({
    company,
    pics = [],
    projects = [],
    statusLogs = [],
    followUps = [],
    followUpCompanies = [],
    triggerModes = [],
    topics = [],
    followUpStatuses = [],
    retentionActivities = [],
    retentionCompanies = [],
    retentionTypes = [],
    retentionStatuses = [],
    statuses = [],
    statusUpdateUrl,
    followUpStoreUrl,
    retentionStoreUrl,
    picStoreUrl,
    projectIndexUrl,
    editUrl,
    deleteUrl,
    indexUrl,
}) {
    const { t, locale } = useTranslation();
    const [activeTab, setActiveTab] = useState('overview');
    const [statusDialogOpen, setStatusDialogOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleting, setDeleting] = useState(false);
    const [picDialog, setPicDialog] = useState(null);
    const [picToDelete, setPicToDelete] = useState(null);
    const [deletingPic, setDeletingPic] = useState(false);
    const [followUpDialog, setFollowUpDialog] = useState(null);
    const [followUpToDelete, setFollowUpToDelete] = useState(null);
    const [deletingFollowUp, setDeletingFollowUp] = useState(false);
    const [retentionDialog, setRetentionDialog] = useState(null);
    const [retentionToDelete, setRetentionToDelete] = useState(null);
    const [deletingRetention, setDeletingRetention] = useState(false);
    const [whatsAppDialog, setWhatsAppDialog] = useState(null);

    const primaryPic = pics.find((pic) => pic.is_primary);
    const projectCreateUrl = `${projectIndexUrl}?company_id=${company.id}&create=1`;

    const followUpCompaniesForDialog = followUpCompanies.length > 0
        ? followUpCompanies
        : [
              {
                  id: company.id,
                  name: company.name,
                  status: company.status,
                  status_label: company.status_label,
                  pics: pics
                      .filter((pic) => pic.is_active)
                      .map((pic) => ({
                          id: pic.id,
                          name: pic.name,
                          position: pic.position,
                          phone: pic.phone,
                      })),
                  projects: projects.map((project) => ({ id: project.id, name: project.name })),
              },
          ];

    const tabs = [
        { key: 'overview', label: t('clients.show.tabs.overview'), icon: 'info' },
        { key: 'projects', label: t('clients.show.tabs.projects'), icon: 'folder-kanban' },
        { key: 'followUps', label: t('clients.show.tabs.followUps'), icon: 'calendar-check' },
        { key: 'retention', label: t('clients.show.tabs.retention'), icon: 'life-buoy' },
        { key: 'statusLogs', label: t('clients.show.tabs.statusLogs'), icon: 'history' },
    ];

    function deleteCompany() {
        setDeleting(true);
        router.delete(deleteUrl, {
            onFinish: () => setDeleting(false),
            onSuccess: () => setDeleteOpen(false),
        });
    }

    function deletePic() {
        if (!picToDelete) {
            return;
        }

        setDeletingPic(true);
        router.delete(picToDelete.delete_url, {
            preserveScroll: true,
            onFinish: () => setDeletingPic(false),
            onSuccess: () => setPicToDelete(null),
        });
    }

    function makePrimary(pic) {
        router.patch(pic.primary_url, {}, { preserveScroll: true });
    }

    function deleteFollowUp() {
        if (!followUpToDelete) {
            return;
        }

        setDeletingFollowUp(true);
        router.delete(followUpToDelete.delete_url, {
            preserveScroll: true,
            onFinish: () => setDeletingFollowUp(false),
            onSuccess: () => setFollowUpToDelete(null),
        });
    }

    function deleteRetention() {
        if (!retentionToDelete) {
            return;
        }

        setDeletingRetention(true);
        router.delete(retentionToDelete.delete_url, {
            preserveScroll: true,
            onFinish: () => setDeletingRetention(false),
            onSuccess: () => setRetentionToDelete(null),
        });
    }

    function openWhatsApp({ category = 'general', recipient, context = {} }) {
        setWhatsAppDialog({
            defaultCategory: category,
            recipient,
            context: {
                company: company.name,
                project: projects[0]?.name || '',
                ...context,
            },
        });
    }

    function openFollowUpWhatsApp(followUp) {
        openWhatsApp({
            category: 'follow_up',
            recipient: {
                name: followUp.pic?.name || '',
                phone: followUp.pic?.phone || '',
            },
            context: {
                pic: followUp.pic?.name || '',
                project: followUp.project?.name || '',
            },
        });
    }

    return (
        <AppLayout>
            <Head title={company.name} />

            <div className="mb-6">
                <Link
                    href={indexUrl}
                    className="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
                >
                    <ArrowLeft className="size-3.5" />
                    {t('clients.show.back')}
                </Link>

                <div className="mt-4 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div className="min-w-0">
                        <h1 className="truncate text-2xl font-semibold tracking-tight text-foreground sm:text-[28px]">
                            {company.name}
                        </h1>
                        <div className="mt-2.5 flex flex-wrap items-center gap-2">
                            <StatusBadge tone={companyStatusTone[company.status] || 'secondary'}>
                                {company.status_label}
                            </StatusBadge>
                            {company.source && <Badge variant="outline">{company.source}</Badge>}
                            {company.sector && <Badge variant="secondary">{company.sector}</Badge>}
                            <span className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                {t('clients.show.created')}{' '}
                                {formatDate(company.created_at, locale)}
                            </span>
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="default"
                            onClick={() => setStatusDialogOpen(true)}
                        >
                            <Icon name="arrow-left-right" size={16} />
                            {t('clients.show.changeStatus')}
                        </Button>
                        <Button asChild variant="outline">
                            <Link href={editUrl}>
                                <Icon name="pencil" size={16} />
                                {t('clients.show.edit')}
                            </Link>
                        </Button>
                        <Button type="button" variant="destructive" onClick={() => setDeleteOpen(true)}>
                            <Icon name="trash-2" size={16} />
                            {t('clients.show.delete')}
                        </Button>
                    </div>
                </div>
            </div>

            <Tabs value={activeTab} onValueChange={setActiveTab}>
                <TabsList className="mb-4 max-w-full overflow-x-auto">
                    {tabs.map((tab) => (
                        <TabsTrigger key={tab.key} value={tab.key}>
                            <Icon name={tab.icon} size={16} />
                            {tab.label}
                        </TabsTrigger>
                    ))}
                </TabsList>

                <TabsContent value="overview" className="space-y-4">
                    <div className="grid gap-4 lg:grid-cols-3">
                        <Card className="lg:col-span-2">
                            <CardHeader className="border-b border-border">
                                <CardTitle>{t('clients.show.overview.companyInfo')}</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <InfoRow label={t('clients.show.overview.sector')}>{company.sector}</InfoRow>
                                <InfoRow label={t('clients.show.overview.address')}>
                                    {company.address}
                                </InfoRow>
                                <InfoRow label={t('clients.show.overview.website')}>
                                    {company.website ? (
                                        <a
                                            href={company.website}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="font-medium text-primary-strong hover:underline"
                                        >
                                            {company.website}
                                        </a>
                                    ) : null}
                                </InfoRow>
                                <InfoRow label={t('clients.show.overview.phone')}>
                                    {company.phone ? (
                                        <a
                                            href={`tel:${company.phone}`}
                                            className="font-medium text-primary-strong hover:underline"
                                        >
                                            {company.phone}
                                        </a>
                                    ) : null}
                                </InfoRow>
                                <InfoRow label={t('clients.show.overview.email')}>
                                    {company.email ? (
                                        <a
                                            href={`mailto:${company.email}`}
                                            className="font-medium text-primary-strong hover:underline"
                                        >
                                            {company.email}
                                        </a>
                                    ) : null}
                                </InfoRow>
                                <InfoRow label={t('clients.show.overview.source')}>
                                    {company.source}
                                </InfoRow>
                                <InfoRow label={t('clients.show.overview.status')}>
                                    <StatusBadge
                                        tone={companyStatusTone[company.status] || 'secondary'}
                                    >
                                        {company.status_label}
                                    </StatusBadge>
                                </InfoRow>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="border-b border-border">
                                <CardTitle>{t('clients.show.overview.primaryPic')}</CardTitle>
                            </CardHeader>
                            <CardContent className="pt-5">
                                {primaryPic ? (
                                    <div className="space-y-1.5">
                                        <p className="text-sm font-medium text-foreground">
                                            {primaryPic.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {primaryPic.position || '-'}
                                        </p>
                                        {primaryPic.phone && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    openWhatsApp({
                                                        category: 'general',
                                                        recipient: {
                                                            name: primaryPic.name,
                                                            phone: primaryPic.phone,
                                                        },
                                                        context: {
                                                            pic: primaryPic.name,
                                                            project: projects[0]?.name || '',
                                                        },
                                                    })
                                                }
                                                className="mt-3 inline-flex items-center gap-1.5 font-mono text-xs font-medium text-primary-strong hover:underline"
                                            >
                                                <Icon name="message-circle" size={14} />
                                                {primaryPic.phone}
                                            </button>
                                        )}
                                        {primaryPic.email && (
                                            <p className="truncate text-xs text-muted-foreground">
                                                {primaryPic.email}
                                            </p>
                                        )}
                                    </div>
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        {t('clients.show.overview.noPic')}
                                    </p>
                                )}
                            </CardContent>
                        </Card>
                    </div>

                    <Card>
                        <CardHeader className="flex-row items-center justify-between gap-3 border-b border-border">
                            <CardTitle>{t('clients.show.pics.title')}</CardTitle>
                            <Button
                                type="button"
                                size="sm"
                                onClick={() => setPicDialog({ pic: null })}
                            >
                                <UserPlus className="size-4" />
                                {t('clients.show.pics.add')}
                            </Button>
                        </CardHeader>
                        <CardContent className="p-0">
                            {pics.length === 0 ? (
                                <div className="p-5">
                                    <EmptyState
                                        icon="users"
                                        title={t('clients.show.pics.empty')}
                                        description={t('clients.show.pics.emptyDescription')}
                                    />
                                </div>
                            ) : (
                                <Table className="min-w-[860px]">
                                    <TableHeader className="bg-muted/40">
                                        <TableRow className="hover:bg-transparent">
                                            <TableHead className="pl-5">{t('clients.show.pics.name')}</TableHead>
                                            <TableHead>{t('clients.show.pics.position')}</TableHead>
                                            <TableHead>{t('clients.show.pics.phone')}</TableHead>
                                            <TableHead>{t('clients.show.pics.email')}</TableHead>
                                            <TableHead className="pr-5 text-right">
                                                {t('clients.show.pics.actions')}
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {pics.map((pic) => (
                                            <TableRow key={pic.id}>
                                                <TableCell className="pl-5">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span className="font-medium text-foreground">
                                                            {pic.name}
                                                        </span>
                                                        {pic.is_primary && (
                                                            <Badge variant="default">
                                                                {t('clients.show.pics.primary')}
                                                            </Badge>
                                                        )}
                                                        {!pic.is_active && (
                                                            <Badge variant="secondary">
                                                                {t('clients.show.pics.inactive')}
                                                            </Badge>
                                                        )}
                                                    </div>
                                                </TableCell>
                                                <TableCell className="text-muted-foreground">
                                                    {pic.position || '-'}
                                                </TableCell>
                                                <TableCell className="font-mono text-xs text-muted-foreground">
                                                    {pic.phone ? (
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                openWhatsApp({
                                                                    category: 'general',
                                                                    recipient: {
                                                                        name: pic.name,
                                                                        phone: pic.phone,
                                                                    },
                                                                    context: {
                                                                        pic: pic.name,
                                                                        project:
                                                                            projects[0]?.name || '',
                                                                    },
                                                                })
                                                            }
                                                            className="hover:text-primary-strong hover:underline"
                                                        >
                                                            {pic.phone}
                                                        </button>
                                                    ) : (
                                                        '-'
                                                    )}
                                                </TableCell>
                                                <TableCell className="text-muted-foreground">
                                                    {pic.email || '-'}
                                                </TableCell>
                                                <TableCell className="pr-5">
                                                    <div className="flex justify-end gap-1">
                                                        {!pic.is_primary && pic.is_active && (
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="sm"
                                                                onClick={() => makePrimary(pic)}
                                                            >
                                                                {t('clients.show.pics.makePrimary')}
                                                            </Button>
                                                        )}
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() => setPicDialog({ pic })}
                                                        >
                                                            {t('clients.show.pics.edit')}
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() => setPicToDelete(pic)}
                                                        >
                                                            {t('clients.show.pics.delete')}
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

                <TabsContent value="projects">
                    <Card>
                        <CardHeader className="flex-row items-center justify-between gap-3 border-b border-border">
                            <CardTitle>{t('clients.show.projects.title')}</CardTitle>
                            <Button asChild size="sm">
                                <Link href={projectCreateUrl}>
                                    <Plus className="size-4" />
                                    {t('clients.show.projects.add')}
                                </Link>
                            </Button>
                        </CardHeader>
                        <CardContent className="pt-5">
                            {projects.length === 0 ? (
                                <EmptyState
                                    icon="folder-kanban"
                                    title={t('clients.show.projects.empty')}
                                    description={t('clients.show.projects.emptyDescription')}
                                    action={
                                        <Button asChild>
                                            <Link href={projectCreateUrl}>
                                                <Plus className="size-4" />
                                                {t('clients.show.projects.add')}
                                            </Link>
                                        </Button>
                                    }
                                />
                            ) : (
                                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                    {projects.map((project) => (
                                        <div
                                            key={project.id}
                                            className="flex flex-col gap-3 rounded-xl border border-border bg-background/40 p-4 transition-colors hover:border-primary/50"
                                        >
                                            <div className="flex items-start justify-between gap-2">
                                                <div className="min-w-0">
                                                    <p className="truncate font-medium text-foreground">
                                                        {project.name}
                                                    </p>
                                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                                        {project.service_type_label}
                                                    </p>
                                                </div>
                                                {project.final_outcome && (
                                                    <StatusBadge
                                                        tone={
                                                            projectOutcomeTone[project.final_outcome] ||
                                                            'secondary'
                                                        }
                                                    >
                                                        {project.final_outcome_label}
                                                    </StatusBadge>
                                                )}
                                            </div>
                                            {project.description && (
                                                <p className="line-clamp-2 text-sm text-muted-foreground">
                                                    {project.description}
                                                </p>
                                            )}
                                            <div className="mt-auto flex flex-wrap items-center gap-2 pt-1 text-xs text-muted-foreground">
                                                <span className="inline-flex items-center gap-1.5 font-mono">
                                                    <Icon name="calendar" size={13} />
                                                    {formatDateOnly(project.deadline, locale)}
                                                </span>
                                            </div>
                                            {project.show_url && (
                                                <Button asChild variant="outline" size="sm">
                                                    <Link href={project.show_url}>
                                                        {t('projects.card.viewDetail')}
                                                    </Link>
                                                </Button>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </TabsContent>

                <TabsContent value="followUps">
                    <Card>
                        <CardHeader className="flex-row items-center justify-between gap-3 border-b border-border">
                            <div>
                                <CardTitle>{t('followUps.title')}</CardTitle>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {t('followUps.subtitle')}
                                </p>
                            </div>
                            <Button
                                type="button"
                                size="sm"
                                onClick={() => setFollowUpDialog({ followUp: null })}
                            >
                                <Plus className="size-4" />
                                {t('followUps.add')}
                            </Button>
                        </CardHeader>
                        <CardContent className="pt-5">
                            {followUps.length === 0 ? (
                                <EmptyState
                                    icon="calendar-check"
                                    title={t('followUps.emptyTitle')}
                                    description={t('followUps.emptyDescription')}
                                    action={
                                        <Button
                                            type="button"
                                            onClick={() => setFollowUpDialog({ followUp: null })}
                                        >
                                            <Plus className="size-4" />
                                            {t('followUps.add')}
                                        </Button>
                                    }
                                />
                            ) : (
                                <FollowUpList
                                    followUps={followUps}
                                    onEdit={(followUp) => setFollowUpDialog({ followUp })}
                                    onDelete={setFollowUpToDelete}
                                    onWhatsApp={openFollowUpWhatsApp}
                                />
                            )}
                        </CardContent>
                    </Card>
                </TabsContent>

                <TabsContent value="retention">
                    <Card>
                        <CardHeader className="flex-row items-center justify-between gap-3 border-b border-border">
                            <div>
                                <CardTitle>{t('retentions.title')}</CardTitle>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {t('retentions.subtitle')}
                                </p>
                            </div>
                            {company.status === 'retensi' && (
                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={() => setRetentionDialog({ activity: null })}
                                >
                                    <Plus className="size-4" />
                                    {t('retentions.add')}
                                </Button>
                            )}
                        </CardHeader>
                        <CardContent className="pt-5">
                            {company.status !== 'retensi' && retentionActivities.length === 0 ? (
                                <EmptyState
                                    icon="life-buoy"
                                    title={t('retentions.noRetensiTitle')}
                                    description={t('retentions.noRetensiDescription')}
                                />
                            ) : retentionActivities.length === 0 ? (
                                <EmptyState
                                    icon="life-buoy"
                                    title={t('retentions.emptyTitle')}
                                    description={t('retentions.emptyDescription')}
                                    action={
                                        <Button
                                            type="button"
                                            onClick={() => setRetentionDialog({ activity: null })}
                                        >
                                            <Plus className="size-4" />
                                            {t('retentions.add')}
                                        </Button>
                                    }
                                />
                            ) : (
                                <>
                                    {company.status !== 'retensi' && (
                                        <p className="mb-4 rounded-lg border border-border bg-muted/30 px-3 py-2 text-xs leading-relaxed text-muted-foreground">
                                            {t('retentions.noRetensiDescription')}
                                        </p>
                                    )}
                                    <RetentionList
                                        activities={retentionActivities}
                                        onEdit={(activity) =>
                                            setRetentionDialog({ activity })
                                        }
                                        onDelete={setRetentionToDelete}
                                    />
                                </>
                            )}
                        </CardContent>
                    </Card>
                </TabsContent>

                <TabsContent value="statusLogs">
                    <Card>
                        <CardHeader className="border-b border-border">
                            <CardTitle>{t('clients.show.statusLogs.title')}</CardTitle>
                        </CardHeader>
                        <CardContent className="pt-5">
                            {statusLogs.length === 0 ? (
                                <EmptyState
                                    icon="history"
                                    title={t('clients.show.statusLogs.empty')}
                                />
                            ) : (
                                <div className="divide-y divide-border">
                                    {statusLogs.map((log) => (
                                        <div
                                            key={log.id}
                                            className="flex flex-col gap-2 py-3.5 first:pt-0 last:pb-0 sm:flex-row sm:items-start sm:justify-between"
                                        >
                                            <div className="min-w-0 space-y-1.5">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <Badge variant="secondary">
                                                        {log.from_status_label ||
                                                            t('clients.show.statusLogs.from')}
                                                    </Badge>
                                                    <Icon
                                                        name="arrow-right"
                                                        size={13}
                                                        className="text-muted-foreground"
                                                    />
                                                    <StatusBadge
                                                        tone={
                                                            companyStatusTone[log.to_status] ||
                                                            'secondary'
                                                        }
                                                    >
                                                        {log.to_status_label}
                                                    </StatusBadge>
                                                    <span className="text-xs text-muted-foreground">
                                                        {log.trigger_source_label}
                                                    </span>
                                                </div>
                                                {log.reason && (
                                                    <p className="max-w-xl text-xs leading-relaxed text-muted-foreground">
                                                        {log.reason}
                                                    </p>
                                                )}
                                            </div>
                                            <div className="shrink-0 font-mono text-xs text-muted-foreground sm:text-right">
                                                <span>{formatDate(log.changed_at, locale)}</span>
                                                {log.changed_by && (
                                                    <span className="ml-2">· {log.changed_by}</span>
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </TabsContent>
            </Tabs>

            <PicDialog
                key={picDialog?.pic?.id || (picDialog ? 'new' : 'closed')}
                open={Boolean(picDialog)}
                onClose={() => setPicDialog(null)}
                companyName={company.name}
                pic={picDialog?.pic || null}
                storeUrl={picStoreUrl}
            />

            <StatusChangeDialog
                open={statusDialogOpen}
                onClose={() => setStatusDialogOpen(false)}
                company={{
                    id: company.id,
                    name: company.name,
                    status: company.status,
                    status_label: company.status_label,
                    status_update_url: statusUpdateUrl,
                }}
                statuses={statuses}
            />

            <FollowUpFormDialog
                open={Boolean(followUpDialog)}
                onClose={() => setFollowUpDialog(null)}
                companies={followUpCompaniesForDialog}
                triggerModes={triggerModes}
                topics={topics}
                statuses={followUpStatuses}
                followUp={followUpDialog?.followUp || null}
                preselectedCompanyId={company.id}
                preselectedProjectId={null}
                storeUrl={followUpStoreUrl}
            />

            <RetentionFormDialog
                open={Boolean(retentionDialog)}
                onClose={() => setRetentionDialog(null)}
                companies={retentionCompanies}
                activityTypes={retentionTypes}
                statuses={retentionStatuses}
                activity={retentionDialog?.activity || null}
                preselectedCompanyId={company.id}
                preselectedProjectId={null}
                storeUrl={retentionStoreUrl}
            />

            <WhatsAppDialog
                open={Boolean(whatsAppDialog)}
                onClose={() => setWhatsAppDialog(null)}
                recipient={whatsAppDialog?.recipient || {}}
                context={whatsAppDialog?.context || {}}
                defaultCategory={whatsAppDialog?.defaultCategory || 'general'}
            />

            <ConfirmDialog
                open={Boolean(retentionToDelete)}
                title={t('retentions.deleteConfirm.title')}
                description={t('retentions.deleteConfirm.description')}
                confirmLabel={t('retentions.deleteConfirm.confirm')}
                cancelLabel={t('retentions.deleteConfirm.cancel')}
                processing={deletingRetention}
                onConfirm={deleteRetention}
                onCancel={() => setRetentionToDelete(null)}
            />

            <ConfirmDialog
                open={Boolean(followUpToDelete)}
                title={t('followUps.deleteConfirm.title')}
                description={t('followUps.deleteConfirm.description')}
                confirmLabel={t('followUps.deleteConfirm.confirm')}
                cancelLabel={t('followUps.deleteConfirm.cancel')}
                processing={deletingFollowUp}
                onConfirm={deleteFollowUp}
                onCancel={() => setFollowUpToDelete(null)}
            />

            <ConfirmDialog
                open={Boolean(picToDelete)}
                title={t('clients.show.picDeleteConfirm.title')}
                description={t('clients.show.picDeleteConfirm.description', {
                    name: picToDelete?.name || '',
                })}
                confirmLabel={t('clients.show.picDeleteConfirm.confirm')}
                cancelLabel={t('clients.show.picDeleteConfirm.cancel')}
                processing={deletingPic}
                onConfirm={deletePic}
                onCancel={() => setPicToDelete(null)}
            />

            <ConfirmDialog
                open={deleteOpen}
                title={t('clients.show.deleteConfirm.title')}
                description={t('clients.show.deleteConfirm.description')}
                confirmLabel={t('clients.show.deleteConfirm.confirm')}
                cancelLabel={t('clients.show.deleteConfirm.cancel')}
                processing={deleting}
                onConfirm={deleteCompany}
                onCancel={() => setDeleteOpen(false)}
            />
        </AppLayout>
    );
}
