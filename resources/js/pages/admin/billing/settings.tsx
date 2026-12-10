import { Head, useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Gateway = {
    key: string;
    label: string;
    configured: boolean;
    active: boolean;
    fields: Array<{ key: string; label: string; secret: boolean }>;
};

export default function AdminBillingSettings({
    gateways,
    webhookBaseUrl,
}: {
    gateways: Gateway[];
    webhookBaseUrl: string;
}) {
    const initial =
        gateways.find((gateway) => gateway.active)?.key ?? 'razorpay';
    const [provider, setProvider] = useState(initial);
    const selected = useMemo(
        () => gateways.find((gateway) => gateway.key === provider)!,
        [gateways, provider],
    );
    const form = useForm<{
        provider: string;
        credentials: Record<string, string>;
    }>({ provider: initial, credentials: {} });

    const select = (key: string) => {
        setProvider(key);
        form.setData({ provider: key, credentials: {} });
        form.clearErrors();
    };

    const save = (event: FormEvent) => {
        event.preventDefault();
        form.put('/admin/settings/billing');
    };

    return (
        <>
            <Head title="Platform billing gateway" />
            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
                <Heading
                    title="Platform billing gateway"
                    description="Used only for WhatsAI plan purchases. Customer payments continue to use each user's own gateway."
                />
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {gateways.map((gateway) => (
                        <button
                            key={gateway.key}
                            type="button"
                            onClick={() => select(gateway.key)}
                            className={`rounded-xl border p-4 text-left ${provider === gateway.key ? 'border-indigo-500 bg-indigo-50 ring-2 ring-indigo-100' : 'hover:bg-muted/40'}`}
                        >
                            <p className="font-semibold">{gateway.label}</p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                {gateway.active
                                    ? 'Active'
                                    : gateway.configured
                                      ? 'Configured'
                                      : 'Not configured'}
                            </p>
                        </button>
                    ))}
                </div>
                <Card>
                    <CardHeader>
                        <CardTitle>{selected.label} credentials</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={save} className="space-y-4">
                            {selected.fields.map((field) => (
                                <div key={field.key} className="grid gap-2">
                                    <Label htmlFor={field.key}>
                                        {field.label}
                                    </Label>
                                    <Input
                                        id={field.key}
                                        type={
                                            field.secret ? 'password' : 'text'
                                        }
                                        value={
                                            form.data.credentials[field.key] ??
                                            ''
                                        }
                                        placeholder={
                                            selected.configured
                                                ? 'Leave blank to keep saved value'
                                                : ''
                                        }
                                        onChange={(event) =>
                                            form.setData('credentials', {
                                                ...form.data.credentials,
                                                [field.key]: event.target.value,
                                            })
                                        }
                                    />
                                    <InputError
                                        message={
                                            form.errors[
                                                `credentials.${field.key}` as keyof typeof form.errors
                                            ]
                                        }
                                    />
                                </div>
                            ))}
                            <div className="rounded-lg bg-muted/50 p-3 text-xs">
                                Webhook URL:{' '}
                                <code>
                                    {webhookBaseUrl}/{selected.key}
                                </code>
                            </div>
                            <Button disabled={form.processing}>
                                Save and activate {selected.label}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
