import { Head } from '@inertiajs/react';
import {
    CalendarCheck2,
    CalendarDays,
    CalendarX2,
    CheckCircle2,
    Clock3,
    ExternalLink,
    Search,
    UserRound,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { APP_TIME_ZONE, formatDateTime } from '@/lib/utils';

type AppointmentRow = {
    id: number;
    conversation_id: number;
    title: string;
    description: string | null;
    status: 'confirmed' | 'cancelled' | 'completed';
    booked_via: string;
    provider: string;
    timezone: string;
    starts_at: string | null;
    ends_at: string | null;
    cancelled_reason: string | null;
    customer: {
        id: number;
        name: string | null;
        phone_number: string;
    };
    catalog_item: { id: number; title: string } | null;
    whatsapp_instance: { id: number; name: string } | null;
    integration_account: {
        id: number;
        name: string;
        provider: string;
    } | null;
    payment_request: {
        id: number;
        status: string;
        amount: string;
        currency: string;
    } | null;
};

type Props = {
    appointments: AppointmentRow[];
    currentTime: string;
};

const statusStyles: Record<AppointmentRow['status'], string> = {
    confirmed: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    completed: 'border-blue-200 bg-blue-50 text-blue-700',
    cancelled: 'border-red-200 bg-red-50 text-red-700',
};

function formatDate(value: string | null) {
    return formatDateTime(value, 'Not scheduled');
}

function formatSource(value: string) {
    return value
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

export default function AppointmentIndex({ appointments, currentTime }: Props) {
    const [search, setSearch] = useState('');
    const [status, setStatus] = useState('all');
    const [timing, setTiming] = useState('all');
    const now = new Date(currentTime).getTime();

    const filtered = useMemo(() => {
        const needle = search.trim().toLowerCase();

        return appointments.filter((appointment) => {
            const startsAt = appointment.starts_at
                ? new Date(appointment.starts_at).getTime()
                : null;
            const text = [
                appointment.title,
                appointment.customer.name,
                appointment.customer.phone_number,
                appointment.catalog_item?.title,
                appointment.whatsapp_instance?.name,
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            const matchesTiming =
                timing === 'all' ||
                (timing === 'upcoming' &&
                    appointment.status === 'confirmed' &&
                    startsAt !== null &&
                    startsAt >= now) ||
                (timing === 'past' && startsAt !== null && startsAt < now);

            return (
                (!needle || text.includes(needle)) &&
                (status === 'all' || appointment.status === status) &&
                matchesTiming
            );
        });
    }, [appointments, now, search, status, timing]);

    const stats = {
        all: appointments.length,
        upcoming: appointments.filter(
            (appointment) =>
                appointment.status === 'confirmed' &&
                appointment.starts_at !== null &&
                new Date(appointment.starts_at).getTime() >= now,
        ).length,
        completed: appointments.filter(
            (appointment) => appointment.status === 'completed',
        ).length,
        cancelled: appointments.filter(
            (appointment) => appointment.status === 'cancelled',
        ).length,
    };

    return (
        <>
            <Head title="Appointments" />
            <div className="flex flex-1 flex-col gap-6 rounded-md p-4 md:p-6">
                <Heading
                    title="Appointments"
                    description="View every customer appointment across your WhatsApp instances and calendars."
                />

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <SummaryCard
                        icon={CalendarDays}
                        label="All appointments"
                        value={stats.all}
                    />
                    <SummaryCard
                        icon={Clock3}
                        label="Upcoming"
                        value={stats.upcoming}
                    />
                    <SummaryCard
                        icon={CheckCircle2}
                        label="Completed"
                        value={stats.completed}
                    />
                    <SummaryCard
                        icon={CalendarX2}
                        label="Cancelled"
                        value={stats.cancelled}
                    />
                </div>

                <Card>
                    <CardHeader className="gap-4">
                        <div>
                            <CardTitle>Appointment list</CardTitle>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Showing {filtered.length} of{' '}
                                {appointments.length} appointments
                            </p>
                        </div>
                        <div className="grid gap-3 md:grid-cols-[minmax(0,1fr)_180px_180px]">
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    placeholder="Search customer, service, phone, or instance"
                                    className="pl-9"
                                />
                            </div>
                            <select
                                value={status}
                                onChange={(event) =>
                                    setStatus(event.target.value)
                                }
                                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                                aria-label="Filter by status"
                            >
                                <option value="all">All statuses</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                            <select
                                value={timing}
                                onChange={(event) =>
                                    setTiming(event.target.value)
                                }
                                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                                aria-label="Filter by schedule"
                            >
                                <option value="all">All dates</option>
                                <option value="upcoming">Upcoming</option>
                                <option value="past">Past</option>
                            </select>
                        </div>
                    </CardHeader>
                    <CardContent>
                        {filtered.length === 0 ? (
                            <div className="flex min-h-64 flex-col items-center justify-center rounded-md border border-dashed p-8 text-center">
                                <CalendarCheck2 className="mb-3 h-10 w-10 text-muted-foreground/50" />
                                <p className="font-medium">
                                    No appointments found
                                </p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {appointments.length === 0
                                        ? 'Appointments booked through WhatsApp will appear here.'
                                        : 'Try changing the search or filters.'}
                                </p>
                            </div>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Customer</TableHead>
                                        <TableHead>Appointment</TableHead>
                                        <TableHead>Date and time</TableHead>
                                        <TableHead>Source</TableHead>
                                        <TableHead>Payment</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead className="text-right">
                                            Chat
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {filtered.map((appointment) => (
                                        <TableRow key={appointment.id}>
                                            <TableCell>
                                                <div className="flex items-center gap-3">
                                                    <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                                        <UserRound className="h-4 w-4" />
                                                    </div>
                                                    <div>
                                                        <div className="font-medium text-foreground">
                                                            {appointment
                                                                .customer
                                                                .name ||
                                                                'Unnamed customer'}
                                                        </div>
                                                        <div className="text-xs text-muted-foreground">
                                                            {
                                                                appointment
                                                                    .customer
                                                                    .phone_number
                                                            }
                                                        </div>
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="max-w-56">
                                                    <div className="truncate font-medium">
                                                        {appointment.title}
                                                    </div>
                                                    <div className="truncate text-xs text-muted-foreground">
                                                        {appointment
                                                            .whatsapp_instance
                                                            ?.name ||
                                                            appointment
                                                                .integration_account
                                                                ?.name ||
                                                            'Internal calendar'}
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="font-medium">
                                                    {formatDate(
                                                        appointment.starts_at,
                                                    )}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {APP_TIME_ZONE}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                {formatSource(
                                                    appointment.booked_via,
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                {appointment.payment_request ? (
                                                    <div>
                                                        <div className="font-medium">
                                                            {
                                                                appointment
                                                                    .payment_request
                                                                    .currency
                                                            }{' '}
                                                            {
                                                                appointment
                                                                    .payment_request
                                                                    .amount
                                                            }
                                                        </div>
                                                        <div className="text-xs text-muted-foreground capitalize">
                                                            {
                                                                appointment
                                                                    .payment_request
                                                                    .status
                                                            }
                                                        </div>
                                                    </div>
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <Badge
                                                    variant="outline"
                                                    className={
                                                        statusStyles[
                                                            appointment.status
                                                        ]
                                                    }
                                                >
                                                    {formatSource(
                                                        appointment.status,
                                                    )}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <a
                                                    href={`/customers/${appointment.conversation_id}`}
                                                    className="inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline"
                                                >
                                                    Open
                                                    <ExternalLink className="h-3.5 w-3.5" />
                                                </a>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function SummaryCard({
    icon: Icon,
    label,
    value,
}: {
    icon: typeof CalendarDays;
    label: string;
    value: number;
}) {
    return (
        <Card>
            <CardContent className="flex items-center gap-4 p-5">
                <div className="flex h-11 w-11 items-center justify-center rounded-md bg-primary/10 text-primary">
                    <Icon className="h-5 w-5" />
                </div>
                <div>
                    <div className="text-2xl font-medium">{value}</div>
                    <div className="text-sm text-muted-foreground">{label}</div>
                </div>
            </CardContent>
        </Card>
    );
}
