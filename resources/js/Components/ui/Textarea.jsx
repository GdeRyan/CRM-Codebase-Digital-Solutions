import { cn } from '@/lib/utils';

function Textarea({ className, error = false, ...props }) {
    return (
        <textarea
            data-slot="textarea"
            aria-invalid={error || undefined}
            className={cn(
                'flex min-h-20 w-full rounded-lg border border-input bg-card px-3 py-2 text-sm text-foreground outline-none transition-[color,box-shadow,border-color] placeholder:text-muted-foreground/70 focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/40 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20',
                className,
            )}
            {...props}
        />
    );
}

export { Textarea };
