import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Bot,
    CalendarCheck2,
    CalendarDays,
    ChevronDown,
    ChevronRight,
    Circle,
    Clock3,
    Inbox,
    IndianRupee,
    Info,
    Megaphone,
    Plus,
    Users,
} from 'lucide-react';
import type { ComponentType, FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import {
    Area,
    AreaChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

type DateFilter = {
    period: 'today' | 'yesterday' | 'last_7_days' | 'this_month' | 'custom';
    from: string;
    to: string;
    label: string;
};

const money = (value: number) =>
    value >= 100000
        ? `₹${(value / 100000).toFixed(2)}L`
        : `₹${value.toLocaleString('en-IN')}`;

const pct = (value: number) => `${Math.abs(Number(value || 0)).toFixed(0)}%`;

function Card({
    children,
    className = '',
}: {
    children: ReactNode;
    className?: string;
}) {
    return (
        <section
            className={`rounded-xl border border-[#e2e5ec] bg-white shadow-[0_2px_8px_rgba(30,35,55,.05)] ${className}`}
        >
            {children}
        </section>
    );
}

function Metric({
    icon: Icon,
    title,
    value,
    change,
    tone,
}: {
    icon: ComponentType<{ className?: string }>;
    title: string;
    value: string | number;
    change: number;
    tone: string;
}) {
    return (
        <Card className="group p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_8px_22px_rgba(30,35,55,.08)]">
            <div className="flex items-center gap-4">
                <span
                    className={`flex size-11 items-center justify-center rounded-lg ${tone} ring-1 ring-white`}
                >
                    <Icon className="size-6" />
                </span>
                <div>
                    <p className="text-sm font-bold text-slate-500">{title}</p>
                    <p className="mt-1 text-2xl font-bold tracking-tight text-[#292b3a]">
                        {value}
                    </p>
                    <div className="mt-1 flex items-center gap-1 text-xs font-bold text-emerald-600">
                        ▲ {pct(change)}
                        <span className="font-normal text-slate-500">
                            vs previous period
                        </span>
                    </div>
                </div>
            </div>
        </Card>
    );
}

function elapsed(date?: string | null) {
    if (!date) {
        return '—';
    }

    const milliseconds = new Date(date).getTime() - Date.now();

    if (milliseconds <= 0) {
        return 'SLA due';
    }

    const minutes = Math.floor(milliseconds / 60000);

    return minutes < 60
        ? `${minutes}m`
        : `${Math.floor(minutes / 60)}h ${minutes % 60}m`;
}

function DashboardDateFilter({
    filter,
    selectedInstanceId,
}: {
    filter: DateFilter;
    selectedInstanceId?: number | null;
}) {
    const [period, setPeriod] = useState(filter.period);
    const [from, setFrom] = useState(filter.from);
    const [to, setTo] = useState(filter.to);
    const [isCustomOpen, setIsCustomOpen] = useState(false);

    const navigate = (
        nextPeriod: DateFilter['period'],
        customFrom?: string,
        customTo?: string,
    ) => {
        router.get(
            '/dashboard',
            {
                period: nextPeriod,
                ...(nextPeriod === 'custom'
                    ? { date_from: customFrom, date_to: customTo }
                    : {}),
                ...(selectedInstanceId ? { instance: selectedInstanceId } : {}),
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const submitCustom = (event: FormEvent) => {
        event.preventDefault();
        navigate('custom', from, to);
        setIsCustomOpen(false);
    };

    const periodOptions: Array<{
        label: string;
        value: DateFilter['period'];
    }> = [
        { label: 'Today', value: 'today' },
        { label: 'Yesterday', value: 'yesterday' },
        { label: 'Last 7 Days', value: 'last_7_days' },
        { label: 'This Month', value: 'this_month' },
        { label: 'Custom Range', value: 'custom' },
    ];
    const activeLabel =
        periodOptions.find((option) => option.value === period)?.label ??
        'Today';

    const choosePeriod = (next: DateFilter['period']) => {
        setPeriod(next);
        if (next === 'custom') {
            setIsCustomOpen(true);
        } else {
            setIsCustomOpen(false);
            navigate(next);
        }
    };

    return (
        <>
            <div className="group flex h-full min-h-24 flex-col justify-between rounded-2xl border border-[#d8e6f7] bg-white/92 p-5 shadow-[0_14px_36px_rgba(8,47,102,.08)] transition-all duration-200 hover:-translate-y-0.5 hover:border-[#aacbf8]">
                <div className="flex items-center justify-between gap-3">
                    <div className="flex items-center gap-4">
                        <span className="grid size-11 place-items-center rounded-lg bg-[#edf5ff] text-[#0668f8]">
                            <CalendarDays className="size-7" />
                        </span>
                        <div>
                            <span className="block text-xs font-black tracking-wider text-slate-400 uppercase">
                                Filter Activity
                            </span>
                            <span className="mt-0.5 block text-lg font-black text-[#0b2a5b]">
                                {activeLabel}
                            </span>
                        </div>
                    </div>
                </div>

                <div className="mt-3">
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <button
                                type="button"
                                className="flex w-full items-center justify-between rounded-xl border border-[#d8e6f7] bg-[#f4f9ff] px-3.5 py-2 text-xs font-extrabold text-[#0668f8] transition-all hover:border-[#0668f8] hover:bg-[#edf5ff]"
                            >
                                <span>Change Period</span>
                                <ChevronDown className="size-4 text-[#0668f8]" />
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="end"
                            className="w-52 rounded-2xl border border-[#cfe0f7] bg-white p-2 shadow-xl"
                        >
                            {periodOptions.map((option) => (
                                <DropdownMenuItem
                                    key={option.value}
                                    onClick={() => choosePeriod(option.value)}
                                    className={`cursor-pointer rounded-xl px-3 py-2 text-xs font-black transition-all ${
                                        period === option.value
                                            ? 'bg-[#0668f8] text-white focus:bg-[#0668f8] focus:text-white'
                                            : 'text-[#152647] hover:bg-[#edf5ff] hover:text-[#0668f8]'
                                    }`}
                                >
                                    {option.label}
                                </DropdownMenuItem>
                            ))}
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>

            {isCustomOpen && (
                <Dialog open={isCustomOpen} onOpenChange={setIsCustomOpen}>
                    <DialogContent className="rounded-2xl border border-[#cfe0f7] bg-white p-6 shadow-2xl sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle className="text-lg font-black text-[#071b3a]">
                                Select Custom Date Range
                            </DialogTitle>
                        </DialogHeader>
                        <form
                            onSubmit={submitCustom}
                            className="mt-4 grid gap-4"
                        >
                            <label className="grid gap-1 text-xs font-bold text-slate-500 uppercase">
                                From Date
                                <input
                                    type="date"
                                    value={from}
                                    max={to}
                                    onChange={(event) =>
                                        setFrom(event.target.value)
                                    }
                                    className="h-11 rounded-xl border border-[#dce7f5] px-3 text-sm font-bold text-[#152647] transition outline-none focus:border-[#0668f8]"
                                    required
                                />
                            </label>
                            <label className="grid gap-1 text-xs font-bold text-slate-500 uppercase">
                                To Date
                                <input
                                    type="date"
                                    value={to}
                                    min={from}
                                    onChange={(event) =>
                                        setTo(event.target.value)
                                    }
                                    className="h-11 rounded-xl border border-[#dce7f5] px-3 text-sm font-bold text-[#152647] transition outline-none focus:border-[#0668f8]"
                                    required
                                />
                            </label>
                            <div className="mt-2 flex justify-end gap-2">
                                <button
                                    type="button"
                                    onClick={() => setIsCustomOpen(false)}
                                    className="h-10 rounded-xl border border-[#dce7f5] px-4 text-xs font-extrabold text-slate-600 hover:bg-slate-50"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    className="flex h-10 items-center justify-center gap-2 rounded-xl bg-[#0668f8] px-4 text-xs font-extrabold text-white shadow-md transition hover:bg-[#075bd8]"
                                >
                                    <CalendarDays className="size-4" /> Apply
                                    Filter
                                </button>
                            </div>
                        </form>
                    </DialogContent>
                </Dialog>
            )}
        </>
    );
}

function ActionCard({
    href,
    icon: Icon,
    title,
    description,
    primary = false,
}: {
    href: string;
    icon: ComponentType<{ className?: string }>;
    title: string;
    description: string;
    primary?: boolean;
}) {
    return (
        <Link
            href={href}
            className={`group flex h-full min-h-24 items-center justify-between rounded-2xl border p-5 transition-all duration-200 hover:-translate-y-0.5 ${
                primary
                    ? 'border-[#0668f8] bg-[#0668f8] text-white shadow-[0_22px_50px_rgba(6,104,248,.32)] hover:bg-[#075bd8]'
                    : 'border-[#d8e6f7] bg-white/92 text-[#0b2a5b] shadow-[0_14px_36px_rgba(8,47,102,.08)] hover:border-[#aacbf8] hover:bg-[#f8fbff]'
            }`}
        >
            <div className="flex items-center gap-4">
                <span
                    className={`grid size-11 place-items-center rounded-lg ${
                        primary
                            ? 'bg-white/15 text-white ring-1 ring-white/20'
                            : 'bg-[#edf5ff] text-[#0668f8]'
                    }`}
                >
                    <Icon className="size-7" />
                </span>
                <div>
                    <span className="block text-lg font-black">{title}</span>
                    <span
                        className={`mt-1 block text-sm font-semibold ${
                            primary ? 'text-blue-50' : 'text-slate-500'
                        }`}
                    >
                        {description}
                    </span>
                </div>
            </div>
            <ChevronRight
                className={`size-5 transition-transform group-hover:translate-x-1 ${
                    primary ? 'text-white' : 'text-[#6681aa]'
                }`}
            />
        </Link>
    );
}

export default function Dashboard({
    dashboardData,
    dateFilter,
    selectedInstanceId,
}: {
    dashboardData: any;
    dateFilter: DateFilter;
    selectedInstanceId?: number | null;
}) {
    const { auth } = usePage().props as any;
    const data = dashboardData || {};
    const funnel = data.salesFunnel || {
        new: 0,
        qualified: 0,
        proposal: 0,
        won: 0,
    };
    const stages = [
        ['New', funnel.new, '#0668f8'],
        ['Qualified', funnel.qualified, '#258ef3'],
        ['Proposal', funnel.proposal, '#43aaf0'],
        ['Won', funnel.won, '#70cde3'],
    ];
    const maximum = Math.max(1, ...stages.map((stage) => Number(stage[1])));
    const chart = data.revenue?.chart || [];

    return (
        <>
            <Head title="Dashboard" />
            <main className="min-h-full overflow-hidden bg-[#f5f6fa] p-4 text-[#2c2f3b] md:p-5">
                <div className="mx-auto max-w-[1600px] space-y-4">
                    <section className="relative overflow-hidden rounded-xl border border-[#e2e5ec] bg-white p-5 shadow-[0_2px_8px_rgba(30,35,55,.05)]">
                        <div className="pointer-events-none absolute inset-y-0 right-0 w-1/2 bg-[radial-gradient(circle_at_top_right,rgba(18,100,237,.14),transparent_42%),linear-gradient(135deg,transparent,rgba(18,100,237,.08))]" />
                        <div className="pointer-events-none absolute right-[-8rem] bottom-[-10rem] h-80 w-80 rounded-full border border-blue-200/70" />
                        <div className="pointer-events-none absolute right-[8%] bottom-[-9rem] h-72 w-72 rounded-full border border-blue-100/80" />

                        <div className="relative space-y-4">
                            <div className="max-w-3xl">
                                <p className="text-lg font-black text-[#0b2a5b]">
                                    Good morning,{' '}
                                    {auth.user?.name?.split(' ')[0] || 'there'}
                                </p>
                                <h1 className="mt-1 text-2xl font-semibold tracking-tight text-[#292b3a] md:text-3xl">
                                    Welcome back to{' '}
                                    <span className="text-[#0668f8]">
                                        Dhanode
                                    </span>
                                </h1>
                                <p className="mt-2 text-sm font-normal text-[#7e8796]">
                                    Showing activity for{' '}
                                    <span className="font-black text-[#0668f8]">
                                        {dateFilter.label}
                                    </span>
                                    .
                                </p>
                            </div>

                            <div className="grid items-stretch gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                <ActionCard
                                    href="/sales/leads"
                                    icon={Plus}
                                    title="Add Lead"
                                    description="Capture new leads"
                                />
                                <ActionCard
                                    href="/whatsapp/connections"
                                    icon={Inbox}
                                    title="Open Inbox"
                                    description="Respond faster"
                                />
                                <ActionCard
                                    href="/marketing/campaigns"
                                    icon={Megaphone}
                                    title="Create Campaign"
                                    description="Launch WhatsApp flows"
                                    primary
                                />
                                <DashboardDateFilter
                                    filter={dateFilter}
                                    selectedInstanceId={selectedInstanceId}
                                />
                            </div>
                        </div>
                    </section>

                    {(data.todayDemos || []).length > 0 && (
                        <Card className="border-amber-200 bg-gradient-to-r from-amber-50 to-orange-50 p-5">
                            <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                <div className="flex items-start gap-3">
                                    <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white">
                                        <CalendarCheck2 className="size-6" />
                                    </span>
                                    <div>
                                        <h2 className="text-lg font-bold text-amber-950">
                                            {data.todayDemos.length} demo
                                            {data.todayDemos.length === 1
                                                ? ''
                                                : 's'}{' '}
                                            scheduled
                                        </h2>
                                        <div className="mt-2 flex flex-wrap gap-2">
                                            {data.todayDemos
                                                .slice(0, 4)
                                                .map((demo: any) => (
                                                    <span
                                                        key={demo.id}
                                                        className="rounded-lg border border-amber-200 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700"
                                                    >
                                                        {new Date(
                                                            demo.scheduled_at,
                                                        ).toLocaleString(
                                                            'en-IN',
                                                            {
                                                                day: '2-digit',
                                                                month: 'short',
                                                                hour: '2-digit',
                                                                minute: '2-digit',
                                                                timeZone:
                                                                    'Asia/Kolkata',
                                                            },
                                                        )}{' '}
                                                        · {demo.full_name} ·{' '}
                                                        <span className="text-amber-700 capitalize">
                                                            {demo.status}
                                                        </span>
                                                    </span>
                                                ))}
                                        </div>
                                    </div>
                                </div>
                                <Link
                                    href="/admin/demo-bookings"
                                    className="inline-flex h-11 items-center justify-center rounded-xl bg-amber-500 px-5 font-bold text-white shadow-sm hover:bg-amber-600"
                                >
                                    Manage demos
                                </Link>
                            </div>
                        </Card>
                    )}

                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <Metric
                            icon={Users}
                            title="New Leads"
                            value={data.leads?.totalThisMonth || 0}
                            change={data.leads?.vsLastMonthPercent || 0}
                            tone="bg-blue-50 text-blue-600"
                        />
                        <Metric
                            icon={Clock3}
                            title="Awaiting Reply"
                            value={data.tasks?.pending || 0}
                            change={-(data.tasks?.pending || 0)}
                            tone="bg-amber-50 text-amber-600"
                        />
                        <Metric
                            icon={IndianRupee}
                            title="Revenue"
                            value={money(data.revenue?.thisMonth || 0)}
                            change={data.revenue?.vsLastMonthPercent || 0}
                            tone="bg-emerald-50 text-emerald-600"
                        />
                        <Metric
                            icon={Bot}
                            title="AI Resolution"
                            value={`${data.aiResolution || 0}%`}
                            change={data.aiResolution || 0}
                            tone="bg-cyan-50 text-cyan-600"
                        />
                    </div>

                    <div className="grid items-stretch gap-6 lg:grid-cols-12">
                        {/* Sales Funnel Card */}
                        <Card className="relative flex flex-col justify-between overflow-hidden border-[#cfe0f7] bg-white/95 p-6 shadow-[0_28px_80px_rgba(8,47,102,.14),0_8px_24px_rgba(8,47,102,.08)] ring-1 ring-white/70 lg:col-span-7">
                            <div className="pointer-events-none absolute inset-x-0 top-0 h-24 bg-[radial-gradient(circle_at_top_left,rgba(18,100,237,.12),transparent_55%)]" />
                            <div>
                                <div className="relative flex items-center justify-between gap-3">
                                    <h2 className="text-xl font-black tracking-tight text-[#071b3a]">
                                        Sales Funnel{' '}
                                        <Info className="ml-1 inline size-4 text-[#8aa2c5]" />
                                    </h2>
                                    <span className="rounded-2xl border border-[#d8e6f7] bg-white px-3.5 py-1.5 text-xs font-extrabold text-[#102647] shadow-[0_10px_24px_rgba(8,47,102,.08)]">
                                        {dateFilter.label}
                                    </span>
                                </div>

                                <div className="relative mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                    {stages.map(
                                        ([name, value, color], index) => {
                                            const share = Math.round(
                                                (Number(value) / maximum) * 100,
                                            );

                                            return (
                                                <div
                                                    key={String(name)}
                                                    className="relative flex min-h-[145px] flex-col justify-between overflow-hidden rounded-2xl border border-white/70 p-3.5 text-white shadow-[0_18px_40px_rgba(6,104,248,.18),0_8px_18px_rgba(8,47,102,.1)] ring-1 ring-white/25 transition-all duration-200 hover:-translate-y-1 hover:shadow-[0_24px_50px_rgba(6,104,248,.24)]"
                                                    style={{
                                                        background: `linear-gradient(145deg, ${String(color)}, ${String(color)}cc)`,
                                                    }}
                                                >
                                                    <div className="pointer-events-none absolute inset-x-3 top-0 h-px bg-white/60" />
                                                    <div className="pointer-events-none absolute -top-8 -right-8 size-24 rounded-full bg-white/16 blur-xl" />
                                                    <div>
                                                        <p className="truncate text-base leading-tight font-black text-white">
                                                            {name}
                                                        </p>
                                                        <p className="mt-0.5 text-[11px] font-bold text-white/80">
                                                            Stage {index + 1}
                                                        </p>
                                                    </div>

                                                    <div className="my-2">
                                                        <p className="text-3xl font-black tracking-tight text-white drop-shadow-sm sm:text-4xl">
                                                            {String(value)}
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <div className="h-1.5 w-full overflow-hidden rounded-full bg-white/20">
                                                            <div
                                                                className="h-full rounded-full bg-white shadow-[0_0_12px_rgba(255,255,255,.6)]"
                                                                style={{
                                                                    width: `${share}%`,
                                                                }}
                                                            />
                                                        </div>
                                                        <div className="mt-1.5 flex items-center justify-between text-[10px] font-extrabold text-white/90">
                                                            <span>
                                                                Leads in stage
                                                            </span>
                                                            <span>
                                                                {share}%
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            );
                                        },
                                    )}
                                </div>
                            </div>

                            <div className="relative mt-6 grid grid-cols-1 gap-3 text-center sm:grid-cols-3">
                                {stages
                                    .slice(0, -1)
                                    .map(([name, val], index) => {
                                        const currentVal = Number(val) || 0;
                                        const nextVal =
                                            Number(stages[index + 1][1]) || 0;
                                        const conversion =
                                            currentVal > 0
                                                ? Math.round(
                                                      (nextVal / currentVal) *
                                                          100,
                                                  )
                                                : 0;

                                        return (
                                            <div
                                                key={String(name)}
                                                className="flex items-center justify-between rounded-xl border border-[#d8e6f7] bg-white px-3 py-2.5 shadow-[0_10px_24px_rgba(8,47,102,.06)]"
                                            >
                                                <span className="text-sm font-black text-[#071b3a]">
                                                    {conversion}%
                                                </span>
                                                <ChevronRight className="size-4 text-[#0668f8]" />
                                                <span className="truncate text-xs font-bold text-[#5b6f8f]">
                                                    {String(name)} →{' '}
                                                    {String(
                                                        stages[index + 1][0],
                                                    )}
                                                </span>
                                            </div>
                                        );
                                    })}
                            </div>
                        </Card>

                        {/* Priority Inbox Card */}
                        <Card className="flex flex-col justify-between overflow-hidden border-[#cfe0f7] bg-white/95 p-6 shadow-[0_28px_80px_rgba(8,47,102,.14),0_8px_24px_rgba(8,47,102,.08)] ring-1 ring-white/70 lg:col-span-5">
                            <div>
                                <div className="flex items-center justify-between gap-3">
                                    <h2 className="text-xl font-black tracking-tight text-[#071b3a]">
                                        Priority Inbox
                                    </h2>
                                    <Link
                                        href="/whatsapp/connections"
                                        className="text-xs font-extrabold text-[#0668f8] hover:text-[#075bd8]"
                                    >
                                        View All
                                    </Link>
                                </div>

                                <div className="mt-4 divide-y divide-slate-100">
                                    {(data.priorityInbox || []).map(
                                        (item: any) => (
                                            <div
                                                key={item.id}
                                                className="flex items-center gap-3 rounded-xl px-2 py-3 transition-all hover:bg-slate-50/50"
                                            >
                                                <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#edf5ff] text-xs font-extrabold text-[#0668f8]">
                                                    {item.name
                                                        .split(' ')
                                                        .map(
                                                            (name: string) =>
                                                                name[0],
                                                        )
                                                        .slice(0, 2)
                                                        .join('')}
                                                </span>
                                                <div className="min-w-0 flex-1">
                                                    <div className="flex items-center gap-2">
                                                        <p className="truncate text-sm font-extrabold text-[#071b3a]">
                                                            {item.name}
                                                        </p>
                                                        <span className="rounded-md bg-[#edf5ff] px-2 py-0.5 text-[10px] font-extrabold text-[#0668f8]">
                                                            {item.stage}
                                                        </span>
                                                    </div>
                                                    <p className="truncate text-xs font-semibold text-slate-500">
                                                        {item.message}
                                                    </p>
                                                    <p className="text-[10px] font-bold text-slate-400">
                                                        Source: {item.source}
                                                    </p>
                                                </div>
                                                <span className="shrink-0 text-xs font-extrabold text-rose-500">
                                                    {elapsed(item.sla_due_at)}
                                                </span>
                                            </div>
                                        ),
                                    )}
                                    {!(data.priorityInbox || []).length && (
                                        <div className="py-12 text-center text-sm font-bold text-slate-400">
                                            No priority conversations for this
                                            period.
                                        </div>
                                    )}
                                </div>
                            </div>

                            <div className="mt-4 border-t border-slate-100 pt-3">
                                <Link
                                    href="/whatsapp/connections"
                                    className="flex items-center justify-between text-xs font-black text-[#0668f8] transition-colors hover:text-[#075bd8]"
                                >
                                    <span>Go to Inbox</span>
                                    <ChevronRight className="size-4" />
                                </Link>
                            </div>
                        </Card>
                    </div>

                    <div className="grid gap-5 xl:grid-cols-[1.35fr_1fr]">
                        <Card className="p-5">
                            <div className="flex justify-between gap-3">
                                <h2 className="text-lg font-bold">
                                    Revenue Trend{' '}
                                    <Info className="ml-1 inline size-4 text-slate-400" />
                                </h2>
                                <span className="rounded-lg border px-4 py-2 text-sm">
                                    {dateFilter.label}
                                </span>
                            </div>
                            <div className="mt-4 h-[220px]">
                                <ResponsiveContainer width="100%" height="100%">
                                    <AreaChart data={chart}>
                                        <defs>
                                            <linearGradient
                                                id="rev"
                                                x1="0"
                                                y1="0"
                                                x2="0"
                                                y2="1"
                                            >
                                                <stop
                                                    offset="0"
                                                    stopColor="#1264ed"
                                                    stopOpacity=".24"
                                                />
                                                <stop
                                                    offset="1"
                                                    stopColor="#1264ed"
                                                    stopOpacity="0"
                                                />
                                            </linearGradient>
                                        </defs>
                                        <CartesianGrid
                                            strokeDasharray="3 3"
                                            vertical={false}
                                        />
                                        <XAxis dataKey="name" />
                                        <YAxis />
                                        <Tooltip />
                                        <Area
                                            type="monotone"
                                            dataKey="value"
                                            stroke="#1264ed"
                                            strokeWidth={3}
                                            fill="url(#rev)"
                                        />
                                    </AreaChart>
                                </ResponsiveContainer>
                            </div>
                        </Card>

                        <Card className="p-5">
                            <div className="flex justify-between">
                                <h2 className="text-lg font-bold">Tasks</h2>
                                <Link
                                    href="/operations/tasks"
                                    className="font-semibold text-blue-600"
                                >
                                    View All
                                </Link>
                            </div>
                            <div className="mt-3 divide-y">
                                {(data.todayTasks || []).map(
                                    (task: any, index: number) => (
                                        <div
                                            key={task.id}
                                            className="flex items-center gap-3 py-3"
                                        >
                                            <Circle className="size-4 text-slate-400" />
                                            <span className="min-w-0 flex-1 truncate text-sm">
                                                {task.title}
                                            </span>
                                            <Clock3 className="size-4 text-slate-500" />
                                            <span className="w-20 text-sm text-slate-600">
                                                {task.due_at
                                                    ? new Date(
                                                          task.due_at,
                                                      ).toLocaleTimeString([], {
                                                          hour: '2-digit',
                                                          minute: '2-digit',
                                                      })
                                                    : 'Any time'}
                                            </span>
                                            <span
                                                className={`w-16 rounded px-2 py-1 text-center text-xs ${
                                                    index === 0
                                                        ? 'bg-rose-50 text-rose-600'
                                                        : index < 3
                                                          ? 'bg-amber-50 text-amber-600'
                                                          : 'bg-blue-50 text-blue-600'
                                                }`}
                                            >
                                                {index === 0
                                                    ? 'High'
                                                    : index < 3
                                                      ? 'Medium'
                                                      : 'Low'}
                                            </span>
                                        </div>
                                    ),
                                )}
                                {!(data.todayTasks || []).length && (
                                    <p className="py-12 text-center text-slate-400">
                                        No pending tasks for this period.
                                    </p>
                                )}
                            </div>
                        </Card>
                    </div>
                </div>
            </main>
        </>
    );
}

Dashboard.layout = { breadcrumbs: [{ title: 'Dashboard', href: '/app' }] };
