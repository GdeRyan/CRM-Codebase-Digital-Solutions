import { Head, Link, usePage } from '@inertiajs/react';
import { AuthLayout } from '@/Layouts/AuthLayout';
import { Button } from '@/Components/ui/Button';
import { Icon } from '@/Components/ui/Icon';
import { useTranslation } from '@/hooks/useTranslation';

export default function UnderDevelopment() {
    const { t } = useTranslation();
    const { routes } = usePage().props;

    return (
        <AuthLayout>
            <Head title={t('auth.oauthNotConfigured')} />

            <div className="space-y-6">
                <div className="text-center">
                    <Icon name="hourglass" size={48} className="mx-auto text-muted-foreground" />
                    <h2 className="mt-4 text-xl font-semibold tracking-tight text-foreground">
                        {t('auth.oauthNotConfigured')}
                    </h2>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Fitur masuk melalui OAuth belum dikonfigurasi.
                    </p>
                </div>

                <Link
                    href={routes?.login || '/login'}
                    className="inline-flex items-center gap-1 text-sm text-primary-strong hover:underline"
                >
                    <Icon name="arrow-left" size={16} />
                    {t('auth.backToLogin')}
                </Link>
            </div>
        </AuthLayout>
    );
}
