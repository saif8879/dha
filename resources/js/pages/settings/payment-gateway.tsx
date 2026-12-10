import { Head } from '@inertiajs/react';
import { CheckCircle2, CreditCard, KeyRound, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { apiFetch } from '@/lib/api';
import { cn } from '@/lib/utils';

type GatewayField = {
    key: string;
    label: string;
    secret: boolean;
};

type Gateway = {
    key: string;
    label: string;
    fields: GatewayField[];
    configured: boolean;
    active: boolean;
};

type Props = {
    gateways: Gateway[];
    webhookUrl: string;
};

export default function PaymentGatewaySettings({
    gateways: initialGateways,
    webhookUrl,
}: Props) {
    const [gateways, setGateways] = useState(initialGateways);
    const [selected, setSelected] = useState(
        initialGateways.find((gateway) => gateway.active)?.key ??
            initialGateways[0]?.key ??
            '',
    );
    const [credentials, setCredentials] = useState<Record<string, string>>({});
    const [busy, setBusy] = useState(false);
    const gateway = gateways.find((item) => item.key === selected);

    async function save() {
        if (!gateway) {
            return;
        }

        setBusy(true);

        try {
            const response = await apiFetch<{ gateways: Gateway[] }>(
                '/api/v1/payment-gateway',
                {
                    method: 'PUT',
                    body: JSON.stringify({
                        provider: gateway.key,
                        credentials,
                    }),
                },
            );
            setGateways(response.gateways);
            setCredentials({});
            toast.success(
                `${gateway.label} is now the active payment gateway.`,
            );
        } catch (error) {
            toast.error(readError(error));
        } finally {
            setBusy(false);
        }
    }

    async function remove() {
        if (
            !gateway ||
            !window.confirm(`Remove saved ${gateway.label} credentials?`)
        ) {
            return;
        }

        setBusy(true);

        try {
            const response = await apiFetch<{ gateways: Gateway[] }>(
                '/api/v1/payment-gateway',
                {
                    method: 'DELETE',
                    body: JSON.stringify({ provider: gateway.key }),
                },
            );
            setGateways(response.gateways);
            setCredentials({});
            toast.success(`${gateway.label} credentials removed.`);
        } catch (error) {
            toast.error(readError(error));
        } finally {
            setBusy(false);
        }
    }

    return (
        <>
            <Head title="Payment gateway settings" />
            <h1 className="sr-only">Payment gateway settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Payment gateway"
                    description="Choose the gateway used for customer orders and store its credentials securely."
                />

                <div className="grid gap-3 sm:grid-cols-2">
                    {gateways.map((item) => (
                        <button
                            key={item.key}
                            type="button"
                            onClick={() => {
                                setSelected(item.key);
                                setCredentials({});
                            }}
                            className={cn(
                                'rounded-lg border p-4 text-left transition',
                                selected === item.key
                                    ? 'border-primary bg-primary/5 ring-1 ring-primary'
                                    : 'hover:bg-muted/50',
                            )}
                        >
                            <div className="flex items-center justify-between gap-3">
                                <CreditCard className="h-5 w-5" />
                                {item.active ? (
                                    <Badge className="gap-1">
                                        <CheckCircle2 className="h-3 w-3" />
                                        Active
                                    </Badge>
                                ) : item.configured ? (
                                    <Badge variant="secondary">Saved</Badge>
                                ) : null}
                            </div>
                            <div className="mt-3 font-medium">{item.label}</div>
                        </button>
                    ))}
                </div>

                {gateway && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <KeyRound className="h-5 w-5" />
                                {gateway.label} credentials
                            </CardTitle>
                            <CardDescription>
                                Credentials are encrypted at rest and are never
                                displayed after saving.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {gateway.configured && (
                                <div className="rounded-md border bg-muted/30 p-3 text-sm text-muted-foreground">
                                    Credentials are already saved. Enter all
                                    values again only when replacing or
                                    activating this gateway.
                                </div>
                            )}

                            {gateway.fields.map((field) => (
                                <div key={field.key} className="space-y-2">
                                    <Label htmlFor={field.key}>
                                        {field.label}
                                    </Label>
                                    <Input
                                        id={field.key}
                                        type={
                                            field.secret ? 'password' : 'text'
                                        }
                                        value={credentials[field.key] ?? ''}
                                        onChange={(event) =>
                                            setCredentials((current) => ({
                                                ...current,
                                                [field.key]: event.target.value,
                                            }))
                                        }
                                        autoComplete="off"
                                        placeholder={`Enter ${field.label.toLowerCase()}`}
                                    />
                                </div>
                            ))}

                            {gateway.key === 'razorpay' && (
                                <div className="rounded-md border bg-muted/30 p-3 text-sm">
                                    <div className="font-medium">
                                        Webhook URL
                                    </div>
                                    <code className="mt-1 block text-xs break-all text-muted-foreground">
                                        {webhookUrl}
                                    </code>
                                </div>
                            )}

                            <div className="flex flex-wrap gap-3">
                                <Button onClick={save} disabled={busy}>
                                    Save and activate
                                </Button>
                                {gateway.configured && (
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        onClick={remove}
                                        disabled={busy}
                                    >
                                        <Trash2 className="h-4 w-4" />
                                        Remove
                                    </Button>
                                )}
                            </div>
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

function readError(error: unknown): string {
    if (!(error instanceof Error)) {
        return 'Unable to save payment gateway.';
    }

    try {
        const payload = JSON.parse(error.message) as {
            message?: string;
            errors?: Record<string, string[]>;
        };

        return (
            Object.values(payload.errors ?? {})[0]?.[0] ??
            payload.message ??
            'Unable to save payment gateway.'
        );
    } catch {
        return error.message || 'Unable to save payment gateway.';
    }
}

PaymentGatewaySettings.layout = {
    breadcrumbs: [
        {
            title: 'Payment gateway settings',
            href: '/settings/payment-gateway',
        },
    ],
};
