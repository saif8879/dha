import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Ban,
    ChevronDown,
    ChevronUp,
    Clipboard,
    Download,
    Edit3,
    Eye,
    FileSpreadsheet,
    Plus,
    Printer,
    Search,
    ShieldCheck,
    Trash2,
    UsersRound,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import type { Plan, User } from '@/types';

type PermissionOption = { key: string; label: string };
type PermissionGroup = { group: string; permissions: PermissionOption[] };
type PlanOption = Pick<Plan, 'id' | 'name' | 'is_active'> & {
    page_permissions?: string[] | null;
};
type UserWithPlan = User & {
    raw_onboarding_text?: string | null;
    plan?: PlanOption | null;
    page_permissions?: PermissionOption[];
    registration_onboarding?: {
        current_step?: number;
        furthest_step?: number;
        completed_at?: string | null;
        organization?: string | null;
        phone?: string | null;
        timezone?: string | null;
        language?: string | null;
        currency?: string | null;
        website_url?: string | null;
        website_logo_url?: string | null;
        website_title?: string | null;
        website_description?: string | null;
        lead_sources?: string[] | null;
        products?: string[] | null;
        current_role?: string | null;
        team_size?: string | null;
        discovery_source?: string | null;
        call_request?: { status?: string | null } | null;
    } | null;
    whatsapp_instances_count: number;
    customers_count: number;
    conversations_count: number;
    analytics_events_count: number;
};
type Props = {
    users: UserWithPlan[];
    halfRegisteredUsers: UserWithPlan[];
    stats: {
        total: number;
        active: number;
        inactive: number;
        blocked: number;
    };
    planFeatureEnabled: boolean;
    plans: PlanOption[];
    permissionGroups: PermissionGroup[];
};
type SortKey = 'name' | 'email' | 'plan' | 'status' | 'created';

function SortHead({
    label,
    column,
    activeColumn,
    direction,
    onSort,
}: {
    label: string;
    column: SortKey;
    activeColumn: SortKey;
    direction: 'asc' | 'desc';
    onSort: (column: SortKey) => void;
}) {
    return (
        <button
            type="button"
            onClick={() => onSort(column)}
            className="inline-flex items-center gap-1 font-semibold"
        >
            {label}
            {activeColumn === column &&
                (direction === 'asc' ? (
                    <ChevronUp className="size-3" />
                ) : (
                    <ChevronDown className="size-3" />
                ))}
        </button>
    );
}

const toneOptions = [
    'Professional',
    'Friendly',
    'Warm',
    'Casual',
    'Empathetic',
    'Concise',
    'Persuasive',
    'Formal',
];
const emptyForm = {
    name: '',
    email: '',
    mobile: '',
    plan_id: '',
    ai_reply_tone: '',
    business_name: '',
    raw_onboarding_text: '',
    timezone: 'Asia/Kolkata',
    language: 'English',
    currency: 'INR',
    website_url: '',
    website_logo_url: '',
    website_title: '',
    website_description: '',
    lead_sources: [] as string[],
    products: [] as string[],
    current_role: '',
    team_size: '',
    discovery_source: '',
    callback_requested: false,
    permissions: [] as string[],
};

const registrationOptions = {
    lead_sources: [
        ['facebook_lead_ads', 'Facebook Lead Ads'],
        ['online_ads', 'Online Ads'],
        ['website_form', 'Website / Form'],
        ['offline_sources', 'Offline Sources'],
        ['spreadsheets', 'Spreadsheets'],
        ['email', 'Email'],
        ['other', 'Other'],
    ],
    products: [
        ['lead_management_crm', 'Lead Management CRM'],
        ['whatsapp_automation', 'WhatsApp Automation'],
        ['ai_customer_support_agent', 'AI Customer Support Agent'],
    ],
    roles: [
        ['business_owner', 'Business Owner'],
        ['sales_manager', 'Sales Manager'],
        ['sales_team_member', 'Sales Team Member'],
        ['marketing_manager', 'Marketing Manager'],
        ['sales_coach_trainer', 'Sales Coach / Trainer'],
        ['marketing_agency', 'Marketing Agency'],
        ['other', 'Other'],
    ],
    team_sizes: [
        ['just_me', 'Just Me'],
        ['2_5', '2–5'],
        ['6_10', '6–10'],
        ['11_25', '11–25'],
        ['26_50', '26–50'],
        ['51_plus', '51+'],
    ],
    discovery_sources: [
        ['website', 'Website'],
        ['google_ads', 'Google Ads'],
        ['facebook_ads', 'Facebook Ads'],
        ['instagram_reels', 'Instagram Reels'],
        ['referral', 'Referral'],
        ['youtube', 'YouTube'],
        ['friends_family', 'Friends / Family'],
        ['other', 'Other'],
    ],
} as const;

