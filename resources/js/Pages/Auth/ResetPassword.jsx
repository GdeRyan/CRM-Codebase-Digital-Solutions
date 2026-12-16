import { Head, Link, useForm } from '@inertiajs/react';
import { AuthLayout } from '@/Layouts/AuthLayout';
import { Button } from '@/Components/ui/Button';
import { Icon } from '@/Components/ui/Icon';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { useTranslation } from '@/hooks/useTranslation';

export default function ResetPassword({ token, email, postUrl, loginUrl }) {
    const { t } = useTranslation();
    const form = useForm({
        token,
        email: email || '',
        password: '',
        password_confirmation: '',
    });

    function submit(event) {
        event.preventDefault();
        form.post(postUrl);
    }

    return (
        <AuthLayout>
            <Head title={t('auth.resetTitle')} />

            <div className="space-y-6">
                <div>
                    <h1 className="text-xl font-semibold tracking-tight text-foreground">
                        {t('auth.resetTitle')}
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">{t('auth.resetSubtitle')}</p>
                </div>

                <form onSubmit={submit} className="space-y-4">
                    <input type="hidden" name="token" value={form.data.token} />

                    <div className="space-y-2">
                        <Label htmlFor="email">{t('auth.email')}</Label>
                        <Input
                            id="email"
                            type="email"
                            value={form.data.email}
                            onChange={(event) => form.setData('email', event.target.value)}
                            autoComplete="username"
                            error={Boolean(form.errors.email)}
                            required
                        />
                        {form.errors.email && (
                            <p className="text-xs text-destructive">{form.errors.email}</p>
                        )}
                    </div>

                    <div className="space-y-2">
                        <Label htmlFor="password">{t('auth.newPassword')}</Label>
                        <Input
                            id="password"
                            type="password"
                            value={form.data.password}
                            onChange={(event) => form.setData('password', event.target.value)}
                            autoComplete="new-password"
                            error={Boolean(form.errors.password)}
                            required
                        />
                        {form.errors.password && (
                            <p className="text-xs text-destructive">{form.errors.password}</p>
                        )}
                    </div>

                    <div className="space-y-2">
                        <Label htmlFor="password_confirmation">{t('auth.confirmPassword')}</Label>
                        <Input
                            id="password_confirmation"
                            type="password"
                            value={form.data.password_confirmation}
                            onChange={(event) =>
                                form.setData('password_confirmation', event.target.value)
                            }
                            autoComplete="new-password"
                            required
                        />
                    </div>

                    <Button type="submit" className="w-full" disabled={form.processing}>
                        {form.processing ? t('auth.resetting') : t('auth.resetPassword')}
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
