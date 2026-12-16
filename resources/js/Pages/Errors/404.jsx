import { usePage } from '@inertiajs/react';
import { ErrorPage } from '@/Components/shared/ErrorPage';
import { useTranslation } from '@/hooks/useTranslation';

export default function NotFound() {
    const { t } = useTranslation();
    const { routes } = usePage().props;

    return (
        <ErrorPage
            code="404"
            icon="search-x"
            title={t('errors.404.title')}
            description={t('errors.404.description')}
            actionLabel={t('errors.404.back')}
            actionHref={routes?.dashboard || '/'}
        />
    );
}
