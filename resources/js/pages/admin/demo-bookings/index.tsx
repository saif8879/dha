import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    Building2,
    CalendarCheck2,
    CalendarClock,
    CheckCircle2,
    Clock3,
    ExternalLink,
    Mail,
    Phone,
    RefreshCw,
    Search,
    Unplug,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { formatDateTime } from '@/lib/utils';

type Booking = {
    id: number;
    full_name: string;
    email: string;
    phone: string;
    business_name: string | null;
    business_type: string | null;
    team_size: string | null;
    primary_goal: string | null;
    message: string | null;
    preferred_date: string;
    preferred_time: string;
    scheduled_at: string;
    ends_at: string;
    status: 'pending' | 'confirmed' | 'completed';
    calendar_sync_status: string;
    calendar_owner: 'visitor' | 'organizer' | null;
    calendar_authorization_status: string;
    visitor_calendar_email: string | null;
    calendar_sync_error: string | null;
    google_calendar_event_url: string | null;
    is_today: boolean;
    allowed_action: 'confirm' | 'complete' | null;
    created_at: string;
};

type Page<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type CalendarConnection = {
    configured: boolean;
    missingConfiguration: string[];
    account: {
        name: string;
        email: string | null;
        status: string;
        connectedAt: string | null;
        lastError: string | null;
    } | null;
};

const statusStyles = {
    pending: 'border-amber-200 bg-amber-50 text-amber-700',
    confirmed: 'border-blue-200 bg-blue-50 text-blue-700',
    completed: 'border-emerald-200 bg-emerald-50 text-emerald-700',
};

const syncStyles: Record<string, string> = {
    synced: 'bg-emerald-50 text-emerald-700',
    error: 'bg-rose-50 text-rose-700',
    not_configured: 'bg-slate-100 text-slate-600',
};

