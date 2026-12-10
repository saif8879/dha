import { Head, router } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Clock3,
    Download,
    ReceiptText,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import {
    Area,
    AreaChart,
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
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
import { formatDateTime } from '@/lib/utils';

type Metrics = {
    total_requests: number;
    total_attempts: number;
    successful_attempts: number;
    failed_attempts: number;
    pending_attempts: number;
    captured_revenue: string;
    pending_amount: string;
    success_rate: number;
    failure_rate: number;
    cancelled_requests: number;
    expired_requests: number;
    manual_confirmations: number;
};

type Attempt = {
    id: number;
    date: string;
    tenant?: string;
    customer: string;
    order_number?: string;
    payment_request?: string;
    provider_payment_id: string;
    source: string;
    method: string;
    amount: string;
    currency: string;
    status: string;
    failure_reason?: string;
};

type Props = {
    metrics: Metrics;
    trend: Array<{
        date: string;
        attempts: number;
        successful: number;
        failed: number;
        revenue: number;
    }>;
    attempts: {
        data: Attempt[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    methods: string[];
    filters: {
        from: string;
        to: string;
        status: string | null;
        source: string | null;
        method: string | null;
        search: string | null;
        user_id: number | null;
    };
    isAdmin: boolean;
    users: Array<{ id: number; name: string; business_name: string | null }>;
    integrationHealth: {
        unmatched_events: number;
        failed_events: number;
    } | null;
    problemEvents?: Array<{
        id: number;
        date: string;
        tenant?: string;
        event_id: string;
        event_type: string;
        status: string;
        payment_request_id?: number;
        error?: string;
    }>;
};

export default function PaymentReportsPage(props: Props) {
    const [filters, setFilters] = useState({
        from: props.filters.from,
        to: props.filters.to,
        status: props.filters.status ?? '',
        source: props.filters.source ?? '',
        method: props.filters.method ?? '',
        search: props.filters.search ?? '',
        user_id: props.filters.user_id ? String(props.filters.user_id) : '',
    });
    const path = props.isAdmin
        ? '/admin/reports/payments'
        : '/finance/payments';

    const query = () =>
        Object.fromEntries(
            Object.entries(filters).filter(([, value]) => value !== ''),
        );
    const applyFilters = () =>
        router.get(path, query(), {
            preserveState: true,
            preserveScroll: true,
        });
    const exportUrl = `${path}/export?${new URLSearchParams(query()).toString()}`;

    return (
        <>
            <Head title="Payment Reports" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={
                            props.isAdmin
                                ? 'Payment reconciliation - all tenants'
                                : 'Payment reconciliation'
                        }
                        description="Track payment requests, provider attempts, failures, captured revenue, and manual confirmations."
                    />
                    <a href={exportUrl}>
                        <Button>
                            <Download className="mr-2 h-4 w-4" /> Export CSV
                        </Button>
                    </a>
                </div>

                <Card>
                    <CardContent className="grid gap-3 p-4 md:grid-cols-3 xl:grid-cols-7">
                        <Input
                            type="date"
                            value={filters.from}
                            onChange={(e) =>
                                setFilters({ ...filters, from: e.target.value })
                            }
                        />
                        <Input
                            type="date"
                            value={filters.to}
                            onChange={(e) =>
                                setFilters({ ...filters, to: e.target.value })
                            }
                        />
                        <select
                            className="h-10 rounded-md border bg-white px-3 text-sm"
                            value={filters.status}
                            onChange={(e) =>
                                setFilters({
                                    ...filters,
                                    status: e.target.value,
                                })
                            }
                        >
                            <option value="">All statuses</option>
                            <option value="captured">Captured</option>
                            <option value="failed">Failed</option>
                            <option value="authorized">Authorized</option>
                            <option value="partially_paid">
                                Partially paid
                            </option>
                        </select>
                        <select
                            className="h-10 rounded-md border bg-white px-3 text-sm"
                            value={filters.source}
                            onChange={(e) =>
                                setFilters({
                                    ...filters,
                                    source: e.target.value,
                                })
                            }
                        >
                            <option value="">All sources</option>
                            <option value="gateway">Gateway</option>
                            <option value="manual_admin">Manual admin</option>
                        </select>
                        <select
                            className="h-10 rounded-md border bg-white px-3 text-sm"
                            value={filters.method}
                            onChange={(e) =>
                                setFilters({
                                    ...filters,
                                    method: e.target.value,
                                })
                            }
                        >
                            <option value="">All methods</option>
                            {props.methods.map((method) => (
                                <option key={method} value={method}>
                                    {method}
                                </option>
                            ))}
                        </select>
                        {props.isAdmin && (
                            <select
                                className="h-10 rounded-md border bg-white px-3 text-sm"
                                value={filters.user_id}
                                onChange={(e) =>
                                    setFilters({
                                        ...filters,
                                        user_id: e.target.value,
                                    })
                                }
                            >
                                <option value="">All tenants</option>
                                {props.users.map((user) => (
                                    <option key={user.id} value={user.id}>
                                        {user.business_name ?? user.name}
                                    </option>
                                ))}
                            </select>
                        )}
                        <div className="flex gap-2">
                            <Input
                                placeholder="Customer, order, payment..."
                                value={filters.search}
                                onChange={(e) =>
                                    setFilters({
                                        ...filters,
                                        search: e.target.value,
                                    })
                                }
                            />
                            <Button type="button" onClick={applyFilters}>
                                Apply
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                    <Metric
                        title="Requests"
                        value={props.metrics.total_requests}
                        icon={ReceiptText}
                    />
                    <Metric
                        title="Attempts"
                        value={props.metrics.total_attempts}
                        icon={Clock3}
                    />
                    <Metric
                        title="Successful"
                        value={props.metrics.successful_attempts}
                        hint={`${props.metrics.success_rate}%`}
                        icon={CheckCircle2}
                        tone="green"
                    />
                    <Metric
                        title="Failed"
                        value={props.metrics.failed_attempts}
                        hint={`${props.metrics.failure_rate}%`}
                        icon={XCircle}
                        tone="red"
                    />
                    <Metric
                        title="Captured revenue"
                        value={`INR ${props.metrics.captured_revenue}`}
                        icon={CheckCircle2}
                        tone="green"
                    />
                    <Metric
                        title="Pending attempts"
                        value={props.metrics.pending_attempts}
                        icon={Clock3}
                    />
                    <Metric
                        title="Pending amount"
                        value={`INR ${props.metrics.pending_amount}`}
                        icon={Clock3}
                    />
                    <Metric
                        title="Cancelled links"
                        value={props.metrics.cancelled_requests}
                        icon={XCircle}
                    />
                    <Metric
                        title="Expired links"
                        value={props.metrics.expired_requests}
                        icon={AlertTriangle}
                    />
                    <Metric
                        title="Manual confirmations"
                        value={props.metrics.manual_confirmations}
                        icon={ReceiptText}
                    />
                </div>

                {props.isAdmin && props.integrationHealth && (
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Metric
                            title="Unmatched provider events"
                            value={props.integrationHealth.unmatched_events}
                            icon={AlertTriangle}
                        />
                        <Metric
                            title="Webhook processing failures"
                            value={props.integrationHealth.failed_events}
                            icon={XCircle}
                            tone="red"
                        />
                    </div>
                )}

                {props.isAdmin &&
                    props.problemEvents &&
                    props.problemEvents.length > 0 && (
                        <Card>
                            <CardHeader>
                                <CardTitle>
                                    Webhook reconciliation issues (latest 50)
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Date</TableHead>
                                            <TableHead>Tenant</TableHead>
                                            <TableHead>Event</TableHead>
                                            <TableHead>Type</TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead>Error</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {props.problemEvents.map((event) => (
                                            <TableRow key={event.id}>
                                                <TableCell>
                                                    {formatDateTime(event.date)}
                                                </TableCell>
                                                <TableCell>
                                                    {event.tenant ??
                                                        'Unmatched'}
                                                </TableCell>
                                                <TableCell>
                                                    {event.event_id}
                                                </TableCell>
                                                <TableCell>
                                                    {event.event_type}
                                                </TableCell>
                                                <TableCell>
                                                    <Status
                                                        status={event.status}
                                                    />
                                                </TableCell>
                                                <TableCell className="max-w-80 whitespace-normal">
                                                    {event.error ??
                                                        'No matching payment request'}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </CardContent>
                        </Card>
                    )}

                <div className="grid gap-6 xl:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Attempts by day</CardTitle>
                        </CardHeader>
                        <CardContent className="h-72">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={props.trend}>
                                    <CartesianGrid
                                        strokeDasharray="3 3"
                                        vertical={false}
                                    />
                                    <XAxis dataKey="date" />
                                    <YAxis allowDecimals={false} />
                                    <Tooltip />
                                    <Bar
                                        dataKey="successful"
                                        fill="#16a34a"
                                        radius={[4, 4, 0, 0]}
                                    />
                                    <Bar
                                        dataKey="failed"
                                        fill="#dc2626"
                                        radius={[4, 4, 0, 0]}
                                    />
                                </BarChart>
                            </ResponsiveContainer>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Captured revenue</CardTitle>
                        </CardHeader>
                        <CardContent className="h-72">
                            <ResponsiveContainer width="100%" height="100%">
                                <AreaChart data={props.trend}>
                                    <CartesianGrid
                                        strokeDasharray="3 3"
                                        vertical={false}
                                    />
                                    <XAxis dataKey="date" />
                                    <YAxis />
                                    <Tooltip />
                                    <Area
                                        type="monotone"
                                        dataKey="revenue"
                                        stroke="#2563eb"
                                        fill="#bfdbfe"
                                    />
                                </AreaChart>
                            </ResponsiveContainer>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            Payment attempts ({props.attempts.total})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Date</TableHead>
                                    {props.isAdmin && (
                                        <TableHead>Tenant</TableHead>
                                    )}
                                    <TableHead>Customer</TableHead>
                                    <TableHead>Order / request</TableHead>
                                    <TableHead>Provider ID</TableHead>
                                    <TableHead>Source</TableHead>
                                    <TableHead>Method</TableHead>
                                    <TableHead>Amount</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Failure</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {props.attempts.data.length ? (
                                    props.attempts.data.map((attempt) => (
                                        <TableRow key={attempt.id}>
                                            <TableCell>
                                                {formatDateTime(attempt.date)}
                                            </TableCell>
                                            {props.isAdmin && (
                                                <TableCell>
                                                    {attempt.tenant ?? '-'}
                                                </TableCell>
                                            )}
                                            <TableCell>
                                                {attempt.customer}
                                            </TableCell>
                                            <TableCell>
                                                {attempt.order_number ?? '-'}
                                                <div className="text-xs text-muted-foreground">
                                                    {attempt.payment_request ??
                                                        ''}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                {attempt.provider_payment_id}
                                            </TableCell>
                                            <TableCell>
                                                {attempt.source.replace(
                                                    '_',
                                                    ' ',
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                {attempt.method}
                                            </TableCell>
                                            <TableCell>
                                                {attempt.currency}{' '}
                                                {attempt.amount}
                                            </TableCell>
                                            <TableCell>
                                                <Status
                                                    status={attempt.status}
                                                />
                                            </TableCell>
                                            <TableCell className="max-w-64 whitespace-normal">
                                                {attempt.failure_reason ?? '-'}
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow>
                                        <TableCell
                                            colSpan={props.isAdmin ? 10 : 9}
                                            className="py-10 text-center text-muted-foreground"
                                        >
                                            No payment attempts match these
                                            filters.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                        <div className="mt-4 flex items-center justify-between text-sm text-muted-foreground">
                            <span>
                                Page {props.attempts.current_page} of{' '}
                                {props.attempts.last_page}
                            </span>
                            <div className="flex gap-2">
                                {props.attempts.prev_page_url && (
                                    <a
                                        className="rounded-md border px-3 py-2"
                                        href={props.attempts.prev_page_url}
                                    >
                                        Previous
                                    </a>
                                )}
                                {props.attempts.next_page_url && (
                                    <a
                                        className="rounded-md border px-3 py-2"
                                        href={props.attempts.next_page_url}
                                    >
                                        Next
                                    </a>
                                )}
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function Metric({
    title,
    value,
    hint,
    icon: Icon,
    tone = 'slate',
}: {
    title: string;
    value: string | number;
    hint?: string;
    icon: typeof ReceiptText;
    tone?: 'slate' | 'green' | 'red';
}) {
    const color =
        tone === 'green'
            ? 'text-green-600'
            : tone === 'red'
              ? 'text-red-600'
              : 'text-slate-600';

    return (
        <Card>
            <CardContent className="flex items-start justify-between p-4">
                <div>
                    <div className="text-xs tracking-wide text-muted-foreground uppercase">
                        {title}
                    </div>
                    <div className="mt-2 text-2xl font-medium">{value}</div>
                    {hint && (
                        <div className="text-xs text-muted-foreground">
                            {hint}
                        </div>
                    )}
                </div>
                <Icon className={`h-5 w-5 ${color}`} />
            </CardContent>
        </Card>
    );
}

function Status({ status }: { status: string }) {
    const color =
        status === 'captured'
            ? 'bg-green-100 text-green-700'
            : status === 'failed'
              ? 'bg-red-100 text-red-700'
              : 'bg-amber-100 text-amber-700';

    return (
        <span className={`rounded-full px-2 py-1 text-xs font-medium ${color}`}>
            {status.replace('_', ' ')}
        </span>
    );
}
