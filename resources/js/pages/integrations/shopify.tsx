import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    CheckCircle2,
    ShoppingBag,
    Store,
    Trash2,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type Connection = {
    id: string;
    name: string;
    domain?: string | null;
    status: string;
    leadCount: number;
    connectedAt?: string | null;
    lastEventAt?: string | null;
    lastError?: string | null;
};

type Props = {
    configured: boolean;
    missingConfiguration: string[];
    isOwner: boolean;
    connections: Connection[];
    recentFailures: Array<{
        eventId: string;
        error?: string | null;
        failedAt?: string | null;
    }>;
};

const formatDate = (value?: string | null) =>
    value
        ? new Intl.DateTimeFormat(undefined, {
              dateStyle: 'medium',
              timeStyle: 'short',
          }).format(new Date(value))
        : 'Never';

export default function Shopify({
    configured,
    missingConfiguration,
    isOwner,
    connections,
    recentFailures,
}: Props) {
    const { flash } = usePage<{
        flash?: { success?: string; error?: string };
    }>().props;
    const [shop, setShop] = useState('');

    useEffect(() => {
        if (flash?.success) {
            toast.success(flash.success);
        }

        if (flash?.error) {
            toast.error(flash.error);
        }
    }, [flash?.error, flash?.success]);

    const connect = (event: FormEvent) => {
        event.preventDefault();

        const value = shop.trim();

        if (value !== '') {
            window.location.assign(
                `/integrations/shopify/redirect?shop=${encodeURIComponent(value)}`,
            );
        }
    };

    const disconnect = (connection: Connection) => {
        if (
            window.confirm(
                `Disconnect ${connection.name}? Existing CRM leads will remain.`,
            )
        ) {
            router.delete(`/integrations/shopify/${connection.id}`);
        }
    };

    return (
        <>
            <Head title="Shopify Leads" />
            <div className="min-h-full bg-slate-50/70 dark:bg-slate-950">
                <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6 lg:p-8">
                    <div>
                        <Button asChild variant="ghost" className="-ml-3">
                            <Link href="/integrations">
                                <ArrowLeft className="size-4" />
                                Integrations
                            </Link>
                        </Button>
                        <div className="mt-3 flex items-center gap-3">
                            <div className="flex size-12 items-center justify-center rounded-2xl bg-lime-600 text-white">
                                <ShoppingBag className="size-6" />
                            </div>
                            <div>
                                <h1 className="text-3xl font-bold">
                                    Shopify Leads
                                </h1>
                                <p className="text-sm text-muted-foreground">
                                    Capture new Shopify customers and orders in
                                    Dhanode.
                                </p>
                            </div>
                        </div>
                    </div>

                    {!configured && (
                        <Alert>
                            <AlertCircle className="size-4" />
                            <AlertTitle>Shopify is not configured</AlertTitle>
                            <AlertDescription>
                                Add these server variables:{' '}
                                {missingConfiguration.join(', ')}.
                            </AlertDescription>
                        </Alert>
                    )}

                    {configured && isOwner && (
                        <Card>
                            <CardContent className="p-5">
                                <h2 className="font-bold">
                                    Connect another store
                                </h2>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Enter the permanent myshopify.com domain,
                                    not a custom storefront domain.
                                </p>
                                <form
                                    onSubmit={connect}
                                    className="mt-4 flex flex-col gap-3 sm:flex-row"
                                >
                                    <Input
                                        value={shop}
                                        onChange={(event) =>
                                            setShop(event.target.value)
                                        }
                                        placeholder="your-store.myshopify.com"
                                        required
                                        className="max-w-md"
                                    />
                                    <Button
                                        type="submit"
                                        className="bg-lime-600 hover:bg-lime-700"
                                    >
                                        Connect Shopify
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                    )}

                    {connections.length > 0 ? (
                        <div className="grid gap-4 md:grid-cols-2">
                            {connections.map((connection) => (
                                <Card key={connection.id}>
                                    <CardContent className="p-5">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="flex min-w-0 gap-3">
                                                <div className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-lime-100 text-lime-700">
                                                    <Store className="size-5" />
                                                </div>
                                                <div className="min-w-0">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <h2 className="truncate font-bold">
                                                            {connection.name}
                                                        </h2>
                                                        <Badge className="bg-emerald-600">
                                                            <CheckCircle2 className="mr-1 size-3" />
                                                            Connected
                                                        </Badge>
                                                    </div>
                                                    <p className="truncate text-sm text-muted-foreground">
                                                        {connection.domain}
                                                    </p>
                                                </div>
                                            </div>
                                            {isOwner && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() =>
                                                        disconnect(connection)
                                                    }
                                                    aria-label={`Disconnect ${connection.name}`}
                                                    className="text-red-600"
                                                >
                                                    <Trash2 className="size-4" />
                                                </Button>
                                            )}
                                        </div>
                                        <div className="mt-5 grid grid-cols-2 gap-3">
                                            <div className="rounded-xl bg-muted/60 p-3">
                                                <p className="text-xs text-muted-foreground">
                                                    Leads captured
                                                </p>
                                                <p className="mt-1 text-xl font-bold">
                                                    {connection.leadCount}
                                                </p>
                                            </div>
                                            <div className="rounded-xl bg-muted/60 p-3">
                                                <p className="text-xs text-muted-foreground">
                                                    Last event
                                                </p>
                                                <p className="mt-1 text-xs font-semibold">
                                                    {formatDate(
                                                        connection.lastEventAt,
                                                    )}
                                                </p>
                                            </div>
                                        </div>
                                        {connection.lastError && (
                                            <p className="mt-3 text-sm text-red-600">
                                                {connection.lastError}
                                            </p>
                                        )}
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    ) : (
                        <div className="flex min-h-64 flex-col items-center justify-center rounded-2xl border border-dashed bg-white p-8 text-center dark:bg-slate-900">
                            <ShoppingBag className="size-10 text-lime-600" />
                            <h2 className="mt-4 text-lg font-bold">
                                No Shopify stores connected
                            </h2>
                            <p className="mt-1 max-w-md text-sm text-muted-foreground">
                                Connect a store to capture new customers and
                                orders as CRM leads in near real time.
                            </p>
                        </div>
                    )}

                    {recentFailures.length > 0 && (
                        <Alert variant="destructive">
                            <AlertCircle className="size-4" />
                            <AlertTitle>Recent processing failures</AlertTitle>
                            <AlertDescription>
                                {recentFailures.map((failure) => (
                                    <p key={failure.eventId}>
                                        {failure.eventId}: {failure.error}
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
