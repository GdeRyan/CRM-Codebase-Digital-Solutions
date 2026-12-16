import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Building2,
    CalendarDays,
    MessageCircle,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import { AppLayout } from '@/Layouts/AppLayout';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/Card';
import { Separator } from '@/Components/ui/Separator';
import { ConfirmDialog } from '@/Components/shared/ConfirmDialog';
import { EmptyState } from '@/Components/shared/EmptyState';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { WhatsAppDialog } from '@/Components/shared/WhatsAppDialog';
import { FollowUpFormDialog } from '@/Components/followups/FollowUpFormDialog';
import { FollowUpList } from '@/Components/followups/FollowUpList';
import { FeatureFormDialog } from '@/Components/features/FeatureFormDialog';
import { RetentionFormDialog } from '@/Components/retentions/RetentionFormDialog';
import { RetentionList } from '@/Components/retentions/RetentionList';
import { useTranslation } from '@/hooks/useTranslation';
import { formatCurrency, formatDate, formatDateOnly } from '@/lib/format';
import {
    companyStatusTone,
    featurePriorityTone,
    featureStatusTone,
    projectOutcomeTone,
    proposalStatusTone,
} from '@/lib/status';

function DetailBlock({ title, children, emptyLabel }) {
    return (
        <div className="space-y-2">
            <h3 className="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-muted-foreground">
                {title}
            </h3>
            <p className="whitespace-pre-line text-sm leading-relaxed text-foreground">
                {children || <span className="text-muted-foreground">{emptyLabel}</span>}
            </p>
        </div>
    );
}

