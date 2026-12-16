import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { useTranslation } from '@/hooks/useTranslation';

/**
 * Field PIC untuk step kedua form tambah klien.
 */
export function PicFields({ form, errors = form.errors }) {
    const { t } = useTranslation();
    const { data, setData } = form;

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <div className="space-y-2">
                <Label htmlFor="pic-name">{t('clients.create.picName')}</Label>
                <Input
                    id="pic-name"
                    value={data.pic_name}
                    onChange={(event) => setData('pic_name', event.target.value)}
                    error={Boolean(errors.pic_name)}
                    autoFocus
                    required
                />
                {errors.pic_name && (
                    <p className="text-xs font-medium text-destructive">{errors.pic_name}</p>
                )}
            </div>

            <div className="space-y-2">
                <Label htmlFor="pic-position">{t('clients.create.picPosition')}</Label>
                <Input
                    id="pic-position"
                    value={data.pic_position}
                    onChange={(event) => setData('pic_position', event.target.value)}
                    error={Boolean(errors.pic_position)}
                    required
                />
                {errors.pic_position && (
                    <p className="text-xs font-medium text-destructive">{errors.pic_position}</p>
                )}
            </div>

            <div className="space-y-2">
                <Label htmlFor="pic-phone">{t('clients.create.picPhone')}</Label>
                <Input
                    id="pic-phone"
                    type="tel"
                    value={data.pic_phone}
                    onChange={(event) => setData('pic_phone', event.target.value)}
                    error={Boolean(errors.pic_phone)}
                    placeholder="0812..."
                    required
                />
                {errors.pic_phone && (
                    <p className="text-xs font-medium text-destructive">{errors.pic_phone}</p>
                )}
            </div>

            <div className="space-y-2">
                <Label htmlFor="pic-email">{t('clients.create.picEmail')}</Label>
                <Input
                    id="pic-email"
                    type="email"
                    value={data.pic_email}
                    onChange={(event) => setData('pic_email', event.target.value)}
                    error={Boolean(errors.pic_email)}
                    required
                />
                {errors.pic_email && (
                    <p className="text-xs font-medium text-destructive">{errors.pic_email}</p>
                )}
            </div>
        </div>
    );
}
