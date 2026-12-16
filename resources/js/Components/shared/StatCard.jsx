import { Link } from '@inertiajs/react';
import { Card } from '@/Components/ui/Card';
import { Icon } from '@/Components/ui/Icon';
import { cn } from '@/lib/utils';

/**
 * Kartu statistik dashboard dengan aksen ikon utama.
 */
export function StatCard({ label, value, hint, icon, tone = 'primary', href = null }) {
    const content = (
        <Card
            className={cn(
                'group gap-0 p-5 transition-colors',
                href && 'hover:border-primary/50 hover:bg-card/90',
            )}
        >
            <div className="flex items-start justify-between gap-4">
                <p className="font-mono text-[10px] font-medium uppercase tracking-[0.12em] text-muted-foreground">
                    {label}
                </p>
                {icon && (
                    <span
                        className={cn(
                            'flex size-9 shrink-0 items-center justify-center rounded-lg border border-border bg-muted text-muted-foreground transition-colors',
                            href && 'group-hover:border-primary/40 group-hover:bg-primary/10 group-hover:text-primary-strong',
                            tone === 'primary' && 'border-primary/30 bg-primary/10 text-primary-strong',
                        )}
                    >
                        <Icon name={icon} size={17} />
                    </span>
                )}
            </div>
            <p className="mt-4 font-mono text-3xl font-semibold tracking-tight text-foreground">
                {value}
            </p>
            {hint && <p className="mt-1.5 truncate text-xs text-muted-foreground">{hint}</p>}
        </Card>
    );

    if (!href) {
        return content;
    }

    return (
        <Link
            href={href}
            className="block rounded-xl outline-none focus-visible:ring-2 focus-visible:ring-ring/60 focus-visible:ring-offset-2 focus-visible:ring-offset-background"
        >
            {content}
        </Link>
    );
}
