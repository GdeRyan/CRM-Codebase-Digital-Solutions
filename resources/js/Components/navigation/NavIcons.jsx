import { CalendarClock, FileText, Kanban } from 'lucide-react';
import { cn } from '@/lib/utils';

const svgProps = {
    viewBox: '0 0 24 24',
    fill: 'none',
    stroke: 'currentColor',
    strokeLinecap: 'round',
    strokeLinejoin: 'round',
    'aria-hidden': true,
    focusable: 'false',
};

const spring = 'transition-transform duration-300 ease-[cubic-bezier(0.34,1.56,0.64,1)]';

export function DashboardIcon({ className, strokeWidth = 2.5, ...props }) {
    return (
        <svg {...svgProps} strokeWidth={strokeWidth} className={cn('h-5 w-5', className)} {...props}>
            <path
                d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10"
                className={cn(spring, 'group-hover:-translate-y-[1.5px]')}
            />
            <path d="M3 10v9a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-9" />
            <path
                d="M9 21v-6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v6"
                className={cn(spring, 'origin-bottom [transform-box:fill-box] group-hover:scale-y-110')}
            />
        </svg>
    );
}

export function ClientsIcon({ className, strokeWidth = 2, ...props }) {
    return (
        <svg {...svgProps} strokeWidth={strokeWidth} className={cn('h-5 w-5', className)} {...props}>
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path
                d="M22 21v-2a4 4 0 0 0-3-3.87"
                className={cn(spring, 'group-hover:translate-x-[1.5px]')}
            />
            <path
                d="M16 3.13a4 4 0 0 1 0 7.75"
                className={cn(spring, 'group-hover:translate-x-[1.5px]')}
            />
        </svg>
    );
}

export function ProjectsIcon({ className, strokeWidth = 2, ...props }) {
    return (
        <svg {...svgProps} strokeWidth={strokeWidth} className={cn('h-5 w-5', className)} {...props}>
            <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z" />
            <path
                d="M8 12h8M8 16h5"
                className={cn(spring, 'group-hover:translate-x-[2px]')}
            />
        </svg>
    );
}

export function PipelineIcon({ className, strokeWidth = 2, ...props }) {
    return <Kanban strokeWidth={strokeWidth} className={cn('h-5 w-5', className)} {...props} />;
}

export function FollowUpIcon({ className, strokeWidth = 2, ...props }) {
    return (
        <CalendarClock
            strokeWidth={strokeWidth}
            className={cn('h-5 w-5', className)}
            {...props}
        />
    );
}

export function ProposalIcon({ className, strokeWidth = 2, ...props }) {
    return <FileText strokeWidth={strokeWidth} className={cn('h-5 w-5', className)} {...props} />;
}

export function ContractIcon({ className, strokeWidth = 2, ...props }) {
    return (
        <svg {...svgProps} strokeWidth={strokeWidth} className={cn('h-5 w-5', className)} {...props}>
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
            <path d="M14 2v6h6" />
            <path d="M8 13h8M8 17h5" className={cn(spring, 'group-hover:translate-x-[1px]')} />
        </svg>
    );
}

export function PaymentIcon({ className, strokeWidth = 2, ...props }) {
    return (
        <svg {...svgProps} strokeWidth={strokeWidth} className={cn('h-5 w-5', className)} {...props}>
            <rect x="2" y="5" width="20" height="14" rx="2" />
            <path d="M2 10h20" />
            <path d="M6 15h4" className={cn(spring, 'group-hover:translate-x-[1px]')} />
        </svg>
    );
}

export function InvoiceIcon({ className, strokeWidth = 2, ...props }) {
    return (
        <svg {...svgProps} strokeWidth={strokeWidth} className={cn('h-5 w-5', className)} {...props}>
            <path d="M4 3h16v18l-3-2-3 2-3-2-3 2-3-2V3Z" />
            <path d="M8 8h8M8 12h8M8 16h5" />
        </svg>
    );
}

export function DocumentsIcon({ className, strokeWidth = 2, ...props }) {
    return (
        <svg {...svgProps} strokeWidth={strokeWidth} className={cn('h-5 w-5', className)} {...props}>
            <path d="M8 3h8l4 4v14H8a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
            <path d="M16 3v4h4" />
            <path d="M2 7v12a2 2 0 0 0 2 2" />
        </svg>
    );
}

export function RetentionIcon({ className, strokeWidth = 2, ...props }) {
    return (
        <svg {...svgProps} strokeWidth={strokeWidth} className={cn('h-5 w-5', className)} {...props}>
            <circle cx="12" cy="12" r="9" />
            <circle cx="12" cy="12" r="3.5" />
            <path
                d="m5.6 5.6 4.1 4.1M14.3 14.3l4.1 4.1M18.4 5.6l-4.1 4.1M9.7 14.3l-4.1 4.1"
                className={cn(spring, 'origin-center [transform-box:fill-box] group-hover:rotate-45')}
            />
        </svg>
    );
}

export function NotificationsIcon({ className, strokeWidth = 2, ...props }) {
    return (
        <svg {...svgProps} strokeWidth={strokeWidth} className={cn('h-5 w-5', className)} {...props}>
            <path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326" />
            <path
                d="M10.268 21a2 2 0 0 0 3.464 0"
                className="origin-top [transform-box:fill-box] group-hover:[animation:bell-sway_0.6s_ease-in-out_infinite] motion-reduce:group-hover:[animation:none]"
            />
        </svg>
    );
}

export function SettingsIcon({ className, strokeWidth = 2, ...props }) {
    return (
        <svg {...svgProps} strokeWidth={strokeWidth} className={cn('h-5 w-5', className)} {...props}>
            <path
                d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"
                className={cn(spring, 'origin-center [transform-box:fill-box] group-hover:rotate-45')}
            />
            <circle cx="12" cy="12" r="3" />
        </svg>
    );
}
