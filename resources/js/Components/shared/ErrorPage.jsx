import { Head, Link, usePage } from '@inertiajs/react';
import { AuthLayout } from '@/Layouts/AuthLayout';
import { Button } from '@/Components/ui/Button';
import { Icon } from '@/Components/ui/Icon';

/**
 * Tampilan halaman error.
 */
export function ErrorPage({ code, icon = 'circle-alert', title, description, actionLabel, actionHref }) {
    const { routes } = usePage().props;

    return (
        <AuthLayout>
            <Head title={`${code} - ${title}`} />

            <div className="flex flex-col items-center py-4 text-center">
                <span className="flex h-14 w-14 items-center justify-center rounded-full border border-border bg-muted/50 text-muted-foreground">
                    <Icon name={icon} size={28} />
                </span>
                <p className="mt-5 font-mono text-4xl font-semibold tracking-tight text-foreground">
                    {code}
                </p>
                <h1 className="mt-3 text-lg font-semibold text-foreground">{title}</h1>
                <p className="mt-2 max-w-sm text-sm leading-relaxed text-muted-foreground">{description}</p>

                <Button asChild className="mt-6">
                    <Link href={actionHref || routes?.dashboard || '/'}>{actionLabel}</Link>
                </Button>
            </div>
        </AuthLayout>
    );
}
