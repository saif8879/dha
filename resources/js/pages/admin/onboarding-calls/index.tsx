import { Head, Link, router } from '@inertiajs/react';
import { Building2, CalendarDays, Mail, Phone, Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { formatDateTime } from '@/lib/utils';

type CallRequest = {
    id: number;
    phone: string;
    status: string;
    created_at: string;
    status_updated_at: string | null;
    contacted_at: string | null;
    contacted_response: 'positive' | 'negative' | null;
    completed_at: string | null;
    completed_response: 'positive' | 'negative' | null;
    cancelled_at: string | null;
    cancelled_response: 'positive' | 'negative' | null;
    user: {
        id: number;
        name: string;
        email: string;
        business_name: string | null;
    };
};

type Page<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const statusStyles: Record<string, string> = {
    pending: 'border-amber-200 bg-amber-50 text-amber-700',
    contacted: 'border-blue-200 bg-blue-50 text-blue-700',
    completed: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    cancelled: 'border-red-200 bg-red-50 text-red-700',
};

function CallRequestCard({
    request,
    statuses,
    onUpdate,
}: {
    request: CallRequest;
    statuses: string[];
    onUpdate: (id: number, status: string, responseStatus?: string) => void;
}) {
    const savedResponse =
        request.status === 'contacted'
            ? request.contacted_response
            : request.status === 'completed'
              ? request.completed_response
              : request.status === 'cancelled'
                ? request.cancelled_response
                : null;
    const [responseStatus, setResponseStatus] = useState(savedResponse ?? '');

    const milestones = [
        {
            label: 'Requested',
            date: request.created_at,
            response: null,
            className: 'border-indigo-200 bg-indigo-50/70',
        },
        {
            label: 'Contacted',
            date: request.contacted_at,
            response: request.contacted_response,
            className: 'border-blue-200 bg-blue-50/70',
        },
        {
            label: 'Completed',
            date: request.completed_at,
            response: request.completed_response,
            className: 'border-emerald-200 bg-emerald-50/70',
        },
        {
            label: 'Cancelled',
            date: request.cancelled_at,
            response: request.cancelled_response,
            className: 'border-rose-200 bg-rose-50/70',
        },
    ];

    const changeStatus = (status: string) => {
        if (status !== 'pending' && !responseStatus) {
            window.alert('Please select Positive or Negative response first.');

            return;
        }

        onUpdate(request.id, status, responseStatus || undefined);
    };

    const changeResponse = (response: string) => {
        setResponseStatus(response);

        if (request.status !== 'pending' && response) {
            onUpdate(request.id, request.status, response);
        }
    };

    return (
        <Card className="border-slate-200 bg-white shadow-sm">
            <CardContent className="grid gap-5 p-5 xl:grid-cols-[260px_minmax(0,1fr)_180px] xl:items-center">
                <div>
                    <div className="flex flex-wrap items-center gap-3">
                        <h2 className="text-lg font-bold text-slate-950">
                            {request.user.name}
                        </h2>
                        <span
                            className={`rounded-full border px-3 py-1 text-xs font-bold capitalize ${statusStyles[request.status]}`}
                        >
                            {request.status}
                        </span>
                    </div>
                    <div className="mt-3 grid gap-2 text-sm text-slate-600">
                        <a
                            href={`tel:${request.phone}`}
                            className="flex items-center gap-2 font-semibold text-indigo-700"
                        >
                            <Phone className="size-4" />
                            {request.phone}
                        </a>
                        <span className="flex items-center gap-2">
                            <Building2 className="size-4" />
                            {request.user.business_name || 'No organization'}
                        </span>
                        <a
                            href={`mailto:${request.user.email}`}
                            className="flex items-center gap-2 break-all"
                        >
                            <Mail className="size-4 shrink-0" />
                            {request.user.email}
                        </a>
                        <span className="text-xs text-slate-500">
                            Requested {formatDateTime(request.created_at)}
                        </span>
                    </div>
                </div>

                <div className="grid gap-3 sm:grid-cols-2 2xl:grid-cols-4">
                    {milestones.map((milestone) => (
                        <div
                            key={milestone.label}
                            className={`min-h-28 rounded-xl border p-3 ${milestone.className}`}
                        >
                            <p className="text-xs font-bold tracking-wide text-slate-600 uppercase">
                                {milestone.label}
                            </p>
                            {milestone.date && (
                                <p className="mt-2 text-xs font-semibold text-slate-800">
                                    {formatDateTime(milestone.date)}
                                </p>
                            )}
                            {milestone.response && (
                                <p
                                    className={`mt-2 text-xs font-bold capitalize ${milestone.response === 'positive' ? 'text-emerald-700' : 'text-rose-700'}`}
                                >
                                    Response: {milestone.response}
                                </p>
                            )}
                        </div>
                    ))}
                </div>

                <div className="grid gap-4">
                    <label className="grid gap-2 text-xs font-bold text-slate-500 uppercase">
                        Update status
                        <select
                            value={request.status}
                            onChange={(event) =>
                                changeStatus(event.target.value)
                            }
                            className="h-10 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-800 capitalize"
                        >
                            {statuses.map((status) => (
                                <option key={status} value={status}>
                                    {status}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="grid gap-2 text-xs font-bold text-slate-500 uppercase">
                        Response status
                        <select
                            value={responseStatus}
                            onChange={(event) =>
                                changeResponse(event.target.value)
                            }
                            className="h-10 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-800"
                        >
                            <option value="">Select response</option>
                            <option value="positive">Positive</option>
                            <option value="negative">Negative</option>
                        </select>
                    </label>
                </div>
            </CardContent>
        </Card>
    );
}

export default function OnboardingCalls({
    requests,
    stats,
    filters,
    statuses,
}: {
    requests: Page<CallRequest>;
    stats: {
        total: number;
        pending: number;
        contacted: number;
        completed: number;
        cancelled: number;
    };
    filters: { status: string; search: string; date: string };
    statuses: string[];
}) {
    const [search, setSearch] = useState(filters.search);
    const [date, setDate] = useState(filters.date);
    const [selectedStatus, setSelectedStatus] = useState(filters.status);
    const searchTimer = useRef<ReturnType<typeof setTimeout> | null>(null);

    const clearSearchTimer = () => {
        if (searchTimer.current) {
            clearTimeout(searchTimer.current);
            searchTimer.current = null;
        }
    };

    const visitFilters = (
        nextSearch: string,
        nextStatus: string,
        nextDate: string,
    ) => {
        router.get(
            '/admin/onboarding-calls',
            {
                search: nextSearch.trim() || undefined,
                status: nextStatus || undefined,
                date: nextDate || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    useEffect(() => () => clearSearchTimer(), []);

    const filter = (event: FormEvent) => {
        event.preventDefault();
        clearSearchTimer();
        visitFilters(search, selectedStatus, date);
    };

    const updateSearch = (value: string) => {
        setSearch(value);
        clearSearchTimer();
        searchTimer.current = setTimeout(
            () => visitFilters(value, selectedStatus, date),
            300,
        );
    };

    const updateDate = (value: string) => {
        setDate(value);
        clearSearchTimer();
        visitFilters(search, selectedStatus, value);
    };

    const chooseStatus = (status: string) => {
        setSelectedStatus(status);
        clearSearchTimer();
        visitFilters(search, status, date);
    };

    const updateStatus = (
        id: number,
        status: string,
        responseStatus?: string,
    ) => {
        router.patch(
            `/admin/onboarding-calls/${id}`,
            { status, response_status: responseStatus || undefined },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Registration callbacks" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Registration callbacks"
                    description="Follow up with customers who requested a call while completing registration."
                />

                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                    {[
                        {
                            label: 'All requests',
                            value: stats.total,
                            status: '',
                            className: 'border-indigo-200 bg-indigo-50',
                        },
                        {
                            label: 'Pending users',
                            value: stats.pending,
                            status: 'pending',
                            className: 'border-amber-200 bg-amber-50',
                        },
                        {
                            label: 'Contacted users',
                            value: stats.contacted,
                            status: 'contacted',
                            className: 'border-blue-200 bg-blue-50',
                        },
                        {
                            label: 'Completed users',
                            value: stats.completed,
                            status: 'completed',
                            className: 'border-emerald-200 bg-emerald-50',
                        },
                        {
                            label: 'Cancelled users',
                            value: stats.cancelled,
                            status: 'cancelled',
                            className: 'border-rose-200 bg-rose-50',
                        },
                    ].map((item) => (
                        <button
                            key={item.label}
                            type="button"
                            onClick={() => chooseStatus(item.status)}
                            className={`rounded-2xl border p-4 text-left shadow-sm transition hover:-translate-y-0.5 hover:shadow-md ${item.className} ${
                                selectedStatus === item.status
                                    ? 'ring-2 ring-indigo-500 ring-offset-2'
                                    : ''
                            }`}
                        >
                            <p className="text-2xl font-bold text-slate-950">
                                {item.value}
                            </p>
                            <p className="mt-1 text-xs font-semibold text-slate-600">
                                {item.label}
                            </p>
                        </button>
                    ))}
                </div>

                <Card className="border-slate-200 bg-white shadow-sm">
                    <CardContent className="space-y-4 p-5">
                        <form
                            onSubmit={filter}
                            className="flex flex-col gap-3 lg:flex-row"
                        >
                            <label className="grid flex-1 gap-1.5">
                                <span className="text-xs font-semibold text-slate-600">
                                    Search requests
                                </span>
                                <span className="relative">
                                    <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                                    <Input
                                        value={search}
                                        onChange={(event) =>
                                            updateSearch(event.target.value)
                                        }
                                        placeholder="Search name, company, or email"
                                        className="pl-9"
                                    />
                                </span>
                            </label>
                            <label className="grid gap-1.5">
                                <span className="text-xs font-semibold text-slate-600">
                                    Request date
                                </span>
                                <span className="relative">
                                    <CalendarDays className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                                    <Input
                                        type="date"
                                        value={date}
                                        onChange={(event) =>
                                            updateDate(event.target.value)
                                        }
                                        className="pl-9 lg:w-48"
                                    />
                                </span>
                            </label>
                            <Button type="submit" className="lg:self-end">
                                Search
                            </Button>
                        </form>
                        <div className="flex flex-wrap gap-2">
                            {['', ...statuses].map((status) => (
                                <button
                                    key={status || 'all'}
                                    type="button"
                                    onClick={() => chooseStatus(status)}
                                    className={`rounded-full border px-4 py-2 text-xs font-bold capitalize transition ${
                                        selectedStatus === status
                                            ? 'border-indigo-600 bg-indigo-600 text-white'
                                            : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-200'
                                    }`}
                                >
                                    {status || 'All requests'}
                                </button>
                            ))}
                        </div>
                    </CardContent>
                </Card>

                <div className="grid gap-4">
                    {requests.data.map((request) => (
                        <CallRequestCard
                            key={request.id}
                            request={request}
                            statuses={statuses}
                            onUpdate={updateStatus}
                        />
                    ))}

                    {requests.data.length === 0 && (
                        <Card className="border-dashed border-slate-300 bg-white">
                            <CardContent className="p-12 text-center text-sm text-slate-500">
                                No callback requests match these filters.
                            </CardContent>
                        </Card>
                    )}
                </div>

                {requests.last_page > 1 && (
                    <div className="flex items-center justify-between">
                        <span className="text-sm text-slate-500">
                            Page {requests.current_page} of {requests.last_page}
                        </span>
                        <div className="flex gap-2">
                            {requests.prev_page_url && (
                                <Button variant="outline" asChild>
                                    <Link href={requests.prev_page_url}>
                                        Previous
                                    </Link>
                                </Button>
                            )}
                            {requests.next_page_url && (
                                <Button variant="outline" asChild>
                                    <Link href={requests.next_page_url}>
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
