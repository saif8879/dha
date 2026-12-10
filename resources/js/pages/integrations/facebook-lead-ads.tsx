import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    CheckCircle2,
    Facebook,
    FileText,
    RefreshCw,
    Search,
    Trash2,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';

type LeadForm = {
    id: number;
    name: string;
    formId: string;
    status?: string | null;
    enabled: boolean;
    lastPolledAt?: string | null;
    lastLeadAt?: string | null;
    lastError?: string | null;
};

type Connection = {
    id: number;
    pageName: string;
    pageId: string;
    status: string;
    enabled: boolean;
    subscribedAt?: string | null;
    lastLeadAt?: string | null;
    lastError?: string | null;
    forms: LeadForm[];
};

type ProcessingFailure = {
    id: number;
    leadId: string;
    pageName: string;
    formName?: string | null;
    failedAt?: string | null;
    error?: string | null;
};

type ConnectedAccount = {
    name: string;
    avatarUrl?: string | null;
    status: string;
    connectedAt: string;
    lastSyncedAt?: string | null;
    lastError?: string | null;
};

type Props = {
    configured: boolean;
    missingConfiguration: string[];
    connectionError?: string | null;
    canManage: boolean;
    redirectUri: string;
    webhookUrl: string;
    featureAccess?: {
        facebookAdAutomation: boolean;
        fallback: string;
    };
    account?: ConnectedAccount | null;
    connections: Connection[];
    recentFailures: ProcessingFailure[];
};

