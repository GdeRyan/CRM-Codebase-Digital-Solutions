import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/Select';
import { useTranslation } from '@/hooks/useTranslation';

/**
 * Field profile perusahaan untuk form tambah dan edit klien.
 */
export function CompanyFields({ form, sources = [], errors = form.errors }) {
    const { t } = useTranslation();
    const { data, setData } = form;

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <div className="space-y-2 sm:col-span-2">
                <Label htmlFor="client-name">{t('clients.create.name')}</Label>
                <Input
                    id="client-name"
                    value={data.name}
                    onChange={(event) => setData('name', event.target.value)}
                    error={Boolean(errors.name)}
                    autoFocus
                    required
                />
                {errors.name && <p className="text-xs font-medium text-destructive">{errors.name}</p>}
            </div>

            <div className="space-y-2">
                <Label htmlFor="client-sector">{t('clients.create.sector')}</Label>
                <Input
                    id="client-sector"
                    value={data.sector}
                    onChange={(event) => setData('sector', event.target.value)}
                    error={Boolean(errors.sector)}
                    required
                />
                {errors.sector && (
                    <p className="text-xs font-medium text-destructive">{errors.sector}</p>
                )}
            </div>

            <div className="space-y-2">
                <Label htmlFor="client-source">{t('clients.create.source')}</Label>
                <Select
                    value={data.source_id ? String(data.source_id) : ''}
                    onValueChange={(value) => setData('source_id', value)}
                >
                    <SelectTrigger
                        id="client-source"
                        aria-invalid={Boolean(errors.source_id) || undefined}
                        className="w-full"
                    >
                        <SelectValue placeholder={t('clients.create.selectSource')} />
                    </SelectTrigger>
                    <SelectContent>
                        {sources.map((source) => (
                            <SelectItem key={source.id} value={String(source.id)}>
                                {source.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                {errors.source_id && (
                    <p className="text-xs font-medium text-destructive">{errors.source_id}</p>
                )}
            </div>

            <div className="space-y-2 sm:col-span-2">
                <Label htmlFor="client-address">{t('clients.create.address')}</Label>
                <Input
                    id="client-address"
                    value={data.address}
                    onChange={(event) => setData('address', event.target.value)}
                    error={Boolean(errors.address)}
                    required
                />
                {errors.address && (
                    <p className="text-xs font-medium text-destructive">{errors.address}</p>
                )}
            </div>

            <div className="space-y-2">
                <Label htmlFor="client-phone">{t('clients.create.phone')}</Label>
                <Input
                    id="client-phone"
                    type="tel"
                    value={data.phone}
                    onChange={(event) => setData('phone', event.target.value)}
                    error={Boolean(errors.phone)}
                    placeholder="0812..."
                    required
                />
                {errors.phone && (
                    <p className="text-xs font-medium text-destructive">{errors.phone}</p>
                )}
            </div>

            <div className="space-y-2">
                <Label htmlFor="client-email">{t('clients.create.email')}</Label>
                <Input
                    id="client-email"
                    type="email"
                    value={data.email}
                    onChange={(event) => setData('email', event.target.value)}
                    error={Boolean(errors.email)}
                    required
                />
                {errors.email && (
                    <p className="text-xs font-medium text-destructive">{errors.email}</p>
                )}
            </div>

            <div className="space-y-2 sm:col-span-2">
                <Label htmlFor="client-website">
                    {t('clients.create.website')}{' '}
                    <span className="font-normal text-muted-foreground">
                        ({t('clients.create.optional')})
                    </span>
                </Label>
                <Input
                    id="client-website"
                    type="url"
                    value={data.website}
                    onChange={(event) => setData('website', event.target.value)}
                    error={Boolean(errors.website)}
                    placeholder="https://"
                />
                {errors.website && (
                    <p className="text-xs font-medium text-destructive">{errors.website}</p>
                )}
            </div>
        </div>
    );
}