export default function ProjectsShow({
    project,
    company,
    histories = [],
    followUps = [],
    followUpCompanies = [],
    triggerModes = [],
    topics = [],
    followUpStatuses = [],
    followUpStoreUrl,
    retentionActivities = [],
    retentionCompanies = [],
    retentionTypes = [],
    retentionStatuses = [],
    retentionStoreUrl,
    proposals = [],
    proposalIndexUrl,
    features = [],
    featureLogs = [],
    estimatedFeatureCost = 0,
    complexityRates = [],
    featurePriorities = [],
    featureStatuses = [],
    featureChangeOrigins = [],
    featureStoreUrl,
    indexUrl,
}) {
    const { t, locale } = useTranslation();
    const [followUpDialog, setFollowUpDialog] = useState(null);
    const [followUpToDelete, setFollowUpToDelete] = useState(null);
    const [deletingFollowUp, setDeletingFollowUp] = useState(false);
    const [featureDialog, setFeatureDialog] = useState(null);
    const [featureToDelete, setFeatureToDelete] = useState(null);
    const [deletingFeature, setDeletingFeature] = useState(false);
    const [retentionDialog, setRetentionDialog] = useState(null);
    const [retentionToDelete, setRetentionToDelete] = useState(null);
    const [deletingRetention, setDeletingRetention] = useState(false);
    const [whatsAppDialog, setWhatsAppDialog] = useState(null);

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
                project: project.name,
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
                project: followUp.project?.name || project.name,
            },
        });
    }

    function openProposalWhatsApp(proposal) {
        const pic = proposal.project?.company?.primary_pic;

        if (!pic?.phone) {
            return;
        }

        openWhatsApp({
            category: 'proposal',
            recipient: { name: pic.name, phone: pic.phone },
            context: {
                company: proposal.project?.company?.name || company.name,
                project: proposal.project?.name || project.name,
                pic: pic.name,
                amount: formatCurrency(proposal.snapshot_total_cost),
                proposal_version: proposal.version_label,
            },
        });
    }

    function deleteFeature() {
        if (!featureToDelete) {
            return;
        }

        setDeletingFeature(true);
        router.delete(featureToDelete.delete_url, {
            preserveScroll: true,
            onFinish: () => setDeletingFeature(false),
            onSuccess: () => setFeatureToDelete(null),
        });
    }

    return (
        <AppLayout>
            <Head title={project.name} />

            <div className="mb-6">
                <Link
                    href={indexUrl}
                    className="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
                >
                    <ArrowLeft className="size-3.5" />
                    {t('projects.show.back')}
                </Link>

                <div className="mt-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div className="min-w-0">
                        <h1 className="text-2xl font-semibold tracking-tight text-foreground sm:text-[28px]">
                            {project.name}
                        </h1>
                        <div className="mt-2.5 flex flex-wrap items-center gap-2">
                            <StatusBadge tone={companyStatusTone[company.status] || 'secondary'}>
                                {company.status_label}
                            </StatusBadge>
                            {project.final_outcome && (
                                <StatusBadge
                                    tone={projectOutcomeTone[project.final_outcome] || 'secondary'}
                                >
                                    {project.final_outcome_label}
                                </StatusBadge>
                            )}
                            <Badge variant="outline">{project.service_type_label}</Badge>
                            <span className="inline-flex items-center gap-1.5 font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                <CalendarDays className="size-3.5" />
                                {formatDateOnly(project.deadline, locale)}
                            </span>
                        </div>
                    </div>

                    <Button asChild variant="outline">
                        <Link href={company.show_url}>
                            <Building2 className="size-4" />
                            {company.name}
                        </Link>
                    </Button>
                </div>
            </div>

            <div className="grid gap-4 lg:grid-cols-[1.4fr_0.6fr]">
                <div className="space-y-4">
                    <Card>
                        <CardHeader className="border-b border-border">
                            <CardTitle>{t('projects.show.description')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-5 pt-5">
                            <DetailBlock
                                title={t('projects.show.description')}
                                emptyLabel={t('projects.show.noData')}
                            >
                                {project.description}
                            </DetailBlock>
                            <Separator />
                            <DetailBlock
                                title={t('projects.show.problemSolved')}
                                emptyLabel={t('projects.show.noData')}
                            >
                                {project.problem_solved}
                            </DetailBlock>
                            <Separator />
                            <DetailBlock
                                title={t('projects.show.requiredFeatures')}
                                emptyLabel={t('projects.show.noData')}
                            >
                                {project.required_features}
                            </DetailBlock>
                            <Separator />
                            <DetailBlock
                                title={t('projects.show.businessRules')}
                                emptyLabel={t('projects.show.noData')}
                            >
                                {project.business_rules}
                            </DetailBlock>
                        </CardContent>
                    </Card>
                </div>

                <div className="space-y-4">
                    <Card>
                        <CardHeader className="border-b border-border">
                            <CardTitle>{t('projects.show.company')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 pt-5 text-sm">
                            <Link
                                href={company.show_url}
                                className="font-medium text-foreground hover:text-primary-strong"
                            >
                                {company.name}
                            </Link>
                            <p className="text-xs text-muted-foreground">{company.sector || '-'}</p>
                            <StatusBadge tone={companyStatusTone[company.status] || 'secondary'}>
                                {company.status_label}
                            </StatusBadge>
                            {project.outcome_reason && (
                                <>
                                    <Separator className="my-4" />
                                    <div>
                                        <p className="font-mono text-[10px] uppercase tracking-[0.12em] text-muted-foreground">
                                            {t('projects.show.outcomeReason')}
                                        </p>
                                        <p className="mt-1.5 text-sm leading-relaxed text-foreground">
                                            {project.outcome_reason}
                                        </p>
                                    </div>
                                </>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex-row items-start justify-between gap-3 border-b border-border">
                            <div>
                                <CardTitle>{t('projects.show.followUpTitle')}</CardTitle>
                                <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
                                    {t('projects.show.followUpSubtitle')}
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

                    {(company.status === 'retensi' || retentionActivities.length > 0) && (
                        <Card>
                            <CardHeader className="flex-row items-start justify-between gap-3 border-b border-border">
                                <div>
                                    <CardTitle>{t('projects.show.retentionTitle')}</CardTitle>
                                    <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
                                        {t('projects.show.retentionSubtitle')}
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
                                {retentionActivities.length === 0 ? (
                                    <EmptyState
                                        icon="life-buoy"
                                        title={t('projects.show.retentionEmpty')}
                                        description={t('retentions.emptyDescription')}
                                    />
                                ) : (
                                    <RetentionList
                                        activities={retentionActivities}
                                        onEdit={(activity) =>
                                            setRetentionDialog({ activity })
                                        }
                                        onDelete={setRetentionToDelete}
                                    />
                                )}
                            </CardContent>
                        </Card>
                    )}

                    <Card>
                        <CardHeader className="flex-row items-start justify-between gap-3 border-b border-border">
                            <div>
                                <CardTitle>{t('projects.show.proposalTitle')}</CardTitle>
                                <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
                                    {t('projects.show.proposalSubtitle')}
                                </p>
                            </div>
                            <Button asChild size="sm">
                                <Link
                                    href={`${proposalIndexUrl}?project_id=${project.id}&create=1`}
                                >
                                    <Plus className="size-4" />
                                    {t('proposals.add')}
                                </Link>
                            </Button>
                        </CardHeader>
                        <CardContent className="pt-5">
                            {proposals.length === 0 ? (
                                <EmptyState
                                    icon="folder-kanban"
                                    title={t('projects.show.proposalEmpty')}
                                />
                            ) : (
                                <div className="divide-y divide-border">
                                    {proposals.map((proposal) => (
                                        <div
                                            key={proposal.id}
                                            className="flex flex-col gap-2 py-3.5 first:pt-0 last:pb-0"
                                        >
                                            <div className="flex flex-wrap items-center gap-2">
                                                <Badge variant="outline">
                                                    {proposal.version_label}
                                                </Badge>
                                                <StatusBadge
                                                    tone={
                                                        proposalStatusTone[proposal.status] ||
                                                        'secondary'
                                                    }
                                                >
                                                    {proposal.status_label}
                                                </StatusBadge>
                                                <span className="font-mono text-xs text-muted-foreground">
                                                    {formatCurrency(proposal.snapshot_total_cost)}
                                                </span>
                                            </div>
                                            <div className="flex flex-wrap items-center gap-3">
                                                {proposal.file_url && (
                                                    <a
                                                        href={proposal.file_url}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="text-xs font-medium text-primary-strong hover:underline"
                                                    >
                                                        {t('proposals.card.viewFile')}
                                                    </a>
                                                )}
                                                <a
                                                    href={proposal.pdf_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="text-xs font-medium text-primary-strong hover:underline"
                                                >
                                                    {t('proposals.card.templatePdf')}
                                                </a>
                                                {proposal.project?.company?.primary_pic?.phone && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            openProposalWhatsApp(proposal)
                                                        }
                                                        className="inline-flex items-center gap-1 text-xs font-medium text-primary-strong hover:underline"
                                                    >
                                                        <MessageCircle className="size-3.5" />
                                                        {t('whatsapp.send')}
                                                    </button>
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="border-b border-border">
                            <CardTitle>{t('projects.show.history')}</CardTitle>
                        </CardHeader>
                        <CardContent className="pt-5">
                            {histories.length === 0 ? (
                                <EmptyState icon="history" title={t('projects.show.historyEmpty')} />
                            ) : (
                                <ol className="relative space-y-5 border-l border-border pl-4">
                                    {histories.map((history) => (
                                        <li key={history.id} className="relative">
                                            <span
                                                className="absolute -left-[21px] top-1 size-2.5 rounded-full border-2 border-card bg-primary"
                                                aria-hidden="true"
                                            />
                                            <div className="flex flex-wrap items-center gap-1.5">
                                                <Badge variant="secondary">
                                                    {history.from_status_label ||
                                                        t('projects.show.noData')}
                                                </Badge>
                                                <ArrowRight className="size-3 text-muted-foreground" />
                                                <StatusBadge
                                                    tone={
                                                        companyStatusTone[history.to_status] ||
                                                        'secondary'
                                                    }
                                                >
                                                    {history.to_status_label}
                                                </StatusBadge>
                                            </div>
                                            <p className="mt-2 text-xs leading-relaxed text-muted-foreground">
                                                {history.trigger_source_label}
                                            </p>
                                            {history.reason && (
                                                <p className="mt-1 text-xs leading-relaxed text-foreground">
                                                    {history.reason}
                                                </p>
                                            )}
                                            <p className="mt-1.5 font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground/80">
                                                {formatDate(history.changed_at, locale)}
                                                {history.changed_by ? ` · ${history.changed_by}` : ''}
                                            </p>
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>

            <Card className="mt-4">
                <CardHeader className="flex-col gap-4 border-b border-border sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <CardTitle>{t('features.title')}</CardTitle>
                        <p className="mt-1 text-sm leading-relaxed text-muted-foreground">
                            {t('features.subtitle')}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-3">
                        <div className="text-right">
                            <p className="font-mono text-[10px] uppercase tracking-[0.1em] text-muted-foreground">
                                {t('features.total')}
                            </p>
                            <p className="font-mono text-lg font-semibold text-foreground">
                                {formatCurrency(estimatedFeatureCost)}
                            </p>
                        </div>
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => setFeatureDialog({ feature: null })}
                        >
                            <Plus className="size-4" />
                            {t('features.add')}
                        </Button>
                    </div>
                </CardHeader>
                <CardContent className="pt-5">
                    {features.length === 0 ? (
                        <EmptyState
                            icon="layers"
                            title={t('features.emptyTitle')}
                            description={t('features.emptyDescription')}
                            action={
                                <Button
                                    type="button"
                                    onClick={() => setFeatureDialog({ feature: null })}
                                >
                                    <Plus className="size-4" />
                                    {t('features.add')}
                                </Button>
                            }
                        />
                    ) : (
                        <div className="grid gap-4 lg:grid-cols-2">
                            {features.map((feature) => (
                                <div
                                    key={feature.id}
                                    className="flex flex-col gap-3 rounded-xl border border-border bg-background/40 p-4"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="font-medium text-foreground">
                                                {feature.name}
                                            </p>
                                            {feature.description && (
                                                <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
                                                    {feature.description}
                                                </p>
                                            )}
                                        </div>
                                        <p className="shrink-0 font-mono text-sm font-semibold text-foreground">
                                            {formatCurrency(feature.feature_cost)}
                                        </p>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge
                                            variant={
                                                featurePriorityTone[feature.priority] || 'secondary'
                                            }
                                        >
                                            {feature.priority_label}
                                        </Badge>
                                        <Badge
                                            variant={
                                                featureStatusTone[feature.status] || 'secondary'
                                            }
                                        >
                                            {feature.status_label}
                                        </Badge>
                                        {feature.complexity_rate && (
                                            <Badge variant="outline">
                                                {feature.complexity_rate.label}
                                            </Badge>
                                        )}
                                        <Badge variant="secondary">
                                            {feature.change_origin_label}
                                        </Badge>
                                    </div>

                                    {feature.rules?.length > 0 && (
                                        <div className="space-y-1.5 border-t border-border pt-3">
                                            {feature.rules.map((rule) => (
                                                <div key={rule.id} className="text-xs">
                                                    <p className="font-medium text-foreground">
                                                        {rule.rule_title}
                                                    </p>
                                                    <p className="text-muted-foreground">
                                                        {rule.rule_detail}
                                                    </p>
                                                </div>
                                            ))}
                                        </div>
                                    )}

                                    <div className="mt-auto flex justify-end gap-1 border-t border-border pt-2">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onClick={() => setFeatureDialog({ feature })}
                                        >
                                            <Pencil className="size-3.5" />
                                            {t('features.edit')}
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon-sm"
                                            onClick={() => setFeatureToDelete(feature)}
                                            aria-label={t('features.delete')}
                                        >
                                            <Trash2 className="size-3.5" />
                                        </Button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>

            <Card className="mt-4">
                <CardHeader className="border-b border-border">
                    <CardTitle>{t('features.logsTitle')}</CardTitle>
                    <p className="text-sm text-muted-foreground">{t('features.logsSubtitle')}</p>
                </CardHeader>
                <CardContent className="pt-5">
                    {featureLogs.length === 0 ? (
                        <EmptyState icon="history" title={t('features.logsEmpty')} />
                    ) : (
                        <div className="divide-y divide-border">
                            {featureLogs.map((log) => (
                                <div key={log.id} className="py-3.5 first:pt-0 last:pb-0">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <p className="text-sm font-medium text-foreground">
                                            {log.feature || t('features.name')}
                                        </p>
                                        <span className="font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground">
                                            {formatDate(log.changed_at, locale)}
                                        </span>
                                    </div>
                                    <div className="mt-1.5 space-y-0.5 text-xs text-muted-foreground">
                                        {log.old_value && (
                                            <p>
                                                {t('features.oldValue')}: {log.old_value}
                                            </p>
                                        )}
                                        <p>
                                            {t('features.newValue')}: {log.new_value}
                                        </p>
                                        {log.old_cost !== null && (
                                            <p>
                                                {t('features.oldCost')}:{' '}
                                                {formatCurrency(log.old_cost)}
                                            </p>
                                        )}
                                        {log.new_cost !== null && (
                                            <p>
                                                {t('features.newCost')}:{' '}
                                                {formatCurrency(log.new_cost)}
                                            </p>
                                        )}
                                        {log.changed_by && (
                                            <p>
                                                {t('features.changedBy')}: {log.changed_by}
                                            </p>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>

            <FeatureFormDialog
                open={Boolean(featureDialog)}
                onClose={() => setFeatureDialog(null)}
                feature={featureDialog?.feature || null}
                complexityRates={complexityRates}
                priorities={featurePriorities}
                statuses={featureStatuses}
                changeOrigins={featureChangeOrigins}
                storeUrl={featureStoreUrl}
            />

            <ConfirmDialog
                open={Boolean(featureToDelete)}
                title={t('features.deleteConfirm.title')}
                description={t('features.deleteConfirm.description', {
                    name: featureToDelete?.name || '',
                })}
                confirmLabel={t('features.deleteConfirm.confirm')}
                cancelLabel={t('features.deleteConfirm.cancel')}
                processing={deletingFeature}
                onConfirm={deleteFeature}
                onCancel={() => setFeatureToDelete(null)}
            />

            <FollowUpFormDialog
                open={Boolean(followUpDialog)}
                onClose={() => setFollowUpDialog(null)}
                companies={followUpCompanies}
                triggerModes={triggerModes}
                topics={topics}
                statuses={followUpStatuses}
                followUp={followUpDialog?.followUp || null}
                preselectedCompanyId={company.id}
                preselectedProjectId={followUpDialog?.followUp ? null : project.id}
                storeUrl={followUpStoreUrl}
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

            <RetentionFormDialog
                open={Boolean(retentionDialog)}
                onClose={() => setRetentionDialog(null)}
                companies={retentionCompanies}
                activityTypes={retentionTypes}
                statuses={retentionStatuses}
                activity={retentionDialog?.activity || null}
                preselectedCompanyId={company.id}
                preselectedProjectId={project.id}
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
        </AppLayout>
    );
}
