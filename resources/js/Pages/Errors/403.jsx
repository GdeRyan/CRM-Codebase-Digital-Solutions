import { usePage } from '@inertiajs/react';
import { ErrorPage } from '@/Components/shared/ErrorPage';
import { useTranslation } from '@/hooks/useTranslation';

export default function Forbidden() {
    const { t } = useTranslation();
    const { routes } = usePage().props;

    return (
        <ErrorPage
            code="403"
            icon="ban"
            title={t('errors.403.title')}
            description={t('errors.403.description')}
            actionLabel={t('errors.403.back')}
            actionHref={routes?.dashboard || '/'}
        />
    );
}
