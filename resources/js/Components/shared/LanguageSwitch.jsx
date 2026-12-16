import { router, usePage } from '@inertiajs/react';
import { Button } from '@/Components/ui/Button';
import { Icon } from '@/Components/ui/Icon';
import { useTranslation } from '@/hooks/useTranslation';

/**
 * Tombol pengubah bahasa Indonesia dan Inggris.
 */
export function LanguageSwitch() {
    const { locale = 'id', routes } = usePage().props;
    const { t } = useTranslation();
    const nextLocale = locale === 'id' ? 'en' : 'id';

    function switchLocale() {
        router.post(
            routes?.locale || '/locale',
            { locale: nextLocale },
            { preserveScroll: true, preserveState: true },
        );
    }

    return (
        <Button
            type="button"
            variant="ghost"
            size="sm"
            onClick={switchLocale}
            title={locale === 'id' ? t('common.switchToEnglish') : t('common.switchToIndonesian')}
            aria-label={locale === 'id' ? t('common.switchToEnglish') : t('common.switchToIndonesian')}
        >
            <Icon name="languages" size={18} />
            <span className="font-mono text-[11px] uppercase tracking-wider">
                {locale === 'id' ? 'ID' : 'EN'}
            </span>
        </Button>
    );
}
