import { LoaderCircle } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * Spinner varian circle-filled (shadcn/Kibo UI).
 * Dua lingkaran berlapis: track redup dan ring berputar.
 */
export function Spinner({ size = 16, className, ...props }) {
    return (
        <span
            aria-hidden="true"
            className="relative inline-flex shrink-0"
            style={{ width: size, height: size }}
        >
            <span className="absolute inset-0 rotate-180">
                <LoaderCircle
                    size={size}
                    className={cn('animate-spin text-current opacity-20', className)}
                    {...props}
                />
            </span>
            <LoaderCircle
                size={size}
                className={cn('relative animate-spin text-current', className)}
                {...props}
            />
        </span>
    );
}
