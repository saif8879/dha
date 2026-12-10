import { Head, router } from '@inertiajs/react';
import {
    Activity,
    CalendarDays,
    ExternalLink,
    TrendingUp,
    Users,
} from 'lucide-react';
import { useMemo } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
    Area,
    AreaChart,
} from 'recharts';
import Heading from '@/components/heading';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { todayInKolkata } from '@/lib/utils';

type ChartData = {
    date: string;
    full_date: string;
    messages: number;
    conversations?: number;
    appointments?: number;
    payments?: number;
};

type Props = {
    chartData: ChartData[];
    legacyChartData: ChartData[];
    summary: {
        total_conversations: number;
        messages_sent: number;
        appointments_booked: number;
        appointments_cancelled: number;
        payments_paid: number;
        broadcasts_created: number;
        avg_first_response_seconds: number | null;
    };
    teamMetrics: {
        assigned_conversations: number;
        avg_resolution_hours: number | null;
        outbound_channels: number;
        connected_channels: number;
    };
    appointmentMetrics: {
        booked: number;
        cancelled: number;
        revenue: string;
    };
    automationMetrics: {
        events_emitted: number;
        campaigns_created: number;
        messages_used: number;
        broadcast_delivery: Record<string, number>;
    };
    paymentMetrics: {
        total_requests: number;
        total_attempts: number;
        successful_attempts: number;
        failed_attempts: number;
        captured_revenue: string;
        success_rate: number;
    };
    filters: {
        month: number;
        year: number;
    };
};

const MONTHS = [
    { value: 1, label: 'January' },
    { value: 2, label: 'February' },
    { value: 3, label: 'March' },
    { value: 4, label: 'April' },
    { value: 5, label: 'May' },
    { value: 6, label: 'June' },
    { value: 7, label: 'July' },
    { value: 8, label: 'August' },
    { value: 9, label: 'September' },
    { value: 10, label: 'October' },
    { value: 11, label: 'November' },
    { value: 12, label: 'December' },
];

