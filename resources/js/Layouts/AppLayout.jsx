import { useEffect, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { LogOut, PanelLeftClose, PanelLeftOpen } from 'lucide-react';
import { Avatar, AvatarFallback, AvatarImage } from '@/Components/ui/Avatar';
import { Button } from '@/Components/ui/Button';
import { Icon } from '@/Components/ui/Icon';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/Components/ui/DropdownMenu';
import { Separator } from '@/Components/ui/Separator';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/Components/ui/Sheet';
import { Toaster } from '@/Components/ui/Sonner';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/Tooltip';
import { FlashToaster } from '@/Components/shared/FlashToaster';
import { LanguageSwitch } from '@/Components/shared/LanguageSwitch';
import { Logo } from '@/Components/shared/Logo';
import { ThemeToggle } from '@/Components/shared/ThemeToggle';
import {
    ClientsIcon,
    ContractIcon,
    DashboardIcon,
    DocumentsIcon,
    FollowUpIcon,
    InvoiceIcon,
    NotificationsIcon,
    PaymentIcon,
    PipelineIcon,
    ProjectsIcon,
    ProposalIcon,
    RetentionIcon,
    SettingsIcon,
} from '@/Components/navigation/NavIcons';
import { useTranslation } from '@/hooks/useTranslation';
import { cn } from '@/lib/utils';

const SIDEBAR_STORAGE_KEY = 'crm.sidebar.collapsed';

function initials(name = '') {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

function SidebarLink({ item, active, collapsed, isDesktop, onNavigate }) {
    const IconComponent = item.icon;

    const link = (
        <Link
            href={item.href}
            onClick={onNavigate}
            aria-current={active ? 'page' : undefined}
            className={cn(
                'group relative flex items-center gap-3 rounded-lg text-sm font-medium outline-none transition-colors focus-visible:ring-2 focus-visible:ring-ring/60',
                collapsed ? 'h-10 w-10 justify-center' : 'h-10 px-3',
                active
                    ? 'bg-primary/15 text-foreground'
                    : 'text-muted-foreground hover:bg-muted hover:text-foreground',
            )}
        >
            {active && !collapsed && (
                <span
                    className="absolute inset-y-2 left-0 w-0.5 rounded-full bg-primary"
                    aria-hidden="true"
                />
            )}
            <IconComponent
                className={cn(
                    'h-[18px] w-[18px] shrink-0',
                    active ? 'text-primary-strong' : 'text-current',
                )}
            />
            {!collapsed && (
                <span className="min-w-0 flex-1 truncate whitespace-nowrap">{item.label}</span>
            )}
        </Link>
    );

    if (!collapsed || !isDesktop) {
        return link;
    }

    return (
        <Tooltip>
            <TooltipTrigger asChild>{link}</TooltipTrigger>
            <TooltipContent side="right" sideOffset={10}>
                {item.label}
            </TooltipContent>
        </Tooltip>
    );
}

function SidebarContent({ collapsed = false, isDesktop = true, onNavigate }) {
    const page = usePage();
    const { auth, routes, appName } = page.props;
    const { url } = page;
    const { t } = useTranslation();

    const user = auth?.user;
    const role = user?.role || t('roles.superadmin');

    const appItems = [
        {
            key: 'dashboard',
            href: routes?.dashboard || '/dashboard',
            label: t('nav.dashboard'),
            icon: DashboardIcon,
        },
        {
            key: 'pipeline',
            href: routes?.pipeline || '/pipeline',
            label: t('nav.pipeline'),
            icon: PipelineIcon,
        },
        {
            key: 'clients',
            href: routes?.clients?.index || '/clients',
            label: t('nav.clients'),
            icon: ClientsIcon,
        },
        {
            key: 'projects',
            href: routes?.projects?.index || '/projects',
            label: t('nav.projects'),
            icon: ProjectsIcon,
        },
        {
            key: 'followUps',
            href: routes?.followUps?.index || '/follow-ups',
            label: t('nav.followUps'),
            icon: FollowUpIcon,
        },
        {
            key: 'proposals',
            href: routes?.proposals?.index || '/proposals',
            label: t('nav.proposals'),
            icon: ProposalIcon,
        },
        {
            key: 'contracts',
            href: routes?.contracts?.index || '/contracts',
            label: t('nav.contracts'),
            icon: ContractIcon,
        },
        {
            key: 'payments',
            href: routes?.payments?.index || '/payments',
            label: t('nav.payments'),
            icon: PaymentIcon,
        },
        {
            key: 'invoices',
            href: routes?.invoices?.index || '/invoices',
            label: t('nav.invoices'),
            icon: InvoiceIcon,
        },
        {
            key: 'documents',
            href: routes?.documents || '/documents',
            label: t('nav.documents'),
            icon: DocumentsIcon,
        },
        {
            key: 'retentions',
            href: routes?.retentions?.index || '/retentions',
            label: t('nav.retentions'),
            icon: RetentionIcon,
        },
    ];

    const settingsItems = [
        {
            key: 'notifications',
            href: routes?.notifications || '/notifications',
            label: t('nav.notifications'),
            icon: NotificationsIcon,
        },
        {
            key: 'settings',
            href: routes?.settings || '/settings',
            label: t('nav.settings'),
            icon: SettingsIcon,
        },
    ];

    function pathOf(href) {
        if (!href) {
            return '';
        }

        try {
            return new URL(href, window.location.origin).pathname;
        } catch {
            return href;
        }
    }

    function isActive(href) {
        const path = pathOf(href);

        if (!path) {
            return false;
        }

        const current = url.split('?')[0];

        return current === path || current.startsWith(`${path}/`);
    }

    function logout() {
        router.post(routes?.logout || '/logout');
    }

    return (
        <div className="flex h-full flex-col overflow-hidden">
            <div
                className={cn(
                    'flex h-16 shrink-0 items-center border-b border-border',
                    collapsed ? 'justify-center px-2' : 'px-4',
                )}
            >
                <Logo
                    variant={collapsed ? 'icon' : 'full'}
                    imgClassName={collapsed ? undefined : 'sidebar-logo'}
                    linkClassName="rounded-lg outline-none focus-visible:ring-2 focus-visible:ring-ring/60"
                />
            </div>

            <nav
                aria-label={t('nav.main')}
                className={cn(
                    'flex min-h-0 flex-1 flex-col overflow-y-auto overflow-x-hidden py-4',
                    collapsed ? 'items-center px-2' : 'px-3',
                )}
            >
                <div className={cn('flex w-full flex-col gap-1', collapsed && 'items-center')}>
                    {appItems.map((item) => (
                        <SidebarLink
                            key={item.key}
                            item={item}
                            active={isActive(item.href)}
                            collapsed={collapsed}
                            isDesktop={isDesktop}
                            onNavigate={onNavigate}
                        />
                    ))}
                </div>

                <div className={cn('mt-auto flex w-full flex-col gap-1 pt-6', collapsed && 'items-center')}>
                    <Separator className={cn('mb-3', collapsed ? 'w-8' : 'w-full')} />
                    {settingsItems.map((item) => (
                        <SidebarLink
                            key={item.key}
                            item={item}
                            active={isActive(item.href)}
                            collapsed={collapsed}
                            isDesktop={isDesktop}
                            onNavigate={onNavigate}
                        />
                    ))}
                </div>
            </nav>

            <div className="shrink-0 border-t border-border p-2">
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <button
                            type="button"
                            className={cn(
                                'flex w-full items-center gap-2.5 rounded-lg p-2 text-left outline-none transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring/60',
                                collapsed && 'justify-center',
                            )}
                        >
                            <Avatar className="size-9">
                                {user?.avatar_url && <AvatarImage src={user.avatar_url} alt={user?.name || ''} />}
                                <AvatarFallback>{initials(user?.name) || <Icon name="circle-user" size={16} />}</AvatarFallback>
                            </Avatar>
                            {!collapsed && (
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate text-sm font-medium text-foreground">
                                        {user?.name || role}
                                    </span>
                                    <span className="block truncate text-xs text-muted-foreground">
                                        {user?.email || role}
                                    </span>
                                </span>
                            )}
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent side="top" align="start" className="w-60">
                        <DropdownMenuLabel className="px-2.5 py-2">
                            <span className="block truncate text-sm font-medium text-foreground">
                                {user?.name || role}
                            </span>
                            <span className="mt-0.5 block truncate text-xs font-normal text-muted-foreground">
                                {user?.email || role}
                            </span>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem variant="destructive" onSelect={logout}>
                            <LogOut className="size-4" />
                            {t('common.logout')}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>
    );
}

function sectionLabel(pathname, t) {
    if (pathname.startsWith('/pipeline')) return t('nav.pipeline');
    if (pathname.startsWith('/clients')) return t('nav.clients');
    if (pathname.startsWith('/projects')) return t('nav.projects');
    if (pathname.startsWith('/follow-ups')) return t('nav.followUps');
    if (pathname.startsWith('/proposals')) return t('nav.proposals');
    if (pathname.startsWith('/contracts')) return t('nav.contracts');
    if (pathname.startsWith('/payments')) return t('nav.payments');
    if (pathname.startsWith('/invoices')) return t('nav.invoices');
    if (pathname.startsWith('/documents')) return t('nav.documents');
    if (pathname.startsWith('/retentions')) return t('nav.retentions');
    if (pathname.startsWith('/exports')) return t('exports.title');
    if (pathname.startsWith('/settings')) return t('nav.settings');
    if (pathname.startsWith('/notifications')) return t('nav.notifications');
    return t('nav.dashboard');
}

/**
 * Layout utama aplikasi.
 */
export function AppLayout({ children }) {
    const { t } = useTranslation();
    const page = usePage();
    const { routes } = page.props;
    const [collapsed, setCollapsed] = useState(() => {
        try {
            return window.localStorage.getItem(SIDEBAR_STORAGE_KEY) === '1';
        } catch {
            return false;
        }
    });
    const [mobileOpen, setMobileOpen] = useState(false);
    const [isDesktop, setIsDesktop] = useState(() =>
        window.matchMedia('(min-width: 768px)').matches,
    );

    useEffect(() => {
        try {
            window.localStorage.setItem(SIDEBAR_STORAGE_KEY, collapsed ? '1' : '0');
        } catch {
            // Abaikan bila localStorage tidak tersedia.
        }
    }, [collapsed]);

    useEffect(() => {
        const media = window.matchMedia('(min-width: 768px)');
        const handleChange = (event) => {
            setIsDesktop(event.matches);

            if (event.matches) {
                setMobileOpen(false);
            }
        };

        media.addEventListener('change', handleChange);

        return () => media.removeEventListener('change', handleChange);
    }, []);

    const pathname = page.url.split('?')[0];
    const label = sectionLabel(pathname, t);
    const notificationCount = page.props.notificationCount ?? 0;

    return (
        <TooltipProvider>
            <div className="min-h-screen bg-background">
                <aside
                    className={cn(
                        'fixed inset-y-0 left-0 z-40 hidden flex-col border-r border-border bg-card transition-[width] duration-200 md:flex',
                        collapsed ? 'w-[72px]' : 'w-64',
                    )}
                >
                    <SidebarContent
                        collapsed={collapsed}
                        isDesktop={isDesktop}
                        onNavigate={() => {}}
                    />
                    <button
                        type="button"
                        onClick={() => setCollapsed((value) => !value)}
                        aria-label={t(collapsed ? 'nav.openSidebar' : 'nav.closeSidebar')}
                        title={t(collapsed ? 'nav.openSidebar' : 'nav.closeSidebar')}
                        className="absolute -right-3 top-20 z-10 flex size-6 items-center justify-center rounded-full border border-border bg-card text-muted-foreground transition-colors hover:border-primary/50 hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/60"
                    >
                        {collapsed ? (
                            <PanelLeftOpen className="size-3.5" />
                        ) : (
                            <PanelLeftClose className="size-3.5" />
                        )}
                    </button>
                </aside>

                <div
                    className={cn(
                        'flex min-h-screen flex-col transition-[padding] duration-200',
                        collapsed ? 'md:pl-[72px]' : 'md:pl-64',
                    )}
                >
                    <header className="sticky top-0 z-30 flex h-14 shrink-0 items-center gap-3 border-b border-border bg-background/85 px-4 backdrop-blur-md sm:px-6">
                        <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
                            <SheetTrigger asChild>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    className="md:hidden"
                                    aria-label={t('nav.openSidebar')}
                                >
                                    <Icon name="menu" size={18} />
                                </Button>
                            </SheetTrigger>
                            <SheetContent
                                side="left"
                                className="w-72 p-0"
                                showCloseButton={false}
                                closeLabel={t('common.close')}
                            >
                                <SheetHeader className="sr-only">
                                    <SheetTitle>{t('nav.main')}</SheetTitle>
                                </SheetHeader>
                                <SidebarContent
                                    collapsed={false}
                                    isDesktop={false}
                                    onNavigate={() => setMobileOpen(false)}
                                />
                            </SheetContent>
                        </Sheet>

                        <div className="flex min-w-0 items-center gap-2.5">
                            <span className="hidden h-4 w-px bg-border md:block" aria-hidden="true" />
                            <span className="truncate text-sm font-medium text-foreground">{label}</span>
                        </div>

                        <div className="ml-auto flex items-center gap-1">
                            <LanguageSwitch />
                            <ThemeToggle />
                            <Button asChild variant="ghost" size="icon">
                                <Link
                                    href={routes?.notifications || '/notifications'}
                                    title={t('nav.notifications')}
                                    aria-label={t('common.notifications')}
                                    className="relative"
                                >
                                    <Icon name="bell" size={18} />
                                    {notificationCount > 0 && (
                                        <span className="absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 font-mono text-[9px] font-semibold leading-none text-primary-foreground">
                                            {notificationCount > 99 ? '99+' : notificationCount}
                                        </span>
                                    )}
                                </Link>
                            </Button>
                        </div>
                    </header>

                    <main className="mx-auto w-full max-w-[1400px] flex-1 px-4 py-6 sm:px-6 lg:px-8">
                        {children}
                    </main>
                </div>

                <FlashToaster />
                <Toaster />
            </div>
        </TooltipProvider>
    );
}
