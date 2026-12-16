import { useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AuthLayout } from '@/Layouts/AuthLayout';
import { Button } from '@/Components/ui/Button';
import { Checkbox } from '@/Components/ui/Checkbox';
import { Icon } from '@/Components/ui/Icon';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { Spinner } from '@/Components/ui/Spinner';
import { useTranslation } from '@/hooks/useTranslation';

export default function Login() {
    const { routes } = usePage().props;
    const { t } = useTranslation();
    const [showPassword, setShowPassword] = useState(false);

    const { data, setData, post, processing, errors, reset, setError, clearErrors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(event) {
        event.preventDefault();

        const email = data.email.trim();

        clearErrors('email', 'password');

        if (!email) {
            setError('email', t('errors.required'));
        }

        if (!data.password) {
            setError('password', t('errors.required'));
        }

        if (!email || !data.password) {
            return;
        }

        post(routes?.login || '/login', {
            showProgress: false,
            onFinish: () => reset('password'),
        });
    }

    function handleOAuth(provider) {
        const url = routes?.[`login.${provider}`] || `/login/${provider}`;
        window.location.href = url;
    }

    return (
        <AuthLayout>
            <Head title={t('auth.login')} />

            <div className="space-y-3">
                <div className="text-center">
                    <h1 className="text-lg font-medium tracking-tight text-foreground">
                        {t('auth.welcome')}
                    </h1>
                </div>

                {/* Tombol OAuth (Google & GitHub) */}
                <div className="space-y-2">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => handleOAuth('google')}
                        className="w-full px-4"
                        disabled={processing}
                    >
                        <Icon name="google" size={16} />
                        {t('auth.signInWithGoogle')}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => handleOAuth('github')}
                        className="w-full px-4"
                        disabled={processing}
                    >
                        <Icon name="github" size={16} />
                        {t('auth.signInWithGitHub')}
                    </Button>
                </div>

                {/* Pemisah "Or continue with" */}
                <div className="relative">
                    <div className="absolute inset-0 flex items-center">
                        <span className="w-full border-t border-border" />
                    </div>
                    <span className="relative flex justify-center bg-card px-4 text-xs text-muted-foreground">
                        {t('auth.continueWith')}
                    </span>
                </div>

                <form onSubmit={submit} noValidate className="space-y-3">
                    {/* Email */}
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
                                value={data.email}
                                onChange={(event) => {
                                    setData('email', event.target.value);
                                    if (errors.email) {
                                        clearErrors('email');
                                    }
                                }}
                                placeholder={t('auth.emailPlaceholder')}
                                autoComplete="username"
                                autoFocus
                                required
                                error={Boolean(errors.email)}
                                className="h-9 pl-9"
                                disabled={processing}
                            />
                        </div>
                        {errors.email && <p className="text-xs text-destructive">{errors.email}</p>}
                    </div>

                    {/* Password */}
                    <div className="space-y-2">
                        <div className="flex items-center justify-between gap-2">
                            <Label htmlFor="password">{t('auth.password')}</Label>
                            <Link
                                href={routes?.passwordRequest || '/forgot-password'}
                                className="text-xs text-primary-strong hover:underline"
                            >
                                {t('auth.forgot')}
                            </Link>
                        </div>
                        <div className="relative">
                            <Icon
                                name="lock"
                                size={18}
                                className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                id="password"
                                type={showPassword ? 'text' : 'password'}
                                value={data.password}
                                onChange={(event) => {
                                    setData('password', event.target.value);
                                    if (errors.password) {
                                        clearErrors('password');
                                    }
                                }}
                                placeholder={t('auth.passwordPlaceholder')}
                                autoComplete="current-password"
                                required
                                error={Boolean(errors.password)}
                                className="h-9 pl-9 pr-10"
                                disabled={processing}
                            />
                            <button
                                type="button"
                                onClick={() => setShowPassword((visible) => !visible)}
                                disabled={processing}
                                className="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-muted-foreground transition-colors hover:bg-muted/50 hover:text-foreground disabled:pointer-events-none disabled:opacity-50"
                                aria-label={
                                    showPassword ? t('auth.hidePassword') : t('auth.showPassword')
                                }
                            >
                                {showPassword ? (
                                    <Icon name="eye-off" size={18} />
                                ) : (
                                    <Icon name="eye" size={18} />
                                )}
                            </button>
                        </div>
                        {errors.password && <p className="text-xs text-destructive">{errors.password}</p>}
                    </div>

                    <label className="flex cursor-pointer items-center gap-2.5 text-sm text-muted-foreground">
                        <Checkbox
                            checked={data.remember}
                            onCheckedChange={(checked) => setData('remember', Boolean(checked))}
                            disabled={processing}
                        />
                        {t('auth.remember')}
                    </label>

                    <Button type="submit" className="w-full" disabled={processing}>
                        {processing ? (
                            <>
                                <Spinner size={16} />
                                {t('auth.processing')}
                            </>
                        ) : (
                            t('auth.submit')
                        )}
                    </Button>
                </form>
            </div>
        </AuthLayout>
    );
}