export default function ReportsPage({
    chartData,
    summary,
    teamMetrics,
    appointmentMetrics,
    automationMetrics,
    paymentMetrics,
    filters,
}: Props) {
    const currentYear = Number(todayInKolkata().slice(0, 4));
    const years = Array.from({ length: 5 }, (_, i) => currentYear - i);

    const handleMonthChange = (value: string) => {
        router.get(
            '/reports',
            { month: value, year: filters.year },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const handleYearChange = (value: string) => {
        router.get(
            '/reports',
            { month: filters.month, year: value },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const avgFirstResponseLabel = useMemo(() => {
        if (summary.avg_first_response_seconds == null) {
            return 'No data yet';
        }

        const minutes = Math.round(summary.avg_first_response_seconds / 60);

        return `${minutes} min`;
    }, [summary.avg_first_response_seconds]);

    return (
        <>
            <Head title="Reports" />
            <div className="flex flex-1 flex-col gap-6 rounded-md p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Analytics & Automation"
                        description="Track team performance, appointment outcomes, payment conversions, and outbound automation health."
                    />
                    <div className="flex items-center gap-2">
                        <Select
                            value={String(filters.month)}
                            onValueChange={handleMonthChange}
                        >
                            <SelectTrigger className="w-[140px] border-border bg-white">
                                <SelectValue placeholder="Select Month" />
                            </SelectTrigger>
                            <SelectContent>
                                {MONTHS.map((month) => (
                                    <SelectItem
                                        key={month.value}
                                        value={String(month.value)}
                                    >
                                        {month.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select
                            value={String(filters.year)}
                            onValueChange={handleYearChange}
                        >
                            <SelectTrigger className="w-[100px] border-border bg-white">
                                <SelectValue placeholder="Select Year" />
                            </SelectTrigger>
                            <SelectContent>
                                {years.map((year) => (
                                    <SelectItem key={year} value={String(year)}>
                                        {year}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <div className="grid gap-4 md:grid-cols-4">
                    <MetricCard
                        title="Conversations"
                        value={summary.total_conversations}
                        hint="New conversations created"
                        icon={Users}
                    />
                    <MetricCard
                        title="Messages Sent"
                        value={summary.messages_sent}
                        hint="Outbound AI, agent, template, payment, and reminders"
                        icon={TrendingUp}
                    />
                    <MetricCard
                        title="First Response"
                        value={avgFirstResponseLabel}
                        hint="Average first human reply time"
                        icon={Activity}
                    />
                    <MetricCard
                        title="Revenue"
                        value={`INR ${appointmentMetrics.revenue}`}
                        hint="Paid payment requests in the period"
                        icon={TrendingUp}
                    />
                </div>

                <Card className="rounded-md border border-border bg-white shadow-sm">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <TrendingUp className="h-5 w-5 text-emerald-600" />
                            Payment performance
                        </CardTitle>
                        <CardDescription>
                            Provider attempts, failures, conversions, and
                            captured revenue for this period.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-3 md:grid-cols-3 xl:grid-cols-6">
                        <StatRow
                            label="Requests"
                            value={paymentMetrics.total_requests}
                        />
                        <StatRow
                            label="Attempts"
                            value={paymentMetrics.total_attempts}
                        />
                        <StatRow
                            label="Successful"
                            value={paymentMetrics.successful_attempts}
                        />
                        <StatRow
                            label="Failed"
                            value={paymentMetrics.failed_attempts}
                        />
                        <StatRow
                            label="Success rate"
                            value={`${paymentMetrics.success_rate}%`}
                        />
                        <StatRow
                            label="Captured"
                            value={`INR ${paymentMetrics.captured_revenue}`}
                        />
                        <a
                            className="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-lg shadow-indigo-500/20 transition hover:bg-indigo-700 md:col-span-3 xl:col-span-6"
                            href="/reports/payments"
                        >
                            <ExternalLink className="h-4 w-4" /> Open detailed
                            payment report
                        </a>
                    </CardContent>
                </Card>

                <div className="grid gap-6 xl:grid-cols-[1.3fr_0.7fr]">
                    <Card className="rounded-md border border-border bg-white shadow-sm transition-shadow hover:shadow-md">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-foreground">
                                <Activity className="h-5 w-5 text-muted-foreground" />
                                Operational Trend
                            </CardTitle>
                            <CardDescription>
                                Messages, conversations, bookings, and payments
                                by day
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div className="h-[320px] w-full">
                                <ResponsiveContainer width="100%" height="100%">
                                    <AreaChart
                                        data={chartData}
                                        margin={{
                                            top: 10,
                                            right: 10,
                                            left: 0,
                                            bottom: 0,
                                        }}
                                    >
                                        <defs>
                                            <linearGradient
                                                id="messagesGradient"
                                                x1="0"
                                                y1="0"
                                                x2="0"
                                                y2="1"
                                            >
                                                <stop
                                                    offset="5%"
                                                    stopColor="#4a6cf7"
                                                    stopOpacity={0.8}
                                                />
                                                <stop
                                                    offset="95%"
                                                    stopColor="#4a6cf7"
                                                    stopOpacity={0}
                                                />
                                            </linearGradient>
                                        </defs>
                                        <CartesianGrid
                                            strokeDasharray="3 3"
                                            vertical={false}
                                            stroke="#e5e7eb"
                                        />
                                        <XAxis
                                            dataKey="date"
                                            axisLine={false}
                                            tickLine={false}
                                            tick={{
                                                fill: '#6b7280',
                                                fontSize: 12,
                                            }}
                                        />
                                        <YAxis
                                            axisLine={false}
                                            tickLine={false}
                                            tick={{
                                                fill: '#6b7280',
                                                fontSize: 12,
                                            }}
                                        />
                                        <Tooltip
                                            contentStyle={{
                                                backgroundColor:
                                                    'hsl(var(--primary))',
                                                border: 'none',
                                                borderRadius: '8px',
                                                color: 'hsl(var(--primary-foreground))',
                                            }}
                                            itemStyle={{
                                                color: 'hsl(var(--background))',
                                            }}
                                        />
                                        <Area
                                            type="monotone"
                                            dataKey="messages"
                                            stroke="#4a6cf7"
                                            fillOpacity={1}
                                            fill="url(#messagesGradient)"
                                            strokeWidth={3}
                                        />
                                        <Area
                                            type="monotone"
                                            dataKey="conversations"
                                            stroke="#10b981"
                                            fillOpacity={0}
                                            strokeWidth={2}
                                        />
                                        <Area
                                            type="monotone"
                                            dataKey="appointments"
                                            stroke="#8b5cf6"
                                            fillOpacity={0}
                                            strokeWidth={2}
                                        />
                                        <Area
                                            type="monotone"
                                            dataKey="payments"
                                            stroke="#f59e0b"
                                            fillOpacity={0}
                                            strokeWidth={2}
                                        />
                                    </AreaChart>
                                </ResponsiveContainer>
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="rounded-md border border-border bg-white shadow-sm transition-shadow hover:shadow-md">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-foreground">
                                <Users className="h-5 w-5 text-muted-foreground" />
                                Team Performance
                            </CardTitle>
                            <CardDescription>
                                Operational and service-level snapshot
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            <StatRow
                                label="Assigned conversations"
                                value={teamMetrics.assigned_conversations}
                            />
                            <StatRow
                                label="Average resolution"
                                value={
                                    teamMetrics.avg_resolution_hours != null
                                        ? `${teamMetrics.avg_resolution_hours} hrs`
                                        : 'No data'
                                }
                            />
                            <StatRow
                                label="Outbound channels"
                                value={teamMetrics.outbound_channels}
                            />
                            <StatRow
                                label="Connected channels"
                                value={teamMetrics.connected_channels}
                            />
                            <StatRow
                                label="Appointments booked"
                                value={appointmentMetrics.booked}
                            />
                            <StatRow
                                label="Appointments cancelled"
                                value={appointmentMetrics.cancelled}
                            />
                            <StatRow
                                label="Broadcasts created"
                                value={automationMetrics.campaigns_created}
                            />
                            <StatRow
                                label="Events emitted"
                                value={automationMetrics.events_emitted}
                            />
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
                    <Card className="rounded-md border border-border bg-white shadow-sm transition-shadow hover:shadow-md">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-foreground">
                                <TrendingUp className="h-5 w-5 text-muted-foreground" />
                                Outbound Delivery Path
                            </CardTitle>
                            <CardDescription>
                                Broadcasts and direct sends flow through
                                connected WhatsApp sessions.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            <div className="rounded-md border border-border bg-white p-4 text-sm text-muted-foreground/75">
                                Manual replies, appointment reminders, payment
                                requests, and approved template sends all reuse
                                the same Dhanode to Node WhatsApp delivery
                                pipeline.
                            </div>
                            <div className="rounded-md border border-dashed border-border p-3 text-xs text-muted-foreground">
                                Delivery is confirmed only after WhatsApp
                                acknowledgement; accepted sends remain sent
                                until then.
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="rounded-md border border-border bg-white shadow-sm transition-shadow hover:shadow-md">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-foreground">
                                <Activity className="h-5 w-5 text-muted-foreground" />
                                Delivery Summary
                            </CardTitle>
                            <CardDescription>
                                Current session-backed outbound readiness
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            <StatRow
                                label="Messages used"
                                value={automationMetrics.messages_used}
                            />
                            <StatRow
                                label="Events tracked"
                                value={automationMetrics.events_emitted}
                            />
                            <StatRow
                                label="Connected sessions"
                                value={teamMetrics.connected_channels}
                            />
                            <StatRow
                                label="Broadcast delivered"
                                value={
                                    automationMetrics.broadcast_delivery
                                        .delivered ?? 0
                                }
                            />
                            <StatRow
                                label="Broadcast sent"
                                value={
                                    automationMetrics.broadcast_delivery.sent ??
                                    0
                                }
                            />
                            <StatRow
                                label="Broadcast failed"
                                value={
                                    automationMetrics.broadcast_delivery
                                        .failed ?? 0
                                }
                            />
                            <StatRow
                                label="Broadcast non-delivered"
                                value={
                                    automationMetrics.broadcast_delivery
                                        .non_delivered ?? 0
                                }
                            />
                            <div className="rounded-md border border-dashed border-border p-4 text-sm text-muted-foreground">
                                Open Broadcast campaigns to inspect recipients
                                and retry failed or non-delivered sends.
                            </div>
                            <a
                                className="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground shadow-sm transition-all hover:bg-primary/90 hover:shadow-md"
                                href="/automation/broadcasts"
                            >
                                <ExternalLink className="h-4 w-4" />
                                Open broadcast delivery reports
                            </a>
                        </CardContent>
                    </Card>
                </div>

                <Card className="rounded-md border border-border bg-white shadow-sm transition-shadow hover:shadow-md">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-foreground">
                            <CalendarDays className="h-5 w-5 text-muted-foreground" />
                            Appointment Conversion Snapshot
                        </CardTitle>
                        <CardDescription>
                            Booked vs cancelled appointments and payment
                            completion by day
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="h-[280px] w-full">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={chartData}>
                                    <CartesianGrid
                                        strokeDasharray="3 3"
                                        vertical={false}
                                        stroke="#e5e7eb"
                                    />
                                    <XAxis
                                        dataKey="date"
                                        axisLine={false}
                                        tickLine={false}
                                        tick={{ fill: '#6b7280', fontSize: 12 }}
                                    />
                                    <YAxis
                                        axisLine={false}
                                        tickLine={false}
                                        tick={{ fill: '#6b7280', fontSize: 12 }}
                                    />
                                    <Tooltip />
                                    <Bar
                                        dataKey="appointments"
                                        fill="#8b5cf6"
                                        radius={[6, 6, 0, 0]}
                                    />
                                    <Bar
                                        dataKey="payments"
                                        fill="#4a6cf7"
                                        radius={[6, 6, 0, 0]}
                                    />
                                </BarChart>
                            </ResponsiveContainer>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function MetricCard({
    title,
    value,
    hint,
    icon: Icon,
}: {
    title: string;
    value: string | number;
    hint: string;
    icon?: React.ElementType;
}) {
    return (
        <Card className="rounded-md border border-border bg-white shadow-sm transition-shadow hover:shadow-md">
            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                <CardTitle className="text-sm font-medium text-muted-foreground">
                    {title}
                </CardTitle>
                {Icon && <Icon className="h-4 w-4 text-muted-foreground" />}
            </CardHeader>
            <CardContent>
                <div className="text-3xl font-medium text-foreground">
                    {value}
                </div>
                <p className="mt-1 text-xs text-muted-foreground">{hint}</p>
            </CardContent>
        </Card>
    );
}

function StatRow({ label, value }: { label: string; value: string | number }) {
    return (
        <div className="flex items-center justify-between rounded-md border border-border bg-card px-4 py-3 shadow-sm transition-all hover:border-primary/50 hover:shadow-md">
            <span className="text-sm text-muted-foreground">{label}</span>
            <span className="text-sm font-medium text-foreground">{value}</span>
        </div>
    );
}
