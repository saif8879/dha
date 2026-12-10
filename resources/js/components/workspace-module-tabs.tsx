import { Link, usePage } from '@inertiajs/react';
import {
    MessageCircleHeart,
    MessagesSquare,
    RadioTower,
    SendToBack,
    ShoppingCart,
    TextQuote,
    TrendingUp,
    Users,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { Auth } from '@/types';

const userTabs = [
    {
        label: 'WhatsApp',
        href: '/whatsapp/connections',
        icon: MessageCircleHeart,
        match: ['/whatsapp'],
    },
    {
        label: 'Customers',
        href: '/customers',
        icon: Users,
        match: ['/customers'],
    },
    {
        label: 'Leads',
        href: '/sales/leads',
        icon: TrendingUp,
        match: ['/sales/leads', '/leads'],
    },
    {
        label: 'Orders',
        href: '/sales/orders',
        icon: ShoppingCart,
        match: ['/sales/orders', '/orders'],
    },
    {
        label: 'Chats',
        href: '/customers',
        icon: MessagesSquare,
        match: ['/customers'],
    },
    {
        label: 'Routing',
        href: '/automation/routing',
        icon: RadioTower,
        match: ['/automation/routing'],
    },
    {
        label: 'Templates',
        href: '/marketing/templates',
        icon: TextQuote,
        match: ['/marketing/templates', '/automation/templates'],
    },
    {
        label: 'Broadcasts',
        href: '/marketing/campaigns',
        icon: SendToBack,
        match: ['/marketing/campaigns', '/automation/broadcasts'],
    },
];

const adminTabs = [
    {
        label: 'WhatsApp',
        href: '/admin/whatsapp',
        icon: MessageCircleHeart,
        match: ['/admin/whatsapp', '/whatsapp'],
        permission: 'admin.whatsapp',
    },
    {
        label: 'Customers',
        href: '/admin/customers',
        icon: Users,
        match: ['/admin/customers'],
        permission: 'admin.customers',
    },
    {
        label: 'Leads',
        href: '/admin/leads',
        icon: TrendingUp,
        match: ['/admin/leads'],
        permission: 'admin.leads',
    },
    {
        label: 'Orders',
        href: '/admin/orders',
        icon: ShoppingCart,
        match: ['/admin/orders'],
        permission: 'admin.orders',
    },
    {
        label: 'Chats',
        href: '/admin/chats',
        icon: MessagesSquare,
        match: ['/admin/chats'],
        permission: 'admin.chats',
    },
    {
        label: 'Routing',
        href: '/admin/routing',
        icon: RadioTower,
        match: ['/admin/routing'],
        permission: 'admin.routing',
    },
    {
        label: 'Templates',
        href: '/admin/templates',
        icon: TextQuote,
        match: ['/admin/templates'],
        permission: 'admin.templates',
    },
    {
        label: 'Broadcasts',
        href: '/admin/broadcasts',
        icon: SendToBack,
        match: ['/admin/broadcasts'],
        permission: 'admin.broadcasts',
    },
];

export default function WorkspaceModuleTabs({
    className,
}: {
    className?: string;
}) {
    const { url, props } = usePage<{ auth: Auth }>();
    const isAdmin = ['super_admin', 'sub_super_admin'].includes(
        props.auth.user?.role ?? '',
    );
    const tabs = isAdmin
        ? adminTabs.filter(
              (tab) =>
                  props.auth.user?.role === 'super_admin' ||
                  props.auth.user?.admin_permissions?.includes(tab.permission),
          )
        : userTabs;
    const path = url.split('?')[0];

    return (
        <nav
            aria-label="WhatsApp workspace sections"
            className={cn(
                'w-full overflow-x-auto rounded-2xl border border-slate-200/80 bg-white/90 p-2 shadow-sm backdrop-blur dark:border-slate-800 dark:bg-slate-950/80',
                className,
            )}
        >
            <div className="flex min-w-max items-center gap-2">
                {tabs.map((tab) => {
                    const Icon = tab.icon;
                    const active = tab.match.some(
                        (item) => path === item || path.startsWith(`${item}/`),
                    );

                    return (
                        <Link
                            key={tab.label}
                            href={tab.href}
                            className={cn(
                                'inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition-all hover:bg-indigo-50 hover:text-indigo-700',
                                active &&
                                    'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-md shadow-indigo-500/20 hover:text-white',
                            )}
                        >
                            <Icon className="h-4 w-4" />
                            {tab.label}
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}
