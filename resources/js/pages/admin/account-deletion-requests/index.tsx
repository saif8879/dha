import { Head, Link, router } from '@inertiajs/react';
import {
    Building2,
    CheckCircle2,
    Mail,
    Phone,
    Search,
    UserRoundX,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { formatDateTime } from '@/lib/utils';

type DeletionRequest = {
    id: number;
    name: string;
    email: string;
    phone: string;
    reason: string | null;
    status: string;
    created_at: string;
    status_updated_at: string | null;
    user: {
        id: number;
        name: string;
        email: string;
        business_name: string | null;
    } | null;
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
    in_progress: 'border-blue-200 bg-blue-50 text-blue-700',
    completed: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    rejected: 'border-rose-200 bg-rose-50 text-rose-700',
};

export default function AccountDeletionRequests({
    requests,
    filters,
    statuses,
}: {
    requests: Page<DeletionRequest>;
    filters: { status: string; search: string };
    statuses: string[];
}) {
    const [search, setSearch] = useState(filters.search);

    const applyFilters = (status = filters.status) => {
        router.get(
            '/admin/account-deletion-requests',
            {
                search: search || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const submitSearch = (event: FormEvent) => {
        event.preventDefault();
        applyFilters();
    };

    const updateStatus = (id: number, status: string) => {
        router.patch(
            `/admin/account-deletion-requests/${id}`,
            { status },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Account Deletion Requests" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Account deletion requests"
                    description="Review and track verified or unmatched account-deletion submissions. Changing a status does not delete a user."
                />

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
                                    placeholder="Search name, email, or phone"
                                    className="pl-9"
                                />
                            </div>
                            <Button type="submit">Search</Button>
                        </form>
                        <div className="flex flex-wrap gap-2">
                            {['', ...statuses].map((status) => (
                                <button
                                    key={status || 'all'}
                                    type="button"
                                    onClick={() => applyFilters(status)}
                                    className={`rounded-full border px-4 py-2 text-xs font-bold capitalize transition ${
                                        filters.status === status
                                            ? 'border-indigo-600 bg-indigo-600 text-white'
                                            : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-200'
                                    }`}
                                >
                                    {(status || 'All requests').replace(
                                        '_',
                                        ' ',
                                    )}
                                </button>
                            ))}
                        </div>
                    </CardContent>
                </Card>

                <div className="grid gap-4">
                    {requests.data.map((request) => (
                        <Card
                            key={request.id}
                            className="border-slate-200 bg-white shadow-sm"
                        >
                            <CardContent className="grid gap-5 p-5 lg:grid-cols-[1fr_auto]">
                                <div>
                                    <div className="flex flex-wrap items-center gap-3">
                                        <h2 className="text-lg font-bold text-slate-950">
                                            {request.name}
                                        </h2>
                                        <span
                                            className={`rounded-full border px-3 py-1 text-xs font-bold capitalize ${statusStyles[request.status]}`}
                                        >
                                            {request.status.replace('_', ' ')}
                                        </span>
                                        <span
                                            className={`rounded-full border px-3 py-1 text-xs font-bold ${
                                                request.user
                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                    : 'border-slate-200 bg-slate-50 text-slate-600'
                                            }`}
                                        >
                                            {request.user
                                                ? 'Account matched'
                                                : 'No account matched'}
                                        </span>
                                    </div>

                                    <div className="mt-3 grid gap-2 text-sm text-slate-600 sm:grid-cols-2">
                                        <a
                                            href={`mailto:${request.email}`}
                                            className="flex items-center gap-2"
                                        >
                                            <Mail className="size-4" />
                                            {request.email}
                                        </a>
                                        <a
                                            href={`tel:${request.phone}`}
                                            className="flex items-center gap-2"
                                        >
                                            <Phone className="size-4" />
                                            {request.phone}
                                        </a>
                                        {request.user?.business_name && (
                                            <span className="flex items-center gap-2">
                                                <Building2 className="size-4" />
                                                {request.user.business_name}
                                            </span>
                                        )}
                                        <span>
                                            Requested{' '}
                                            {formatDateTime(request.created_at)}
                                        </span>
                                    </div>

                                    {request.reason && (
                                        <div className="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                                            <p className="text-xs font-bold tracking-wide text-slate-500 uppercase">
                                                Reason
                                            </p>
                                            <p className="mt-1 text-sm leading-6 whitespace-pre-wrap text-slate-700">
                                                {request.reason}
                                            </p>
                                        </div>
                                    )}
                                </div>

                                <label className="grid h-fit gap-2 text-xs font-bold text-slate-500 uppercase">
                                    Update status
                                    <select
                                        value={request.status}
                                        onChange={(event) =>
                                            updateStatus(
                                                request.id,
                                                event.target.value,
                                            )
                                        }
                                        className="h-10 min-w-44 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-800 capitalize"
                                    >
                                        {statuses.map((status) => (
                                            <option key={status} value={status}>
                                                {status.replace('_', ' ')}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                            </CardContent>
                        </Card>
                    ))}

                    {requests.data.length === 0 && (
                        <Card className="border-dashed border-slate-300 bg-white">
                            <CardContent className="p-12 text-center">
                                <UserRoundX className="mx-auto size-8 text-slate-400" />
                                <p className="mt-3 text-sm text-slate-500">
                                    No deletion requests match these filters.
                                </p>
                            </CardContent>
                        </Card>
                    )}
                </div>

                {requests.last_page > 1 && (
                    <div className="flex items-center justify-between">
                        <span className="flex items-center gap-2 text-sm text-slate-500">
                            <CheckCircle2 className="size-4" />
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