export default function DemoBookings({
    bookings,
    filters,
    statuses,
    todayCount,
    calendar,
}: {
    bookings: Page<Booking>;
    filters: { search: string; status: string; period: string };
    statuses: string[];
    todayCount: number;
    calendar: CalendarConnection;
}) {
    const [search, setSearch] = useState(filters.search);

    const navigate = (next: Partial<typeof filters>) => {
        router.get(
            '/admin/demo-bookings',
            { ...filters, ...next, search: next.search ?? search },
            { preserveState: true, replace: true },
        );
    };

    const submitSearch = (event: FormEvent) => {
        event.preventDefault();
        navigate({ search });
    };

    const runAction = (booking: Booking) => {
        if (!booking.allowed_action) {
            return;
        }

        const label =
            booking.allowed_action === 'confirm' ? 'confirm' : 'complete';

        if (
            !window.confirm(
                `Are you sure you want to ${label} this demo booking?`,
            )
        ) {
            return;
        }

        router.post(
            `/admin/demo-bookings/${booking.id}/${booking.allowed_action}`,
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Demo Bookings" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <Heading
                        title="Demo Bookings"
                        description="Manage website demo requests, confirmations, reminders, and Google Calendar invitations."
                    />
                    {todayCount > 0 && (
                        <div className="inline-flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-amber-800">
                            <CalendarClock className="size-5" />
                            <span className="font-bold">
                                {todayCount} active demo
                                {todayCount === 1 ? '' : 's'} today
                            </span>
                        </div>
                    )}
                </div>

                <Card className="border-blue-200 bg-gradient-to-r from-blue-50 to-cyan-50 shadow-sm">
                    <CardContent className="flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between">
                        <div className="flex items-start gap-3">
                            <CalendarCheck2 className="mt-1 size-6 text-blue-600" />
                            <div>
                                <h2 className="font-bold text-slate-950">
                                    Google Calendar Organizer
                                </h2>
                                {calendar.account ? (
                                    <>
                                        <p className="mt-1 text-sm text-slate-600">
                                            Connected as {calendar.account.name}
                                            {calendar.account.email
                                                ? ` (${calendar.account.email})`
                                                : ''}
                                        </p>
                                        {calendar.account.lastError && (
                                            <p className="mt-2 flex items-center gap-2 text-sm font-semibold text-rose-700">
                                                <AlertTriangle className="size-4" />{' '}
                                                {calendar.account.lastError}
                                            </p>
                                        )}
                                    </>
                                ) : calendar.configured ? (
                                    <p className="mt-1 text-sm text-slate-600">
                                        Connect the Google account that will
                                        organize every website demo.
                                    </p>
                                ) : (
                                    <p className="mt-1 text-sm text-rose-700">
                                        Missing configuration:{' '}
                                        {calendar.missingConfiguration.join(
                                            ', ',
                                        )}
                                    </p>
                                )}
                            </div>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button asChild disabled={!calendar.configured}>
                                <a href="/admin/demo-bookings/google/connect">
                                    <CalendarCheck2 className="size-4" />
                                    {calendar.account
                                        ? 'Reconnect Google'
                                        : 'Connect Google'}
                                </a>
                            </Button>
                            {calendar.account && (
                                <Button
                                    variant="outline"
                                    onClick={() => {
                                        if (
                                            window.confirm(
                                                'Disconnect Google Calendar? Existing events will remain in Google Calendar.',
                                            )
                                        ) {
                                            router.delete(
                                                '/admin/demo-bookings/google',
                                            );
                                        }
                                    }}
                                >
                                    <Unplug className="size-4" /> Disconnect
                                </Button>
                            )}
                        </div>
                    </CardContent>
                </Card>

                <Card className="border-slate-200 bg-white shadow-sm">
                    <CardContent className="space-y-4 p-5">
                        <form
                            onSubmit={submitSearch}
                            className="flex flex-col gap-3 sm:flex-row"
                        >
                            <div className="relative flex-1">
                                <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                                <Input
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    placeholder="Search name, company, email, or phone"
                                    className="pl-9"
                                />
                            </div>
                            <Button type="submit">Search</Button>
                        </form>
                        <div className="flex flex-wrap gap-2">
                            {['all', 'today', 'upcoming', 'past'].map(
                                (period) => (
                                    <button
                                        key={period}
                                        type="button"
                                        onClick={() => navigate({ period })}
                                        className={`rounded-full border px-4 py-2 text-xs font-bold capitalize transition ${
                                            filters.period === period
                                                ? 'border-blue-600 bg-blue-600 text-white'
                                                : 'border-slate-200 bg-white text-slate-600 hover:border-blue-200'
                                        }`}
                                    >
                                        {period}
                                    </button>
                                ),
                            )}
                            <span className="mx-1 hidden h-9 w-px bg-slate-200 sm:block" />
                            {['', ...statuses].map((status) => (
                                <button
                                    key={status || 'all-statuses'}
                                    type="button"
                                    onClick={() => navigate({ status })}
                                    className={`rounded-full border px-4 py-2 text-xs font-bold capitalize transition ${
                                        filters.status === status
                                            ? 'border-slate-800 bg-slate-800 text-white'
                                            : 'border-slate-200 bg-white text-slate-600 hover:border-slate-400'
                                    }`}
                                >
                                    {status || 'All statuses'}
                                </button>
                            ))}
                        </div>
                    </CardContent>
                </Card>

                <div className="grid gap-4">
                    {bookings.data.map((booking) => (
                        <Card
                            key={booking.id}
                            className={
                                booking.is_today
                                    ? 'border-amber-300 bg-amber-50/40 shadow-sm ring-2 ring-amber-100'
                                    : 'border-slate-200 bg-white shadow-sm'
                            }
                        >
                            <CardContent className="p-5">
                                <div className="flex flex-col gap-5 xl:flex-row xl:items-start xl:justify-between">
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="text-lg font-bold text-slate-950">
                                                {booking.full_name}
                                            </h2>
                                            <span
                                                className={`rounded-full border px-3 py-1 text-xs font-bold capitalize ${statusStyles[booking.status]}`}
                                            >
                                                {booking.status}
                                            </span>
                                            <span
                                                className={`rounded-full px-3 py-1 text-xs font-bold ${syncStyles[booking.calendar_sync_status] ?? syncStyles.not_configured}`}
                                            >
                                                Calendar:{' '}
                                                {booking.calendar_sync_status.replace(
                                                    '_',
                                                    ' ',
                                                )}
                                            </span>
                                            <span className="rounded-full bg-violet-50 px-3 py-1 text-xs font-bold text-violet-700">
                                                {booking.calendar_owner ===
                                                'visitor'
                                                    ? `Visitor calendar${booking.visitor_calendar_email ? `: ${booking.visitor_calendar_email}` : ''}`
                                                    : booking.calendar_owner ===
                                                        'organizer'
                                                      ? 'Organizer invitation'
                                                      : `Permission: ${booking.calendar_authorization_status.replace('_', ' ')}`}
                                            </span>
                                            {booking.is_today && (
                                                <span className="rounded-full bg-amber-500 px-3 py-1 text-xs font-black text-white">
                                                    TODAY
                                                </span>
                                            )}
                                        </div>

                                        <div className="mt-4 grid gap-3 text-sm text-slate-600 sm:grid-cols-2 xl:grid-cols-3">
                                            <span className="flex items-center gap-2 font-semibold text-slate-900">
                                                <Clock3 className="size-4 text-blue-600" />
                                                {formatDateTime(
                                                    booking.scheduled_at,
                                                )}{' '}
                                                –{' '}
                                                {new Intl.DateTimeFormat(
                                                    'en-IN',
                                                    {
                                                        hour: '2-digit',
                                                        minute: '2-digit',
                                                        timeZone:
                                                            'Asia/Kolkata',
                                                    },
                                                ).format(
                                                    new Date(booking.ends_at),
                                                )}
                                            </span>
                                            <a
                                                href={`tel:${booking.phone}`}
                                                className="flex items-center gap-2 text-blue-700"
                                            >
                                                <Phone className="size-4" />{' '}
                                                {booking.phone}
                                            </a>
                                            <a
                                                href={`mailto:${booking.email}`}
                                                className="flex items-center gap-2 text-blue-700"
                                            >
                                                <Mail className="size-4" />{' '}
                                                {booking.email}
                                            </a>
                                            <span className="flex items-center gap-2">
                                                <Building2 className="size-4" />{' '}
                                                {booking.business_name ||
                                                    'No business provided'}
                                            </span>
                                            <span className="flex items-center gap-2">
                                                <Users className="size-4" />{' '}
                                                {booking.team_size ||
                                                    'Team size not provided'}
                                            </span>
                                            <span>
                                                Industry:{' '}
                                                {booking.business_type ||
                                                    'Not provided'}
                                            </span>
                                        </div>

                                        <div className="mt-4 grid gap-3 rounded-xl border border-slate-200 bg-white/80 p-4 text-sm">
                                            <p>
                                                <span className="font-bold text-slate-800">
                                                    Demo focus:
                                                </span>{' '}
                                                {booking.primary_goal ||
                                                    'Demo walkthrough'}
                                            </p>
                                            {booking.message && (
                                                <p>
                                                    <span className="font-bold text-slate-800">
                                                        Questions:
                                                    </span>{' '}
                                                    {booking.message}
                                                </p>
                                            )}
                                            {booking.calendar_sync_error && (
                                                <p className="text-rose-700">
                                                    <span className="font-bold">
                                                        Calendar error:
                                                    </span>{' '}
                                                    {
                                                        booking.calendar_sync_error
                                                    }
                                                </p>
                                            )}
                                        </div>
                                    </div>

                                    <div className="flex shrink-0 flex-wrap gap-2 xl:max-w-52 xl:flex-col">
                                        {booking.allowed_action && (
                                            <Button
                                                onClick={() =>
                                                    runAction(booking)
                                                }
                                            >
                                                <CheckCircle2 className="size-4" />
                                                {booking.allowed_action ===
                                                'confirm'
                                                    ? 'Confirm Booking'
                                                    : 'Mark Complete'}
                                            </Button>
                                        )}
                                        {booking.google_calendar_event_url && (
                                            <Button variant="outline" asChild>
                                                <a
                                                    href={
                                                        booking.google_calendar_event_url
                                                    }
                                                    target="_blank"
                                                    rel="noreferrer"
                                                >
                                                    <ExternalLink className="size-4" />{' '}
                                                    Open Event
                                                </a>
                                            </Button>
                                        )}
                                        {booking.status !== 'completed' &&
                                            booking.calendar_authorization_status !==
                                                'pending' &&
                                            booking.calendar_sync_status !==
                                                'synced' && (
                                                <Button
                                                    variant="outline"
                                                    onClick={() =>
                                                        router.post(
                                                            `/admin/demo-bookings/${booking.id}/calendar-retry`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    <RefreshCw className="size-4" />{' '}
                                                    Retry Calendar
                                                </Button>
                                            )}
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    ))}

                    {bookings.data.length === 0 && (
                        <Card className="border-dashed border-slate-300 bg-white">
                            <CardContent className="p-12 text-center text-sm text-slate-500">
                                No demo bookings match these filters.
                            </CardContent>
                        </Card>
                    )}
                </div>

                {bookings.last_page > 1 && (
                    <div className="flex items-center justify-between">
                        <span className="text-sm text-slate-500">
                            Page {bookings.current_page} of {bookings.last_page}
                        </span>
                        <div className="flex gap-2">
                            {bookings.prev_page_url && (
                                <Button variant="outline" asChild>
                                    <Link href={bookings.prev_page_url}>
                                        Previous
                                    </Link>
                                </Button>
                            )}
                            {bookings.next_page_url && (
                                <Button variant="outline" asChild>
                                    <Link href={bookings.next_page_url}>
                                        Next
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}