function PermissionSelector({
    groups,
    selected,
    onChange,
}: {
    groups: PermissionGroup[];
    selected: string[];
    onChange: (keys: string[]) => void;
}) {
    const allKeys = groups.flatMap((group) =>
        group.permissions.map((permission) => permission.key),
    );
    const toggle = (key: string) =>
        onChange(
            selected.includes(key)
                ? selected.filter((item) => item !== key)
                : [...selected, key],
        );

    return (
        <div className="space-y-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p className="text-sm font-semibold text-slate-900">
                        Page permissions
                    </p>
                    <p className="text-xs text-slate-500">
                        {selected.length} of {allKeys.length} pages selected
                    </p>
                </div>
                <div className="flex gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => onChange(allKeys)}
                    >
                        Select all
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => onChange([])}
                    >
                        Clear
                    </Button>
                </div>
            </div>
            <div className="grid gap-3 md:grid-cols-2">
                {groups.map((group) => {
                    const groupKeys = group.permissions.map(
                        (permission) => permission.key,
                    );
                    const complete = groupKeys.every((key) =>
                        selected.includes(key),
                    );

                    return (
                        <div
                            key={group.group}
                            className="rounded-lg border border-slate-200 bg-white p-3"
                        >
                            <button
                                type="button"
                                onClick={() =>
                                    onChange(
                                        complete
                                            ? selected.filter(
                                                  (key) =>
                                                      !groupKeys.includes(key),
                                              )
                                            : Array.from(
                                                  new Set([
                                                      ...selected,
                                                      ...groupKeys,
                                                  ]),
                                              ),
                                    )
                                }
                                className="mb-2 flex w-full items-center justify-between text-left"
                            >
                                <span className="text-xs font-semibold tracking-wide text-slate-700 uppercase">
                                    {group.group}
                                </span>
                                <span className="text-[11px] text-indigo-600">
                                    {complete ? 'Clear group' : 'Select group'}
                                </span>
                            </button>
                            <div className="space-y-2">
                                {group.permissions.map((permission) => (
                                    <label
                                        key={permission.key}
                                        className="flex cursor-pointer items-center gap-2 text-sm text-slate-600"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={selected.includes(
                                                permission.key,
                                            )}
                                            onChange={() =>
                                                toggle(permission.key)
                                            }
                                            className="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                        />
                                        {permission.label}
                                    </label>
                                ))}
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

export default function AdminUsersPage({
    users,
    halfRegisteredUsers,
    stats,
    planFeatureEnabled,
    plans,
    permissionGroups,
}: Props) {
    const [directoryTab, setDirectoryTab] = useState<'users' | 'half'>('users');
    const [search, setSearch] = useState('');
    const [planFilter, setPlanFilter] = useState('');
    const [statusFilter, setStatusFilter] = useState('');
    const [page, setPage] = useState(1);
    const [pageSize, setPageSize] = useState(10);
    const [sortKey, setSortKey] = useState<SortKey>('created');
    const [sortDirection, setSortDirection] = useState<'asc' | 'desc'>('desc');
    const [createOpen, setCreateOpen] = useState(false);
    const [editingUser, setEditingUser] = useState<UserWithPlan | null>(null);
    const [permissionUser, setPermissionUser] = useState<UserWithPlan | null>(
        null,
    );
    const createForm = useForm(emptyForm);
    const editForm = useForm(emptyForm);
    const permissionForm = useForm({ permissions: [] as string[] });

    const resetPage = () => setPage(1);
    const planPermissions = (planId: string) =>
        plans.find((plan) => String(plan.id) === planId)?.page_permissions ??
        [];
    const userPermissions = (user: UserWithPlan) =>
        user.page_permissions?.map((permission) => permission.key) ?? [];
    const userStatus = (user: UserWithPlan) => {
        if (user.is_blocked) {
            return 'Blocked';
        }

        return directoryTab === 'half'
            ? `Step ${user.registration_onboarding?.current_step ?? 2} of 8`
            : 'Active';
    };

    const filtered = useMemo(() => {
        const term = search.trim().toLowerCase();
        const directoryUsers =
            directoryTab === 'users' ? users : halfRegisteredUsers;
        const rows = directoryUsers.filter((user) => {
            const matchesSearch =
                !term ||
                [user.name, user.email, user.business_name, user.plan?.name]
                    .filter(Boolean)
                    .some((value) =>
                        String(value).toLowerCase().includes(term),
                    );
            const matchesPlan =
                !planFilter || String(user.plan_id ?? '') === planFilter;
            const matchesStatus =
                !statusFilter ||
                (statusFilter === 'blocked'
                    ? user.is_blocked
                    : !user.is_blocked);

            return matchesSearch && matchesPlan && matchesStatus;
        });

        return [...rows].sort((a, b) => {
            const value = (user: UserWithPlan) => {
                if (sortKey === 'plan') {
                    return user.plan?.name ?? '';
                }

                if (sortKey === 'status') {
                    return user.is_blocked ? 'blocked' : 'active';
                }

                if (sortKey === 'created') {
                    return user.created_at ?? '';
                }

                return user[sortKey] ?? '';
            };

            return (
                String(value(a)).localeCompare(String(value(b))) *
                (sortDirection === 'asc' ? 1 : -1)
            );
        });
    }, [
        users,
        halfRegisteredUsers,
        directoryTab,
        search,
        planFilter,
        statusFilter,
        sortKey,
        sortDirection,
    ]);

    const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
    const safePage = Math.min(page, totalPages);
    const pageRows = filtered.slice(
        (safePage - 1) * pageSize,
        safePage * pageSize,
    );
    const pageNumbers = Array.from(
        { length: totalPages },
        (_, index) => index + 1,
    ).filter(
        (number) =>
            totalPages <= 7 ||
            number === 1 ||
            number === totalPages ||
            Math.abs(number - safePage) <= 1,
    );

    const sort = (key: SortKey) => {
        if (sortKey === key) {
            setSortDirection((direction) =>
                direction === 'asc' ? 'desc' : 'asc',
            );
        } else {
            setSortKey(key);
            setSortDirection('asc');
        }

        resetPage();
    };

    const openEdit = (user: UserWithPlan) => {
        const registration = user.registration_onboarding;
        setEditingUser(user);
        editForm.setData({
            name: user.name,
            email: user.email,
            mobile: user.mobile ?? registration?.phone ?? '',
            plan_id: user.plan_id ? String(user.plan_id) : '',
            ai_reply_tone: user.ai_reply_tone ?? '',
            business_name: user.business_name ?? '',
            raw_onboarding_text: user.raw_onboarding_text ?? '',
            timezone: registration?.timezone ?? 'Asia/Kolkata',
            language: registration?.language ?? 'English',
            currency: registration?.currency ?? 'INR',
            website_url: registration?.website_url ?? '',
            website_logo_url: registration?.website_logo_url ?? '',
            website_title: registration?.website_title ?? '',
            website_description: registration?.website_description ?? '',
            lead_sources: registration?.lead_sources ?? [],
            products: registration?.products ?? [],
            current_role: registration?.current_role ?? '',
            team_size: registration?.team_size ?? '',
            discovery_source: registration?.discovery_source ?? '',
            callback_requested: Boolean(registration?.call_request),
            permissions: userPermissions(user),
        });
        editForm.clearErrors();
    };

    const openPermissions = (user: UserWithPlan) => {
        setPermissionUser(user);
        permissionForm.setData('permissions', userPermissions(user));
        permissionForm.clearErrors();
    };

    const createUser = (event: FormEvent) => {
        event.preventDefault();
        createForm.post('/admin/users', {
            onSuccess: () => {
                setCreateOpen(false);
                createForm.reset();
            },
        });
    };
    const updateUser = (event: FormEvent) => {
        event.preventDefault();

        if (!editingUser) {
            return;
        }

        editForm.put(`/admin/users/${editingUser.id}`, {
            onSuccess: () => setEditingUser(null),
        });
    };
    const updatePermissions = (event: FormEvent) => {
        event.preventDefault();

        if (!permissionUser) {
            return;
        }

        permissionForm.put(`/admin/users/${permissionUser.id}/permissions`, {
            onSuccess: () => setPermissionUser(null),
        });
    };

    const exportExcel = () => {
        const header = [
            'Sr. No.',
            'Date',
            'Name',
            'Email',
            'Mobile Number',
            'Business',
            'Plan',
            'Status',
            'Permissions',
        ];
        const body = filtered.map((user, index) => [
            index + 1,
            user.created_at
                ? new Date(user.created_at).toLocaleDateString('en-GB')
                : '',
            user.name,
            user.email,
            user.mobile ?? '',
            user.business_name ?? '',
            user.plan?.name ?? 'No plan',
            userStatus(user),
            userPermissions(user).join(', '),
        ]);
        const html = `<table><tr>${header.map((value) => `<th>${value}</th>`).join('')}</tr>${body.map((row) => `<tr>${row.map((value) => `<td>${String(value).replaceAll('&', '&amp;').replaceAll('<', '&lt;')}</td>`).join('')}</tr>`).join('')}</table>`;
        const url = URL.createObjectURL(
            new Blob([html], { type: 'application/vnd.ms-excel' }),
        );
        const link = document.createElement('a');
        link.href = url;
        link.download =
            directoryTab === 'half' ? 'half-registered-users.xls' : 'users.xls';
        link.click();
        URL.revokeObjectURL(url);
    };
    const copyRows = async () => {
        const lines = [
            [
                'Sr. No.',
                'Date',
                'Name',
                'Email',
                'Mobile Number',
                'Plan',
                'Status',
            ],
            ...filtered.map((user, index) => [
                String(index + 1),
                user.created_at
                    ? new Date(user.created_at).toLocaleDateString('en-GB')
                    : '',
                user.name,
                user.email,
                user.mobile ?? '',
                user.plan?.name ?? 'No plan',
                userStatus(user),
            ]),
        ];
        await navigator.clipboard.writeText(
            lines.map((row) => row.join('\t')).join('\n'),
        );
    };

    return (
        <>
            <Head title="System Users" />
            <div className="flex max-w-full min-w-0 flex-1 flex-col gap-5 overflow-hidden p-4 md:p-6 print:p-0">
                <section className="relative min-w-0 overflow-hidden rounded-3xl bg-[linear-gradient(125deg,#172554_0%,#312e81_52%,#4f46e5_100%)] px-6 py-7 text-white shadow-[0_24px_70px_rgba(49,46,129,0.24)] md:px-8 md:py-8 print:hidden">
                    <div className="absolute -top-20 -right-16 size-64 rounded-full bg-blue-400/20 blur-3xl" />
                    <div className="absolute -bottom-24 left-1/3 size-56 rounded-full bg-violet-300/15 blur-3xl" />
                    <div className="relative flex flex-col gap-7 xl:flex-row xl:items-end xl:justify-between">
                        <div className="max-w-2xl">
                            <div className="mb-3 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-semibold tracking-[0.14em] text-indigo-100 uppercase backdrop-blur">
                                <UsersRound className="size-3.5" />
                                User administration
                            </div>
                            <h1 className="text-3xl font-bold tracking-tight md:text-4xl">
                                System Users
                            </h1>
                            <p className="mt-3 max-w-xl text-sm leading-6 text-indigo-100 md:text-base">
                                Create system users, assign the right plan,
                                control page access, and monitor account
                                activity from one organized workspace.
                            </p>
                        </div>
                        <Button
                            onClick={() => setCreateOpen(true)}
                            size="lg"
                            className="h-12 shrink-0 rounded-xl bg-white px-6 font-semibold text-indigo-700 shadow-xl shadow-indigo-950/20 hover:-translate-y-0.5 hover:bg-indigo-50"
                        >
                            <Plus className="mr-2 size-5" />
                            Add User
                        </Button>
                    </div>
                    <div className="relative mt-7 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div className="rounded-2xl border border-white/10 bg-white/10 px-4 py-3 backdrop-blur">
                            <p className="text-2xl font-bold">{stats.total}</p>
                            <p className="text-xs font-medium text-indigo-100">
                                Total users
                            </p>
                        </div>
                        <div className="rounded-2xl border border-white/10 bg-white/10 px-4 py-3 backdrop-blur">
                            <p className="text-2xl font-bold">{stats.active}</p>
                            <p className="text-xs font-medium text-indigo-100">
                                Total active users
                            </p>
                        </div>
                        <div className="rounded-2xl border border-white/10 bg-white/10 px-4 py-3 backdrop-blur">
                            <p className="text-2xl font-bold">
                                {stats.inactive}
                            </p>
                            <p className="text-xs font-medium text-indigo-100">
                                Total inactive users
                            </p>
                        </div>
                        <div className="rounded-2xl border border-white/10 bg-white/10 px-4 py-3 backdrop-blur">
                            <p className="text-2xl font-bold">
                                {stats.blocked}
                            </p>
                            <p className="text-xs font-medium text-indigo-100">
                                Total blocked users
                            </p>
                        </div>
                    </div>
                </section>

                <Card className="max-w-full min-w-0 overflow-hidden rounded-2xl border-slate-200/80 shadow-[0_14px_45px_rgba(15,23,42,0.07)]">
                    <CardContent className="p-0">
                        <div className="flex flex-col gap-2 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 className="text-lg font-bold text-slate-900">
                                    {directoryTab === 'users'
                                        ? 'User Directory'
                                        : 'Half Registered Users'}
                                </h2>
                                <p className="mt-1 text-sm text-slate-500">
                                    {filtered.length} account
                                    {filtered.length === 1 ? '' : 's'} matching
                                    the current view
                                </p>
                            </div>
                            <div className="flex flex-wrap items-center gap-2 print:hidden">
                                <Button
                                    type="button"
                                    variant={
                                        directoryTab === 'users'
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() => {
                                        setDirectoryTab('users');
                                        resetPage();
                                    }}
                                >
                                    Completed Users
                                    <span className="ml-2 rounded-full bg-white/20 px-2 py-0.5 text-xs">
                                        {users.length}
                                    </span>
                                </Button>
                                <Button
                                    type="button"
                                    variant={
                                        directoryTab === 'half'
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() => {
                                        setDirectoryTab('half');
                                        resetPage();
                                    }}
                                >
                                    Half Registered Users
                                    <span className="ml-2 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-700">
                                        {halfRegisteredUsers.length}
                                    </span>
                                </Button>
                            </div>
                            <Button
                                onClick={() => setCreateOpen(true)}
                                className="rounded-xl bg-indigo-600 hover:bg-indigo-700 sm:hidden"
                            >
                                <Plus className="mr-2 size-4" /> Add User
                            </Button>
                        </div>
                        <div className="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/70 p-4 xl:flex-row xl:items-center xl:justify-between print:hidden">
                            <div className="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row">
                                <div className="relative min-w-0 flex-1">
                                    <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                                    <Input
                                        value={search}
                                        onChange={(event) => {
                                            setSearch(event.target.value);
                                            resetPage();
                                        }}
                                        placeholder="Search users by name, email, business, or plan"
                                        className="pl-9"
                                    />
                                </div>
                                <select
                                    value={planFilter}
                                    onChange={(event) => {
                                        setPlanFilter(event.target.value);
                                        resetPage();
                                    }}
                                    className="h-9 rounded-md border bg-white px-3 text-sm"
                                >
                                    <option value="">All plans</option>
                                    {plans.map((plan) => (
                                        <option key={plan.id} value={plan.id}>
                                            {plan.name}
                                        </option>
                                    ))}
                                </select>
                                <select
                                    value={statusFilter}
                                    onChange={(event) => {
                                        setStatusFilter(event.target.value);
                                        resetPage();
                                    }}
                                    className="h-9 rounded-md border bg-white px-3 text-sm"
                                >
                                    <option value="">All statuses</option>
                                    <option value="active">Active</option>
                                    <option value="blocked">Blocked</option>
                                </select>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={copyRows}
                                >
                                    <Clipboard className="mr-1.5 size-4" />
                                    Copy
                                </Button>
                                <Button variant="outline" size="sm" asChild>
                                    <a
                                        href={`/admin/users/export${directoryTab === 'half' ? '?scope=half' : ''}`}
                                    >
                                        <Download className="mr-1.5 size-4" />
                                        CSV
                                    </a>
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={exportExcel}
                                >
                                    <FileSpreadsheet className="mr-1.5 size-4" />
                                    Excel
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => window.print()}
                                >
                                    <Printer className="mr-1.5 size-4" />
                                    Print / PDF
                                </Button>
                            </div>
                        </div>

                        <div className="overflow-x-auto">
                            <Table className="min-w-[1200px] [&_td]:text-center [&_th]:text-center">
                                <TableHeader>
                                    <TableRow className="bg-slate-50">
                                        <TableHead>Sr. No.</TableHead>
                                        <TableHead>
                                            <SortHead
                                                label="Date"
                                                column="created"
                                                activeColumn={sortKey}
                                                direction={sortDirection}
                                                onSort={sort}
                                            />
                                        </TableHead>
                                        <TableHead>
                                            <SortHead
                                                label="User"
                                                column="name"
                                                activeColumn={sortKey}
                                                direction={sortDirection}
                                                onSort={sort}
                                            />
                                        </TableHead>
                                        <TableHead>
                                            <SortHead
                                                label="Email"
                                                column="email"
                                                activeColumn={sortKey}
                                                direction={sortDirection}
                                                onSort={sort}
                                            />
                                        </TableHead>
                                        <TableHead>Mobile Number</TableHead>
                                        {directoryTab === 'half' ? (
                                            <>
                                                <TableHead>Onboarding Progress</TableHead>
                                                <TableHead>Registration Selections</TableHead>
                                                <TableHead>Role & Team</TableHead>
                                            </>
                                        ) : (
                                            <>
                                                <TableHead>
                                                    <SortHead
                                                        label="Plan"
                                                        column="plan"
                                                        activeColumn={sortKey}
                                                        direction={sortDirection}
                                                        onSort={sort}
                                                    />
                                                </TableHead>
                                                <TableHead>Usage</TableHead>
                                                <TableHead>Permissions</TableHead>
                                            </>
                                        )}
                                        <TableHead>
                                            <SortHead
                                                label="Status"
                                                column="status"
                                                activeColumn={sortKey}
                                                direction={sortDirection}
                                                onSort={sort}
                                            />
                                        </TableHead>
                                        <TableHead className="print:hidden">
                                            Actions
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {pageRows.length ? (
                                        pageRows.map((user, index) => {
                                            const onboarding = user.registration_onboarding;
                                            const selectedProducts = (onboarding?.products ?? []).map((p) => registrationOptions.products.find(([k]) => k === p)?.[1] ?? p);
                                            const selectedSources = (onboarding?.lead_sources ?? []).map((s) => registrationOptions.lead_sources.find(([k]) => k === s)?.[1] ?? s);
                                            const roleLabel = registrationOptions.roles.find(([k]) => k === onboarding?.current_role)?.[1] ?? onboarding?.current_role;
                                            const teamLabel = registrationOptions.team_sizes.find(([k]) => k === onboarding?.team_size)?.[1] ?? onboarding?.team_size;

                                            return (
                                                <TableRow
                                                    key={user.id}
                                                    className="hover:bg-slate-50/70"
                                                >
                                                    <TableCell className="font-medium text-slate-600">
                                                        {(safePage - 1) * pageSize +
                                                            index +
                                                            1}
                                                    </TableCell>
                                                    <TableCell className="text-sm whitespace-nowrap text-slate-500">
                                                        {user.created_at
                                                            ? new Date(
                                                                  user.created_at,
                                                              ).toLocaleDateString(
                                                                  'en-GB',
                                                              )
                                                            : '—'}
                                                    </TableCell>
                                                    <TableCell>
                                                        <div className="flex items-center justify-center gap-3 text-left">
                                                            <div className="flex size-9 items-center justify-center rounded-full bg-indigo-100 font-semibold text-indigo-700">
                                                                {user.name
                                                                    .charAt(0)
                                                                    .toUpperCase()}
                                                            </div>
                                                            <div>
                                                                <p className="font-semibold text-slate-900">
                                                                    {user.name}
                                                                </p>
                                                                <p className="text-xs text-slate-500">
                                                                    {user.business_name ||
                                                                        onboarding?.organization ||
                                                                        'No business name'}
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </TableCell>
                                                    <TableCell className="text-slate-600">
                                                        {user.email}
                                                    </TableCell>
                                                    <TableCell className="whitespace-nowrap text-slate-600">
                                                        {user.mobile || onboarding?.phone || '—'}
                                                    </TableCell>
                                                    {directoryTab === 'half' ? (
                                                        <>
                                                            <TableCell>
                                                                <span className="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200/60">
                                                                    Step {Math.min(onboarding?.current_step ?? 1, 8)} of 8
                                                                </span>
                                                            </TableCell>
                                                            <TableCell>
                                                                <div className="flex flex-wrap justify-center gap-1 max-w-xs mx-auto">
                                                                    {selectedProducts.length > 0 || selectedSources.length > 0 ? (
                                                                        <>
                                                                            {selectedProducts.map((prod) => (
                                                                                <span key={prod} className="rounded bg-indigo-50 px-1.5 py-0.5 text-[11px] font-medium text-indigo-700">
                                                                                    {prod}
                                                                                </span>
                                                                            ))}
                                                                            {selectedSources.map((src) => (
                                                                                <span key={src} className="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">
                                                                                    {src}
                                                                                </span>
                                                                            ))}
                                                                        </>
                                                                    ) : (
                                                                        <span className="text-xs text-slate-400">No tools selected</span>
                                                                    )}
                                                                </div>
                                                            </TableCell>
                                                            <TableCell>
                                                                <div className="text-xs font-medium text-slate-800">
                                                                    {roleLabel || 'Role not set'}
                                                                </div>
                                                                {teamLabel && (
                                                                    <div className="text-[11px] text-slate-400">
                                                                        Team: {teamLabel}
                                                                    </div>
                                                                )}
                                                            </TableCell>
                                                        </>
                                                    ) : (
                                                        <>
                                                            <TableCell>
                                                                <span className="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                                                                    {user.plan?.name ??
                                                                        'No plan'}
                                                                </span>
                                                            </TableCell>
                                                            <TableCell>
                                                                <div className="text-xs text-slate-600">
                                                                    <span className="font-semibold">
                                                                        {
                                                                            user.customers_count
                                                                        }
                                                                    </span>{' '}
                                                                    customers ·{' '}
                                                                    <span className="font-semibold">
                                                                        {
                                                                            user.conversations_count
                                                                        }
                                                                    </span>{' '}
                                                                    chats
                                                                </div>
                                                                <div className="mt-1 text-xs text-slate-400">
                                                                    {
                                                                        user.whatsapp_instances_count
                                                                    }{' '}
                                                                    WhatsApp connections
                                                                </div>
                                                            </TableCell>
                                                            <TableCell>
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        openPermissions(
                                                                            user,
                                                                        )
                                                                    }
                                                                    disabled={
                                                                        user.role ===
                                                                        'super_admin'
                                                                    }
                                                                    className="inline-flex items-center gap-1.5 text-sm font-medium text-indigo-600 hover:text-indigo-800 disabled:text-slate-400"
                                                                >
                                                                    <ShieldCheck className="size-4" />
                                                                    {user.role ===
                                                                    'super_admin'
                                                                        ? 'Full access'
                                                                        : `${userPermissions(user).length} pages`}
                                                                </button>
                                                            </TableCell>
                                                        </>
                                                    )}
                                                    <TableCell>
                                                        <span
                                                            className={`rounded-full px-2.5 py-1 text-xs font-semibold ${user.is_blocked ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'}`}
                                                        >
                                                            {userStatus(user)}
                                                        </span>
                                                    </TableCell>
                                                <TableCell className="print:hidden">
                                                    <div className="flex justify-center gap-1">
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            asChild
                                                            title="View details"
                                                        >
                                                            <Link
                                                                href={`/admin/users/${user.id}/details`}
                                                            >
                                                                <Eye className="size-4" />
                                                            </Link>
                                                        </Button>
                                                        {user.role !==
                                                            'super_admin' && (
                                                            <Button
                                                                variant="ghost"
                                                                size="icon"
                                                                onClick={() =>
                                                                    openPermissions(
                                                                        user,
                                                                    )
                                                                }
                                                                title="Change permissions"
                                                            >
                                                                <ShieldCheck className="size-4" />
                                                            </Button>
                                                        )}
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            onClick={() =>
                                                                openEdit(user)
                                                            }
                                                            title="Edit user"
                                                            aria-label={`Edit ${user.name}`}
                                                        >
                                                            <Edit3 className="size-4" />
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            onClick={() =>
                                                                confirm(
                                                                    `${user.is_blocked ? 'Unblock' : 'Block'} ${user.name}?`,
                                                                ) &&
                                                                router.post(
                                                                    `/admin/users/${user.id}/block`,
                                                                )
                                                            }
                                                            title={
                                                                user.is_blocked
                                                                    ? 'Unblock user'
                                                                    : 'Block user'
                                                            }
                                                        >
                                                            <Ban className="size-4" />
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="text-rose-600"
                                                            onClick={() =>
                                                                confirm(
                                                                    `Delete ${user.name}? This action cannot be undone.`,
                                                                ) &&
                                                                router.delete(
                                                                    `/admin/users/${user.id}`,
                                                                )
                                                            }
                                                            title="Delete user"
                                                        >
                                                            <Trash2 className="size-4" />
                                                        </Button>
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })
                                ) : (
                                        <TableRow>
                                            <TableCell
                                                colSpan={10}
                                                className="h-40 text-center text-slate-500"
                                            >
                                                {directoryTab === 'half'
                                                    ? 'No half registered users match the selected filters.'
                                                    : 'No users match the selected filters.'}
                                            </TableCell>
                                        </TableRow>
                                    )}
                                </TableBody>
                            </Table>
                        </div>

                        <div className="flex flex-col gap-3 border-t p-4 sm:flex-row sm:items-center sm:justify-between print:hidden">
                            <div className="flex items-center gap-2 text-sm text-slate-500">
                                <span>Rows per page</span>
                                <select
                                    value={pageSize}
                                    onChange={(event) => {
                                        setPageSize(Number(event.target.value));
                                        resetPage();
                                    }}
                                    className="h-8 rounded border bg-white px-2"
                                >
                                    {[10, 25, 50, 100].map((size) => (
                                        <option key={size}>{size}</option>
                                    ))}
                                </select>
                                <span>
                                    Showing{' '}
                                    {filtered.length
                                        ? (safePage - 1) * pageSize + 1
                                        : 0}
                                    –
                                    {Math.min(
                                        safePage * pageSize,
                                        filtered.length,
                                    )}{' '}
                                    of {filtered.length}
                                </span>
                            </div>
                            <div className="flex items-center gap-1">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={safePage === 1}
                                    onClick={() => setPage(safePage - 1)}
                                >
                                    Previous
                                </Button>
                                {pageNumbers.map((number, index) => (
                                    <span key={number} className="contents">
                                        {index > 0 &&
                                            number - pageNumbers[index - 1] >
                                                1 && (
                                                <span className="px-1 text-slate-400">
                                                    …
                                                </span>
                                            )}
                                        <Button
                                            variant={
                                                number === safePage
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            size="sm"
                                            className="min-w-9"
                                            onClick={() => setPage(number)}
                                        >
                                            {number}
                                        </Button>
                                    </span>
                                ))}
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={safePage === totalPages}
                                    onClick={() => setPage(safePage + 1)}
                                >
                                    Next
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <UserDialog
                open={createOpen}
                mode="create"
                title="Add User"
                submitLabel="Add User"
                form={createForm}
                plans={plans}
                planFeatureEnabled={planFeatureEnabled}
                permissionGroups={permissionGroups}
                onPlanChange={(id) =>
                    createForm.setData((data) => ({
                        ...data,
                        plan_id: id,
                        permissions: planPermissions(id),
                    }))
                }
                onClose={() => {
                    setCreateOpen(false);
                    createForm.reset();
                }}
                onSubmit={createUser}
            />
            <UserDialog
                key={editingUser?.id ?? 'edit-user'}
                open={!!editingUser}
                mode="edit"
                title={`Edit ${editingUser?.name ?? 'user'}`}
                submitLabel="Save changes"
                form={editForm}
                plans={plans}
                planFeatureEnabled={planFeatureEnabled}
                permissionGroups={permissionGroups}
                onPlanChange={(id) =>
                    editForm.setData((data) => ({
                        ...data,
                        plan_id: id,
                        permissions: planPermissions(id),
                    }))
                }
                onClose={() => setEditingUser(null)}
                onSubmit={updateUser}
            />

            <Dialog
                open={!!permissionUser}
                onOpenChange={(open) => !open && setPermissionUser(null)}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                    <DialogHeader>
                        <DialogTitle>
                            Permissions for {permissionUser?.name}
                        </DialogTitle>
                        <p className="text-sm text-muted-foreground">
                            Change page access without editing the rest of the
                            account.
                        </p>
                    </DialogHeader>
                    <form onSubmit={updatePermissions} className="space-y-4">
                        <PermissionSelector
                            groups={permissionGroups}
                            selected={permissionForm.data.permissions}
                            onChange={(keys) =>
                                permissionForm.setData('permissions', keys)
                            }
                        />
                        <InputError
                            message={permissionForm.errors.permissions}
                        />
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setPermissionUser(null)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={permissionForm.processing}
                            >
                                Save permissions
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

function UserDialog({
    open,
    mode,
    title,
    submitLabel,
    form,
    plans,
    planFeatureEnabled,
    permissionGroups,
    onPlanChange,
    onClose,
    onSubmit,
}: {
    open: boolean;
    mode: 'create' | 'edit';
    title: string;
    submitLabel: string;
    form: ReturnType<typeof useForm<typeof emptyForm>>;
    plans: PlanOption[];
    planFeatureEnabled: boolean;
    permissionGroups: PermissionGroup[];
    onPlanChange: (id: string) => void;
    onClose: () => void;
    onSubmit: (event: FormEvent) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={(value) => !value && onClose()}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-4xl">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <p className="text-sm text-muted-foreground">
                        {title === 'Add User'
                            ? 'Create an OTP-based account. The user will log in with their mobile number; no password is required.'
                            : 'Edit registration and OTP login details. Email and mobile can be changed; no password is required.'}
                    </p>
                </DialogHeader>
                <form onSubmit={onSubmit} noValidate className="space-y-5">
                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="space-y-2">
                            <Label htmlFor={`${title}-name`}>Full name</Label>
                            <Input
                                id={`${title}-name`}
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                required
                                minLength={2}
                                maxLength={100}
                                pattern="[\p{L}\p{M}]+(?: [\p{L}\p{M}]+)*"
                                title="Use letters and single spaces only."
                                autoComplete="name"
                            />
                            <p className="text-xs text-slate-500">
                                Letters and single spaces only, 2–100
                                characters.
                            </p>
                            <InputError message={form.errors.name} />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor={`${title}-email`}>
                                Email address
                            </Label>
                            <Input
                                id={`${title}-email`}
                                type="email"
                                value={form.data.email}
                                onChange={(event) =>
                                    form.setData('email', event.target.value)
                                }
                                required
                                maxLength={254}
                                autoComplete="email"
                            />
                            <InputError message={form.errors.email} />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor={`${title}-mobile`}>
                                Mobile number
                                {mode === 'edit' && ' (optional)'}
                            </Label>
                            <Input
                                id={`${title}-mobile`}
                                type="tel"
                                value={form.data.mobile}
                                onChange={(event) =>
                                    form.setData('mobile', event.target.value)
                                }
                                placeholder="9876543210"
                                autoComplete="tel"
                                required={mode === 'create'}
                            />
                            <p className="text-xs text-slate-500">
                                Used for OTP login. Indian 10-digit mobile
                                numbers are supported. Existing users without a
                                mobile number can still be edited.
                            </p>
                            <InputError message={form.errors.mobile} />
                        </div>
                        {planFeatureEnabled && (
                            <div className="space-y-2">
                                <Label>Assigned plan</Label>
                                <select
                                    value={form.data.plan_id}
                                    onChange={(event) =>
                                        onPlanChange(event.target.value)
                                    }
                                    className="h-9 w-full rounded-md border bg-white px-3 text-sm"
                                >
                                    <option value="">No plan</option>
                                    {plans.map((plan) => (
                                        <option key={plan.id} value={plan.id}>
                                            {plan.name}
                                            {plan.is_active
                                                ? ''
                                                : ' (Inactive)'}
                                        </option>
                                    ))}
                                </select>
                                <p className="text-xs text-slate-500">
                                    Selecting a plan automatically applies its
                                    permission preset.
                                </p>
                                <InputError message={form.errors.plan_id} />
                            </div>
                        )}
                        <div className="space-y-2">
                            <Label>Business name</Label>
                            <Input
                                value={form.data.business_name}
                                onChange={(event) =>
                                    form.setData(
                                        'business_name',
                                        event.target.value,
                                    )
                                }
                                placeholder="Example Company"
                                minLength={2}
                                maxLength={150}
                            />
                            <InputError message={form.errors.business_name} />
                        </div>
                        <div className="space-y-2">
                            <Label>AI reply tone</Label>
                            <select
                                value={form.data.ai_reply_tone}
                                onChange={(event) =>
                                    form.setData(
                                        'ai_reply_tone',
                                        event.target.value,
                                    )
                                }
                                className="h-9 w-full rounded-md border bg-white px-3 text-sm"
                            >
                                <option value="">Use business default</option>
                                {toneOptions.map((tone) => (
                                    <option key={tone}>{tone}</option>
                                ))}
                            </select>
                            <InputError message={form.errors.ai_reply_tone} />
                        </div>
                        <div className="md:col-span-2">
                            <div className="border-t pt-4">
                                <h3 className="font-semibold text-slate-900">
                                    Registration details
                                </h3>
                                <p className="text-xs text-slate-500">
                                    These fields mirror the information entered
                                    during registration.
                                </p>
                            </div>
                        </div>
                        <div className="space-y-2">
                            <Label>Current role</Label>
                            <select
                                value={form.data.current_role}
                                onChange={(event) =>
                                    form.setData(
                                        'current_role',
                                        event.target.value,
                                    )
                                }
                                className="h-9 w-full rounded-md border bg-white px-3 text-sm"
                            >
                                <option value="">Not selected</option>
                                {registrationOptions.roles.map(
                                    ([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </select>
                            <InputError message={form.errors.current_role} />
                        </div>
                        <div className="space-y-2">
                            <Label>Team size</Label>
                            <select
                                value={form.data.team_size}
                                onChange={(event) =>
                                    form.setData(
                                        'team_size',
                                        event.target.value,
                                    )
                                }
                                className="h-9 w-full rounded-md border bg-white px-3 text-sm"
                            >
                                <option value="">Not selected</option>
                                {registrationOptions.team_sizes.map(
                                    ([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </select>
                            <InputError message={form.errors.team_size} />
                        </div>
                        <RegistrationCheckboxes
                            label="Lead sources"
                            options={registrationOptions.lead_sources}
                            selected={form.data.lead_sources}
                            onChange={(values) =>
                                form.setData('lead_sources', values)
                            }
                            error={form.errors.lead_sources}
                        />
                        <RegistrationCheckboxes
                            label="Selected products"
                            options={registrationOptions.products}
                            selected={form.data.products}
                            onChange={(values) =>
                                form.setData('products', values)
                            }
                            error={form.errors.products}
                        />
                        <div className="space-y-2">
                            <Label>How they found us</Label>
                            <select
                                value={form.data.discovery_source}
                                onChange={(event) =>
                                    form.setData(
                                        'discovery_source',
                                        event.target.value,
                                    )
                                }
                                className="h-9 w-full rounded-md border bg-white px-3 text-sm"
                            >
                                <option value="">Not selected</option>
                                {registrationOptions.discovery_sources.map(
                                    ([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </select>
                            <InputError
                                message={form.errors.discovery_source}
                            />
                        </div>
                        <div className="space-y-2">
                            <Label>Preferred language</Label>
                            <select
                                value={form.data.language}
                                onChange={(event) =>
                                    form.setData('language', event.target.value)
                                }
                                className="h-9 w-full rounded-md border bg-white px-3 text-sm"
                            >
                                <option value="English">English</option>
                                <option value="Hindi">Hindi</option>
                            </select>
                            <InputError message={form.errors.language} />
                        </div>
                        <label className="flex items-center gap-3 rounded-lg border p-3 text-sm font-medium">
                            <input
                                type="checkbox"
                                checked={form.data.callback_requested}
                                onChange={(event) =>
                                    form.setData(
                                        'callback_requested',
                                        event.target.checked,
                                    )
                                }
                            />
                            Customer requested an onboarding callback
                        </label>
                        <div className="space-y-2">
                            <Label>Timezone</Label>
                            <Input
                                value={form.data.timezone}
                                onChange={(event) =>
                                    form.setData('timezone', event.target.value)
                                }
                                maxLength={100}
                            />
                            <InputError message={form.errors.timezone} />
                        </div>
                        <div className="space-y-2">
                            <Label>Currency</Label>
                            <Input
                                value={form.data.currency}
                                onChange={(event) =>
                                    form.setData(
                                        'currency',
                                        event.target.value.toUpperCase(),
                                    )
                                }
                                maxLength={3}
                            />
                            <InputError message={form.errors.currency} />
                        </div>
                        <div className="space-y-2">
                            <Label>Website URL</Label>
                            <Input
                                type="url"
                                value={form.data.website_url}
                                onChange={(event) =>
                                    form.setData(
                                        'website_url',
                                        event.target.value,
                                    )
                                }
                                placeholder="https://example.com"
                            />
                            <InputError message={form.errors.website_url} />
                        </div>
                        <div className="space-y-2">
                            <Label>Website logo URL</Label>
                            <Input
                                type="url"
                                value={form.data.website_logo_url}
                                onChange={(event) =>
                                    form.setData(
                                        'website_logo_url',
                                        event.target.value,
                                    )
                                }
                                placeholder="https://example.com/logo.png"
                            />
                            <InputError
                                message={form.errors.website_logo_url}
                            />
                        </div>
                        <div className="space-y-2 md:col-span-2">
                            <Label>Website title</Label>
                            <Input
                                value={form.data.website_title}
                                onChange={(event) =>
                                    form.setData(
                                        'website_title',
                                        event.target.value,
                                    )
                                }
                                maxLength={255}
                            />
                            <InputError message={form.errors.website_title} />
                        </div>
                        <div className="space-y-2 md:col-span-2">
                            <Label>Website description</Label>
                            <Textarea
                                value={form.data.website_description}
                                onChange={(event) =>
                                    form.setData(
                                        'website_description',
                                        event.target.value,
                                    )
                                }
                                maxLength={2000}
                            />
                            <InputError
                                message={form.errors.website_description}
                            />
                        </div>
                        <div className="space-y-2 md:col-span-2">
                            <Label>Onboarding context</Label>
                            <Textarea
                                value={form.data.raw_onboarding_text}
                                onChange={(event) =>
                                    form.setData(
                                        'raw_onboarding_text',
                                        event.target.value,
                                    )
                                }
                                placeholder="Business context, FAQs, policies, and escalation instructions"
                                className="min-h-24"
                                maxLength={5000}
                            />
                            <div className="flex justify-between gap-3">
                                <InputError
                                    message={form.errors.raw_onboarding_text}
                                />
                                <span className="ml-auto text-xs text-slate-400">
                                    {form.data.raw_onboarding_text.length}/5000
                                </span>
                            </div>
                        </div>
                    </div>
                    <PermissionSelector
                        groups={permissionGroups}
                        selected={form.data.permissions}
                        onChange={(keys) => form.setData('permissions', keys)}
                    />
                    <InputError message={form.errors.permissions} />
                    <DialogFooter className="sticky bottom-0 z-10 -mx-6 -mb-6 border-t bg-white px-6 py-4 shadow-[0_-8px_20px_rgba(15,23,42,0.06)]">
                        {form.hasErrors && (
                            <p className="mr-auto text-sm font-medium text-rose-600">
                                Please correct the highlighted fields.
                            </p>
                        )}
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {submitLabel}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function RegistrationCheckboxes({
    label,
    options,
    selected,
    onChange,
    error,
}: {
    label: string;
    options: readonly (readonly [string, string])[];
    selected: string[];
    onChange: (values: string[]) => void;
    error?: string;
}) {
    return (
        <div className="space-y-2 rounded-lg border p-3">
            <Label>{label}</Label>
            <div className="grid gap-2 sm:grid-cols-2">
                {options.map(([value, optionLabel]) => (
                    <label
                        key={value}
                        className="flex items-center gap-2 text-sm"
                    >
                        <input
                            type="checkbox"
                            checked={selected.includes(value)}
                            onChange={() =>
                                onChange(
                                    selected.includes(value)
                                        ? selected.filter(
                                              (item) => item !== value,
                                          )
                                        : [...selected, value],
                                )
                            }
                        />
                        {optionLabel}
                    </label>
                ))}
            </div>
            <InputError message={error} />
        </div>
    );
}
