import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    CalendarDays,
    Check,
    FileInput,
    FileSpreadsheet,
    Globe2,
    Megaphone,
    MessageCircleMore,
    Network,
    PlugZap,
    Search,
    ShoppingBag,
    Store,
    Webhook,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

const categories = [
    'All',
    'Lead Sources',
    'Advertising',
    'Messaging',
    'Websites',
    'E-commerce',
    'Productivity',
    'Developer Tools',
] as const;

type IntegrationCategory = (typeof categories)[number];

export type IntegrationCardDefinition = {
    id: string;
    name: string;
    shortName: string;
    description: string;
    category: Exclude<IntegrationCategory, 'All'>;
    icon: LucideIcon;
    tileClassName: string;
    iconClassName: string;
    status: 'available' | 'coming-soon';
    href?: string;
};

export const integrationCatalog: IntegrationCardDefinition[] = [
    {
        id: 'facebook-lead-ads',
        name: 'Facebook Lead Ads',
        shortName: 'f',
        description:
            'Bring Facebook and Instagram lead form submissions into Dhanode automatically.',
        category: 'Advertising',
        icon: Megaphone,
        tileClassName: 'bg-blue-600',
        iconClassName: 'text-white',
        status: 'available',
        href: '/integrations/facebook-lead-ads',
    },
    {
        id: 'google-ads',
        name: 'Google Ads',
        shortName: 'G',
        description:
            'Capture leads with campaign attribution from Google advertising channels.',
        category: 'Advertising',
        icon: Megaphone,
        tileClassName:
            'bg-[conic-gradient(from_45deg,#4285f4_0_25%,#34a853_0_50%,#fbbc05_0_75%,#ea4335_0)]',
        iconClassName: 'text-white',
        status: 'available',
        href: '/integrations/google-ads',
    },
    {
        id: 'meta-ads-management',
        name: 'Meta Ads Management',
        shortName: 'M',
        description:
            'Prepare Meta campaigns, approvals and CRM-attributed lead capture from Dhanode.',
        category: 'Advertising',
        icon: Megaphone,
        tileClassName: 'bg-gradient-to-br from-blue-600 to-violet-600',
        iconClassName: 'text-white',
        status: 'coming-soon',
        href: '/marketing/meta-ads',
    },
    {
        id: 'linkedin-automation',
        name: 'LinkedIn Automation',
        shortName: 'in',
        description:
            'Plan professional content and assisted outreach with approval controls.',
        category: 'Productivity',
        icon: Network,
        tileClassName: 'bg-[#0a66c2]',
        iconClassName: 'text-white',
        status: 'coming-soon',
        href: '/automation/linkedin',
    },
    {
        id: 'ai-voice-calling',
        name: 'AI Voice Calling',
        shortName: 'AI',
        description:
            'Consent-aware AI voice conversations with human handover and CRM outcomes.',
        category: 'Messaging',
        icon: MessageCircleMore,
        tileClassName: 'bg-gradient-to-br from-violet-600 to-rose-500',
        iconClassName: 'text-white',
        status: 'coming-soon',
        href: '/ai/voice-calling',
    },
    {
        id: 'website-forms',
        name: 'Website Forms',
        shortName: 'WF',
        description:
            'Send enquiries from any website form directly to your lead pipeline. Request setup if your form is custom.',
        category: 'Websites',
        icon: FileInput,
        tileClassName: 'bg-indigo-600',
        iconClassName: 'text-white',
        status: 'available',
        href: '/support',
    },
    {
        id: 'wordpress',
        name: 'WordPress',
        shortName: 'W',
        description:
            'Connect popular WordPress forms and capture every new enquiry in one place.',
        category: 'Websites',
        icon: Globe2,
        tileClassName: 'bg-slate-800',
        iconClassName: 'text-white',
        status: 'available',
        href: '/integrations/wordpress',
    },
    {
        id: 'shopify',
        name: 'Shopify',
        shortName: 'S',
        description:
            'Capture new Shopify customers and orders as attributed CRM leads.',
        category: 'E-commerce',
        icon: ShoppingBag,
        tileClassName: 'bg-lime-600',
        iconClassName: 'text-white',
        status: 'available',
        href: '/integrations/shopify',
    },
    {
        id: 'google-sheets',
        name: 'Google Sheets',
        shortName: 'GS',
        description:
            'Import or synchronize lead rows from the spreadsheets your team already uses.',
        category: 'Productivity',
        icon: FileSpreadsheet,
        tileClassName: 'bg-emerald-600',
        iconClassName: 'text-white',
        status: 'available',
        href: '/integrations/google-sheets',
    },
    {
        id: 'whatsapp-business',
        name: 'WhatsApp Business',
        shortName: 'WA',
        description:
            'Connect your WhatsApp channel for conversations, campaigns, and automation.',
        category: 'Messaging',
        icon: MessageCircleMore,
        tileClassName: 'bg-[#25d366]',
        iconClassName: 'text-white',
        status: 'available',
        href: '/whatsapp/connections',
    },
    {
        id: 'google-calendar',
        name: 'Google Calendar',
        shortName: '31',
        description:
            'Manage calendars, booking availability, and appointment synchronization.',
        category: 'Productivity',
        icon: CalendarDays,
        tileClassName: 'bg-blue-500',
        iconClassName: 'text-white',
        status: 'available',
        href: '/automation/calendars',
    },
    {
        id: 'webhooks-api',
        name: 'Webhooks & API',
        shortName: 'API',
        description:
            'Prepare custom connections between Dhanode and your internal business tools. Open support to map the endpoint.',
        category: 'Developer Tools',
        icon: Webhook,
        tileClassName: 'bg-violet-600',
        iconClassName: 'text-white',
        status: 'available',
        href: '/support',
    },
    {
        id: 'justdial',
        name: 'Justdial',
        shortName: 'JD',
        description:
            'Capture marketplace enquiries from Justdial and route them to your sales team through assisted setup.',
        category: 'Lead Sources',
        icon: Store,
        tileClassName: 'bg-gradient-to-br from-orange-500 to-red-600',
        iconClassName: 'text-white',
        status: 'available',
        href: '/support',
    },
    {
        id: 'indiamart',
        name: 'IndiaMART',
        shortName: 'IM',
        description:
            'Bring IndiaMART buyer enquiries into Dhanode for faster qualification and follow-up through assisted setup.',
        category: 'Lead Sources',
        icon: Building2,
        tileClassName: 'bg-gradient-to-br from-blue-700 to-indigo-800',
        iconClassName: 'text-white',
        status: 'available',
        href: '/support',
    },
];

