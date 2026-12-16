import { Icon } from '@/Components/ui/Icon';
import { cn } from '@/lib/utils';

/**
 * Tampilan saat data masih kosong.
 */
export function EmptyState({ icon, title, description, action, className }) {
    return (
        <div
            className={cn(
                'flex flex-col items-center justify-center rounded-xl border border-dashed border-border bg-muted/20 px-6 py-12 text-center',
                className,
            )}
        >
            {icon && (
                <span className="mb-4 flex size-11 items-center justify-center rounded-xl border border-border bg-card text-muted-foreground">
                    <Icon name={icon} size={20} />
                </span>
            )}
            <p className="text-sm font-medium text-foreground">{title}</p>
            {description && (
                <p className="mt-1.5 max-w-sm text-xs leading-relaxed text-muted-foreground">
                    {description}
                </p>
            )}
            {action && <div className="mt-5">{action}</div>}
        </div>
    );
}
