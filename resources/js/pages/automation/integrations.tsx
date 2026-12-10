import { Head, router } from '@inertiajs/react';
import {
    CalendarOff,
    CalendarSync,
    Plus,
    PlusCircle,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { apiFetch } from '@/lib/api';
import type { AppointmentSetting, IntegrationAccount } from '@/types';

type Props = {
    integrationAccounts: IntegrationAccount[];
    appointmentSettings: AppointmentSetting;
    paymentGateways: Array<{
        key: 'razorpay' | 'cashfree' | 'stripe' | 'paypal';
    }>;
};

const dayLabels: Record<string, string> = {
    mon: 'Monday',
    tue: 'Tuesday',
    wed: 'Wednesday',
    thu: 'Thursday',
    fri: 'Friday',
    sat: 'Saturday',
    sun: 'Sunday',
};

export default function IntegrationsPage({
    integrationAccounts,
    appointmentSettings,
    paymentGateways,
}: Props) {
    const [provider, setProvider] =
        useState<IntegrationAccount['provider']>('google');
    const [name, setName] = useState('Google Calendar');
    const [settings, setSettings] = useState(appointmentSettings);
    const [offDate, setOffDate] = useState('');
    const [offLabel, setOffLabel] = useState('');
    const [busy, setBusy] = useState(false);

    const createAccount = async () => {
        if (!name.trim()) {
            return;
        }

        setBusy(true);

        try {
            await apiFetch('/api/integration-accounts', {
                method: 'POST',
                body: JSON.stringify({ provider, name: name.trim() }),
            });
            toast.success('Integration added.');
            router.reload({ only: ['integrationAccounts'] });
        } catch {
            toast.error('Failed to add the integration account.');
        } finally {
            setBusy(false);
        }
    };

    const saveSettings = async () => {
        setBusy(true);

        try {
            const response = await apiFetch<AppointmentSetting>(
                '/api/appointment-settings',
                {
                    method: 'PUT',
                    body: JSON.stringify(settings),
                },
            );
            setSettings(response);
            toast.success('Booking schedule saved.');
        } catch {
            toast.error('Failed to save the booking schedule.');
        } finally {
            setBusy(false);
        }
    };

    const toggleDay = (day: string) => {
        setSettings((current) => {
            const exists = current.availability.some(
                (entry) => entry.day === day,
            );

            return {
                ...current,
                availability: exists
                    ? current.availability.filter((entry) => entry.day !== day)
                    : [
                          ...current.availability,
                          { day, windows: [{ start: '10:00', end: '18:00' }] },
                      ],
            };
        });
    };

    const updateWindow = (
        day: string,
        index: number,
        field: 'start' | 'end',
        value: string,
    ) => {
        setSettings((current) => ({
            ...current,
            availability: current.availability.map((entry) =>
                entry.day === day
                    ? {
                          ...entry,
                          windows: entry.windows.map((window, windowIndex) =>
                              windowIndex === index
                                  ? { ...window, [field]: value }
                                  : window,
                          ),
                      }
                    : entry,
            ),
        }));
    };

    const addWindow = (day: string) => {
        setSettings((current) => ({
            ...current,
            availability: current.availability.map((entry) =>
                entry.day === day
                    ? {
                          ...entry,
                          windows: [
                              ...entry.windows,
                              { start: '10:00', end: '18:00' },
                          ],
                      }
                    : entry,
            ),
        }));
    };

    const removeWindow = (day: string, index: number) => {
        setSettings((current) => ({
            ...current,
            availability: current.availability.map((entry) =>
                entry.day === day
                    ? {
                          ...entry,
                          windows: entry.windows.filter(
                              (_, windowIndex) => windowIndex !== index,
                          ),
                      }
                    : entry,
            ),
        }));
    };

    const addOffDay = () => {
        if (!offDate || settings.off_days.some((day) => day.date === offDate)) {
            return;
        }

        setSettings((current) => ({
            ...current,
            off_days: [
                ...current.off_days,
                { date: offDate, label: offLabel.trim() || null },
            ],
        }));
        setOffDate('');
        setOffLabel('');
    };

    return (
        <>
            <Head title="Booking Schedule" />
            <div className="flex flex-1 flex-col gap-6 rounded-md p-4 md:p-6">
                <Heading
                    title="Booking schedule"
                    description="Control WhatsApp appointment hours, advance notice, and off days."
                />

                <Card>
                    <CardHeader>
                        <CardTitle>Business availability</CardTitle>
                        <CardDescription>
                            These hours apply to every service. Duration and
                            capacity are configured in the service catalog.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-5">
                        <div className="grid gap-4 lg:grid-cols-3">
                            <div>
                                <label className="mb-1.5 block text-sm font-medium">
                                    Timezone
                                </label>
                                <Input
                                    value={settings.timezone}
                                    onChange={(event) =>
                                        setSettings((current) => ({
                                            ...current,
                                            timezone: event.target.value,
                                        }))
                                    }
                                />
                            </div>
                            <div>
                                <label className="mb-1.5 block text-sm font-medium">
                                    Advance notice (minutes)
                                </label>
                                <Input
                                    type="number"
                                    min="0"
                                    max="10080"
                                    value={settings.notice_minutes}
                                    onChange={(event) =>
                                        setSettings((current) => ({
                                            ...current,
                                            notice_minutes: Number(
                                                event.target.value,
                                            ),
                                        }))
                                    }
                                />
                            </div>
                            <div>
                                <label className="mb-1.5 block text-sm font-medium">
                                    Booking payment provider
                                </label>
                                <select
                                    value={
                                        settings.booking_payment_provider ?? ''
                                    }
                                    onChange={(event) =>
                                        setSettings((current) => ({
                                            ...current,
                                            booking_payment_provider: (event
                                                .target.value ||
                                                null) as AppointmentSetting['booking_payment_provider'],
                                        }))
                                    }
                                    className="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                >
                                    <option value="">
                                        Do not send payment links
                                    </option>
                                    {paymentGateways.map((gateway) => (
                                        <option
                                            key={gateway.key}
                                            value={gateway.key}
                                        >
                                            {gateway.key
                                                .charAt(0)
                                                .toUpperCase() +
                                                gateway.key.slice(1)}
                                        </option>
                                    ))}
                                </select>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Only configured payment-link providers are
                                    available.
                                </p>
                            </div>
                        </div>

                        <div className="space-y-3">
                            {Object.entries(dayLabels).map(([day, label]) => {
                                const entry = settings.availability.find(
                                    (candidate) => candidate.day === day,
                                );

                                return (
                                    <div
                                        key={day}
                                        className="rounded-md border p-3"
                                    >
                                        <div className="flex items-center justify-between gap-3">
                                            <label className="flex items-center gap-2 text-sm font-medium">
                                                <input
                                                    type="checkbox"
                                                    checked={Boolean(entry)}
                                                    onChange={() =>
                                                        toggleDay(day)
                                                    }
                                                />
                                                {label}
                                            </label>
                                            {entry && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        addWindow(day)
                                                    }
                                                >
                                                    <Plus className="mr-1 h-3.5 w-3.5" />{' '}
                                                    Add hours
                                                </Button>
                                            )}
                                        </div>
                                        {entry && (
                                            <div className="mt-3 space-y-2">
                                                {entry.windows.map(
                                                    (window, index) => (
                                                        <div
                                                            key={`${day}-${index}`}
                                                            className="flex items-center gap-2"
                                                        >
                                                            <Input
                                                                type="time"
                                                                value={
                                                                    window.start
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    updateWindow(
                                                                        day,
                                                                        index,
                                                                        'start',
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                            <span className="text-sm text-muted-foreground">
                                                                to
                                                            </span>
                                                            <Input
                                                                type="time"
                                                                value={
                                                                    window.end
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    updateWindow(
                                                                        day,
                                                                        index,
                                                                        'end',
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                            {entry.windows
                                                                .length > 1 && (
                                                                <Button
                                                                    type="button"
                                                                    size="icon"
                                                                    variant="ghost"
                                                                    onClick={() =>
                                                                        removeWindow(
                                                                            day,
                                                                            index,
                                                                        )
                                                                    }
                                                                >
                                                                    <Trash2 className="h-4 w-4" />
                                                                </Button>
                                                            )}
                                                        </div>
                                                    ),
                                                )}
                                            </div>
                                        )}
                                    </div>
                                );
                            })}
                        </div>

                        <div className="rounded-md border p-4">
                            <div className="mb-3 flex items-center gap-2 font-medium">
                                <CalendarOff className="h-4 w-4" /> Off days
                            </div>
                            <div className="grid gap-2 sm:grid-cols-[180px_1fr_auto]">
                                <Input
                                    type="date"
                                    value={offDate}
                                    onChange={(event) =>
                                        setOffDate(event.target.value)
                                    }
                                />
                                <Input
                                    value={offLabel}
                                    onChange={(event) =>
                                        setOffLabel(event.target.value)
                                    }
                                    placeholder="Optional label, e.g. Holiday"
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={addOffDay}
                                >
                                    Add
                                </Button>
                            </div>
                            <div className="mt-3 space-y-2">
                                {settings.off_days.map((day) => (
                                    <div
                                        key={day.date}
                                        className="flex items-center justify-between rounded-md bg-muted/50 px-3 py-2 text-sm"
                                    >
                                        <span>
                                            {day.date}
                                            {day.label
                                                ? ` — ${day.label}`
                                                : ''}
                                        </span>
                                        <Button
                                            type="button"
                                            size="icon"
                                            variant="ghost"
                                            onClick={() =>
                                                setSettings((current) => ({
                                                    ...current,
                                                    off_days:
                                                        current.off_days.filter(
                                                            (candidate) =>
                                                                candidate.date !==
                                                                day.date,
                                                        ),
                                                }))
                                            }
                                        >
                                            <Trash2 className="h-4 w-4" />
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <Button onClick={saveSettings} disabled={busy}>
                            Save booking schedule
                        </Button>
                    </CardContent>
                </Card>

                <div className="grid gap-6 xl:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <PlusCircle className="h-5 w-5" /> Add calendar
                                provider
                            </CardTitle>
                            <CardDescription>
                                Optional provider record used when appointments
                                are synchronized.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <select
                                value={provider}
                                onChange={(event) => {
                                    const next = event.target
                                        .value as IntegrationAccount['provider'];
                                    setProvider(next);
                                    setName(
                                        `${next.charAt(0).toUpperCase()}${next.slice(1)} Calendar`,
                                    );
                                }}
                                className="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            >
                                <option value="google">Google</option>
                                <option value="outlook">Outlook</option>
                                <option value="apple">Apple</option>
                                <option value="internal">Internal</option>
                            </select>
                            <Input
                                value={name}
                                onChange={(event) =>
                                    setName(event.target.value)
                                }
                            />
                            <Button
                                onClick={createAccount}
                                disabled={busy}
                                className="w-full"
                            >
                                Add provider
                            </Button>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <CalendarSync className="h-5 w-5" /> Calendar
                                records
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {integrationAccounts.length === 0 ? (
                                <div className="text-sm text-muted-foreground">
                                    No external calendar accounts added.
                                </div>
                            ) : (
                                integrationAccounts.map((account) => (
                                    <div
                                        key={account.id}
                                        className="rounded-md border p-4"
                                    >
                                        <div className="font-medium">
                                            {account.name}
                                        </div>
                                        <div className="text-xs text-muted-foreground capitalize">
                                            {account.provider} —{' '}
                                            {account.status}
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
