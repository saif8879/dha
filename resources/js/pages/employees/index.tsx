import { Head, router, useForm } from '@inertiajs/react';
import { BriefcaseBusiness, Building2, Check, Crown, Mail, RefreshCw, ShieldCheck, UserRoundPlus, UserX, Users } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type PermissionGroup = {
    group: string;
    permissions: { key: string; label: string }[];
};

type Business = {
    id: number;
    name: string;
    slug: string;
    status: string;
    timezone: string;
    currency: string;
};

type Branch = {
    id: number;
    name: string;
    department: string | null;
    manager_user_id: number | null;
    members_count: number;
};

type Employee = {
    id: number;
    name: string;
    email: string;
    is_blocked: boolean;
    status: string;
    team_id: number | null;
    branch: string | null;
    permissions: string[];
};

type Invitation = {
    id: number;
    name: string;
    email: string;
    permissions: string[];
    team_id: number | null;
    expires_at: string;
};

type Props = {
    workspace: Business;
    businesses: Business[];
    branches: Branch[];
    industryPlaybooks: { industry: string; pipeline: string[]; roles: string[] }[];
    employees: Employee[];
    invitations: Invitation[];
    permissionGroups: PermissionGroup[];
    memberLimit: number | null;
    memberUsage: number;
};

const roleTemplates = [
    {
        key: 'reception',
        title: 'Reception / Front desk',
        description: 'WhatsApp inbox, customers and appointments only.',
        permissions: ['dashboard', 'whatsapp', 'customers', 'appointments'],
    },
    {
        key: 'sales',
        title: 'Sales executive',
        description: 'Lead follow-up, pipeline, proposals and orders.',
        permissions: [
            'dashboard',
            'whatsapp',
            'customers',
            'sales.leads',
            'sales.pipeline',
            'sales.orders',
            'sales.proposals',
        ],
    },
    {
        key: 'marketing',
        title: 'Marketing operator',
        description: 'Campaigns, templates, social posts and media library.',
        permissions: [
            'dashboard',
            'marketing.templates',
            'marketing.campaigns',
            'marketing.social-posts',
        ],
    },
    {
        key: 'manager',
        title: 'Branch / Business manager',
        description: 'All daily operations except billing and owner settings.',
        permissions: [
            'dashboard',
            'whatsapp',
            'customers',
            'appointments',
            'catalog',
            'reports',
            'ai.training',
            'sales.leads',
            'sales.pipeline',
            'sales.orders',
            'sales.proposals',
            'marketing.templates',
            'marketing.campaigns',
            'marketing.social-posts',
            'automation.workflows',
            'automation.routing',
            'automation.calendars',
            'operations.projects',
            'operations.support',
            'finance.documents',
        ],
    },
];

function onlyAvailable(permissions: string[], allowed: string[]) {
    return permissions.filter((permission) => allowed.includes(permission));
}


function PermissionPicker({
    groups,
    selected,
    onChange,
}: {
    groups: PermissionGroup[];
    selected: string[];
    onChange: (permissions: string[]) => void;
}) {
    const toggle = (key: string, enabled: boolean) =>
        onChange(
            enabled
                ? [...new Set([...selected, key])]
                : selected.filter((item) => item !== key),
        );

    return (
        <div className="grid gap-4 md:grid-cols-2">
            {groups.map((group) => (
                <div key={group.group} className="rounded-lg border p-3">
                    <div className="mb-3 text-sm font-semibold">
                        {group.group}
                    </div>
                    <div className="space-y-2">
                        {group.permissions.map((permission) => (
                            <label
                                key={permission.key}
                                className="flex cursor-pointer items-center gap-2 text-sm"
                            >
                                <Checkbox
                                    checked={selected.includes(permission.key)}
                                    onCheckedChange={(checked) =>
                                        toggle(permission.key, checked === true)
                                    }
                                />
                                {permission.label}
                            </label>
                        ))}
                    </div>
                </div>
            ))}
        </div>
    );
}

