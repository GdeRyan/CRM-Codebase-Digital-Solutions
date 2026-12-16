import { Link, usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';

const logoSources = {
    full: {
        light: '/images/logo/codebase-full-light.png',
        dark: '/images/logo/codebase-full-dark.png',
        width: 397,
        height: 307,
        className: 'h-auto w-36 sm:w-40',
    },
    icon: {
        light: '/images/logo/codebase-icon-256.png',
        dark: '/images/logo/codebase-icon-256.png',
        width: 256,
        height: 256,
        className: 'h-9 w-9',
    },
};

/**
 * Logo Codebase dengan varian gabungan atau ikon saja.
 * Aset light dan dark dipilih otomatis mengikuti tema aktif.
 */
export function Logo({
    variant = 'full',
    asLink = true,
    className,
    linkClassName,
    imgClassName,
    imgAlt,
}) {
    const { appName = 'Codebase CRM', routes } = usePage().props;
    const source = logoSources[variant] || logoSources.full;
    const hasDarkVariant = source.dark !== source.light;
    const imageClassName = cn('block', imgClassName || source.className);
    const alt = imgAlt ?? (asLink ? '' : appName);

    const content = (
        <span className={cn('inline-flex items-center gap-2.5', className)}>
            <img
                src={source.light}
                alt={alt}
                width={source.width}
                height={source.height}
                className={cn(imageClassName, hasDarkVariant && 'dark:hidden')}
                draggable={false}
                decoding="async"
            />
            {hasDarkVariant && (
                <img
                    src={source.dark}
                    alt=""
                    aria-hidden="true"
                    width={source.width}
                    height={source.height}
                    className={cn(imageClassName, 'hidden dark:block')}
                    draggable={false}
                    decoding="async"
                />
            )}
        </span>
    );

    if (!asLink) {
        return content;
    }

    return (
        <Link
            href={routes?.dashboard || '/'}
            className={cn(
                'inline-flex rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background',
                linkClassName,
            )}
            aria-label={appName}
        >
            {content}
        </Link>
    );
}
