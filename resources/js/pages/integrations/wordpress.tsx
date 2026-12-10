import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    CheckCircle2,
    Copy,
    Globe2,
    KeyRound,
    RotateCw,
    Trash2,
} from 'lucide-react';
import { useEffect } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Connection = {
    id: string;
    name: string;
    domain: string;
    status: string;
    webhookUrl: string;
    leadCount: number;
    connectedAt?: string | null;
    lastEventAt?: string | null;
    lastError?: string | null;
};

type Props = {
    isOwner: boolean;
    newWebhookSecret?: string | null;
    newConnectionId?: string | null;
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

export default function WordPress({
    isOwner,
    newWebhookSecret,
    newConnectionId,
    connections,
    recentFailures,
}: Props) {
    const { flash } = usePage<{
        flash?: { success?: string; error?: string };
    }>().props;
    const form = useForm({ name: '', domain: '' });

    useEffect(() => {
        if (flash?.success) {
            toast.success(flash.success);
        }

        if (flash?.error) {
            toast.error(flash.error);
        }
    }, [flash?.error, flash?.success]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/integrations/wordpress', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const copy = async (value: string, label: string) => {
        await navigator.clipboard.writeText(value);
        toast.success(`${label} copied.`);
    };

    const rotate = (connection: Connection) => {
        if (
            window.confirm(
                'Rotate this secret? The current WordPress webhook will stop working immediately.',
            )
        ) {
            router.post(`/integrations/wordpress/${connection.id}/rotate`);
        }
    };

    const remove = (connection: Connection) => {
        if (
            window.confirm(
                `Remove ${connection.name}? Existing leads will remain.`,
            )
        ) {
            router.delete(`/integrations/wordpress/${connection.id}`);
        }
    };

    return (
        <>
            <Head title="WordPress Leads" />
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
                            <div className="flex size-12 items-center justify-center rounded-2xl bg-slate-800 text-white">
                                <Globe2 className="size-6" />
                            </div>
                            <div>
                                <h1 className="text-3xl font-bold">
                                    WordPress Leads
                                </h1>
                                <p className="text-sm text-muted-foreground">
                                    Capture form submissions from your WordPress
                                    website.
                                </p>
                            </div>
                        </div>
                    </div>

                    <Alert>
                        <Globe2 className="size-4" />
                        <AlertTitle>
                            Works with webhook-capable form plugins
                        </AlertTitle>
                        <AlertDescription>
                            Configure your form plugin to POST JSON to the
                            generated URL and add an{' '}
                            <code>X-Dhanode-Webhook-Token</code> header
                            containing the secret.
                        </AlertDescription>
                    </Alert>

                    {isOwner && (
                        <Card>
                            <CardContent className="p-5">
                                <h2 className="font-bold">
                                    Add a WordPress website
                                </h2>
                                <form
                                    onSubmit={submit}
                                    className="mt-4 grid gap-4 sm:grid-cols-2"
                                >
                                    <div className="space-y-2">
                                        <Label htmlFor="wordpress-name">
                                            Website name
                                        </Label>
                                        <Input
                                            id="wordpress-name"
                                            value={form.data.name}
                                            onChange={(event) =>
                                                form.setData(
                                                    'name',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Dhanode Website"
                                            required
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="wordpress-domain">
                                            Website URL
                                        </Label>
                                        <Input
                                            id="wordpress-domain"
                                            value={form.data.domain}
                                            onChange={(event) =>
                                                form.setData(
                                                    'domain',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="https://example.com"
                                            type="url"
                                            required
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        disabled={form.processing}
                                        className="sm:col-span-2 sm:w-fit"
                                    >
                                        Create webhook
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                    )}

                    {newWebhookSecret && newConnectionId && (
                        <Alert className="border-amber-300 bg-amber-50">
                            <KeyRound className="size-4" />
                            <AlertTitle>Copy this secret now</AlertTitle>
                            <AlertDescription>
                                It will not be displayed again.
                                <div className="mt-3 flex flex-col gap-2 sm:flex-row">
                                    <code className="min-w-0 flex-1 overflow-x-auto rounded-lg bg-white p-3 text-xs">
                                        {newWebhookSecret}
                                    </code>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() =>
                                            copy(
                                                newWebhookSecret,
                                                'Webhook secret',
                                            )
                                        }
                                    >
                                        <Copy className="size-4" />
                                        Copy
                                    </Button>
                                </div>
                            </AlertDescription>
                        </Alert>
                    )}

                    <div className="grid gap-4">
                        {connections.map((connection) => (
                            <Card key={connection.id}>
                                <CardContent className="p-5">
                                    <div className="flex flex-col justify-between gap-4 sm:flex-row">
                                        <div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h2 className="font-bold">
                                                    {connection.name}
                                                </h2>
                                                <Badge className="bg-emerald-600">
                                                    <CheckCircle2 className="mr-1 size-3" />
                                                    Connected
                                                </Badge>
                                            </div>
                                            <p className="text-sm text-muted-foreground">
                                                {connection.domain}
                                            </p>
                                        </div>
                                        {isOwner && (
                                            <div className="flex gap-2">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        rotate(connection)
                                                    }
                                                >
                                                    <RotateCw className="size-4" />
                                                    Rotate secret
                                                </Button>
                                                <Button
                                                    variant="outline"
                                                    size="icon"
                                                    onClick={() =>
                                                        remove(connection)
                                                    }
                                                    className="text-red-600"
                                                >
                                                    <Trash2 className="size-4" />
                                                </Button>
                                            </div>
                                        )}
                                    </div>
                                    <div className="mt-4">
                                        <Label>Webhook URL</Label>
                                        <div className="mt-2 flex flex-col gap-2 sm:flex-row">
                                            <code className="min-w-0 flex-1 overflow-x-auto rounded-lg bg-muted p-3 text-xs">
                                                {connection.webhookUrl}
                                            </code>
                                            <Button
                                                variant="outline"
                                                onClick={() =>
                                                    copy(
                                                        connection.webhookUrl,
                                                        'Webhook URL',
                                                    )
                                                }
                                            >
                                                <Copy className="size-4" />
                                                Copy
                                            </Button>
                                        </div>
                                    </div>
                                    <div className="mt-4 grid grid-cols-2 gap-3">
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
                                                Last submission
                                            </p>
                                            <p className="mt-1 text-xs font-semibold">
                                                {formatDate(
                                                    connection.lastEventAt,
                                                )}
                                            </p>
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>

                    {connections.length === 0 && (
                        <div className="flex min-h-56 flex-col items-center justify-center rounded-2xl border border-dashed bg-white p-8 text-center dark:bg-slate-900">
                            <Globe2 className="size-10 text-slate-600" />
                            <h2 className="mt-4 text-lg font-bold">
                                No WordPress websites connected
                            </h2>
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
