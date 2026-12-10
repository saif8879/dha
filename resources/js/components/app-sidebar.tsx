import { usePage } from '@inertiajs/react';
import {
    Bell,
    CalendarCog,
    CalendarDays,
    CalendarCheck2,
    ChevronDown,
    ChevronRight,
    Plus,
    LayoutGrid,
    MessageCircleHeart,
    MessagesSquare,
    RadioTower,
    ReceiptText,
    ShieldPlus,
    SendToBack,
    TextQuote,
    Users,
    BarChart3,
    BookOpen,
    ShoppingBag,
    ShoppingCart,
    TrendingUp,
    BrainCircuit,
    BriefcaseBusiness,
    Building2,
    CreditCard,
    FolderKanban,
    GitBranch,
    Megaphone,
    Layers3,
    Settings2,
    WalletCards,
    KeyRound,
    ShieldCheck,
    History,
    UserRoundPlus,
    Share2,
    Coins,
    Images,
    PhoneCall,
    PlugZap,
    Newspaper,
    UserRoundX,
    MonitorPlay,
    Video,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import Swal from 'sweetalert2';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { apiFetch } from '@/lib/api';
import {
    navigationPreferenceKey,
    navigationPreferencesChanged,
    publishNavigationPreferences,
} from '@/lib/navigation-preferences';
import { dashboard } from '@/routes';
import type { Auth, NavItem } from '@/types';

const adminPermissionByHref: Record<string, string> = {
    '/admin/users': 'admin.users',
    '/admin/sub-admins': 'admin.sub-admins',
    '/admin/onboarding-calls': 'admin.onboarding-calls',
    '/admin/demo-bookings': 'admin.demo-bookings',
    '/admin/app-notifications': 'admin.notifications',
    '/admin/permissions': 'admin.permissions',
    '/admin/account-deletion-requests': 'admin.deletion-requests',
    '/admin/whatsapp': 'admin.whatsapp',
    '/admin/customers': 'admin.customers',
    '/admin/leads': 'admin.leads',
    '/admin/orders': 'admin.orders',
    '/admin/chats': 'admin.chats',
    '/admin/routing': 'admin.routing',
    '/admin/templates': 'admin.templates',
    '/admin/broadcasts': 'admin.broadcasts',
    '/admin/bulk-message-enquiries': 'admin.broadcasts',
    '/admin/calendars': 'admin.calendars',
    '/admin/appointments': 'admin.appointments',
    '/admin/influencers': 'admin.influencers',
    '/admin/influencer-withdrawals': 'admin.influencer-withdrawals',
    '/admin/credits': 'admin.credits',
    '/admin/reports/payments': 'admin.payment-reports',
    '/admin/plans': 'admin.plans',
    '/admin/settings/billing': 'admin.billing-settings',
    '/admin/billing/invoices': 'admin.billing-invoices',
    '/admin/blogs': 'admin.blogs',
    '/admin/media-library': 'admin.media-library',
    '/admin/video-generation': 'admin.video-generation',
    '/admin/dashboard-media': 'admin.dashboard-media',
    '/admin/ambassadors': 'admin.ambassadors',
    '/admin/tutorials': 'admin.tutorials',
    '/admin/terms-and-conditions': 'admin.terms',
    '/admin/privacy-policy': 'admin.privacy',
    '/admin/reports': 'admin.reports',
    '/admin/training': 'admin.training',
    '/admin/audits': 'admin.audits',
    '/admin/settings/marketplace-categories': 'admin.marketplace-categories',
};

export function AppSidebar() {
    const { auth, features } = usePage<{
        auth: Auth;
        features: { planEnabled: boolean };
    }>().props;
    const [hiddenItems, setHiddenItems] = useState(
        () => new Set(auth.user?.hidden_navigation_items ?? []),
    );
    const isAdmin = ['super_admin', 'sub_super_admin'].includes(
        auth.user?.role ?? '',
    );
    const isSubAdmin = auth.user?.role === 'sub_super_admin';

    useEffect(() => {
        const applyEvent = (event: Event) => {
            const keys = (event as CustomEvent<string[]>).detail;

            if (Array.isArray(keys)) {
                setHiddenItems(new Set(keys));
            }
        };
        const sync = async () => {
            try {
                const response = await apiFetch<{
                    hidden_items: Array<{ item_key: string }>;
                }>('/api/navigation-preferences');
                setHiddenItems(
                    new Set(response.hidden_items.map((item) => item.item_key)),
                );
            } catch {
                // Keep the last known menu while offline.
            }
        };
        const interval = window.setInterval(() => void sync(), 30_000);
        window.addEventListener(navigationPreferencesChanged, applyEvent);

        return () => {
            window.clearInterval(interval);
            window.removeEventListener(
                navigationPreferencesChanged,
                applyEvent,
            );
        };
    }, []);

    const mainNavItems: NavItem[] = [
        ...(!isAdmin
            ? [
                  {
                      title: 'Dashboard',
                      href: dashboard(),
                      icon: LayoutGrid,
                      permission: 'dashboard',
                  },
                  {
                      title: 'Customers & Inbox',
                      href: '/whatsapp/connections',
                      icon: MessageCircleHeart,
                      children: [
                          {
                              title: 'WhatsApp Inbox',
                              href: '/whatsapp/connections',
                              icon: MessageCircleHeart,
                              permission: 'whatsapp',
                          },
                          {
                              title: 'Customers',
                              href: '/customers',
                              icon: Users,
                              permission: 'customers',
                          },
                          {
                              title: 'Appointments',
                              href: '/appointments',
                              icon: CalendarDays,
                              permission: 'appointments',
                          },
                          {
                              title: 'Reports',
                              href: '/reports',
                              icon: BarChart3,
                              permission: 'reports',
                          },
                      ],
                  },
                  {
                      title: 'Training',
                      href: '/ai-training',
                      icon: BrainCircuit,
                      children: [
                          {
                              title: 'Knowledge Training',
                              href: '/ai-training',
                              icon: BrainCircuit,
                              permission: 'ai.training',
                          },
                          {
                              title: 'AI Model',
                              href: '/ai-provider',
                              icon: KeyRound,
                              permission: 'ai.provider',
                          },
                      ],
                  },
                  {
                      title: 'Sales & Catalog',
                      href: '/sales/leads',
                      icon: BriefcaseBusiness,
                      children: [
                          {
                              title: 'Products / Services',
                              href: '/catalog',
                              icon: ShoppingBag,
                              permission: 'catalog',
                          },
                          {
                              title: 'Leads',
                              href: '/sales/leads',
                              icon: TrendingUp,
                              permission: 'sales.leads',
                          },
                          {
                              title: 'Pipeline',
                              href: '/sales/pipeline',
                              icon: Layers3,
                              permission: 'sales.pipeline',
                          },
                          {
                              title: 'Orders',
                              href: '/sales/orders',
                              icon: ShoppingCart,
                              permission: 'sales.orders',
                          },
                          {
                              title: 'Proposals',
                              href: '/sales/proposals',
                              icon: TextQuote,
                              permission: 'sales.proposals',
                          },
                      ],
                  },
                  {
                      title: 'Campaigns & Automation',
                      href: '/marketing/campaigns',
                      icon: Megaphone,
                      children: [
                          {
                              title: 'Templates',
                              href: '/marketing/templates',
                              icon: TextQuote,
                              permission: 'marketing.templates',
                          },
                          {
                              title: 'Campaigns',
                              href: '/marketing/campaigns',
                              icon: SendToBack,
                              permission: 'marketing.campaigns',
                          },
                          {
                              title: 'Social Posts',
                              href: '/marketing/social-posts',
                              icon: Share2,
                              permission: 'marketing.social-posts',
                          },
                          {
                              title: 'Media Library',
                              href: '/marketing/library',
                              icon: Images,
                              permission: 'marketing.social-posts',
                          },
                          {
                              title: 'Video Studio',
                              href: '/marketing/videos',
                              icon: Video,
                              permission: 'marketing.videos',
                          },
                          {
                              title: 'Meta Ads · Coming Soon',
                              href: '/marketing/meta-ads',
                              icon: Megaphone,
                              permission: 'marketing.social-posts',
                          },
                          {
                              title: 'LinkedIn Automation · Coming Soon',
                              href: '/automation/linkedin',
                              icon: Share2,
                              permission: 'marketing.social-posts',
                          },
                          {
                              title: 'AI Voice Calling · Sep 1',
                              href: '/ai/voice-calling',
                              icon: PhoneCall,
                              permission: 'marketing.social-posts',
                          },
                          {
                              title: 'Brand Ambassadors',
                              href: '/marketing/ambassadors',
                              icon: UserRoundPlus,
                              permission: 'marketing.social-posts',
                          },
                          {
                              title: 'Workflows',
                              href: '/automation/workflows',
                              icon: GitBranch,
                              permission: 'automation.workflows',
                          },
                          {
                              title: 'Routing',
                              href: '/automation/routing',
                              icon: RadioTower,
                              permission: 'automation.routing',
                          },
                          {
                              title: 'Calendars',
                              href: '/automation/calendars',
                              icon: CalendarCog,
                              permission: 'automation.calendars',
                          },
                          {
                              title: 'Integrations',
                              href: '/integrations',
                              icon: PlugZap,
                              permission: 'integrations',
                          },
                      ],
                  },
                  {
                      title: 'Business, Branch & Staff',
                      href: auth.user?.is_owner ? '/employees' : '/workspace',
                      icon: UserRoundPlus,
                      children: [
                          ...(auth.user?.is_owner
                              ? [
                                    {
                                        title: 'Add Business / Branch / Employee',
                                        href: '/employees',
                                        icon: UserRoundPlus,
                                    },
                                    {
                                        title: 'Multi-Branch CRM Add-on',
                                        href: '/crm-expansion',
                                        icon: Building2,
                                    },
                                ]
                              : []),
                          {
                              title: 'Business / Branches',
                              href: '/workspace',
                              icon: Building2,
                              permission: 'workspace.settings',
                          },
                          {
                              title: 'Projects',
                              href: '/projects',
                              icon: FolderKanban,
                              permission: 'operations.projects',
                          },
                      ],
                  },
                  {
                      title: 'Billing',
                      href: features.planEnabled
                          ? '/billing/plans'
                          : '/credits',
                      icon: WalletCards,
                      children: [
                          ...(features.planEnabled && auth.user?.is_owner
                              ? [
                                    {
                                        title: 'Plans / Seats',
                                        href: '/billing/plans',
                                        icon: WalletCards,
                                    },
                                    {
                                        title: 'My Invoices',
                                        href: '/billing/invoices',
                                        icon: ReceiptText,
                                    },
                                ]
                              : []),
                          ...(auth.user?.is_owner
                              ? [
                                    {
                                        title: 'Credits',
                                        href: '/credits',
                                        icon: Coins,
                                    },
                                ]
                              : []),
                          {
                              title: 'Refer & Earn (Up to ₹1 Lakh/mo)',
                              href: '/refer-and-earn',
                              icon: Share2,
                          },
                          {
                              title: 'Payment Reports',
                              href: '/finance/payments',
                              icon: CreditCard,
                              permission: 'finance.payments',
                          },
                          {
                              title: 'Documents',
                              href: '/finance/documents',
                              icon: ReceiptText,
                              permission: 'finance.documents',
                          },
                          {
                              title: 'Plan & Usage',
                              href: '/workspace/plan',
                              icon: CreditCard,
                              permission: 'workspace.plan',
                          },
                      ],
                  },
              ]
            : []),
        ...(isAdmin
            ? [
                  {
                      title: 'Users & Access',
                      href: '/admin/users',
                      icon: ShieldPlus,
                      children: [
                          {
                              title: 'Users',
                              href: '/admin/users',
                              icon: Users,
                          },
                          {
                              title: 'Sub Super Admins',
                              href: '/admin/sub-admins',
                              icon: ShieldPlus,
                          },
                          {
                              title: 'Add / Manage Calls',
                              href: '/admin/onboarding-calls',
                              icon: PhoneCall,
                          },
                          {
                              title: 'Demo Bookings',
                              href: '/admin/demo-bookings',
                              icon: CalendarCheck2,
                          },
                          ...(auth.user?.role === 'super_admin'
                              ? [
                                    {
                                        title: 'Demo Availability',
                                        href: '/admin/demo-availability',
                                        icon: CalendarCog,
                                    },
                                ]
                              : []),
                          {
                              title: 'Notifications',
                              href: '/admin/app-notifications',
                              icon: Bell,
                          },
                          {
                              title: 'Permissions',
                              href: '/admin/permissions',
                              icon: ShieldCheck,
                          },
                          {
                              title: 'Deletion Requests',
                              href: '/admin/account-deletion-requests',
                              icon: UserRoundX,
                          },
                      ],
                  },
                  {
                      title: 'WhatsApp CRM',
                      href: '/admin/whatsapp',
                      icon: MessageCircleHeart,
                      children: [
                          {
                              title: 'WhatsApp',
                              href: '/admin/whatsapp',
                              icon: MessageCircleHeart,
                          },
                          {
                              title: 'Customers',
                              href: '/admin/customers',
                              icon: Users,
                          },
                          {
                              title: 'Leads',
                              href: '/admin/leads',
                              icon: TrendingUp,
                          },
                          {
                              title: 'Orders',
                              href: '/admin/orders',
                              icon: ShoppingCart,
                          },
                          {
                              title: 'Chats',
                              href: '/admin/chats',
                              icon: MessagesSquare,
                          },
                          {
                              title: 'Routing',
                              href: '/admin/routing',
                              icon: RadioTower,
                          },
                          {
                              title: 'Templates',
                              href: '/admin/templates',
                              icon: TextQuote,
                          },
                          {
                              title: 'Broadcasts',
                              href: '/admin/broadcasts',
                              icon: SendToBack,
                          },
                          {
                              title: 'Bulk enquiries',
                              href: '/admin/bulk-message-enquiries',
                              icon: MessagesSquare,
                          },
                          {
                              title: 'Calendars',
                              href: '/admin/calendars',
                              icon: CalendarCog,
                          },
                          {
                              title: 'Appointments',
                              href: '/admin/appointments',
                              icon: CalendarDays,
                          },
                      ],
                  },
                  {
                      title: 'Billing',
                      href: features.planEnabled
                          ? '/admin/plans'
                          : '/admin/credits',
                      icon: WalletCards,
                      children: [
                          {
                              title: 'Influencers',
                              href: '/admin/influencers',
                              icon: Share2,
                          },
                          {
                              title: 'Influencer Withdrawals',
                              href: '/admin/influencer-withdrawals',
                              icon: WalletCards,
                          },
                          {
                              title: 'Credits',
                              href: '/admin/credits',
                              icon: Coins,
                          },
                          {
                              title: 'Payment Reports',
                              href: '/admin/reports/payments',
                              icon: ReceiptText,
                          },
                          ...(features.planEnabled
                              ? [
                                    {
                                        title: 'Plans',
                                        href: '/admin/plans',
                                        icon: ReceiptText,
                                    },
                                    {
                                        title: 'Billing Gateway',
                                        href: '/admin/settings/billing',
                                        icon: CreditCard,
                                    },
                                    {
                                        title: 'Plan Invoices',
                                        href: '/admin/billing/invoices',
                                        icon: WalletCards,
                                    },
                                ]
                              : []),
                      ],
                  },
                  {
                      title: 'Content',
                      href: '/admin/blogs',
                      icon: BookOpen,
                      children: [
                          {
                              title: 'Blogs',
                              href: '/admin/blogs',
                              icon: Newspaper,
                          },
                          {
                              title: 'Media Library',
                              href: '/admin/media-library',
                              icon: Images,
                          },
                          {
                              title: 'Video Generation',
                              href: '/admin/video-generation',
                              icon: Video,
                          },
                          {
                              title: 'Dashboard Media',
                              href: '/admin/dashboard-media',
                              icon: MonitorPlay,
                          },
                          {
                              title: 'Brand Ambassadors',
                              href: '/admin/ambassadors',
                              icon: UserRoundPlus,
                          },
                          {
                              title: 'Tutorials',
                              href: '/admin/tutorials',
                              icon: BookOpen,
                          },
                          {
                              title: 'Terms',
                              href: '/admin/terms-and-conditions',
                              icon: BookOpen,
                          },
                          {
                              title: 'Privacy',
                              href: '/admin/privacy-policy',
                              icon: ShieldCheck,
                          },
                      ],
                  },
                  {
                      title: 'System',
                      href: '/admin/reports',
                      icon: Settings2,
                      children: [
                          {
                              title: 'Reports',
                              href: '/admin/reports',
                              icon: BarChart3,
                          },
                          {
                              title: 'Training',
                              href: '/admin/training',
                              icon: MessagesSquare,
                          },
                          {
                              title: 'Audit Log',
                              href: '/admin/audits',
                              icon: History,
                          },
                      ],
                  },
                  {
                      title: 'Add Industry',
                      href: '/admin/settings/marketplace-categories',
                      icon: Building2,
                  },
              ]
            : []),
    ];

    const permissions = new Set(auth.user?.permissions ?? []);
    const adminPermissions = new Set(auth.user?.admin_permissions ?? []);
    const filterItems = (items: NavItem[]): NavItem[] =>
        items.flatMap((item) => {
            if (
                !item.children?.length &&
                hiddenItems.has(navigationPreferenceKey(item))
            ) {
                return [];
            }

            const children = item.children
                ? filterItems(item.children)
                : undefined;

            if (item.children && !children?.length) {
                return [];
            }

            const adminPermission =
                typeof item.href === 'string'
                    ? adminPermissionByHref[item.href]
                    : undefined;

            if (
                isSubAdmin &&
                !item.children?.length &&
                adminPermission &&
                !adminPermissions.has(adminPermission)
            ) {
                return [];
            }

            if (
                !isAdmin &&
                item.permission &&
                !(
                    auth.user?.is_owner &&
                    ['appointments', 'marketing.social-posts'].includes(
                        item.permission,
                    )
                ) &&
                !permissions.has('*') &&
                !permissions.has(item.permission)
            ) {
                return [];
            }

            return [{ ...item, children }];
        });
    const visibleNavItems = filterItems(mainNavItems);
    const hideItem = async (item: NavItem) => {
        const itemKey = navigationPreferenceKey(item);
        const confirmation = await Swal.fire({
            title: `Hide ${item.title}?`,
            text: 'This hides the item on web and mobile. You can restore it from Settings > Unhide Page.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Hide',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#dc2626',
        });

        if (!confirmation.isConfirmed) {
            return;
        }

        try {
            const response = await apiFetch<{
                hidden_items: Array<{ item_key: string }>;
            }>('/api/navigation-preferences/hide', {
                method: 'PUT',
                body: JSON.stringify({
                    item_key: itemKey,
                    label: item.title,
                    web_href: itemKey,
                }),
            });
            const hiddenKeys = response.hidden_items.map(
                (hiddenItem) => hiddenItem.item_key,
            );
            setHiddenItems(new Set(hiddenKeys));
            publishNavigationPreferences(hiddenKeys);
            toast.success(
                `${item.title} hidden. Restore it from Settings > Unhide Page.`,
            );
        } catch (error) {
            toast.error(
                error instanceof Error ? error.message : 'Unable to hide page.',
            );
        }
    };
    const workspaceName =
        auth.user?.workspace?.name ||
        auth.user?.business_name ||
        'Main business';
    const switchUrl = (scope: 'business' | 'branch', value: string) =>
        `/workspace?${scope}=${encodeURIComponent(value)}`;

    return (
        <Sidebar
            collapsible="icon"
            variant="sidebar"
            className="border-r-0 bg-[#292b3a] text-white shadow-[8px_0_24px_rgba(21,23,35,0.12)] dark:bg-[#20222f]"
        >
            <SidebarHeader className="flex h-[65px] flex-col justify-center border-b border-white/10 bg-[#292b3a] px-4 transition-all ease-linear group-data-[collapsible=icon]:h-[65px] group-data-[collapsible=icon]:items-center group-data-[collapsible=icon]:px-0 dark:bg-[#20222f]">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="h-11 rounded-xl px-2"
                        >
                            <a href="/app">
                                <AppLogo />
                            </a>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="gap-3 bg-[#292b3a] px-2 py-4 group-data-[collapsible=icon]:items-center group-data-[collapsible=icon]:px-0 dark:bg-[#20222f]">
                <NavMain
                    items={visibleNavItems}
                    onHideItem={isAdmin ? undefined : hideItem}
                />
                {!isAdmin && (
                    <Collapsible className="group/workspace px-3 group-data-[collapsible=icon]:px-0">
                        <SidebarMenu>
                            <SidebarMenuItem>
                                <CollapsibleTrigger asChild>
                                    <SidebarMenuButton
                                        tooltip={{
                                            children: 'Switch Workspace',
                                        }}
                                        className="rounded-lg px-3 py-4 font-medium text-blue-50/85 group-data-[collapsible=icon]:px-0 group-data-[collapsible=icon]:py-0 hover:bg-white/10 hover:text-white"
                                    >
                                        <Building2 className="h-5 w-5 text-blue-100/75" />
                                        <span className="min-w-0 truncate text-[14px] group-data-[collapsible=icon]:hidden">
                                            Switch Workspace
                                        </span>
                                        <ChevronRight className="ml-auto text-blue-100/60 transition-transform group-data-[collapsible=icon]:hidden group-data-[state=open]/workspace:rotate-90" />
                                    </SidebarMenuButton>
                                </CollapsibleTrigger>
                                <CollapsibleContent className="group-data-[collapsible=icon]:hidden">
                                    <div className="mt-2 space-y-2.5 rounded-xl border border-white/10 bg-white/10 p-3">
                                        <div>
                                            <span className="mb-1 block text-[10px] font-bold tracking-wide text-blue-100/80 uppercase">
                                                Business
                                            </span>
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <button
                                                        type="button"
                                                        className="flex w-full items-center justify-between rounded-lg border border-white/15 bg-white px-3 py-2 text-xs font-bold text-slate-800 shadow-sm transition-all hover:bg-slate-50 focus:outline-none"
                                                    >
                                                        <div className="flex items-center gap-2 truncate">
                                                            <Building2 className="size-3.5 text-[#0668f8]" />
                                                            <span className="truncate">
                                                                {workspaceName}
                                                            </span>
                                                        </div>
                                                        <ChevronDown className="size-3.5 shrink-0 text-slate-400" />
                                                    </button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent
                                                    align="start"
                                                    className="w-56 rounded-2xl border border-slate-200 bg-white p-1.5 text-slate-900 shadow-xl"
                                                >
                                                    <DropdownMenuLabel className="px-3 py-1.5 text-[10px] font-black text-slate-400 uppercase">
                                                        Select Business
                                                    </DropdownMenuLabel>
                                                    <DropdownMenuItem
                                                        onClick={() =>
                                                            (window.location.href =
                                                                switchUrl(
                                                                    'business',
                                                                    'main-business',
                                                                ))
                                                        }
                                                        className="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-xs font-bold text-slate-800 hover:bg-[#edf5ff] hover:text-[#0668f8]"
                                                    >
                                                        <Building2 className="size-4 text-[#0668f8]" />
                                                        <span className="truncate">
                                                            {workspaceName}
                                                        </span>
                                                        <span className="ml-auto rounded-md bg-[#edf5ff] px-2 py-0.5 text-[10px] font-extrabold text-[#0668f8]">
                                                            Active
                                                        </span>
                                                    </DropdownMenuItem>
                                                    <DropdownMenuSeparator className="my-1 bg-slate-100" />
                                                    <DropdownMenuItem
                                                        onClick={() =>
                                                            (window.location.href =
                                                                switchUrl(
                                                                    'business',
                                                                    'new-business',
                                                                ))
                                                        }
                                                        className="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-xs font-bold text-[#0668f8] hover:bg-[#edf5ff]"
                                                    >
                                                        <Plus className="size-4" />
                                                        <span>
                                                            Add / Switch
                                                            business
                                                        </span>
                                                    </DropdownMenuItem>
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        </div>

                                        <div>
                                            <span className="mb-1 block text-[10px] font-bold tracking-wide text-blue-100/80 uppercase">
                                                Branch
                                            </span>
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <button
                                                        type="button"
                                                        className="flex w-full items-center justify-between rounded-lg border border-white/15 bg-white px-3 py-2 text-xs font-bold text-slate-800 shadow-sm transition-all hover:bg-slate-50 focus:outline-none"
                                                    >
                                                        <div className="flex items-center gap-2 truncate">
                                                            <GitBranch className="size-3.5 text-[#0668f8]" />
                                                            <span className="truncate">
                                                                Main branch
                                                            </span>
                                                        </div>
                                                        <ChevronDown className="size-3.5 shrink-0 text-slate-400" />
                                                    </button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent
                                                    align="start"
                                                    className="w-56 rounded-2xl border border-slate-200 bg-white p-1.5 text-slate-900 shadow-xl"
                                                >
                                                    <DropdownMenuLabel className="px-3 py-1.5 text-[10px] font-black text-slate-400 uppercase">
                                                        Select Branch
                                                    </DropdownMenuLabel>
                                                    <DropdownMenuItem
                                                        onClick={() =>
                                                            (window.location.href =
                                                                switchUrl(
                                                                    'branch',
                                                                    'main-branch',
                                                                ))
                                                        }
                                                        className="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-xs font-bold text-slate-800 hover:bg-[#edf5ff] hover:text-[#0668f8]"
                                                    >
                                                        <GitBranch className="size-4 text-[#0668f8]" />
                                                        <span className="truncate">
                                                            Main branch
                                                        </span>
                                                        <span className="ml-auto rounded-md bg-[#edf5ff] px-2 py-0.5 text-[10px] font-extrabold text-[#0668f8]">
                                                            Active
                                                        </span>
                                                    </DropdownMenuItem>
                                                    <DropdownMenuSeparator className="my-1 bg-slate-100" />
                                                    <DropdownMenuItem
                                                        onClick={() =>
                                                            (window.location.href =
                                                                switchUrl(
                                                                    'branch',
                                                                    'new-branch',
                                                                ))
                                                        }
                                                        className="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-xs font-bold text-[#0668f8] hover:bg-[#edf5ff]"
                                                    >
                                                        <Plus className="size-4" />
                                                        <span>
                                                            Add / Switch branch
                                                        </span>
                                                    </DropdownMenuItem>
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        </div>
                                    </div>
                                </CollapsibleContent>
                            </SidebarMenuItem>
                        </SidebarMenu>
                    </Collapsible>
                )}
            </SidebarContent>

            <SidebarFooter className="gap-3 border-t border-white/10 bg-[#292b3a] p-3 group-data-[collapsible=icon]:items-center group-data-[collapsible=icon]:px-0 dark:bg-[#20222f]">
                {features.planEnabled && !isAdmin && (
                    <a
                        href="/billing/plans"
                        className="rounded-xl bg-gradient-to-br from-indigo-600 to-violet-700 p-3 text-white shadow-md group-data-[collapsible=icon]:hidden"
                    >
                        <p className="text-xs text-indigo-100">
                            {auth.user?.plan?.name ?? 'Choose a plan'}
                        </p>
                        <div className="mt-1 flex items-center justify-between gap-2">
                            <span className="text-sm font-semibold">
                                {Number(
                                    auth.user?.credit_balance ?? 0,
                                ).toLocaleString()}{' '}
                                credits
                            </span>
                            <span className="text-xs">
                                {auth.user?.subscription
                                    ? `${auth.user.subscription.days_remaining}d left`
                                    : 'Activate'}
                            </span>
                        </div>
                        <p className="mt-2 text-xs font-medium">
                            Upgrade · My invoices →
                        </p>
                    </a>
                )}
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
