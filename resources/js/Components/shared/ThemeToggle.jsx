import { useEffect, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { Button } from '@/Components/ui/Button';
import { Icon } from '@/Components/ui/Icon';
import { useTranslation } from '@/hooks/useTranslation';

/**
 * Tombol pengubah tema gelap dan terang.
 */
export function ThemeToggle() {
    const { t } = useTranslation();
    const { auth } = usePage().props;
    const [dark, setDark] = useState(() => {
        if (typeof document === 'undefined') {
            return true;
        }

        return document.documentElement.classList.contains('dark');
    });

    useEffect(() => {
        const stored = localStorage.getItem('theme') || auth?.user?.theme || 'dark';
        const isDark = stored === 'dark';

        document.documentElement.classList.toggle('dark', isDark);
        setDark(isDark);
    }, [auth?.user?.theme]);

    function toggleTheme() {
        const next = !dark;

        document.documentElement.classList.toggle('dark', next);
        localStorage.setItem('theme', next ? 'dark' : 'light');
        setDark(next);
    }

    return (
        <Button
            type="button"
            variant="ghost"
            size="icon"
            onClick={toggleTheme}
            aria-label={dark ? t('common.toggleLight') : t('common.toggleDark')}
            title={dark ? t('common.light') : t('common.dark')}
        >
            {dark ? <Icon name="sun" size={18} /> : <Icon name="moon" size={18} />}
        </Button>
    );
}
