import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    CheckCircle2,
    Megaphone,
    RefreshCw,
    Search,
    Trash2,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';

type ConnectedAccount = {
    name: string;
    email?: string | null;
    avatarUrl?: string | null;
    status: string;
    connectedAt: string;
    lastSyncedAt?: string | null;
    lastError?: string | null;
};

type AdsCustomer = {
    id: number;
    externalCustomerId: string;
    name: string;
    currencyCode?: string | null;
    timeZone?: string | null;
    isManager: boolean;
    isEnabled: boolean;
    status: string;
    lastPolledAt?: string | null;
    lastLeadAt?: string | null;
    lastError?: string | null;
    leadCount: number;
};

type Failure = {
    leadId: string;
    error?: string | null;
    failedAt?: string | null;
};

type Props = {
    configured: boolean;
    missingConfiguration: string[];
    isOwner: boolean;
    account?: ConnectedAccount | null;
    customers: AdsCustomer[];
    recentFailures: Failure[];
};

const formatDate = (value?: string | null) =>
    value
        ? new Intl.DateTimeFormat(undefined, {
              dateStyle: 'medium',
              timeStyle: 'short',
          }).format(new Date(value))
        : 'Never';

export default function GoogleAds({
    configured,
    missingConfiguration,
    isOwner,
    account,
    customers,
    recentFailures,
}: Props) {
    const { flash } = usePage<{
        flash?: { success?: string; error?: string };
    }>().props;
    const [busy, setBusy] = useState<string | null>(null);
    const [query, setQuery] = useState('');
    const filtered = customers.filter((customer) =>
        `${customer.name} ${customer.externalCustomerId}`
            .toLowerCase()
            .includes(query.trim().toLowerCase()),
    );

    useEffect(() => {
        if (flash?.success) {
            toast.success(flash.success);
        }

        if (flash?.error) {
            toast.error(flash.error);
        }
    }, [flash?.error, flash?.success]);

    const syncAccounts = () => {
        setBusy('sync');
        router.post(
            '/integrations/google-ads/sync',
            {},
            {
                preserveScroll: true,
                onFinish: () => setBusy(null),
            },
        );
    };

    const updateCustomer = (customer: AdsCustomer, enabled: boolean) => {
        setBusy(`customer-${customer.id}`);
        router.put(
            `/integrations/google-ads/customers/${customer.id}`,
            { enabled },
            { preserveScroll: true, onFinish: () => setBusy(null) },
        );
    };

    const pollCustomer = (customer: AdsCustomer) => {
        setBusy(`poll-${customer.id}`);
        router.post(
            `/integrations/google-ads/customers/${customer.id}/poll`,
            {},
            { preserveScroll: true, onFinish: () => setBusy(null) },
        );
    };

    const disconnect = () => {
        if (
            !window.confirm(
                'Disconnect Google Ads? Existing customers and CRM leads will be kept.',
            )
        ) {
            return;
        }

        setBusy('disconnect');
        router.delete('/integrations/google-ads/account', {
            onFinish: () => setBusy(null),
        });
    };

    return (
        <>
            <Head title="Google Ads Leads" />
            <div className="min-h-full bg-slate-50/70 dark:bg-slate-950">
                <div className="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
                    <div>
                        <Button asChild variant="ghost" className="-ml-3">
                            <Link href="/integrations">
                                <ArrowLeft className="size-4" />
                                Integrations
                            </Link>
                        </Button>
                        <div className="mt-3 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                            <div>
                                <div className="flex items-center gap-3">
                                    <div className="flex size-12 items-center justify-center rounded-2xl bg-[conic-gradient(from_45deg,#4285f4_0_25%,#34a853_0_50%,#fbbc05_0_75%,#ea4335_0)] text-white shadow-sm">
                                        <Megaphone className="size-6" />
                                    </div>
                                    <div>
                                        <h1 className="text-3xl font-bold tracking-tight">
                                            Google Ads Accounts
                                        </h1>
                                        <p className="text-sm text-muted-foreground">
                                            {customers.length} accounts found
                                        </p>
                                    </div>
                                </div>
                                <p className="mt-4 max-w-2xl text-sm leading-6 text-muted-foreground">
                                    New Google lead form submissions are checked
                                    every minute and added to the Dhanode CRM
                                    with campaign attribution.
                                </p>
                            </div>
                            {isOwner && configured && (
                                <Button
                                    asChild
                                    className="bg-blue-600 hover:bg-blue-700"
                                >
                                    <a href="/integrations/google-ads/redirect">
                                        {account
                                            ? 'Reconnect Google'
                                            : 'Connect Google Ads'}
                                    </a>
                                </Button>
                            )}
                        </div>
                    </div>

                    {!configured && (
                        <Alert>
                            <AlertCircle className="size-4" />
                            <AlertTitle>
                                Google Ads is not configured
                            </AlertTitle>
                            <AlertDescription>
                                Add these server variables:{' '}
                                {missingConfiguration.join(', ')}. The OAuth
                                option will remain unavailable until all values
                                are set.
                            </AlertDescription>
                        </Alert>
                    )}

                    {account && (
                        <Card className="overflow-hidden">
                            <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                                <div className="flex min-w-0 items-center gap-4">
                                    {account.avatarUrl ? (
                                        <img
                                            src={account.avatarUrl}
                                            alt=""
                                            className="size-14 rounded-full border object-cover"
                                        />
                                    ) : (
                                        <div className="flex size-14 items-center justify-center rounded-full bg-blue-100 text-xl font-bold text-blue-700">
                                            {account.name
                                                .slice(0, 1)
                                                .toUpperCase()}
                                        </div>
                                    )}
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="truncate text-lg font-bold">
                                                {account.name}
                                            </h2>
                                            <Badge className="border-emerald-200 bg-emerald-50 text-emerald-700">
                                                <CheckCircle2 className="mr-1 size-3" />
                                                Connected
                                            </Badge>
                                        </div>
                                        <p className="truncate text-sm text-muted-foreground">
                                            {account.email ?? 'Google Profile'}
                                        </p>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Accounts synced{' '}
                                            {formatDate(account.lastSyncedAt)}
                                        </p>
                                    </div>
                                </div>
                                {isOwner && (
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            variant="outline"
                                            onClick={syncAccounts}
                                            disabled={busy !== null}
                                        >
                                            <RefreshCw
                                                className={`size-4 ${busy === 'sync' ? 'animate-spin' : ''}`}
                                            />
                                            Sync accounts
                                        </Button>
                                        <Button
                                            variant="outline"
                                            onClick={disconnect}
                                            disabled={busy !== null}
                                            className="text-red-600"
                                        >
                                            <Trash2 className="size-4" />
                                            Disconnect
                                        </Button>
                                    </div>
                                )}
                            </CardContent>
                            {account.lastError && (
                                <div className="border-t border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-800">
                                    {account.lastError}
                                </div>
                            )}
                        </Card>
                    )}

                    {account && customers.length > 0 && (
                        <div className="relative max-w-md">
                            <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={query}
                                onChange={(event) =>
                                    setQuery(event.target.value)
                                }
                                placeholder="Search Google Ads accounts..."
                                className="pl-9"
                            />
                        </div>
                    )}

                    {account && filtered.length > 0 ? (
                        <div className="grid gap-4 md:grid-cols-2">
                            {filtered.map((customer) => (
                                <Card key={customer.id}>
                                    <CardContent className="p-5">
                                        <div className="flex items-start justify-between gap-4">
                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <h2 className="truncate font-bold">
                                                        {customer.name}
                                                    </h2>
                                                    {customer.isManager && (
                                                        <Badge variant="outline">
                                                            Manager
                                                        </Badge>
                                                    )}
                                                    {customer.isEnabled && (
                                                        <Badge className="bg-emerald-600">
                                                            Syncing
                                                        </Badge>
                                                    )}
                                                </div>
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    ID{' '}
                                                    {
                                                        customer.externalCustomerId
                                                    }
                                                    {customer.currencyCode
                                                        ? ` · ${customer.currencyCode}`
                                                        : ''}
                                                </p>
                                            </div>
                                            {isOwner && !customer.isManager && (
                                                <Checkbox
                                                    checked={customer.isEnabled}
                                                    disabled={busy !== null}
                                                    aria-label={`Enable ${customer.name}`}
                                                    onCheckedChange={(
                                                        checked,
                                                    ) =>
                                                        updateCustomer(
                                                            customer,
                                                            checked === true,
                                                        )
                                                    }
                                                />
                                            )}
                                        </div>
                                        <div className="mt-4 grid grid-cols-2 gap-3 text-sm">
                                            <div className="rounded-xl bg-muted/60 p-3">
                                                <p className="text-muted-foreground">
                                                    Leads
                                                </p>
                                                <p className="mt-1 text-lg font-bold">
                                                    {customer.leadCount}
                                                </p>
                                            </div>
                                            <div className="rounded-xl bg-muted/60 p-3">
                                                <p className="text-muted-foreground">
                                                    Last checked
                                                </p>
                                                <p className="mt-1 text-xs font-semibold">
                                                    {formatDate(
                                                        customer.lastPolledAt,
                                                    )}
                                                </p>
                                            </div>
                                        </div>
                                        {customer.isManager && (
                                            <p className="mt-3 text-xs text-muted-foreground">
                                                Manager accounts are used for
                                                access. Enable one of the
                                                discovered client accounts to
                                                import leads.
                                            </p>
                                        )}
                                        {customer.lastError && (
                                            <p className="mt-3 text-sm text-red-600">
                                                {customer.lastError}
                                            </p>
                                        )}
                                        {isOwner && customer.isEnabled && (
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() =>
                                                    pollCustomer(customer)
                                                }
                                                disabled={busy !== null}
                                                className="mt-4"
                                            >
                                                <RefreshCw
                                                    className={`size-4 ${busy === `poll-${customer.id}` ? 'animate-spin' : ''}`}
                                                />
                                                Check now
                                            </Button>
                                        )}
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    ) : account ? (
                        <div className="flex min-h-72 flex-col items-center justify-center rounded-2xl border border-dashed bg-white p-8 text-center dark:bg-slate-900">
                            <Megaphone className="size-10 text-blue-600" />
                            <h2 className="mt-4 text-lg font-bold">
                                {customers.length === 0
                                    ? 'No Google Ads accounts found'
                                    : 'No matching accounts'}
                            </h2>
                            <p className="mt-1 max-w-md text-sm text-muted-foreground">
                                {customers.length === 0
                                    ? 'Confirm this Google profile has direct access to a Google Ads account, then sync again.'
                                    : 'Try a different account name or customer ID.'}
                            </p>
                            {customers.length === 0 && isOwner && (
                                <Button
                                    variant="outline"
                                    onClick={syncAccounts}
                                    className="mt-5"
                                >
                                    Sync accounts
                                </Button>
                            )}
                        </div>
                    ) : (
                        <div className="flex min-h-72 flex-col items-center justify-center rounded-2xl border border-dashed bg-white p-8 text-center dark:bg-slate-900">
                            <Megaphone className="size-10 text-blue-600" />
                            <h2 className="mt-4 text-lg font-bold">
                                Connect Google Ads
                            </h2>
                            <p className="mt-1 max-w-md text-sm text-muted-foreground">
                                Authorize the Google profile that can access
                                your Google Ads customer accounts.
                            </p>
                        </div>
                    )}

                    {recentFailures.length > 0 && (
                        <Alert variant="destructive">
                            <AlertCircle className="size-4" />
                            <AlertTitle>
                                Recent lead processing failures
                            </AlertTitle>
                            <AlertDescription>
                                {recentFailures.map((failure) => (
                                    <p key={failure.leadId} className="mt-1">
                                        {failure.leadId}: {failure.error}
                                    </p>
                                ))}
                            </AlertDescription>
                        </Alert>
                    )}
                </div>
            </div>
        </>
    );
}
