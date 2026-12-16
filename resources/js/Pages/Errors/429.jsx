import { usePage } from '@inertiajs/react';
import { ErrorPage } from '@/Components/shared/ErrorPage';
import { useTranslation } from '@/hooks/useTranslation';

export default function TooManyRequests({ message = '' }) {
    const { t } = useTranslation();
    const { routes } = usePage().props;

    return (
        <ErrorPage
            code="429"
            icon="hourglass"
            title={t('errors.429.title')}
            description={message || t('errors.429.description')}
            actionLabel={t('errors.429.back')}
            actionHref={routes?.login || '/login'}
        />
    );
}
