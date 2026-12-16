import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Check } from 'lucide-react';
import { AppLayout } from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/Card';
import { CompanyFields } from '@/Components/clients/CompanyFields';
import { PageHeader } from '@/Components/shared/PageHeader';
import { useTranslation } from '@/hooks/useTranslation';

export default function ClientsEdit({ company, sources = [], updateUrl, showUrl }) {
    const { t } = useTranslation();

    const form = useForm({
        name: company.name || '',
        sector: company.sector || '',
        address: company.address || '',
        website: company.website || '',
        phone: company.phone || '',
        email: company.email || '',
        source_id: company.source_id || '',
    });

    function submit(event) {
        event.preventDefault();
        form.put(updateUrl);
    }

    return (
        <AppLayout>
            <Head title={t('clients.edit.title')} />

            <PageHeader
                title={t('clients.edit.title')}
                description={t('clients.edit.subtitle')}
                actions={
                    <Button asChild variant="outline">
                        <Link href={showUrl}>
                            <ArrowLeft className="size-4" />
                            {t('clients.edit.back')}
                        </Link>
                    </Button>
                }
            />

            <form onSubmit={submit} className="max-w-3xl space-y-4">
                <Card>
                    <CardHeader className="border-b border-border">
                        <CardTitle>{t('clients.create.companySection')}</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-5">
                        <CompanyFields form={form} sources={sources} />
                    </CardContent>
                </Card>

                <div className="flex flex-wrap justify-end gap-2">
                    <Button asChild type="button" variant="outline">
                        <Link href={showUrl}>{t('clients.edit.cancel')}</Link>
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        <Check className="size-4" />
                        {form.processing ? t('clients.edit.processing') : t('clients.edit.submit')}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