export default function FacebookLeadAds({
    configured,
    missingConfiguration,
    connectionError,
    canManage,
    featureAccess,
    account,
    connections,
    recentFailures,
}: Props) {
    const { flash } = usePage<{
        flash?: { success?: string; error?: string };
    }>().props;
    const [busy, setBusy] = useState<string | null>(null);
    const [pageQuery, setPageQuery] = useState('');
    const visibleConnections = connections.filter((connection) =>
        `${connection.pageName} ${connection.pageId}`
            .toLowerCase()
            .includes(pageQuery.trim().toLowerCase()),
    );

    useEffect(() => {
        if (flash?.success) {
            toast.success(flash.success);
        }

        if (flash?.error) {
            toast.error(flash.error);
        }
    }, [flash?.error, flash?.success]);

    const updatePage = (connection: Connection, enabled: boolean) => {
        setBusy(`page-${connection.id}`);
        router.put(
            `/integrations/facebook-lead-ads/pages/${connection.id}`,
            { enabled },
            { onFinish: () => setBusy(null), preserveScroll: true },
        );
    };

    const updateForm = (form: LeadForm, enabled: boolean) => {
        setBusy(`form-${form.id}`);
        router.put(
            `/integrations/facebook-lead-ads/forms/${form.id}`,
            { enabled },
            { onFinish: () => setBusy(null), preserveScroll: true },
        );
    };

    const syncPages = () => {
        setBusy('sync-pages');
        router.post(
            '/integrations/facebook-lead-ads/sync',
            {},
            { preserveScroll: true, onFinish: () => setBusy(null) },
        );
    };

    const disconnectAccount = () => {
        if (
            !window.confirm(
                'Disconnect this Facebook profile and all of its Pages? Existing CRM leads will be kept.',
            )
        ) {
            return;
        }

        setBusy('disconnect-account');
        router.delete('/integrations/facebook-lead-ads/account', {
            preserveScroll: true,
            onFinish: () => setBusy(null),
        });
    };

    return (
        <>
            <Head title="Facebook Lead Ads" />
            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6 lg:p-8">
                <div>
                    <Button asChild variant="ghost" className="-ml-3">
                        <Link href="/integrations">
                            <ArrowLeft className="size-4" />
                            All integrations
                        </Link>
                    </Button>
                    <div className="mt-3 flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
                        <div>
                            <div className="flex items-center gap-3">
                                <div className="flex size-12 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-lg shadow-blue-600/20">
                                    <Facebook className="size-6" />
                                </div>
                                <div>
                                    <p className="text-xs font-bold tracking-widest text-blue-600 uppercase">
                                        Lead source
                                    </p>
                                    <h1 className="text-3xl font-bold tracking-tight">
                                        Facebook Pages
                                    </h1>
                                </div>
                            </div>
                            <p className="mt-3 text-sm text-muted-foreground">
                                {connections.length}{' '}
                                {connections.length === 1 ? 'page' : 'pages'}{' '}
                                found
                            </p>
                        </div>
                        <div className="flex flex-col gap-2 sm:flex-row">
                            <div className="relative min-w-64">
                                <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    value={pageQuery}
                                    onChange={(event) =>
                                        setPageQuery(event.target.value)
                                    }
                                    placeholder="Search pages..."
                                    className="pl-9"
                                />
                            </div>
                            {canManage && configured && (
                                <Button
                                    asChild
                                    className="bg-blue-600 hover:bg-blue-700"
                                >
                                    <a href="/integrations/facebook-lead-ads/redirect">
                                        <Facebook className="size-4" />
                                        {account
                                            ? 'Reconnect Meta'
                                            : 'Connect Meta'}
                                    </a>
                                </Button>
                            )}
                        </div>
                    </div>
                </div>

                {!configured && (
                    <Alert>
                        <AlertCircle className="size-4" />
                        <AlertTitle>
                            Meta configuration is incomplete
                        </AlertTitle>
                        <AlertDescription>
                            Add these values to the server environment:{' '}
                            <span className="font-mono font-semibold">
                                {missingConfiguration.join(', ')}
                            </span>
                            . No secret values are displayed here.
                        </AlertDescription>
                    </Alert>
                )}

                <Card className="border-blue-100 bg-blue-50/70 dark:border-blue-900 dark:bg-blue-950/20">
                    <CardContent className="flex flex-col gap-3 p-4 text-sm sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p className="font-semibold text-blue-900 dark:text-blue-100">
                                Auto Facebook ad posting:{' '}
                                {featureAccess?.facebookAdAutomation
                                    ? 'approved for this package'
                                    : 'not approved for this package'}
                            </p>
                            <p className="text-blue-800/80 dark:text-blue-200/80">
                                {featureAccess?.fallback ??
                                    'Manual posting and normal lead pull continue.'}
                            </p>
                        </div>
                        <Badge
                            variant={
                                featureAccess?.facebookAdAutomation
                                    ? 'default'
                                    : 'secondary'
                            }
                        >
                            {featureAccess?.facebookAdAutomation
                                ? 'Auto ads allowed'
                                : 'Manual + lead pull'}
                        </Badge>
                    </CardContent>
                </Card>

                {connectionError && (
                    <Alert variant="destructive">
                        <AlertCircle className="size-4" />
                        <AlertTitle>
                            Facebook Pages could not be discovered
                        </AlertTitle>
                        <AlertDescription>{connectionError}</AlertDescription>
                    </Alert>
                )}

                {!canManage && (
                    <Alert>
                        <AlertCircle className="size-4" />
                        <AlertTitle>View-only access</AlertTitle>
                        <AlertDescription>
                            Only the workspace owner can connect, refresh, or
                            disconnect Facebook Pages.
                        </AlertDescription>
                    </Alert>
                )}

                {account && (
                    <Card>
                        <CardContent className="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                            <div className="flex min-w-0 items-center gap-4">
                                {account.avatarUrl ? (
                                    <img
                                        src={account.avatarUrl}
                                        alt={account.name}
                                        className="size-14 rounded-full border-2 border-blue-100 object-cover"
                                    />
                                ) : (
                                    <div className="flex size-14 items-center justify-center rounded-full bg-blue-100 text-lg font-bold text-blue-700">
                                        {account.name
                                            .split(/\s+/)
                                            .slice(0, 2)
                                            .map((part) => part[0])
                                            .join('')
                                            .toUpperCase()}
                                    </div>
                                )}
                                <div className="min-w-0">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <h2 className="truncate text-lg font-bold">
                                            {account.name}
                                        </h2>
                                        <Badge className="border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-50">
                                            <CheckCircle2 className="mr-1 size-3" />
                                            Connected
                                        </Badge>
                                    </div>
                                    <p className="text-sm text-muted-foreground">
                                        Facebook Profile
                                    </p>
                                    {account.lastSyncedAt && (
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Pages synced{' '}
                                            {new Date(
                                                account.lastSyncedAt,
                                            ).toLocaleString()}
                                        </p>
                                    )}
                                </div>
                            </div>
                            {canManage && (
                                <div className="flex flex-wrap gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={busy !== null}
                                        onClick={syncPages}
                                    >
                                        <RefreshCw
                                            className={`size-4 ${busy === 'sync-pages' ? 'animate-spin' : ''}`}
                                        />
                                        Sync Pages
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="border-destructive/30 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                        disabled={busy !== null}
                                        onClick={disconnectAccount}
                                    >
                                        <Trash2 className="size-4" />
                                        Disconnect
                                    </Button>
                                </div>
                            )}
                        </CardContent>
                        {account.lastError && (
                            <div className="border-t border-amber-100 bg-amber-50 px-5 py-3 text-sm text-amber-800">
                                {account.lastError}
                            </div>
                        )}
                    </Card>
                )}

                {/* <div className="grid gap-4 md:grid-cols-2">
                    {[
                        ['OAuth redirect URI', redirectUri],
                        ['Meta webhook URL', webhookUrl],
                    ].map(([label, value]) => (
                        <Card key={label}>
                            <CardHeader className="pb-2">
                                <CardTitle className="text-sm">
                                    {label}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="flex items-center gap-2">
                                <code className="min-w-0 flex-1 truncate rounded-lg bg-muted px-3 py-2 text-xs">
                                    {value}
                                </code>
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="outline"
                                    onClick={() => copy(value, label)}
                                >
                                    <Copy className="size-4" />
                                </Button>
                            </CardContent>
                        </Card>
                    ))}
                </div> */}

                <Alert>
                    <RefreshCw className="size-4" />
                    <AlertTitle>Automatic lead sync</AlertTitle>
                    <AlertDescription>
                        Enabled forms are checked every minute. Meta webhooks
                        remain active for immediate delivery, while polling
                        catches missed notifications safely.
                    </AlertDescription>
                </Alert>

                {connections.length === 0 ? (
                    <Card className="border-dashed">
                        <CardContent className="flex min-h-64 flex-col items-center justify-center text-center">
                            <Facebook className="size-10 text-blue-600" />
                            <h2 className="mt-4 text-xl font-bold">
                                No Facebook Pages discovered
                            </h2>
                            <p className="mt-2 max-w-md text-sm text-muted-foreground">
                                {account
                                    ? 'Try syncing your Pages or check that this Facebook profile has Full control of the Page.'
                                    : 'Connect the Facebook profile that manages one or more Facebook Pages.'}
                            </p>
                            {account && canManage && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="mt-5 border-blue-200 text-blue-700 hover:bg-blue-50"
                                    disabled={busy !== null}
                                    onClick={syncPages}
                                >
                                    <RefreshCw
                                        className={`size-4 ${busy === 'sync-pages' ? 'animate-spin' : ''}`}
                                    />
                                    Sync Pages
                                </Button>
                            )}
                        </CardContent>
                    </Card>
                ) : visibleConnections.length === 0 ? (
                    <Card className="border-dashed">
                        <CardContent className="flex min-h-48 flex-col items-center justify-center text-center">
                            <Search className="size-8 text-muted-foreground" />
                            <h2 className="mt-3 text-lg font-bold">
                                No matching Pages
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Clear the search to see all connected Pages.
                            </p>
                            <Button
                                type="button"
                                variant="ghost"
                                className="mt-3"
                                onClick={() => setPageQuery('')}
                            >
                                Clear search
                            </Button>
                        </CardContent>
                    </Card>
                ) : (
                    <div className="space-y-5">
                        {visibleConnections.map((connection) => (
                            <Card
                                key={connection.id}
                                className="overflow-hidden"
                            >
                                <CardHeader className="border-b bg-muted/30">
                                    <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                                        <div>
                                            <div className="flex items-center gap-2">
                                                <CardTitle>
                                                    {connection.pageName}
                                                </CardTitle>
                                                <Badge
                                                    variant="outline"
                                                    className={
                                                        connection.enabled
                                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                            : ''
                                                    }
                                                >
                                                    {connection.enabled
                                                        ? 'Connected'
                                                        : 'Disabled'}
                                                </Badge>
                                            </div>
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                Page ID: {connection.pageId}
                                                {connection.lastLeadAt
                                                    ? ` · Last lead ${new Date(connection.lastLeadAt).toLocaleString()}`
                                                    : ''}
                                            </p>
                                        </div>
                                        {canManage && (
                                            <div className="flex flex-wrap gap-2">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    disabled={busy !== null}
                                                    onClick={() => {
                                                        setBusy(
                                                            `refresh-${connection.id}`,
                                                        );
                                                        router.post(
                                                            `/integrations/facebook-lead-ads/pages/${connection.id}/refresh`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                                onFinish: () =>
                                                                    setBusy(
                                                                        null,
                                                                    ),
                                                            },
                                                        );
                                                    }}
                                                >
                                                    <RefreshCw className="size-4" />
                                                    Refresh forms
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant={
                                                        connection.enabled
                                                            ? 'outline'
                                                            : 'default'
                                                    }
                                                    disabled={busy !== null}
                                                    onClick={() =>
                                                        updatePage(
                                                            connection,
                                                            !connection.enabled,
                                                        )
                                                    }
                                                >
                                                    {connection.enabled
                                                        ? 'Disable Page'
                                                        : 'Enable Page'}
                                                </Button>
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    disabled={busy !== null}
                                                    onClick={() => {
                                                        if (
                                                            window.confirm(
                                                                `Disconnect ${connection.pageName}? Existing CRM leads will be kept.`,
                                                            )
                                                        ) {
                                                            router.delete(
                                                                `/integrations/facebook-lead-ads/pages/${connection.id}`,
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            );
                                                        }
                                                    }}
                                                >
                                                    <Trash2 className="size-4 text-destructive" />
                                                </Button>
                                            </div>
                                        )}
                                    </div>
                                    {connection.lastError && (
                                        <p className="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
                                            {connection.lastError}
                                        </p>
                                    )}
                                </CardHeader>
                                <CardContent className="p-0">
                                    {connection.forms.length === 0 ? (
                                        <div className="p-6 text-sm text-muted-foreground">
                                            No Instant Forms were returned for
                                            this Page. Refresh after creating a
                                            lead form in Meta.
                                        </div>
                                    ) : (
                                        <div className="divide-y">
                                            {connection.forms.map((form) => (
                                                <label
                                                    key={form.id}
                                                    className="flex cursor-pointer items-center gap-3 p-4 hover:bg-muted/30"
                                                >
                                                    <Checkbox
                                                        checked={form.enabled}
                                                        disabled={
                                                            !canManage ||
                                                            busy !== null
                                                        }
                                                        onCheckedChange={(
                                                            checked,
                                                        ) =>
                                                            updateForm(
                                                                form,
                                                                checked ===
                                                                    true,
                                                            )
                                                        }
                                                    />
                                                    <FileText className="size-5 text-blue-600" />
                                                    <span className="min-w-0 flex-1">
                                                        <span className="block truncate text-sm font-semibold">
                                                            {form.name}
                                                        </span>
                                                        <span className="block text-xs text-muted-foreground">
                                                            Form ID:{' '}
                                                            {form.formId}
                                                        </span>
                                                        {form.lastPolledAt && (
                                                            <span className="mt-1 block text-xs text-muted-foreground">
                                                                Last checked:{' '}
                                                                {new Date(
                                                                    form.lastPolledAt,
                                                                ).toLocaleString()}
                                                                {form.lastLeadAt
                                                                    ? ` · Last lead ${new Date(form.lastLeadAt).toLocaleString()}`
                                                                    : ''}
                                                            </span>
                                                        )}
                                                        {form.lastError && (
                                                            <span className="mt-1 block text-xs text-red-600">
                                                                {form.lastError}
                                                            </span>
                                                        )}
                                                    </span>
                                                    {form.enabled && (
                                                        <CheckCircle2 className="size-5 text-emerald-600" />
                                                    )}
                                                </label>
                                            ))}
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}

                {recentFailures.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <AlertCircle className="size-5 text-red-600" />
                                Recent processing failures
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {recentFailures.map((failure) => (
                                <div
                                    key={failure.id}
                                    className="rounded-xl border border-red-100 bg-red-50/60 p-4"
                                >
                                    <div className="flex flex-col justify-between gap-1 sm:flex-row">
                                        <p className="text-sm font-semibold text-slate-900">
                                            {failure.pageName}
                                            {failure.formName
                                                ? ` · ${failure.formName}`
                                                : ''}
                                        </p>
                                        {failure.failedAt && (
                                            <p className="text-xs text-muted-foreground">
                                                {new Date(
                                                    failure.failedAt,
                                                ).toLocaleString()}
                                            </p>
                                        )}
                                    </div>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Meta lead ID: {failure.leadId}
                                    </p>
                                    {failure.error && (
                                        <p className="mt-2 text-sm text-red-700">
                                            {failure.error}
                                        </p>
                                    )}
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}
