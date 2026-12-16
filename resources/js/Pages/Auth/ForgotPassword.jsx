import { Head, Link, useForm } from '@inertiajs/react';
import { AuthLayout } from '@/Layouts/AuthLayout';
import { Button } from '@/Components/ui/Button';
import { Icon } from '@/Components/ui/Icon';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { useTranslation } from '@/hooks/useTranslation';

export default function ForgotPassword({ postUrl, loginUrl }) {
    const { t } = useTranslation();
    const form = useForm({ email: '' });

    function submit(event) {
        event.preventDefault();
        form.post(postUrl);
    }

    return (
        <AuthLayout>
            <Head title={t('auth.forgotTitle')} />

            <div className="space-y-6">
                <div>
                    <h1 className="text-xl font-semibold tracking-tight text-foreground">
                        {t('auth.forgotTitle')}
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">{t('auth.forgotSubtitle')}</p>
                </div>

                <form onSubmit={submit} className="space-y-4">
                    <div className="space-y-2">
                        <Label htmlFor="email">{t('auth.email')}</Label>
                        <div className="relative">
                            <Icon
                                name="mail"
                                size={18}
                                className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                id="email"
                                type="email"
                                value={form.data.email}
                                onChange={(event) => form.setData('email', event.target.value)}
                                placeholder={t('auth.emailPlaceholder')}
                                autoComplete="username"
                                autoFocus
                                error={Boolean(form.errors.email)}
                                className="pl-9"
                                required
                            />
                        </div>
                        {form.errors.email && (
                            <p className="text-xs text-destructive">{form.errors.email}</p>
                        )}
                    </div>

                    <Button type="submit" className="w-full" disabled={form.processing}>
                        {form.processing ? t('auth.sending') : t('auth.sendResetLink')}
                    </Button>
                </form>

                <Link
                    href={loginUrl}
                    className="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                >
                    <Icon name="arrow-left" size={16} />
                    {t('auth.backToLogin')}
                </Link>
            </div>
        </AuthLayout>
    );
}
