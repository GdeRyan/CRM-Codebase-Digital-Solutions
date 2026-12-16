import { cva } from 'class-variance-authority';
import { cn } from '@/lib/utils';

const badgeVariants = cva(
    "inline-flex w-fit shrink-0 items-center justify-center gap-1.5 overflow-hidden whitespace-nowrap rounded-md border px-2 py-0.5 font-mono text-[10px] font-medium uppercase tracking-[0.08em] transition-colors [&>svg]:pointer-events-none [&>svg]:size-3",
    {
        variants: {
            variant: {
                default: 'border-transparent bg-primary text-primary-foreground',
                secondary: 'border-border bg-muted text-muted-foreground',
                outline: 'border-border bg-transparent text-muted-foreground',
                success: 'border-primary/40 bg-primary/15 text-foreground',
                warning: 'border-primary/40 bg-transparent text-primary-strong',
                danger: 'border-destructive/40 bg-destructive/10 text-destructive',
                info: 'border-border bg-muted text-foreground',
                olive: 'border-primary/30 bg-primary/10 text-primary-strong',
            },
        },
        defaultVariants: {
            variant: 'secondary',
        },
    },
);

function Badge({ className, variant, ...props }) {
    return (
        <span
            data-slot="badge"
            className={cn(badgeVariants({ variant }), className)}
            {...props}
        />
    );
}

export { Badge, badgeVariants };
