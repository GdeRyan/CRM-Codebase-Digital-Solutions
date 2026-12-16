import { Link } from '@inertiajs/react';
import { ArrowUpRight, Building2, CalendarDays } from 'lucide-react';
import { Card } from '@/Components/ui/Card';
import { StatusBadge } from '@/Components/shared/StatusBadge';
import { useTranslation } from '@/hooks/useTranslation';
import { formatDateOnly } from '@/lib/format';
import { companyStatusTone, projectOutcomeTone } from '@/lib/status';

/**
 * Card proyek untuk halaman daftar proyek.
 */
export function ProjectCard({ project }) {
    const { t, locale } = useTranslation();
    const company = project.company;

    return (
        <Card className="group relative flex h-full flex-col overflow-hidden transition-colors hover:border-primary/50">
            <div className="flex items-start justify-between gap-3 px-5 pb-0 pt-5">
                <div className="flex min-w-0 items-center gap-2.5">
                    <span className="flex size-8 shrink-0 items-center justify-center rounded-lg border border-primary/25 bg-primary/10 text-primary-strong">
                        <Building2 className="size-4" />
                    </span>
                    <div className="min-w-0">
                        <p className="truncate text-xs font-medium text-muted-foreground">
                            {company?.name || t('projects.card.noCompany')}
                        </p>
                        <p className="truncate font-mono text-[10px] uppercase tracking-[0.08em] text-muted-foreground/80">
                            {project.service_type_label}
                        </p>
                    </div>
                </div>
                {company && (
                    <StatusBadge tone={companyStatusTone[company.status] || 'secondary'}>
                        {company.status_label}
                    </StatusBadge>
                )}
            </div>

            <div className="flex flex-1 flex-col px-5 py-4">
                <Link
                    href={project.show_url}
                    className="line-clamp-2 text-base font-semibold leading-snug tracking-tight text-foreground outline-none transition-colors hover:text-primary-strong focus-visible:ring-2 focus-visible:ring-ring/60"
                >
                    {project.name}
                </Link>
                <p className="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-muted-foreground">
                    {project.description || t('projects.card.noDescription')}
                </p>
                {project.final_outcome && (
                    <div className="mt-3">
                        <StatusBadge
                            tone={projectOutcomeTone[project.final_outcome] || 'secondary'}
                        >
                            {project.final_outcome_label}
                        </StatusBadge>
                    </div>
                )}
            </div>

            <div className="flex items-center justify-between gap-3 border-t border-border bg-muted/20 px-5 py-3">
                <span className="inline-flex items-center gap-1.5 font-mono text-xs text-muted-foreground">
                    <CalendarDays className="size-3.5" />
                    {formatDateOnly(project.deadline, locale)}
                </span>
                <Link
                    href={project.show_url}
                    className="inline-flex items-center gap-1 text-xs font-medium text-primary-strong outline-none hover:underline focus-visible:ring-2 focus-visible:ring-ring/60"
                >
                    {t('projects.card.viewDetail')}
                    <ArrowUpRight className="size-3.5 transition-transform group-hover:-translate-y-0.5 group-hover:translate-x-0.5" />
                </Link>
            </div>
        </Card>
    );
}
