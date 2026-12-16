import { Badge } from '@/Components/ui/Badge';

/**
 * Badge status dengan label teks dan titik penanda warna.
 * Label selalu tampil agar status tidak dibedakan lewat warna saja.
 */
export function StatusBadge({ tone = 'secondary', children, className }) {
    return (
        <Badge variant={tone} className={className}>
            <span className="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true" />
            {children}
        </Badge>
    );
}