function ProviderTile({
    integration,
}: {
    integration: IntegrationCardDefinition;
}) {
    const Icon = integration.icon;

    return (
        <div
            className={cn(
                'relative flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl shadow-sm ring-1 ring-black/5',
                integration.tileClassName,
            )}
        >
            <Icon
                className={cn(
                    'absolute size-8 opacity-20',
                    integration.iconClassName,
                )}
            />
            <span
                className={cn(
                    'relative text-base font-black tracking-tight',
                    integration.iconClassName,
                )}
            >
                {integration.shortName}
            </span>
        </div>
    );
}

type FacebookLeadAdsState = {
    configured: boolean;
    missingConfiguration: string[];
    status: 'not_configured' | 'ready' | 'connected' | 'action_required';
    enabledPages: number;
    enabledForms: number;
    lastError?: string | null;
};

type GoogleAdsState = {
    configured: boolean;
    missingConfiguration: string[];
    status: 'not_configured' | 'ready' | 'connected' | 'action_required';
    enabledAccounts: number;
    availableAccounts: number;
    lastError?: string | null;
};

type ProviderState = {
    status: 'not_configured' | 'ready' | 'connected' | 'action_required';
    configured?: boolean;
    missingConfiguration?: string[];
    connectionCount: number;
};

type GoogleSheetsState = ProviderState & {
    availableSources: number;
    lastError?: string | null;
};