export default function EmployeesPage({
    workspace,
    businesses,
    branches,
    industryPlaybooks,
    employees,
    invitations,
    permissionGroups,
    memberLimit,
    memberUsage,
}: Props) {
    const [editing, setEditing] = useState<Employee | null>(null);
    const invite = useForm({
        name: '',
        email: '',
        team_id: '',
        permissions: [] as string[],
    });
    const edit = useForm({
        name: '',
        team_id: '',
        permissions: [] as string[],
    });
    const business = useForm({ name: '', industry: 'Real estate', timezone: 'Asia/Kolkata' });
    const branch = useForm({ name: '', industry: 'Real estate', department: 'Branch', address: '' });
    const availablePermissions = permissionGroups.flatMap((group) =>
        group.permissions.map((permission) => permission.key),
    );
    const includedSeats = memberLimit ?? Math.max(3, memberUsage + 1);
    const usedSeats = Math.max(memberUsage, employees.filter((employee) => employee.status === 'active').length + 1);
    const extraSeatPrice = memberLimit === null ? 0 : 199;
    const branchAddonPrice = 299;
    const businessAddonPrice = 499;
    const branchName = (teamId: number | null) => branches.find((item) => item.id === teamId)?.name ?? 'No branch';

    const applyRole = (target: 'invite' | 'edit', roleKey: string) => {
        const template = roleTemplates.find((role) => role.key === roleKey);
        if (!template) {
            return;
        }

        const permissions = onlyAvailable(template.permissions, availablePermissions);
        if (target === 'invite') {
            invite.setData('permissions', permissions);
            return;
        }

        edit.setData('permissions', permissions);
    };

    const submitInvite = (event: FormEvent) => {
        event.preventDefault();
        invite.post('/employees', {
            preserveScroll: true,
            onSuccess: () => invite.reset(),
        });
    };

    const submitBusiness = (event: FormEvent) => {
        event.preventDefault();
        business.post('/businesses', { preserveScroll: true, onSuccess: () => business.reset('name') });
    };

    const submitBranch = (event: FormEvent) => {
        event.preventDefault();
        branch.post('/branches', { preserveScroll: true, onSuccess: () => branch.reset('name', 'address') });
    };

    const startEdit = (employee: Employee) => {
        setEditing(employee);
        edit.setData({
            name: employee.name,
            team_id: employee.team_id ? String(employee.team_id) : '',
            permissions: employee.permissions,
        });
    };

    const saveEmployee = (event: FormEvent) => {
        event.preventDefault();

        if (!editing) {
            return;
        }

        edit.put(`/employees/${editing.id}`, {
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        });
    };

    return (
        <>
            <Head title="Employees" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Business, Branch & Employees"
                    description="Separate simple options: business banao, branch banao, employee add karo, role/access manage karo."
                />

                <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                    <a href="#add-business" className="rounded-2xl border bg-white p-4 transition hover:border-indigo-300 hover:shadow-sm dark:bg-slate-950">
                        <BriefcaseBusiness className="mb-3 size-5 text-amber-600" />
                        <div className="font-semibold">Add business</div>
                        <div className="text-sm text-muted-foreground">New brand/company with separate CRM data.</div>
                    </a>
                    <a href="#add-branch" className="rounded-2xl border bg-white p-4 transition hover:border-indigo-300 hover:shadow-sm dark:bg-slate-950">
                        <Building2 className="mb-3 size-5 text-cyan-600" />
                        <div className="font-semibold">Add branch</div>
                        <div className="text-sm text-muted-foreground">Head office, regional, local branch.</div>
                    </a>
                    <a href="#add-employee" className="rounded-2xl border bg-white p-4 transition hover:border-indigo-300 hover:shadow-sm dark:bg-slate-950">
                        <UserRoundPlus className="mb-3 size-5 text-indigo-600" />
                        <div className="font-semibold">Add employee</div>
                        <div className="text-sm text-muted-foreground">Invite staff with branch + role.</div>
                    </a>
                    <a href="#manage-access" className="rounded-2xl border bg-white p-4 transition hover:border-indigo-300 hover:shadow-sm dark:bg-slate-950">
                        <ShieldCheck className="mb-3 size-5 text-emerald-600" />
                        <div className="font-semibold">Manage access</div>
                        <div className="text-sm text-muted-foreground">Simple role first, advanced pages optional.</div>
                    </a>
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <Card className="border-indigo-100 bg-indigo-50/60">
                        <CardContent className="p-5">
                            <div className="flex items-center gap-3">
                                <Users className="size-5 text-indigo-600" />
                                <div>
                                    <p className="text-sm font-semibold">Seats</p>
                                    <p className="text-2xl font-semibold">{usedSeats}/{includedSeats}</p>
                                </div>
                            </div>
                            <p className="mt-3 text-xs text-muted-foreground">Extra employee seat: ₹{extraSeatPrice}/month after plan limit.</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="p-5">
                            <div className="flex items-center gap-3">
                                <ShieldCheck className="size-5 text-emerald-600" />
                                <div>
                                    <p className="text-sm font-semibold">Roles</p>
                                    <p className="text-2xl font-semibold">4 fixed</p>
                                </div>
                            </div>
                            <p className="mt-3 text-xs text-muted-foreground">Reception, Sales, Marketing and Manager are pre-defined.</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="p-5">
                            <div className="flex items-center gap-3">
                                <Building2 className="size-5 text-cyan-600" />
                                <div>
                                    <p className="text-sm font-semibold">Branches</p>
                                    <p className="text-2xl font-semibold">{branches.length}</p>
                                </div>
                            </div>
                            <p className="mt-3 text-xs text-muted-foreground">Extra branch workspace: ₹{branchAddonPrice}/month.</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="p-5">
                            <div className="flex items-center gap-3">
                                <BriefcaseBusiness className="size-5 text-amber-600" />
                                <div>
                                    <p className="text-sm font-semibold">Businesses</p>
                                    <p className="text-2xl font-semibold">{businesses.length}</p>
                                </div>
                            </div>
                            <p className="mt-3 text-xs text-muted-foreground">Extra business: ₹{businessAddonPrice}/month with separate switch.</p>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card id="add-business">
                        <CardHeader>
                            <CardTitle>Step 1: Add / switch business</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="rounded-lg border p-3 text-sm">
                                <div className="font-semibold">Current: {workspace.name}</div>
                                <div className="text-muted-foreground">Each business keeps its own customers, leads, campaigns and employees.</div>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                {businesses.map((item) => (
                                    <Button
                                        key={item.id}
                                        type="button"
                                        size="sm"
                                        variant={item.id === workspace.id ? 'default' : 'outline'}
                                        onClick={() => router.post('/businesses/switch', { workspace_id: item.id }, { preserveScroll: true })}
                                    >
                                        {item.name}
                                    </Button>
                                ))}
                            </div>
                            <form onSubmit={submitBusiness} className="grid gap-3 md:grid-cols-3">
                                <Input placeholder="New business name" value={business.data.name} onChange={(event) => business.setData('name', event.target.value)} />
                                <select className="h-10 rounded-md border bg-background px-3 text-sm" value={business.data.industry} onChange={(event) => business.setData('industry', event.target.value)}>
                                    <option>Real estate</option>
                                    <option>Spa</option>
                                </select>
                                <Button type="submit" disabled={business.processing}>Add business</Button>
                                <InputError message={business.errors.name} />
                            </form>
                        </CardContent>
                    </Card>
                    <Card id="add-branch">
                        <CardHeader>
                            <CardTitle>Step 2: Add branch inside this business</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid gap-2 md:grid-cols-2">
                                {branches.map((item) => (
                                    <div key={item.id} className="rounded-lg border p-3 text-sm">
                                        <div className="font-semibold">{item.name}</div>
                                        <div className="text-muted-foreground">{item.members_count} employees</div>
                                    </div>
                                ))}
                                {branches.length === 0 && <div className="text-sm text-muted-foreground">No branch yet.</div>}
                            </div>
                            <form onSubmit={submitBranch} className="grid gap-3 md:grid-cols-4">
                                <Input placeholder="Branch name" value={branch.data.name} onChange={(event) => branch.setData('name', event.target.value)} />
                                <select className="h-10 rounded-md border bg-background px-3 text-sm" value={branch.data.industry} onChange={(event) => branch.setData('industry', event.target.value)}>
                                    <option>Real estate</option>
                                    <option>Spa</option>
                                </select>
                                <Input placeholder="Address/area" value={branch.data.address} onChange={(event) => branch.setData('address', event.target.value)} />
                                <Button type="submit" disabled={branch.processing}>Add branch</Button>
                                <InputError message={branch.errors.name} />
                            </form>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>CRM playbook for target industries</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-3 md:grid-cols-2">
                        {industryPlaybooks.map((playbook) => (
                            <div key={playbook.industry} className="rounded-lg border p-4">
                                <div className="mb-2 font-semibold">{playbook.industry}</div>
                                <div className="text-xs font-medium text-muted-foreground">Pipeline</div>
                                <div className="mt-1 flex flex-wrap gap-1">{playbook.pipeline.map((stage) => <Badge key={stage} variant="outline">{stage}</Badge>)}</div>
                                <div className="mt-3 text-xs font-medium text-muted-foreground">Staff flow</div>
                                <ul className="mt-1 list-disc pl-4 text-sm">{playbook.roles.map((role) => <li key={role}>{role}</li>)}</ul>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card id="add-employee">
                    <CardHeader>
                        <CardTitle className="flex items-center justify-between">
                            <span className="flex items-center gap-2">
                                <UserRoundPlus className="size-5" />
                                Step 3: Add employee
                            </span>
                            {memberLimit !== null && (
                                <Badge variant="outline">
                                    Workspace limit: {memberLimit}
                                </Badge>
                            )}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitInvite} className="space-y-5">
                            <div className="grid gap-4 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="employee-name">Name</Label>
                                    <Input
                                        id="employee-name"
                                        value={invite.data.name}
                                        onChange={(event) =>
                                            invite.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError message={invite.errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="employee-email">
                                        Email
                                    </Label>
                                    <Input
                                        id="employee-email"
                                        type="email"
                                        value={invite.data.email}
                                        onChange={(event) =>
                                            invite.setData(
                                                'email',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError message={invite.errors.email} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="employee-branch">Branch</Label>
                                    <select
                                        id="employee-branch"
                                        className="h-10 rounded-md border bg-background px-3 text-sm"
                                        value={invite.data.team_id}
                                        onChange={(event) => invite.setData('team_id', event.target.value)}
                                    >
                                        <option value="">No branch</option>
                                        {branches.map((item) => <option key={item.id} value={String(item.id)}>{item.name}</option>)}
                                    </select>
                                    <InputError message={invite.errors.team_id} />
                                </div>
                            </div>
                            <div className="space-y-3 rounded-2xl border bg-slate-50/70 p-4 dark:bg-slate-900/40">
                                <div>
                                    <div className="text-sm font-semibold">Choose predefined role</div>
                                    <p className="text-xs text-muted-foreground">Role sets normal access automatically. Tick extra pages below only for special employees.</p>
                                </div>
                                <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                                    {roleTemplates.map((role) => (
                                        <button
                                            key={role.key}
                                            type="button"
                                            onClick={() => applyRole('invite', role.key)}
                                            className="rounded-xl border bg-white p-3 text-left transition hover:border-indigo-300 hover:shadow-sm dark:bg-slate-950"
                                        >
                                            <div className="flex items-center gap-2 text-sm font-semibold">
                                                {role.key === 'manager' && <Crown className="size-4 text-amber-500" />}
                                                {role.title}
                                            </div>
                                            <p className="mt-1 text-xs text-muted-foreground">{role.description}</p>
                                        </button>
                                    ))}
                                </div>
                            </div>
                            <details className="rounded-2xl border p-4">
                                <summary className="cursor-pointer text-sm font-semibold">Advanced: extra page access</summary>
                                <div className="mt-4">
                                    <PermissionPicker
                                        groups={permissionGroups}
                                        selected={invite.data.permissions}
                                        onChange={(value) =>
                                            invite.setData('permissions', value)
                                        }
                                    />
                                </div>
                            </details>
                            <InputError message={invite.errors.permissions} />
                            <Button type="submit" disabled={invite.processing}>
                                <Mail className="mr-2 size-4" />
                                Send invitation
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                {invitations.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Pending invitations</CardTitle>
                        </CardHeader>
                        <CardContent className="divide-y">
                            {invitations.map((invitation) => (
                                <div
                                    key={invitation.id}
                                    className="flex flex-col justify-between gap-3 py-3 sm:flex-row sm:items-center"
                                >
                                    <div>
                                        <div className="font-medium">
                                            {invitation.name}
                                        </div>
                                        <div className="text-sm text-muted-foreground">
                                            {invitation.email} ·{' '}
                                            {branchName(invitation.team_id)} ·{' '}
                                            {invitation.permissions.length}{' '}
                                            pages
                                        </div>
                                    </div>
                                    <div className="flex gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                router.post(
                                                    `/employee-invitations/${invitation.id}/resend`,
                                                )
                                            }
                                        >
                                            <RefreshCw className="mr-2 size-4" />{' '}
                                            Resend
                                        </Button>
                                        <Button
                                            variant="destructive"
                                            size="sm"
                                            onClick={() =>
                                                router.delete(
                                                    `/employee-invitations/${invitation.id}`,
                                                )
                                            }
                                        >
                                            Cancel
                                        </Button>
                                    </div>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Team members</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {employees.map((employee) => (
                            <div
                                key={employee.id}
                                className="rounded-lg border p-4"
                            >
                                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                    <div>
                                        <div className="font-medium">
                                            {employee.name}
                                        </div>
                                        <div className="text-sm text-muted-foreground">
                                            {employee.email} ·{' '}
                                            {employee.branch ?? 'No branch'} ·{' '}
                                            {employee.permissions.length} pages
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Badge
                                            variant={
                                                employee.status === 'active'
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {employee.status}
                                        </Badge>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() => startEdit(employee)}
                                        >
                                            Permissions
                                        </Button>
                                        {employee.status === 'active' ? (
                                            <Button
                                                variant="destructive"
                                                size="sm"
                                                onClick={() =>
                                                    router.post(
                                                        `/employees/${employee.id}/deactivate`,
                                                    )
                                                }
                                            >
                                                <UserX className="mr-2 size-4" />{' '}
                                                Deactivate
                                            </Button>
                                        ) : (
                                            <Button
                                                size="sm"
                                                onClick={() =>
                                                    router.post(
                                                        `/employees/${employee.id}/reactivate`,
                                                    )
                                                }
                                            >
                                                Reactivate
                                            </Button>
                                        )}
                                    </div>
                                </div>
                                {editing?.id === employee.id && (
                                    <form
                                        onSubmit={saveEmployee}
                                        className="mt-5 space-y-4 border-t pt-5"
                                    >
                                        <div className="grid gap-2">
                                            <Label
                                                htmlFor={`name-${employee.id}`}
                                            >
                                                Name
                                            </Label>
                                            <Input
                                                id={`name-${employee.id}`}
                                                value={edit.data.name}
                                                onChange={(event) =>
                                                    edit.setData(
                                                        'name',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                            <InputError
                                                message={edit.errors.name}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor={`branch-${employee.id}`}>Branch</Label>
                                            <select
                                                id={`branch-${employee.id}`}
                                                className="h-10 rounded-md border bg-background px-3 text-sm"
                                                value={edit.data.team_id}
                                                onChange={(event) => edit.setData('team_id', event.target.value)}
                                            >
                                                <option value="">No branch</option>
                                                {branches.map((item) => <option key={item.id} value={String(item.id)}>{item.name}</option>)}
                                            </select>
                                            <InputError message={edit.errors.team_id} />
                                        </div>
                                        <div className="flex flex-wrap gap-2">
                                            {roleTemplates.map((role) => (
                                                <Button
                                                    key={role.key}
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() => applyRole('edit', role.key)}
                                                >
                                                    {role.title}
                                                </Button>
                                            ))}
                                        </div>
                                        <PermissionPicker
                                            groups={permissionGroups}
                                            selected={edit.data.permissions}
                                            onChange={(value) =>
                                                edit.setData(
                                                    'permissions',
                                                    value,
                                                )
                                            }
                                        />
                                        <div className="flex gap-2">
                                            <Button
                                                type="submit"
                                                disabled={edit.processing}
                                            >
                                                <Check className="mr-2 size-4" />{' '}
                                                Save
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={() => setEditing(null)}
                                            >
                                                Cancel
                                            </Button>
                                        </div>
                                    </form>
                                )}
                            </div>
                        ))}
                        {employees.length === 0 && (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                No employees have accepted an invitation yet.
                            </p>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
