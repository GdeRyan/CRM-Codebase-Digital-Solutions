import { FlashToaster } from '@/Components/shared/FlashToaster';
import { LanguageSwitch } from '@/Components/shared/LanguageSwitch';
import { Logo } from '@/Components/shared/Logo';
import { ThemeToggle } from '@/Components/shared/ThemeToggle';
import { Toaster } from '@/Components/ui/Sonner';

/**
 * Layout halaman autentikasi.
 */
export function AuthLayout({ children }) {
    return (
        <div className="relative flex min-h-dvh flex-col bg-background">
            <div className="absolute right-4 top-4 z-10 flex items-center gap-1">
                <LanguageSwitch />
                <ThemeToggle />
            </div>

            <div className="flex flex-1 items-center justify-center px-4 py-10">
                <div className="w-full max-w-md">
                    <div className="mb-5 flex justify-center">
                        <Logo imgClassName="auth-logo" />
                    </div>

                    <div className="rounded-xl border border-border bg-card p-5 text-card-foreground sm:p-6">
                        {children}
                    </div>

                    <p className="mt-4 text-center text-[10px] text-muted-foreground">
                        © {new Date().getFullYear()} Codebase Software. All Rights Reserved.
                    </p>
                </div>
            </div>

            <FlashToaster />
            <Toaster />
        </div>
    );
}
