import { Head, router } from '@inertiajs/react';
import {
    ArrowLeft,
    Calendar,
    Clock3,
    IndianRupee,
    Pencil,
    Plus,
    ShoppingCart,
    Trash2,
    TrendingUp,
    UserRound,
    X,
    Search,
    ChevronDown,
    Filter,
    Upload,
    MessageCircleMore,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import WorkspaceModuleTabs from '@/components/workspace-module-tabs';
import { apiFetch } from '@/lib/api';
import { todayInKolkata } from '@/lib/utils';

type Customer = { id: number; name: string | null; phone_number: string };
type Branch = {
    id: number;
    name: string;
    department?: string | null;
    settings?: Record<string, string> | null;
};
type Assignee = { id: number; name: string; email: string };
type BranchStat = {
    id: number;
    name: string;
    leads_count: number;
    won_count: number;
    pipeline_value: string;
};
type TimelineRow = {
    title: string;
    type: string;
    notes?: string | null;
    branch_name?: string | null;
    created_at: string;
};
type RecordRow = {
    id: number;
    customer_id: number;
    customer: Customer;
    team_id?: number | null;
    assigned_user_id?: number | null;
    branch?: Branch | null;
    assignee?: Assignee | null;
    title?: string;
    topic_key?: string | null;
    order_number?: string;
    status: string;
    status_conclusion?: string | null;
    status_updated_at?: string | null;
    estimated_value?: string | null;
    total_amount?: string;
    currency?: string;
    source?: string | null;
    follow_up_date?: string | null;
    ordered_at?: string;
    notes?: string | null;
    tags?: string[] | null;
    location?: string | null;
    ltv?: string | null;
    duplicate_of_id?: number | null;
    duplicate_of?: { id: number; title: string } | null;
};
type Props = {
    mode: 'leads' | 'orders';
    customers: Customer[];
    branches?: Branch[];
    assignees?: Assignee[];
    branchStats?: BranchStat[];
    branchTimeline?: TimelineRow[];
    records: RecordRow[];
    showCreate?: boolean;
    initialEditId?: number | null;
};

const leadStatuses = [
    'new',
    'cold',
    'warm',
    'hot',
    'not_interested',
    'contacted',
    'qualified',
    'won',
    'lost',
];
const leadStatusLabels: Record<string, string> = {
    new: 'New',
    cold: 'Cold',
    warm: 'Warm',
    hot: 'Hot',
    not_interested: 'Not interested',
    contacted: 'Contacted',
    qualified: 'Qualified',
    won: 'Won',
    lost: 'Lost',
};
const orderStatuses = [
    'pending',
    'confirmed',
    'processing',
    'completed',
    'cancelled',
];
const statusLabel = (value: string) =>
    leadStatusLabels[value] ?? value.replace(/_/g, ' ');

function readError(error: unknown) {
    if (!(error instanceof Error)) {
        return 'Could not save this record.';
    }

    try {
        const data = JSON.parse(error.message) as {
            message?: string;
            errors?: Record<string, string[]>;
        };

        return (
            Object.values(data.errors ?? {})[0]?.[0] ??
            data.message ??
            'Could not save this record.'
        );
    } catch {
        return 'Could not save this record.';
    }
}

export default function SalesPage({
    mode,
    customers,
    branches = [],
    assignees = [],
    branchStats = [],
    branchTimeline = [],
    records,
    showCreate = true,
    initialEditId = null,
}: Props) {
    const isLead = mode === 'leads';
    const statuses = isLead ? leadStatuses : orderStatuses;
    const initialRecord = initialEditId
        ? records.find((record) => record.id === initialEditId)
        : undefined;
    const [editingId, setEditingId] = useState<number | null>(
        initialRecord?.id ?? null,
    );
    const [customerId, setCustomerId] = useState(
        initialRecord ? String(initialRecord.customer_id) : '',
    );
    const [name, setName] = useState(
        initialRecord?.title ?? initialRecord?.order_number ?? '',
    );
    const [status, setStatus] = useState(initialRecord?.status ?? statuses[0]);
    const [amount, setAmount] = useState(
        initialRecord?.estimated_value ?? initialRecord?.total_amount ?? '',
    );
    const [source, setSource] = useState(initialRecord?.source ?? '');
    const [teamId, setTeamId] = useState(String(initialRecord?.team_id ?? ''));
    const [assignedUserId, setAssignedUserId] = useState(
        String(initialRecord?.assigned_user_id ?? ''),
    );
    const [assignmentStrategy, setAssignmentStrategy] = useState('manual');
    const [tags, setTags] = useState((initialRecord?.tags ?? []).join(', '));
    const [location, setLocation] = useState(initialRecord?.location ?? '');
    const [ltv, setLtv] = useState(initialRecord?.ltv ?? '');
    const [date, setDate] = useState(
        initialRecord?.follow_up_date ??
            initialRecord?.ordered_at ??
            (isLead ? '' : todayInKolkata()),
    );
    const [notes, setNotes] = useState(initialRecord?.notes ?? '');
    const [busy, setBusy] = useState(false);
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');
    const [branchFilter, setBranchFilter] = useState('all');
    const [tagFilter, setTagFilter] = useState('');
    const [locationFilter, setLocationFilter] = useState('');
    const [minLtvFilter, setMinLtvFilter] = useState('');
    const [control, setControl] = useState({
        action: 'branch_settings',
        team_id: '',
        user_id: '',
        reassign_user_id: '',
        title: '',
        notes: '',
        amount: '',
        date: todayInKolkata(),
        month: todayInKolkata().slice(0, 7),
        key: 'hierarchy_label',
        value: '',
    });

    const reset = () => {
        setEditingId(null);
        setCustomerId('');
        setName('');
        setStatus(statuses[0]);
        setAmount('');
        setSource('');
        setTeamId('');
        setAssignedUserId('');
        setAssignmentStrategy('manual');
        setTags('');
        setLocation('');
        setLtv('');
        setDate(isLead ? '' : todayInKolkata());
        setNotes('');
    };

    const filtered = records.filter((record) => {
        const text =
            `${record.title ?? record.order_number} ${record.customer.name ?? ''} ${record.customer.phone_number} ${(record.tags ?? []).join(' ')} ${record.location ?? ''}`.toLowerCase();

        return (
            text.includes(search.toLowerCase()) &&
            (statusFilter === 'all' || record.status === statusFilter) &&
            (!isLead ||
                branchFilter === 'all' ||
                String(record.team_id ?? '') === branchFilter) &&
            (!isLead ||
                !tagFilter ||
                (record.tags ?? []).some((tag) =>
                    tag.toLowerCase().includes(tagFilter.toLowerCase()),
                )) &&
            (!isLead ||
                !locationFilter ||
                (record.location ?? '')
                    .toLowerCase()
                    .includes(locationFilter.toLowerCase())) &&
            (!isLead ||
                !minLtvFilter ||
                Number(record.ltv ?? 0) >= Number(minLtvFilter))
        );
    });

    const save = async (event: FormEvent) => {
        event.preventDefault();

        if (!customerId || (isLead && !name.trim())) {
            toast.error(
                isLead
                    ? 'Please select a customer and enter a lead title.'
                    : 'Please select a customer.',
            );

            return;
        }

        const payload = isLead
            ? {
                  customer_id: Number(customerId),
                  title: name.trim(),
                  status,
                  estimated_value: amount || null,
                  source: source.trim() || null,
                  team_id: teamId ? Number(teamId) : null,
                  assigned_user_id: assignedUserId
                      ? Number(assignedUserId)
                      : null,
                  assignment_strategy: assignmentStrategy,
                  follow_up_date: date || null,
                  tags,
                  location: location.trim() || null,
                  ltv: ltv || null,
                  notes: notes.trim() || null,
              }
            : {
                  customer_id: Number(customerId),
                  status,
                  total_amount: amount,
                  currency: 'INR',
                  ordered_at: date,
                  notes: notes.trim() || null,
              };

        setBusy(true);

        try {
            const base = isLead ? 'customer-leads' : 'customer-orders';
            await apiFetch(`/api/${base}${editingId ? `/${editingId}` : ''}`, {
                method: editingId ? 'PUT' : 'POST',
                body: JSON.stringify(payload),
            });
            toast.success(
                `${isLead ? 'Lead' : 'Order'} ${editingId ? 'updated' : 'created'}.`,
            );
            reset();

            router.visit(isLead ? '/sales/leads' : '/sales/orders');
        } catch (error) {
            toast.error(readError(error));
        } finally {
            setBusy(false);
        }
    };

    const edit = (record: RecordRow) => {
        if (!showCreate) {
            router.visit(
                isLead
                    ? `/sales/leads/new?edit=${record.id}`
                    : `/sales/orders/new?edit=${record.id}`,
            );

            return;
        }

        setEditingId(record.id);
        setCustomerId(String(record.customer_id));
        setName(record.title ?? record.order_number ?? '');
        setStatus(record.status);
        setAmount(record.estimated_value ?? record.total_amount ?? '');
        setSource(record.source ?? '');
        setTeamId(String(record.team_id ?? ''));
        setAssignedUserId(String(record.assigned_user_id ?? ''));
        setAssignmentStrategy('manual');
        setTags((record.tags ?? []).join(', '));
        setLocation(record.location ?? '');
        setLtv(record.ltv ?? '');
        setDate(record.follow_up_date ?? record.ordered_at ?? '');
        setNotes(record.notes ?? '');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const remove = async (record: RecordRow) => {
        if (!window.confirm(`Delete this ${isLead ? 'lead' : 'order'}?`)) {
            return;
        }

        try {
            const base = isLead ? 'customer-leads' : 'customer-orders';
            await apiFetch(`/api/${base}/${record.id}`, { method: 'DELETE' });

            if (editingId === record.id) {
                reset();
            }

            toast.success(`${isLead ? 'Lead' : 'Order'} deleted.`);
            router.reload({ only: ['records'] });
        } catch (error) {
            toast.error(readError(error));
        }
    };

    const convertLead = async (record: RecordRow) => {
        try {
            await apiFetch(`/api/v1/business-os/leads/${record.id}/convert`, {
                method: 'POST',
                body: '{}',
            });
            toast.success('Lead converted to a pipeline opportunity.');
        } catch (error) {
            toast.error(readError(error));
        }
    };

    const saveBranchControl = async (event: FormEvent) => {
        event.preventDefault();

        try {
            await apiFetch('/api/customer-leads/branch-control', {
                method: 'POST',
                body: JSON.stringify({
                    action: control.action,
                    team_id: control.team_id ? Number(control.team_id) : null,
                    user_id: control.user_id ? Number(control.user_id) : null,
                    reassign_user_id: control.reassign_user_id
                        ? Number(control.reassign_user_id)
                        : null,
                    title: control.title || null,
                    notes: control.notes || null,
                    amount: control.amount || null,
                    date: control.date || null,
                    month: control.month || null,
                    settings: control.key
                        ? { [control.key]: control.value }
                        : {},
                }),
            });
            toast.success('Branch CRM option saved.');
            router.reload({
                only: [
                    'records',
                    'branches',
                    'branchStats',
                    'branchTimeline',
                    'assignees',
                ],
            });
        } catch (error) {
            toast.error(readError(error));
        }
    };

    const badgeClass = (value: string) => {
        if (['won', 'completed'].includes(value)) {
            return 'bg-[#e5fbf0] text-[#00a500] border border-[#bbf3d6]';
        }

        if (value === 'hot') {
            return 'bg-red-50 text-red-600 border border-red-100';
        }

        if (value === 'warm') {
            return 'bg-orange-50 text-orange-600 border border-orange-100';
        }

        if (value === 'cold') {
            return 'bg-sky-50 text-sky-600 border border-sky-100';
        }

        if (value === 'not_interested') {
            return 'bg-slate-100 text-slate-600 border border-slate-200';
        }

        if (['lost', 'cancelled'].includes(value)) {
            return 'bg-red-50 text-red-600 border border-red-100';
        }

        if (['qualified', 'confirmed'].includes(value)) {
            return 'bg-[#f0edff] text-[#643ff1] border border-[#d6ccfc]';
        }

        return 'bg-amber-50 text-amber-600 border border-amber-100';
    };

    return (
        <>
            <Head title={isLead ? 'Leads' : 'Orders'} />

            {/* Main Page Container with subtle blue/purple gradient background */}
            <div className="flex min-h-[calc(100vh-4rem)] flex-1 flex-col p-4 font-sans md:p-8">
                <Heading
                    title={isLead ? 'Leads Management' : 'Orders Management'}
                    description={
                        isLead
                            ? 'Track and convert multiple sales opportunities.'
                            : 'Manage purchases and fulfillment status.'
                    }
                />

                <div className="mt-6 mb-6 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <WorkspaceModuleTabs className="flex-1" />
                    <div className="flex flex-col gap-2 sm:flex-row">
                        {showCreate ? (
                            <Button
                                variant="outline"
                                asChild
                                className="w-full sm:w-auto"
                            >
                                <a
                                    href={
                                        isLead
                                            ? '/sales/leads'
                                            : '/sales/orders'
                                    }
                                >
                                    <ArrowLeft className="h-4 w-4" />
                                    Back to {isLead ? 'leads' : 'orders'}
                                </a>
                            </Button>
                        ) : (
                            <>
                                <Button
                                    asChild
                                    className="w-full bg-indigo-600 text-white hover:bg-indigo-700 sm:w-auto"
                                >
                                    <a
                                        href={
                                            isLead
                                                ? '/sales/leads/new'
                                                : '/sales/orders/new'
                                        }
                                    >
                                        <Plus className="h-4 w-4" />
                                        New {isLead ? 'Lead' : 'Order'}
                                    </a>
                                </Button>
                                {isLead && (
                                    <Button
                                        variant="outline"
                                        asChild
                                        className="w-full sm:w-auto"
                                    >
                                        <a href="/sales/leads/import">
                                            <Upload className="h-4 w-4" />
                                            Bulk import leads
                                        </a>
                                    </Button>
                                )}
                            </>
                        )}
                    </div>
                </div>

                {isLead && !showCreate && (
                    <div className="mb-6 grid gap-4 xl:grid-cols-[1.2fr_0.8fr]">
                        <form
                            onSubmit={saveBranchControl}
                            className="rounded-2xl border border-[#e1e6f5] bg-white p-5 shadow-sm"
                        >
                            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 className="text-[17px] font-semibold text-gray-900">
                                        Branch CRM controls
                                    </h2>
                                    <p className="text-[13px] text-gray-500">
                                        Hierarchy, WhatsApp, templates,
                                        expenses, beat plan, targets, hours,
                                        offboarding.
                                    </p>
                                </div>
                                <Button
                                    type="submit"
                                    className="bg-indigo-600 text-white hover:bg-indigo-700"
                                >
                                    Save option
                                </Button>
                            </div>
                            <div className="grid gap-3 md:grid-cols-4">
                                <select
                                    value={control.action}
                                    onChange={(e) =>
                                        setControl({
                                            ...control,
                                            action: e.target.value,
                                        })
                                    }
                                    className="h-10 rounded-md border border-gray-200 px-3 text-sm"
                                >
                                    <option value="branch_settings">
                                        Branch labels/mapping
                                    </option>
                                    <option value="activity">
                                        Activity timeline
                                    </option>
                                    <option value="expense">
                                        Expense tracker
                                    </option>
                                    <option value="beat_plan">Beat plan</option>
                                    <option value="target">
                                        Targets & incentives
                                    </option>
                                    <option value="offboard">
                                        Offboarding reassign
                                    </option>
                                </select>
                                <select
                                    value={control.team_id}
                                    onChange={(e) =>
                                        setControl({
                                            ...control,
                                            team_id: e.target.value,
                                        })
                                    }
                                    className="h-10 rounded-md border border-gray-200 px-3 text-sm"
                                >
                                    <option value="">All / no branch</option>
                                    {branches.map((branch) => (
                                        <option
                                            key={branch.id}
                                            value={branch.id}
                                        >
                                            {branch.name}
                                        </option>
                                    ))}
                                </select>
                                <select
                                    value={control.user_id}
                                    onChange={(e) =>
                                        setControl({
                                            ...control,
                                            user_id: e.target.value,
                                        })
                                    }
                                    className="h-10 rounded-md border border-gray-200 px-3 text-sm"
                                >
                                    <option value="">Employee optional</option>
                                    {assignees.map((user) => (
                                        <option key={user.id} value={user.id}>
                                            {user.name}
                                        </option>
                                    ))}
                                </select>
                                <select
                                    value={control.reassign_user_id}
                                    onChange={(e) =>
                                        setControl({
                                            ...control,
                                            reassign_user_id: e.target.value,
                                        })
                                    }
                                    className="h-10 rounded-md border border-gray-200 px-3 text-sm"
                                >
                                    <option value="">Reassign to</option>
                                    {assignees.map((user) => (
                                        <option key={user.id} value={user.id}>
                                            {user.name}
                                        </option>
                                    ))}
                                </select>
                                <Input
                                    value={control.title}
                                    onChange={(e) =>
                                        setControl({
                                            ...control,
                                            title: e.target.value,
                                        })
                                    }
                                    placeholder="Title / route / target name"
                                />
                                <Input
                                    value={control.amount}
                                    onChange={(e) =>
                                        setControl({
                                            ...control,
                                            amount: e.target.value,
                                        })
                                    }
                                    placeholder="Amount / target"
                                    type="number"
                                />
                                <Input
                                    value={control.date}
                                    onChange={(e) =>
                                        setControl({
                                            ...control,
                                            date: e.target.value,
                                        })
                                    }
                                    type="date"
                                />
                                <Input
                                    value={control.month}
                                    onChange={(e) =>
                                        setControl({
                                            ...control,
                                            month: e.target.value,
                                        })
                                    }
                                    type="month"
                                />
                                <select
                                    value={control.key}
                                    onChange={(e) =>
                                        setControl({
                                            ...control,
                                            key: e.target.value,
                                        })
                                    }
                                    className="h-10 rounded-md border border-gray-200 px-3 text-sm"
                                >
                                    <option value="hierarchy_label">
                                        Branch hierarchy label
                                    </option>
                                    <option value="data_scope">
                                        Data scope
                                    </option>
                                    <option value="whatsapp_instance_id">
                                        Branch WhatsApp mapping
                                    </option>
                                    <option value="template_group">
                                        Templates per branch
                                    </option>
                                    <option value="working_hours">
                                        Working-hour restriction
                                    </option>
                                    <option value="proof_url">
                                        Expense proof URL
                                    </option>
                                    <option value="incentive_amount">
                                        Incentive amount
                                    </option>
                                </select>
                                <Input
                                    value={control.value}
                                    onChange={(e) =>
                                        setControl({
                                            ...control,
                                            value: e.target.value,
                                        })
                                    }
                                    placeholder="Value e.g. Head Office / 10:00-18:00"
                                />
                                <Input
                                    className="md:col-span-2"
                                    value={control.notes}
                                    onChange={(e) =>
                                        setControl({
                                            ...control,
                                            notes: e.target.value,
                                        })
                                    }
                                    placeholder="Notes / stops / policy"
                                />
                            </div>
                        </form>
                        <div className="rounded-2xl border border-[#e1e6f5] bg-white p-5 shadow-sm">
                            <h2 className="mb-3 text-[17px] font-semibold text-gray-900">
                                Branch comparison
                            </h2>
                            <div className="space-y-2">
                                {branchStats.map((stat) => (
                                    <div
                                        key={stat.id}
                                        className="flex items-center justify-between rounded-lg bg-gray-50 px-3 py-2 text-sm"
                                    >
                                        <span>{stat.name}</span>
                                        <span>
                                            {Number(stat.leads_count)} leads ·{' '}
                                            {Number(stat.won_count)} won · ₹
                                            {Number(
                                                stat.pipeline_value ?? 0,
                                            ).toLocaleString('en-IN')}
                                        </span>
                                    </div>
                                ))}
                                {!branchStats.length && (
                                    <p className="text-sm text-gray-500">
                                        No branch data yet.
                                    </p>
                                )}
                            </div>
                            <h3 className="mt-4 mb-2 text-sm font-semibold text-gray-700">
                                Activity timeline
                            </h3>
                            <div className="space-y-2">
                                {branchTimeline.map((row, index) => (
                                    <div
                                        key={index}
                                        className="rounded-lg border border-gray-100 px-3 py-2 text-xs text-gray-600"
                                    >
                                        {row.branch_name ?? 'Branch'} ·{' '}
                                        {row.type}: {row.title}
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                )}

                <div
                    className={`grid items-start gap-6 ${showCreate ? 'mx-auto w-full max-w-3xl' : 'grid-cols-1'}`}
                >
                    {/* Left Column: Form Card */}
                    {showCreate && (
                        <div className="flex flex-col overflow-hidden rounded-2xl border border-[#e1e6f5] shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
                            <div className="relative overflow-hidden border-b border-slate-200/80 bg-white/90 px-6 pt-6 pb-8 text-slate-950 backdrop-blur-xl dark:border-slate-800 dark:bg-card/95 dark:text-white">
                                <div className="relative z-10">
                                    <h2 className="mb-1 text-[20px] font-medium tracking-tight">
                                        {editingId
                                            ? `Edit ${isLead ? 'lead' : 'order'}`
                                            : `New ${isLead ? 'lead' : 'order'}`}
                                    </h2>
                                    <p className="mb-5 text-[13px] font-medium text-slate-500 dark:text-slate-400">
                                        Link this record to a customer
                                    </p>

                                    {/* Customer Select - Styled like a search bar */}
                                    <div className="group relative">
                                        <div className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                                            <UserRound className="h-4 w-4 text-slate-400 transition-colors group-focus-within:text-primary" />
                                        </div>
                                        <select
                                            value={customerId}
                                            onChange={(event) =>
                                                setCustomerId(
                                                    event.target.value,
                                                )
                                            }
                                            className="h-11 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white/85 pr-10 pl-10 text-[14px] font-medium text-slate-900 shadow-sm backdrop-blur-md transition-all outline-none hover:border-primary/40 focus:border-primary/50 focus:ring-2 focus:ring-primary/20 dark:border-slate-700 dark:bg-slate-900/80 dark:text-slate-100"
                                        >
                                            <option
                                                value=""
                                                className="text-slate-500"
                                            >
                                                Select customer
                                            </option>
                                            {customers.map((customer) => (
                                                <option
                                                    key={customer.id}
                                                    value={customer.id}
                                                    className="bg-white text-gray-900"
                                                >
                                                    {customer.name ?? 'Unnamed'}{' '}
                                                    — {customer.phone_number}
                                                </option>
                                            ))}
                                        </select>
                                        <div className="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5">
                                            <ChevronDown className="h-4 w-4 text-slate-400" />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {/* White Body of the Form */}
                            <div className="bg-white p-6">
                                {customers.length ? (
                                    <form className="space-y-5" onSubmit={save}>
                                        {isLead ? (
                                            <div>
                                                <label className="mb-1.5 block text-[13px] font-medium text-gray-700">
                                                    Lead title{' '}
                                                    <span className="text-red-500">
                                                        *
                                                    </span>
                                                </label>
                                                <Input
                                                    value={name}
                                                    onChange={(event) =>
                                                        setName(
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder="e.g. Website redesign"
                                                    className="h-10 border-gray-200 bg-gray-50/50 transition-colors focus:border-[#643ff1] focus:bg-white"
                                                />
                                            </div>
                                        ) : (
                                            <div>
                                                <label className="mb-1.5 block text-[13px] font-medium text-gray-700">
                                                    Order ID
                                                </label>
                                                <Input
                                                    value={
                                                        editingId
                                                            ? name
                                                            : 'Generated automatically after save'
                                                    }
                                                    readOnly
                                                    className="h-10 border-gray-200 bg-gray-100 text-gray-500"
                                                />
                                            </div>
                                        )}
                                        <div className="grid grid-cols-2 gap-4">
                                            <div>
                                                <label className="mb-1.5 block text-[13px] font-medium text-gray-700">
                                                    Status
                                                </label>
                                                <div className="relative">
                                                    <select
                                                        value={status}
                                                        onChange={(event) =>
                                                            setStatus(
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        className="h-10 w-full appearance-none rounded-md border border-gray-200 bg-gray-50/50 px-3 pr-8 text-[14px] capitalize transition-colors outline-none focus:border-[#643ff1] focus:bg-white focus:ring-1 focus:ring-[#643ff1]"
                                                    >
                                                        {statuses.map(
                                                            (item) => (
                                                                <option
                                                                    key={item}
                                                                    value={item}
                                                                >
                                                                    {statusLabel(
                                                                        item,
                                                                    )}
                                                                </option>
                                                            ),
                                                        )}
                                                    </select>
                                                    <div className="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                                        <ChevronDown className="h-4 w-4 text-gray-400" />
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <label className="mb-1.5 block text-[13px] font-medium text-gray-700">
                                                    {isLead
                                                        ? 'Estimated value'
                                                        : 'Total amount'}{' '}
                                                    <span className="text-red-500">
                                                        *
                                                    </span>
                                                </label>
                                                <div className="relative">
                                                    <div className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                                        <IndianRupee className="h-3.5 w-3.5 text-gray-400" />
                                                    </div>
                                                    <Input
                                                        type="number"
                                                        min="0"
                                                        step="0.01"
                                                        value={amount}
                                                        onChange={(event) =>
                                                            setAmount(
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        placeholder="0.00"
                                                        className="h-10 border-gray-200 bg-gray-50/50 pl-8 transition-colors focus:border-[#643ff1] focus:bg-white"
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                        {isLead && (
                                            <div>
                                                <label className="mb-1.5 block text-[13px] font-medium text-gray-700">
                                                    Source
                                                </label>
                                                <Input
                                                    value={source}
                                                    onChange={(event) =>
                                                        setSource(
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder="WhatsApp, referral, website…"
                                                    className="h-10 border-gray-200 bg-gray-50/50 focus:border-[#643ff1] focus:bg-white"
                                                />
                                            </div>
                                        )}
                                        {isLead && (
                                            <div className="grid gap-4 md:grid-cols-3">
                                                <div>
                                                    <label className="mb-1.5 block text-[13px] font-medium text-gray-700">
                                                        Branch
                                                    </label>
                                                    <select
                                                        value={teamId}
                                                        onChange={(event) =>
                                                            setTeamId(
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        className="h-10 w-full rounded-md border border-gray-200 bg-gray-50/50 px-3 text-[14px] outline-none focus:border-[#643ff1]"
                                                    >
                                                        <option value="">
                                                            No branch
                                                        </option>
                                                        {branches.map(
                                                            (branch) => (
                                                                <option
                                                                    key={
                                                                        branch.id
                                                                    }
                                                                    value={
                                                                        branch.id
                                                                    }
                                                                >
                                                                    {
                                                                        branch.name
                                                                    }
                                                                </option>
                                                            ),
                                                        )}
                                                    </select>
                                                </div>
                                                <div>
                                                    <label className="mb-1.5 block text-[13px] font-medium text-gray-700">
                                                        Assign to
                                                    </label>
                                                    <select
                                                        value={assignedUserId}
                                                        onChange={(event) =>
                                                            setAssignedUserId(
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        className="h-10 w-full rounded-md border border-gray-200 bg-gray-50/50 px-3 text-[14px] outline-none focus:border-[#643ff1]"
                                                    >
                                                        <option value="">
                                                            Auto / unassigned
                                                        </option>
                                                        {assignees.map(
                                                            (user) => (
                                                                <option
                                                                    key={
                                                                        user.id
                                                                    }
                                                                    value={
                                                                        user.id
                                                                    }
                                                                >
                                                                    {user.name}
                                                                </option>
                                                            ),
                                                        )}
                                                    </select>
                                                </div>
                                                <div>
                                                    <label className="mb-1.5 block text-[13px] font-medium text-gray-700">
                                                        Auto assign
                                                    </label>
                                                    <select
                                                        value={
                                                            assignmentStrategy
                                                        }
                                                        onChange={(event) =>
                                                            setAssignmentStrategy(
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        className="h-10 w-full rounded-md border border-gray-200 bg-gray-50/50 px-3 text-[14px] outline-none focus:border-[#643ff1]"
                                                    >
                                                        <option value="manual">
                                                            Manual
                                                        </option>
                                                        <option value="round_robin">
                                                            Round-robin
                                                        </option>
                                                        <option value="workload">
                                                            Workload
                                                        </option>
                                                    </select>
                                                </div>
                                            </div>
                                        )}
                                        {isLead && (
                                            <div className="grid gap-4 md:grid-cols-3">
                                                <div>
                                                    <label className="mb-1.5 block text-[13px] font-medium text-gray-700">
                                                        Tags
                                                    </label>
                                                    <Input
                                                        value={tags}
                                                        onChange={(event) =>
                                                            setTags(
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        placeholder="hot, nri, premium"
                                                    />
                                                </div>
                                                <div>
                                                    <label className="mb-1.5 block text-[13px] font-medium text-gray-700">
                                                        Location
                                                    </label>
                                                    <Input
                                                        value={location}
                                                        onChange={(event) =>
                                                            setLocation(
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        placeholder="City / area / pincode"
                                                    />
                                                </div>
                                                <div>
                                                    <label className="mb-1.5 block text-[13px] font-medium text-gray-700">
                                                        LTV
                                                    </label>
                                                    <Input
                                                        type="number"
                                                        value={ltv}
                                                        onChange={(event) =>
                                                            setLtv(
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        placeholder="Expected lifetime value"
                                                    />
                                                </div>
                                            </div>
                                        )}
                                        <div>
                                            <label className="mb-1.5 block text-[13px] font-medium text-gray-700">
                                                {isLead
                                                    ? 'Follow-up date'
                                                    : 'Order date'}
                                                {!isLead && ' *'}
                                            </label>
                                            <div className="relative">
                                                <Input
                                                    type="date"
                                                    value={date}
                                                    onChange={(event) =>
                                                        setDate(
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="h-10 border-gray-200 bg-gray-50/50 focus:border-[#643ff1] focus:bg-white"
                                                />
                                            </div>
                                        </div>
                                        <div>
                                            <label className="mb-1.5 block text-[13px] font-medium text-gray-700">
                                                Notes
                                            </label>
                                            <Textarea
                                                value={notes}
                                                onChange={(event) =>
                                                    setNotes(event.target.value)
                                                }
                                                className="min-h-[100px] resize-none border-gray-200 bg-gray-50/50 focus:border-[#643ff1] focus:bg-white"
                                                placeholder="Add any optional details here…"
                                            />
                                        </div>
                                        <div className="flex gap-3 pt-2">
                                            <Button
                                                type="submit"
                                                className="h-11 flex-1 rounded-xl bg-indigo-600 text-[14px] font-medium text-white shadow-lg shadow-indigo-500/20 transition-all hover:bg-indigo-700"
                                                disabled={busy}
                                            >
                                                {busy ? (
                                                    <div className="flex items-center gap-2">
                                                        <span className="h-4 w-4 animate-spin rounded-full border-2 border-white/20 border-t-white"></span>
                                                        Saving…
                                                    </div>
                                                ) : (
                                                    <div className="flex items-center gap-2">
                                                        <Plus className="h-4 w-4" />
                                                        {editingId
                                                            ? 'Update Record'
                                                            : 'Create Record'}
                                                    </div>
                                                )}
                                            </Button>
                                            {editingId && (
                                                <Button
                                                    type="button"
                                                    size="icon"
                                                    variant="outline"
                                                    onClick={reset}
                                                    className="h-11 w-11 rounded-lg border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-900"
                                                >
                                                    <X className="h-4 w-4" />
                                                </Button>
                                            )}
                                        </div>
                                    </form>
                                ) : (
                                    <div className="rounded-xl border border-dashed border-gray-200 bg-gray-50/50 px-6 py-10 text-center text-[14px] text-gray-500">
                                        <UserRound className="mx-auto mb-3 h-10 w-10 text-gray-300" />
                                        Create a customer first before adding{' '}
                                        {mode}.
                                    </div>
                                )}
                            </div>
                        </div>
                    )}

                    {/* Right Column: Records List */}
                    {!showCreate && (
                        <div className="flex flex-col overflow-hidden rounded-2xl border border-[#e1e6f5] bg-white shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
                            {/* List Header */}
                            <div className="flex flex-col gap-4 border-b border-[#e1e6f5] bg-white p-6 sm:flex-row sm:items-center sm:justify-between">
                                <div className="flex items-center gap-3">
                                    <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#f0edff]">
                                        {isLead ? (
                                            <TrendingUp className="h-5 w-5 text-[#643ff1]" />
                                        ) : (
                                            <ShoppingCart className="h-5 w-5 text-[#643ff1]" />
                                        )}
                                    </div>
                                    <div>
                                        <h2 className="text-[17px] font-medium text-gray-900">
                                            {isLead
                                                ? 'Pipeline Overview'
                                                : 'Recent Orders'}
                                        </h2>
                                        <p className="mt-0.5 text-[13px] font-medium text-gray-500">
                                            <span className="font-medium text-[#643ff1]">
                                                {filtered.length}
                                            </span>{' '}
                                            matching records
                                        </p>
                                    </div>
                                </div>

                                <div className="flex flex-col gap-3 sm:flex-row">
                                    <div className="relative">
                                        <div className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                            <Search className="h-4 w-4 text-gray-400" />
                                        </div>
                                        <Input
                                            value={search}
                                            onChange={(event) =>
                                                setSearch(event.target.value)
                                            }
                                            placeholder="Search records…"
                                            className="h-10 rounded-lg border-gray-200 bg-gray-50/50 pl-9 focus:border-[#643ff1] focus:bg-white sm:w-48"
                                        />
                                    </div>
                                    <div className="relative">
                                        <div className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                            <Filter className="h-3.5 w-3.5 text-gray-400" />
                                        </div>
                                        <select
                                            value={statusFilter}
                                            onChange={(event) =>
                                                setStatusFilter(
                                                    event.target.value,
                                                )
                                            }
                                            className="h-10 w-full appearance-none rounded-lg border border-gray-200 bg-gray-50/50 pr-8 pl-9 text-[13px] font-medium capitalize transition-colors outline-none focus:border-[#643ff1] focus:bg-white focus:ring-1 focus:ring-[#643ff1] sm:w-40"
                                        >
                                            <option value="all">
                                                All statuses
                                            </option>
                                            {statuses.map((item) => (
                                                <option key={item} value={item}>
                                                    {statusLabel(item)}
                                                </option>
                                            ))}
                                        </select>
                                        <div className="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                            <ChevronDown className="h-4 w-4 text-gray-400" />
                                        </div>
                                    </div>
                                    {isLead && (
                                        <div className="relative">
                                            <select
                                                value={branchFilter}
                                                onChange={(event) =>
                                                    setBranchFilter(
                                                        event.target.value,
                                                    )
                                                }
                                                className="h-10 w-full appearance-none rounded-lg border border-gray-200 bg-gray-50/50 px-3 pr-8 text-[13px] font-medium outline-none focus:border-[#643ff1] sm:w-40"
                                            >
                                                <option value="all">
                                                    All branches
                                                </option>
                                                <option value="">
                                                    No branch
                                                </option>
                                                {branches.map((branch) => (
                                                    <option
                                                        key={branch.id}
                                                        value={branch.id}
                                                    >
                                                        {branch.name}
                                                    </option>
                                                ))}
                                            </select>
                                            <div className="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                                <ChevronDown className="h-4 w-4 text-gray-400" />
                                            </div>
                                        </div>
                                    )}
                                    {isLead && (
                                        <div className="grid gap-2 sm:grid-cols-3">
                                            <Input
                                                value={tagFilter}
                                                onChange={(event) =>
                                                    setTagFilter(
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder="Tag"
                                                className="h-10"
                                            />
                                            <Input
                                                value={locationFilter}
                                                onChange={(event) =>
                                                    setLocationFilter(
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder="Location"
                                                className="h-10"
                                            />
                                            <Input
                                                value={minLtvFilter}
                                                onChange={(event) =>
                                                    setMinLtvFilter(
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder="Min LTV"
                                                type="number"
                                                className="h-10"
                                            />
                                        </div>
                                    )}
                                </div>
                            </div>
                            <div className="bg-[#fcfcfd] p-4 sm:p-6">
                                {filtered.length ? (
                                    <div className="space-y-4">
                                        {filtered.map((record) => (
                                            <div
                                                key={record.id}
                                                className="group rounded-xl border border-gray-200/75 bg-white p-5 shadow-sm transition-all duration-200 hover:border-[#d6ccfc] hover:shadow-md"
                                            >
                                                <div className="flex items-start justify-between gap-4">
                                                    <div className="min-w-0 flex-1">
                                                        <div className="flex flex-wrap items-center gap-3">
                                                            <h3 className="truncate text-[16px] font-medium text-gray-900">
                                                                {record.title ??
                                                                    record.order_number}
                                                            </h3>
                                                            <Badge
                                                                className={`px-2.5 py-0.5 font-medium shadow-none ${badgeClass(record.status)}`}
                                                            >
                                                                {statusLabel(
                                                                    record.status,
                                                                )}
                                                            </Badge>
                                                        </div>

                                                        <div className="mt-2.5 flex flex-wrap gap-x-6 gap-y-2 text-[13px]">
                                                            <div className="flex items-center gap-1.5 font-medium text-gray-600">
                                                                <UserRound className="h-4 w-4 text-gray-400" />
                                                                {record.customer
                                                                    .name ??
                                                                    'Unnamed'}
                                                                <span className="mx-0.5 text-gray-300">
                                                                    |
                                                                </span>
                                                                {
                                                                    record
                                                                        .customer
                                                                        .phone_number
                                                                }
                                                            </div>
                                                            <div className="flex items-center gap-1.5 font-medium text-gray-800">
                                                                <IndianRupee className="h-3.5 w-3.5 text-gray-500" />
                                                                {Number(
                                                                    record.estimated_value ??
                                                                        record.total_amount ??
                                                                        0,
                                                                ).toLocaleString(
                                                                    'en-IN',
                                                                    {
                                                                        minimumFractionDigits: 2,
                                                                    },
                                                                )}
                                                            </div>
                                                            {isLead && (
                                                                <div className="flex items-center gap-1.5 text-gray-500">
                                                                    Branch:{' '}
                                                                    {record
                                                                        .branch
                                                                        ?.name ??
                                                                        'No branch'}
                                                                </div>
                                                            )}
                                                            {isLead && (
                                                                <div className="flex items-center gap-1.5 text-gray-500">
                                                                    Owner:{' '}
                                                                    {record
                                                                        .assignee
                                                                        ?.name ??
                                                                        'Unassigned'}
                                                                </div>
                                                            )}
                                                            {isLead &&
                                                                (record.location ||
                                                                    record.ltv ||
                                                                    (
                                                                        record.tags ??
                                                                        []
                                                                    ).length >
                                                                        0) && (
                                                                    <div className="flex items-center gap-1.5 text-gray-500">
                                                                        {(
                                                                            record.tags ??
                                                                            []
                                                                        ).join(
                                                                            ', ',
                                                                        ) ||
                                                                            'No tags'}{' '}
                                                                        ·{' '}
                                                                        {record.location ??
                                                                            'No location'}{' '}
                                                                        · LTV ₹
                                                                        {Number(
                                                                            record.ltv ??
                                                                                0,
                                                                        ).toLocaleString(
                                                                            'en-IN',
                                                                        )}
                                                                    </div>
                                                                )}
                                                            {isLead &&
                                                                record.duplicate_of_id && (
                                                                    <Badge className="border-orange-200 bg-orange-50 text-orange-700">
                                                                        Duplicate
                                                                        lead
                                                                    </Badge>
                                                                )}
                                                            {(record.follow_up_date ||
                                                                record.ordered_at) && (
                                                                <div className="flex items-center gap-1.5 text-gray-500">
                                                                    <Calendar className="h-3.5 w-3.5 text-gray-400" />
                                                                    {record.follow_up_date ??
                                                                        record.ordered_at}
                                                                </div>
                                                            )}
                                                        </div>
                                                    </div>

                                                    <div className="flex items-center gap-1 transition-opacity group-hover:opacity-100 sm:opacity-0">
                                                        {isLead &&
                                                            record.status ===
                                                                'qualified' && (
                                                                <Button
                                                                    size="sm"
                                                                    variant="outline"
                                                                    onClick={() =>
                                                                        convertLead(
                                                                            record,
                                                                        )
                                                                    }
                                                                    className="mr-2 h-8 border-[#643ff1] text-[12px] text-[#643ff1] hover:bg-[#f0edff] hover:text-[#522fd6]"
                                                                >
                                                                    Convert
                                                                </Button>
                                                            )}
                                                        <Button
                                                            size="icon"
                                                            variant="ghost"
                                                            onClick={() =>
                                                                edit(record)
                                                            }
                                                            className="h-8 w-8 rounded-md text-gray-400 hover:bg-[#f0edff] hover:text-[#643ff1]"
                                                        >
                                                            <Pencil className="h-4 w-4" />
                                                        </Button>
                                                        <Button
                                                            size="icon"
                                                            variant="ghost"
                                                            onClick={() =>
                                                                remove(record)
                                                            }
                                                            className="h-8 w-8 rounded-md text-gray-400 hover:bg-red-50 hover:text-red-600"
                                                        >
                                                            <Trash2 className="h-4 w-4" />
                                                        </Button>
                                                    </div>
                                                </div>

                                                {(record.notes ||
                                                    record.source) && (
                                                    <div className="mt-4 flex flex-col gap-2 border-t border-gray-100 pt-3">
                                                        {record.source && (
                                                            <div className="text-[12px] text-gray-500">
                                                                <span className="font-medium text-gray-600">
                                                                    Source:
                                                                </span>{' '}
                                                                {record.source}
                                                            </div>
                                                        )}
                                                        {record.notes && (
                                                            <p className="rounded-lg border border-gray-100/75 bg-gray-50 p-2.5 text-[13px] leading-relaxed text-gray-600">
                                                                {record.notes}
                                                            </p>
                                                        )}
                                                    </div>
                                                )}
                                                {isLead && (
                                                    <div className="mt-4 rounded-xl border border-indigo-100 bg-indigo-50/60 p-3.5">
                                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                                            <div className="flex items-center gap-2 text-[13px] font-semibold text-indigo-950">
                                                                <MessageCircleMore className="h-4 w-4 text-indigo-600" />
                                                                Lead status
                                                                report
                                                            </div>
                                                            <Badge
                                                                className={`px-2.5 py-0.5 font-medium shadow-none ${badgeClass(record.status)}`}
                                                            >
                                                                Current:{' '}
                                                                {statusLabel(
                                                                    record.status,
                                                                )}
                                                            </Badge>
                                                        </div>
                                                        <p className="mt-2 text-[13px] leading-relaxed text-slate-700">
                                                            {record.status_conclusion ??
                                                                'No clear customer response yet; status will update automatically after the next inbound chat message.'}
                                                        </p>
                                                        {record.status_updated_at && (
                                                            <div className="mt-2 flex items-center gap-1.5 text-[11px] text-slate-500">
                                                                <Clock3 className="h-3.5 w-3.5" />
                                                                Updated from
                                                                chat{' '}
                                                                {new Date(
                                                                    record.status_updated_at,
                                                                ).toLocaleString(
                                                                    'en-IN',
                                                                )}
                                                            </div>
                                                        )}
                                                    </div>
                                                )}
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <div className="flex flex-col items-center justify-center rounded-2xl border border-dashed border-gray-200 bg-white px-6 py-16 text-center">
                                        <div className="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-gray-50">
                                            <ShoppingCart className="h-6 w-6 text-gray-400" />
                                        </div>
                                        <h3 className="text-[15px] font-medium text-gray-900">
                                            No {mode} found
                                        </h3>
                                        <p className="mt-1 max-w-sm text-[13px] text-gray-500">
                                            {isLead
                                                ? 'Select New Lead to create your first lead.'
                                                : 'Select New Order to create your first order.'}
                                        </p>
                                    </div>
                                )}
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}
