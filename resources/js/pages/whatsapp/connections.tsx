import { Head, usePage } from '@inertiajs/react';
import {
    CheckCircle2,
    LayoutGrid,
    LogOut,
    Plus,
    QrCode,
    RefreshCcw,
    ShieldAlert,
    Smartphone,
    Trash2,
} from 'lucide-react';
import { useEffect, useEffectEvent, useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import WorkspaceModuleTabs from '@/components/workspace-module-tabs';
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
import type { Auth, WhatsappInstance } from '@/types';

type StatusResponse = {
    instance: WhatsappInstance;
    status: {
        success: boolean;
        status: string;
        phone_number?: string | null;
        error?: string | null;
    };
};

type QrResponse = {
    success: boolean;
    status: string;
    qr?: string | null;
};

type Props = {
    instances: WhatsappInstance[];
    selectedInstanceId: number | null;
};

export default function Connections({ instances, selectedInstanceId }: Props) {
    const { auth, features } = usePage<{
        auth: Auth;
        features: { planEnabled: boolean };
    }>().props;
    const [name, setName] = useState('');
    const [instanceList, setInstanceList] = useState(instances);
    const [selectedId, setSelectedId] = useState<number | null>(
        selectedInstanceId,
    );
    const [selectedInstance, setSelectedInstance] =
        useState<WhatsappInstance | null>(
            instances.find((instance) => instance.id === selectedInstanceId) ??
                instances[0] ??
                null,
        );
    const [qr, setQr] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const [deletingId, setDeletingId] = useState<number | null>(null);
    const currentPlan = auth.user?.plan;
    const currentPlanUsage = auth.user?.plan_usage;

    const refreshSelected = useEffectEvent(async () => {
        if (!selectedInstance || deletingId === selectedInstance.id) {
            setQr(null);

            return;
        }

        const statusData = await apiFetch<StatusResponse>(
            `/api/whatsapp-instances/${selectedInstance.id}/status`,
        );
        const qrData =
            statusData.instance.status === 'connected' ||
            statusData.instance.status === 'duplicate'
                ? null
                : await apiFetch<QrResponse>(
                      `/api/whatsapp-instances/${selectedInstance.id}/qr`,
                  );

        if (deletingId === statusData.instance.id) {
            return;
        }

        setSelectedInstance(statusData.instance);
        setInstanceList((current) =>
            current.map((instance) =>
                instance.id === statusData.instance.id
                    ? statusData.instance
                    : instance,
            ),
        );
        setQr(
            statusData.instance.status === 'connected'
                ? null
                : (qrData?.qr ?? null),
        );
    });

    useEffect(() => {
        setInstanceList(instances);
    }, [instances]);

    useEffect(() => {
        const next =
            instanceList.find((instance) => instance.id === selectedId) ??
            instanceList[0] ??
            null;
        setSelectedInstance(next);
    }, [instanceList, selectedId]);

    useEffect(() => {
        refreshSelected();

        const timer = window.setInterval(() => {
            refreshSelected();
        }, 10_000);

        return () => window.clearInterval(timer);
    }, [selectedInstance?.id]);

    async function createInstance(event: React.FormEvent<HTMLFormElement>) {
        event.preventDefault();
        setBusy(true);

        try {
            const data = await apiFetch<{ instance: WhatsappInstance }>(
                '/api/whatsapp-instances',
                {
                    method: 'POST',
                    body: JSON.stringify({ name }),
                },
            );

            setInstanceList((current) => [...current, data.instance]);
            setSelectedId(data.instance.id);
            setName('');
            toast.success('WhatsApp account added.');
        } catch (error) {
            toast.error(
                error instanceof Error
                    ? error.message
                    : 'Could not add WhatsApp account.',
            );
        } finally {
            setBusy(false);
        }
    }

    async function unlinkInstance() {
        if (!selectedInstance) {
            return;
        }

        setBusy(true);

        try {
            await apiFetch(
                `/api/whatsapp-instances/${selectedInstance.id}/logout`,
                {
                    method: 'POST',
                },
            );

            await refreshSelected();
            toast.success('WhatsApp disconnected.');
        } catch {
            toast.error('Could not disconnect WhatsApp.');
        } finally {
            setBusy(false);
        }
    }

    async function deleteInstance() {
        if (!selectedInstance) {
            return;
        }

        const instance = selectedInstance;
        const confirmed = window.confirm(
            `Delete “${instance.name}”? This will remove its WhatsApp account, customers, and chats.`,
        );

        if (!confirmed) {
            return;
        }

        setBusy(true);
        setDeletingId(instance.id);

        try {
            await apiFetch(`/api/whatsapp-instances/${instance.id}`, {
                method: 'DELETE',
            });

            const remaining = instanceList.filter(
                (item) => item.id !== instance.id,
            );
            const next = remaining[0] ?? null;

            setInstanceList(remaining);
            setSelectedId(next?.id ?? null);
            setSelectedInstance(next);
            setQr(null);
            toast.success('WhatsApp account deleted.');
        } catch {
            toast.error('Could not delete WhatsApp account.');
        } finally {
            setDeletingId(null);
            setBusy(false);
        }
    }

    const connectionError =
        typeof selectedInstance?.meta?.connection_error === 'string'
            ? selectedInstance.meta.connection_error
            : null;

    return (
        <>
            <Head title="WhatsApp Connections" />
            <div className="flex flex-1 flex-col gap-6 rounded-md p-4 md:p-6">
                <Heading
                    title="WhatsApp Setup"
                    description="Add your WhatsApp number, scan the QR code, and start receiving messages."
                />

                <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <WorkspaceModuleTabs className="flex-1" />
                    <Button
                        variant="outline"
                        asChild
                        className="w-full shrink-0 rounded-md border-amber-200 bg-amber-50/80 px-4 text-amber-700 shadow-sm transition-all hover:bg-amber-100/80 hover:shadow-md sm:w-auto"
                    >
                        <a
                            href="/whatsapp/prevent-ban"
                            className="flex items-center justify-center gap-2 font-medium"
                        >
                            <ShieldAlert className="h-4 w-4" />
                            Keep WhatsApp Safe
                        </a>
                    </Button>
                </div>

                <div className="grid gap-4 sm:gap-6 lg:grid-cols-[0.85fr_1.15fr]">
                    <Card className="rounded-md border border-border bg-card shadow-sm transition-all hover:shadow-md">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-foreground">
                                <Plus className="h-5 w-5 text-muted-foreground" />
                                Add WhatsApp number
                            </CardTitle>
                            <CardDescription>
                                Add the WhatsApp number you want to use.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-6">
                            <form
                                className="space-y-4"
                                onSubmit={createInstance}
                            >
                                <div className="grid gap-2">
                                    <Label htmlFor="instance-name">Name</Label>
                                    <Input
                                        id="instance-name"
                                        value={name}
                                        onChange={(event) =>
                                            setName(event.target.value)
                                        }
                                        placeholder="Sales primary"
                                        required
                                        className="border-border bg-white focus-visible:border-primary focus-visible:ring-primary/30"
                                    />
                                </div>
                                <Button
                                    type="submit"
                                    disabled={busy}
                                    className="w-full rounded-md bg-primary text-white shadow-md transition-all hover:bg-primary/90 hover:opacity-90 hover:shadow-lg sm:w-auto"
                                >
                                    Add number
                                </Button>
                            </form>

                            {features.planEnabled &&
                                auth.user?.role === 'user' && (
                                    <div className="rounded-md border border-border bg-card p-4 p-6 text-sm text-card-foreground shadow-sm">
                                        <div className="font-medium text-foreground">
                                            {currentPlan?.name ??
                                                'No plan assigned'}
                                        </div>
                                        <div className="mt-1.5 text-muted-foreground/90">
                                            {currentPlan
                                                ? `${currentPlan.whatsapp_session_limit} WhatsApp numbers included · ${currentPlanUsage?.customers_remaining ?? 0} customers left today · ${currentPlan.daily_ai_message_limit_per_customer === 0 ? 'unlimited AI replies' : `${currentPlan.daily_ai_message_limit_per_customer} AI replies/customer/day`}`
                                                : 'No package is active on this account.'}
                                        </div>
                                    </div>
                                )}

                            <div className="space-y-3">
                                <div className="text-sm font-medium text-foreground">
                                    Your WhatsApp numbers
                                </div>
                                {instanceList.length === 0 ? (
                                    <div className="flex flex-col items-center justify-center rounded-md border border-dashed border-border bg-muted/20 p-6 text-center sm:p-8">
                                        <LayoutGrid className="mb-3 h-8 w-8 text-muted-foreground/50" />
                                        <div className="text-sm font-medium text-foreground">
                                            No WhatsApp number added
                                        </div>
                                        <div className="mt-1 text-xs text-muted-foreground">
                                            Add a WhatsApp number to get
                                            started.
                                        </div>
                                    </div>
                                ) : (
                                    instanceList.map((instance) => (
                                        <a
                                            key={instance.id}
                                            href={`/whatsapp/connections?instance=${instance.id}`}
                                            className={`group flex items-center justify-between rounded-md border px-4 py-3 text-sm transition-all duration-300 hover:shadow-sm ${
                                                selectedId === instance.id
                                                    ? 'scale-[1.02] border-primary bg-primary text-primary-foreground shadow-md'
                                                    : 'border-border bg-white text-muted-foreground hover:border-primary/30 hover:bg-primary/5'
                                            }`}
                                            onClick={() =>
                                                setSelectedId(instance.id)
                                            }
                                        >
                                            <div className="flex min-w-0 items-center gap-3">
                                                <div
                                                    className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-full transition-colors ${selectedId === instance.id ? 'bg-white/20 text-white' : 'bg-muted/50 text-muted-foreground group-hover:bg-primary/10 group-hover:text-primary'}`}
                                                >
                                                    <Smartphone className="h-4 w-4" />
                                                </div>
                                                <span
                                                    className={`${selectedId === instance.id ? 'font-medium' : 'font-medium text-foreground'} truncate`}
                                                >
                                                    {instance.name}
                                                </span>
                                            </div>
                                            <div className="flex shrink-0 items-center gap-2 pl-2">
                                                {instance.status ===
                                                    'connected' && (
                                                    <div className="h-2 w-2 shrink-0 animate-pulse rounded-full bg-emerald-400 shadow-sm" />
                                                )}
                                                <span className="text-xs tracking-wide capitalize opacity-80">
                                                    {instance.status}
                                                </span>
                                            </div>
                                        </a>
                                    ))
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="flex flex-col rounded-md border border-border bg-card shadow-sm transition-all hover:shadow-md">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-foreground">
                                <Smartphone className="h-5 w-5 text-muted-foreground" />
                                {selectedInstance?.name ?? 'Select a number'}
                            </CardTitle>
                            <CardDescription>
                                See if this WhatsApp number is connected.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-6">
                            {!selectedInstance ? (
                                <div className="flex h-[250px] flex-col items-center justify-center rounded-md border border-dashed border-border bg-muted/20 p-6 text-center sm:h-[300px] sm:p-8">
                                    <QrCode className="mb-4 h-10 w-10 text-muted-foreground/40" />
                                    <div className="text-sm font-medium text-foreground">
                                        No number selected
                                    </div>
                                    <div className="mt-1 text-xs text-muted-foreground">
                                        Add or select a WhatsApp number to see
                                        details.
                                    </div>
                                </div>
                            ) : (
                                <>
                                    <div className="grid gap-4 md:grid-cols-3">
                                        <StatusStat
                                            label="Status"
                                            value={selectedInstance.status}
                                            type="blue"
                                        />
                                        <StatusStat
                                            label="Phone"
                                            value={
                                                selectedInstance.phone_number ??
                                                'Not linked'
                                            }
                                            type="purple"
                                        />
                                        <StatusStat
                                            label="Account"
                                            value={
                                                selectedInstance.session_name
                                            }
                                            type="green"
                                        />
                                    </div>

                                    {connectionError && (
                                        <div
                                            role="alert"
                                            className="rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950"
                                        >
                                            <div className="flex items-start gap-3">
                                                <ShieldAlert className="mt-0.5 h-5 w-5 shrink-0 text-amber-700" />
                                                <div>
                                                    <div className="font-semibold">
                                                        Number already in use
                                                    </div>
                                                    <p className="mt-1 text-amber-800">
                                                        {connectionError}
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    )}

                                    {selectedInstance.status === 'connected' ? (
                                        <div className="relative flex flex-col items-center justify-center overflow-hidden rounded-md border border-emerald-200 bg-emerald-50/50 p-6 text-center shadow-sm sm:p-8">
                                            <div className="relative mb-4 flex h-20 w-20 items-center justify-center rounded-full border border-emerald-100 bg-white shadow-sm">
                                                <CheckCircle2 className="h-10 w-10 text-emerald-500" />
                                            </div>
                                            <div className="relative text-xl font-medium text-emerald-900">
                                                Connected
                                            </div>
                                            <p className="relative mt-2 max-w-sm text-sm font-medium text-emerald-700/90">
                                                This WhatsApp number is ready to
                                                send and receive messages. QR is
                                                hidden after connection.
                                            </p>
                                        </div>
                                    ) : (
                                        <div className="relative flex flex-col items-center overflow-hidden rounded-md border border-border bg-muted/10 p-5 text-center sm:p-8">
                                            <div className="relative z-10 flex flex-col items-center">
                                                <div className="text-2xl font-medium text-foreground">
                                                    Scan QR code
                                                </div>
                                                <p className="mt-2 max-w-sm text-sm text-muted-foreground">
                                                    Open WhatsApp on your phone,
                                                    go to Linked Devices, and
                                                    scan this QR code.
                                                </p>
                                                <div className="mt-6 flex justify-center rounded-md bg-white p-3 shadow-xl ring-1 shadow-black/5 ring-black/5 transition-all sm:mt-8 sm:p-4">
                                                    {qr ? (
                                                        <img
                                                            src={qr}
                                                            alt="WhatsApp QR code"
                                                            className="h-48 w-48 animate-in rounded-[1rem] object-contain transition-opacity duration-500 fade-in sm:h-64 sm:w-64"
                                                        />
                                                    ) : (
                                                        <div className="flex h-48 w-48 flex-col items-center justify-center rounded-[1rem] border border-dashed border-border bg-muted/10 text-muted-foreground sm:h-64 sm:w-64">
                                                            <div className="relative mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-white shadow-sm">
                                                                <RefreshCcw className="h-5 w-5 animate-spin text-primary" />
                                                            </div>
                                                            <div className="text-sm font-medium text-foreground">
                                                                Loading QR
                                                                code...
                                                            </div>
                                                            <div className="mt-1 text-xs text-muted-foreground">
                                                                Please wait
                                                            </div>
                                                        </div>
                                                    )}
                                                </div>
                                            </div>
                                        </div>
                                    )}
                                    <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                                        {selectedInstance.status ===
                                            'connected' && (
                                            <Button
                                                variant="outline"
                                                onClick={unlinkInstance}
                                                disabled={busy}
                                            >
                                                <LogOut className="mr-2 h-4 w-4" />
                                                Disconnect WhatsApp
                                            </Button>
                                        )}
                                        <Button
                                            variant="destructive"
                                            onClick={deleteInstance}
                                            disabled={busy}
                                        >
                                            <Trash2 className="mr-2 h-4 w-4" />
                                            {deletingId === selectedInstance.id
                                                ? 'Deleting...'
                                                : 'Delete number'}
                                        </Button>
                                    </div>
                                </>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

function StatusStat({
    label,
    value,
    type = 'blue',
}: {
    label: string;
    value: string;
    type?: 'blue' | 'purple' | 'green' | 'pink';
}) {
    return (
        <div className={`flex flex-col justify-center p-4 stat-card-${type}`}>
            <div className="text-[0.65rem] font-medium tracking-wider text-muted-foreground uppercase opacity-80">
                {label}
            </div>
            <div className="mt-1 truncate text-sm font-medium text-foreground capitalize">
                {value}
            </div>
        </div>
    );
}