export default function IntegrationsIndex({
    facebookLeadAds,
    googleAds,
    googleSheets,
    shopify,
    wordpress,
}: {
    facebookLeadAds: FacebookLeadAdsState;
    googleAds: GoogleAdsState;
    googleSheets: GoogleSheetsState;
    shopify: ProviderState;
    wordpress: ProviderState;
}) {
    const [query, setQuery] = useState('');
    const [category, setCategory] = useState<IntegrationCategory>('All');

    const normalizedQuery = query.trim().toLowerCase();
    const visibleIntegrations = useMemo(
        () =>
            integrationCatalog.filter((integration) => {
                const matchesCategory =
                    category === 'All' || integration.category === category;
                const matchesQuery =
                    normalizedQuery === '' ||
                    integration.name.toLowerCase().includes(normalizedQuery) ||
                    integration.description
                        .toLowerCase()
                        .includes(normalizedQuery) ||
                    integration.category
                        .toLowerCase()
                        .includes(normalizedQuery);

                return matchesCategory && matchesQuery;
            }),
        [category, normalizedQuery],
    );

    const clearFilters = () => {
        setQuery('');
        setCategory('All');
    };

    const showComingSoon = (integration: IntegrationCardDefinition) => {
        toast.info(`${integration.name} integration is coming soon.`, {
            description:
                'Contact Dhanode support if you would like early access.',
        });
    };
    const facebookStatus = {
        not_configured: {
            badge: 'Not configured',
            action: 'Configure',
            tone: 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300',
        },
        ready: {
            badge: 'Ready',
            action: 'Connect',
            tone: 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300',
        },
        connected: {
            badge: 'Connected',
            action: 'Manage',
            tone: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
        },
        action_required: {
            badge: 'Action required',
            action: 'Reconnect',
            tone: 'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
        },
    }[facebookLeadAds.status];
    const googleStatus = {
        not_configured: {
            badge: 'Not configured',
            action: 'Configure',
            tone: 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300',
        },
        ready: {
            badge: 'Ready',
            action: 'Connect',
            tone: 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300',
        },
        connected: {
            badge: 'Connected',
            action: 'Manage',
            tone: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
        },
        action_required: {
            badge: 'Action required',
            action: 'Reconnect',
            tone: 'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
        },
    }[googleAds.status];
    const providerStatuses = {
        not_configured: {
            badge: 'Not configured',
            action: 'Configure',
            tone: 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300',
        },
        ready: {
            badge: 'Ready',
            action: 'Connect',
            tone: 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300',
        },
        connected: {
            badge: 'Connected',
            action: 'Manage',
            tone: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
        },
        action_required: {
            badge: 'Action required',
            action: 'Manage',
            tone: 'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
        },
    };
    const shopifyStatus = providerStatuses[shopify.status];
    const wordpressStatus = providerStatuses[wordpress.status];
    const googleSheetsStatus = providerStatuses[googleSheets.status];

    return (
        <>
            <Head title="Integrations" />

            <div className="min-h-full bg-gradient-to-b from-indigo-50/70 via-background to-background">
                <div className="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
                    <section className="relative overflow-hidden rounded-[28px] border border-indigo-100 bg-white px-5 py-7 shadow-[0_20px_60px_rgba(79,70,229,0.08)] sm:px-8 sm:py-9 dark:border-indigo-950 dark:bg-slate-950">
                        <div className="pointer-events-none absolute -top-28 -right-20 size-72 rounded-full bg-indigo-200/50 blur-3xl dark:bg-indigo-900/20" />
                        <div className="pointer-events-none absolute -bottom-32 left-1/3 size-64 rounded-full bg-sky-100/80 blur-3xl dark:bg-sky-950/20" />

                        <div className="relative flex flex-col justify-between gap-7 lg:flex-row lg:items-end">
                            <div className="max-w-2xl">
                                <div className="mb-4 flex size-12 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-600/20">
                                    <PlugZap className="size-6" />
                                </div>
                                <p className="text-xs font-bold tracking-[0.18em] text-indigo-600 uppercase">
                                    Dhanode ecosystem
                                </p>
                                <h1 className="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl dark:text-white">
                                    Connect every channel to Dhanode
                                </h1>
                                <p className="mt-3 max-w-xl text-sm leading-6 text-slate-600 sm:text-base dark:text-slate-300">
                                    Bring leads, conversations, appointments,
                                    and customer activity together in one
                                    workspace.
                                </p>
                            </div>

                            <div className="grid grid-cols-2 gap-3 sm:w-auto">
                                <div className="min-w-32 rounded-2xl border border-emerald-100 bg-emerald-50/80 px-4 py-3 dark:border-emerald-900 dark:bg-emerald-950/30">
                                    <div className="flex items-center gap-2 text-emerald-700 dark:text-emerald-300">
                                        <Check className="size-4" />
                                        <span className="text-xs font-bold uppercase">
                                            Available
                                        </span>
                                    </div>
                                    <p className="mt-1 text-2xl font-bold text-slate-950 dark:text-white">
                                        {3 +
                                            (facebookLeadAds.configured
                                                ? 1
                                                : 0) +
                                            (googleAds.configured ? 1 : 0) +
                                            (googleSheets.configured ? 1 : 0) +
                                            (shopify.configured ? 1 : 0)}
                                    </p>
                                </div>
                                <div className="min-w-32 rounded-2xl border border-indigo-100 bg-indigo-50/80 px-4 py-3 dark:border-indigo-900 dark:bg-indigo-950/30">
                                    <div className="flex items-center gap-2 text-indigo-700 dark:text-indigo-300">
                                        <Network className="size-4" />
                                        <span className="text-xs font-bold uppercase">
                                            Total
                                        </span>
                                    </div>
                                    <p className="mt-1 text-2xl font-bold text-slate-950 dark:text-white">
                                        {integrationCatalog.length}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section className="mt-7">
                        <div className="flex flex-col gap-4">
                            <div className="relative w-full max-w-md">
                                <Search className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                                <Input
                                    value={query}
                                    onChange={(event) =>
                                        setQuery(event.target.value)
                                    }
                                    placeholder="Search integrations"
                                    aria-label="Search integrations"
                                    className="h-11 rounded-xl border-slate-200 bg-white pr-10 pl-10 shadow-sm dark:border-slate-800 dark:bg-slate-950"
                                />
                                {query !== '' && (
                                    <button
                                        type="button"
                                        onClick={() => setQuery('')}
                                        aria-label="Clear search"
                                        className="absolute top-1/2 right-3 flex size-6 -translate-y-1/2 items-center justify-center rounded-full text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800"
                                    >
                                        <X className="size-4" />
                                    </button>
                                )}
                            </div>

                            <div
                                className="flex flex-wrap gap-2"
                                aria-label="Integration categories"
                            >
                                {categories.map((item) => (
                                    <button
                                        key={item}
                                        type="button"
                                        onClick={() => setCategory(item)}
                                        aria-pressed={category === item}
                                        className={cn(
                                            'shrink-0 rounded-full border px-4 py-2 text-sm font-semibold transition',
                                            category === item
                                                ? 'border-indigo-600 bg-indigo-600 text-white shadow-sm shadow-indigo-600/20'
                                                : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-200 hover:text-indigo-700 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
                                        )}
                                    >
                                        {item}
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div className="mt-5 flex items-center justify-between">
                            <p
                                className="text-sm text-slate-500 dark:text-slate-400"
                                aria-live="polite"
                            >
                                Showing {visibleIntegrations.length}{' '}
                                {visibleIntegrations.length === 1
                                    ? 'integration'
                                    : 'integrations'}
                            </p>
                            {(query !== '' || category !== 'All') && (
                                <button
                                    type="button"
                                    onClick={clearFilters}
                                    className="text-sm font-semibold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400"
                                >
                                    Clear filters
                                </button>
                            )}
                        </div>

                        {visibleIntegrations.length > 0 ? (
                            <div className="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                {visibleIntegrations.map((integration) => {
                                    const isFacebook =
                                        integration.id === 'facebook-lead-ads';
                                    const isGoogle =
                                        integration.id === 'google-ads';
                                    const isShopify =
                                        integration.id === 'shopify';
                                    const isWordPress =
                                        integration.id === 'wordpress';
                                    const isGoogleSheets =
                                        integration.id === 'google-sheets';

                                    return (
                                        <article
                                            key={integration.id}
                                            data-integration-id={integration.id}
                                            className="group flex min-h-64 flex-col rounded-2xl border border-slate-200/80 bg-white p-5 shadow-[0_8px_30px_rgba(15,23,42,0.04)] transition duration-200 hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-[0_16px_35px_rgba(79,70,229,0.09)] dark:border-slate-800 dark:bg-slate-950 dark:hover:border-indigo-800"
                                        >
                                            <div className="flex items-start justify-between gap-4">
                                                <ProviderTile
                                                    integration={integration}
                                                />
                                                <Badge
                                                    variant="outline"
                                                    className={cn(
                                                        'rounded-full px-2.5 py-1 text-[10px] font-bold tracking-wide uppercase',
                                                        isFacebook
                                                            ? facebookStatus.tone
                                                            : isGoogle
                                                              ? googleStatus.tone
                                                              : isShopify
                                                                ? shopifyStatus.tone
                                                                : isWordPress
                                                                  ? wordpressStatus.tone
                                                                  : isGoogleSheets
                                                                    ? googleSheetsStatus.tone
                                                                    : integration.status ===
                                                                        'available'
                                                                      ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                      : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
                                                    )}
                                                >
                                                    {isFacebook
                                                        ? facebookStatus.badge
                                                        : isGoogle
                                                          ? googleStatus.badge
                                                          : isShopify
                                                            ? shopifyStatus.badge
                                                            : isWordPress
                                                              ? wordpressStatus.badge
                                                              : isGoogleSheets
                                                                ? googleSheetsStatus.badge
                                                                : integration.status ===
                                                                    'available'
                                                                  ? 'Available'
                                                                  : 'Coming soon'}
                                                </Badge>
                                            </div>

                                            <div className="mt-5 flex-1">
                                                <p className="text-xs font-bold tracking-wide text-indigo-600 uppercase dark:text-indigo-400">
                                                    {integration.category}
                                                </p>
                                                <h2 className="mt-1 text-lg font-bold text-slate-950 dark:text-white">
                                                    {integration.name}
                                                </h2>
                                                <p className="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">
                                                    {integration.description}
                                                </p>
                                                {isFacebook &&
                                                    facebookLeadAds.status ===
                                                        'connected' && (
                                                        <p className="mt-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                                            {
                                                                facebookLeadAds.enabledPages
                                                            }{' '}
                                                            pages ·{' '}
                                                            {
                                                                facebookLeadAds.enabledForms
                                                            }{' '}
                                                            forms enabled
                                                        </p>
                                                    )}
                                                {isGoogle &&
                                                    googleAds.status ===
                                                        'connected' && (
                                                        <p className="mt-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                                            {
                                                                googleAds.enabledAccounts
                                                            }{' '}
                                                            of{' '}
                                                            {
                                                                googleAds.availableAccounts
                                                            }{' '}
                                                            accounts enabled
                                                        </p>
                                                    )}
                                                {isShopify &&
                                                    shopify.status ===
                                                        'connected' && (
                                                        <p className="mt-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                                            {
                                                                shopify.connectionCount
                                                            }{' '}
                                                            stores connected
                                                        </p>
                                                    )}
                                                {isWordPress &&
                                                    wordpress.status ===
                                                        'connected' && (
                                                        <p className="mt-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                                            {
                                                                wordpress.connectionCount
                                                            }{' '}
                                                            websites connected
                                                        </p>
                                                    )}
                                                {isGoogleSheets &&
                                                    googleSheets.status ===
                                                        'connected' && (
                                                        <p className="mt-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                                            {
                                                                googleSheets.connectionCount
                                                            }{' '}
                                                            of{' '}
                                                            {
                                                                googleSheets.availableSources
                                                            }{' '}
                                                            worksheets enabled
                                                        </p>
                                                    )}
                                            </div>

                                            {isFacebook ? (
                                                <Button
                                                    asChild
                                                    className="mt-5 w-full rounded-xl bg-blue-600 hover:bg-blue-700"
                                                >
                                                    <Link href="/integrations/facebook-lead-ads">
                                                        {facebookStatus.action}
                                                        <ArrowRight className="size-4" />
                                                    </Link>
                                                </Button>
                                            ) : isGoogle ? (
                                                <Button
                                                    asChild
                                                    className="mt-5 w-full rounded-xl bg-blue-600 hover:bg-blue-700"
                                                >
                                                    <Link href="/integrations/google-ads">
                                                        {googleStatus.action}
                                                        <ArrowRight className="size-4" />
                                                    </Link>
                                                </Button>
                                            ) : isShopify ? (
                                                <Button
                                                    asChild
                                                    className="mt-5 w-full rounded-xl bg-lime-600 hover:bg-lime-700"
                                                >
                                                    <Link href="/integrations/shopify">
                                                        {shopifyStatus.action}
                                                        <ArrowRight className="size-4" />
                                                    </Link>
                                                </Button>
                                            ) : isWordPress ? (
                                                <Button
                                                    asChild
                                                    className="mt-5 w-full rounded-xl bg-slate-800 hover:bg-slate-900"
                                                >
                                                    <Link href="/integrations/wordpress">
                                                        {wordpressStatus.action}
                                                        <ArrowRight className="size-4" />
                                                    </Link>
                                                </Button>
                                            ) : isGoogleSheets ? (
                                                <Button
                                                    asChild
                                                    className="mt-5 w-full rounded-xl bg-emerald-600 hover:bg-emerald-700"
                                                >
                                                    <Link href="/integrations/google-sheets">
                                                        {
                                                            googleSheetsStatus.action
                                                        }
                                                        <ArrowRight className="size-4" />
                                                    </Link>
                                                </Button>
                                            ) : integration.status ===
                                                  'available' &&
                                              integration.href ? (
                                                <Button
                                                    asChild
                                                    className="mt-5 w-full rounded-xl bg-indigo-600 hover:bg-indigo-700"
                                                >
                                                    <Link
                                                        href={integration.href}
                                                    >
                                                        Manage
                                                        <ArrowRight className="size-4" />
                                                    </Link>
                                                </Button>
                                            ) : integration.href ? (
                                                <Button
                                                    asChild
                                                    variant="outline"
                                                    className="mt-5 w-full rounded-xl border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-300"
                                                >
                                                    <Link href={integration.href}>
                                                        View preview
                                                        <ArrowRight className="size-4" />
                                                    </Link>
                                                </Button>
                                            ) : (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() =>
                                                        showComingSoon(
                                                            integration,
                                                        )
                                                    }
                                                    className="mt-5 w-full rounded-xl border-slate-200 bg-slate-50 text-slate-700 hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200"
                                                >
                                                    Connect
                                                    <PlugZap className="size-4" />
                                                </Button>
                                            )}
                                        </article>
                                    );
                                })}
                            </div>
                        ) : (
                            <div className="mt-4 flex min-h-80 flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-white/70 px-5 text-center dark:border-slate-700 dark:bg-slate-950/70">
                                <div className="flex size-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-500 dark:bg-slate-900">
                                    <Search className="size-6" />
                                </div>
                                <h2 className="mt-4 text-lg font-bold text-slate-950 dark:text-white">
                                    No integrations found
                                </h2>
                                <p className="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">
                                    Try another search term or clear the current
                                    category filter.
                                </p>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={clearFilters}
                                    className="mt-5 rounded-xl"
                                >
                                    Clear filters
                                </Button>
                            </div>
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}
