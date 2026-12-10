import { Head, router, useForm } from '@inertiajs/react';
import {
    Ban,
    Check,
    CheckCircle2,
    Edit3,
    Filter,
    Key,
    Plus,
    Search,
    ShieldCheck,
    Trash2,
    Users,
    X,
    XCircle,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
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

type Permission = { key: string; label: string; route: string };
type PermissionGroup = { group: string; permissions: Permission[] };
type SubAdmin = {
    id: number;
    name: string;
    email: string;
    is_blocked: boolean;
    created_at: string;
    access_mode: 'selected' | 'all';
    admin_permissions: string[];
};
type Props = {
    subAdmins: SubAdmin[];
    permissionGroups: PermissionGroup[];
    grantablePermissions: string[];
    canGrantAll: boolean;
};

const blankForm = {
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    access_mode: 'selected' as 'selected' | 'all',
    permissions: [] as string[],
};

function PermissionSelector({
    groups,
    grantable,
    selected,
    onChange,
}: {
    groups: PermissionGroup[];
    grantable: Set<string>;
    selected: string[];
    onChange: (permissions: string[]) => void;
}) {
    const [permSearch, setPermSearch] = useState('');

    const available = useMemo(() => {
        return groups.flatMap((group) =>
            group.permissions.filter((permission) => grantable.has(permission.key)),
        );
    }, [groups, grantable]);

    const toggle = (key: string) =>
        onChange(
            selected.includes(key)
                ? selected.filter((permission) => permission !== key)
                : [...selected, key],
        );

    const toggleGroup = (groupPermissions: Permission[]) => {
        const keys = groupPermissions.map((p) => p.key);
        const allSelected = keys.every((k) => selected.includes(k));
        if (allSelected) {
            onChange(selected.filter((k) => !keys.includes(k)));
        } else {
            const combined = new Set([...selected, ...keys]);
            onChange(Array.from(combined));
        }
    };

    return (
        <div className="space-y-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 p-4 sm:p-5">
            {/* Header & Quick Filter */}
            <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-800">
                <div>
                    <span className="text-xs font-bold uppercase tracking-wider text-slate-500">
                        Page Access Selector
                    </span>
                    <p className="text-sm font-semibold text-slate-800 dark:text-slate-200">
                        {selected.length} of {available.length} pages selected
                    </p>
                </div>
                <div className="flex items-center gap-2 w-full sm:w-auto justify-end">
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        className="h-8 text-xs font-semibold rounded-lg"
                        onClick={() => onChange(available.map((item) => item.key))}
                    >
                        Select all ({available.length})
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        className="h-8 text-xs font-semibold rounded-lg text-slate-500 hover:text-slate-900 dark:hover:text-slate-100"
                        onClick={() => onChange([])}
                    >
                        Clear all
                    </Button>
                </div>
            </div>

            {/* Live Search Permission */}
            <div className="relative">
                <Search className="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-slate-400" />
                <Input
                    value={permSearch}
                    onChange={(e) => setPermSearch(e.target.value)}
                    placeholder="Search permissions or page titles..."
                    className="pl-9 h-9 text-xs rounded-xl bg-white dark:bg-slate-950 border-slate-200 dark:border-slate-800"
                />
            </div>

            {/* Permission Group Cards */}
            <div className="grid gap-3 md:grid-cols-2 max-h-[380px] overflow-y-auto pr-1 scrollbar-thin">
                {groups.map((group) => {
                    const permissions = group.permissions.filter((permission) => {
                        if (!grantable.has(permission.key)) return false;
                        if (!permSearch.trim()) return true;
                        const q = permSearch.toLowerCase();
                        return (
                            permission.label.toLowerCase().includes(q) ||
                            permission.key.toLowerCase().includes(q)
                        );
                    });

                    if (!permissions.length) {
                        return null;
                    }

                    const allGroupSelected = permissions.every((p) => selected.includes(p.key));

                    return (
                        <div
                            key={group.group}
                            className="rounded-xl border border-slate-200/80 dark:border-slate-800/80 bg-white dark:bg-slate-950 p-3.5 space-y-2.5 shadow-sm"
                        >
                            <div className="flex items-center justify-between">
                                <p className="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                    {group.group}
                                </p>
                                <button
                                    type="button"
                                    onClick={() => toggleGroup(permissions)}
                                    className="text-[11px] font-semibold text-violet-600 dark:text-violet-400 hover:underline"
                                >
                                    {allGroupSelected ? 'Deselect group' : 'Select group'}
                                </button>
                            </div>
                            <div className="space-y-1.5 pt-1">
                                {permissions.map((permission) => {
                                    const isChecked = selected.includes(permission.key);
                                    return (
                                        <label
                                            key={permission.key}
                                            className={`flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs font-medium cursor-pointer transition-colors ${
                                                isChecked
                                                    ? 'bg-violet-50 dark:bg-violet-950/60 text-violet-900 dark:text-violet-200 font-semibold'
                                                    : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-900'
                                            }`}
                                        >
                                            <input
                                                type="checkbox"
                                                checked={isChecked}
                                                onChange={() => toggle(permission.key)}
                                                className="size-4 rounded border-slate-300 text-violet-600 focus:ring-violet-500"
                                            />
                                            <span className="truncate">{permission.label}</span>
                                        </label>
                                    );
                                })}
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

export default function SubAdminsPage({
    subAdmins,
    permissionGroups,
    grantablePermissions,
    canGrantAll,
}: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<SubAdmin | null>(null);
    const [searchQuery, setSearchQuery] = useState('');
    const [filterStatus, setFilterStatus] = useState<'all' | 'active' | 'blocked'>('all');
    const [filterAccess, setFilterAccess] = useState<'all' | 'full' | 'selected'>('all');

    const form = useForm(blankForm);
    const grantable = useMemo(() => new Set(grantablePermissions), [grantablePermissions]);

    const beginCreate = () => {
        setEditing(null);
        form.setData(blankForm);
        form.clearErrors();
        setOpen(true);
    };

    const beginEdit = (subAdmin: SubAdmin) => {
        setEditing(subAdmin);
        form.setData({
            ...blankForm,
            name: subAdmin.name,
            email: subAdmin.email,
            access_mode: subAdmin.access_mode,
            permissions: subAdmin.admin_permissions,
        });
        form.clearErrors();
        setOpen(true);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { onSuccess: () => setOpen(false) };

        if (editing) {
            form.put(`/admin/sub-admins/${editing.id}`, options);
        } else {
            form.post('/admin/sub-admins', options);
        }
    };

    // Filtered sub-admins
    const filteredSubAdmins = useMemo(() => {
        return subAdmins.filter((sa) => {
            if (filterStatus === 'active' && sa.is_blocked) return false;
            if (filterStatus === 'blocked' && !sa.is_blocked) return false;

            if (filterAccess === 'full' && sa.access_mode !== 'all') return false;
            if (filterAccess === 'selected' && sa.access_mode !== 'selected') return false;

            if (searchQuery.trim()) {
                const q = searchQuery.toLowerCase();
                const inName = sa.name.toLowerCase().includes(q);
                const inEmail = sa.email.toLowerCase().includes(q);
                return inName || inEmail;
            }

            return true;
        });
    }, [subAdmins, filterStatus, filterAccess, searchQuery]);

    // Summary Statistics
    const totalCount = subAdmins.length;
    const activeCount = subAdmins.filter((s) => !s.is_blocked).length;
    const blockedCount = subAdmins.filter((s) => s.is_blocked).length;
    const superAdminCount = subAdmins.filter((s) => s.access_mode === 'all').length;

    return (
        <>
            <Head title="Sub Super Admins" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6 max-w-7xl mx-auto w-full">
                {/* Header Title Section */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <Heading
                        title="Sub Super Admins"
                        description="Delegate selected admin pages or grant full access to every admin feature."
                    />
                    <Button
                        onClick={beginCreate}
                        className="bg-violet-600 hover:bg-violet-700 text-white font-semibold rounded-xl shadow-md shadow-violet-500/20"
                    >
                        <Plus className="mr-2 size-4" />
                        Add Sub Super Admin
                    </Button>
                </div>

                {/* Statistics Cards */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card className="border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm rounded-2xl">
                        <CardContent className="p-4 flex items-center gap-4">
                            <div className="size-12 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-700 dark:text-slate-300">
                                <Users className="size-6" />
                            </div>
                            <div>
                                <p className="text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                    Total Sub-Admins
                                </p>
                                <h3 className="text-2xl font-bold text-slate-900 dark:text-slate-100">
                                    {totalCount}
                                </h3>
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="border-emerald-200/80 dark:border-emerald-900/50 bg-emerald-50/40 dark:bg-emerald-950/20 shadow-sm rounded-2xl">
                        <CardContent className="p-4 flex items-center gap-4">
                            <div className="size-12 rounded-2xl bg-emerald-100 dark:bg-emerald-900/60 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                                <CheckCircle2 className="size-6" />
                            </div>
                            <div>
                                <p className="text-xs font-semibold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">
                                    Active Accounts
                                </p>
                                <h3 className="text-2xl font-bold text-emerald-900 dark:text-emerald-100">
                                    {activeCount}
                                </h3>
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="border-red-200/80 dark:border-red-900/50 bg-red-50/40 dark:bg-red-950/20 shadow-sm rounded-2xl">
                        <CardContent className="p-4 flex items-center gap-4">
                            <div className="size-12 rounded-2xl bg-red-100 dark:bg-red-900/60 flex items-center justify-center text-red-600 dark:text-red-400">
                                <XCircle className="size-6" />
                            </div>
                            <div>
                                <p className="text-xs font-semibold text-red-700 dark:text-red-400 uppercase tracking-wider">
                                    Blocked Accounts
                                </p>
                                <h3 className="text-2xl font-bold text-red-900 dark:text-red-100">
                                    {blockedCount}
                                </h3>
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="border-violet-200/80 dark:border-violet-900/50 bg-violet-50/40 dark:bg-violet-950/20 shadow-sm rounded-2xl">
                        <CardContent className="p-4 flex items-center gap-4">
                            <div className="size-12 rounded-2xl bg-violet-100 dark:bg-violet-900/60 flex items-center justify-center text-violet-600 dark:text-violet-400">
                                <ShieldCheck className="size-6" />
                            </div>
                            <div>
                                <p className="text-xs font-semibold text-violet-700 dark:text-violet-400 uppercase tracking-wider">
                                    Full Access Admins
                                </p>
                                <h3 className="text-2xl font-bold text-violet-900 dark:text-violet-100">
                                    {superAdminCount}
                                </h3>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                {/* Filter and Search Bar */}
                <div className="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4 bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-sm">
                    {/* Search Bar */}
                    <div className="relative flex-1 max-w-md">
                        <Search className="absolute left-3.5 top-1/2 -translate-y-1/2 size-4 text-slate-400" />
                        <Input
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            placeholder="Search by name or email..."
                            className="pl-10 h-10 rounded-xl bg-slate-50 dark:bg-slate-950 border-slate-200 dark:border-slate-800 text-sm"
                        />
                        {searchQuery && (
                            <button
                                onClick={() => setSearchQuery('')}
                                className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                            >
                                <X className="size-4" />
                            </button>
                        )}
                    </div>

                    {/* Filter Pills */}
                    <div className="flex items-center gap-2 flex-wrap">
                        <div className="flex items-center gap-1 bg-slate-100 dark:bg-slate-950 p-1 rounded-xl border border-slate-200 dark:border-slate-800 text-xs font-medium">
                            {[
                                { id: 'all', label: 'All Status' },
                                { id: 'active', label: 'Active' },
                                { id: 'blocked', label: 'Blocked' },
                            ].map((item) => (
                                <button
                                    key={item.id}
                                    onClick={() => setFilterStatus(item.id as any)}
                                    className={`px-3 py-1.5 rounded-lg transition-all ${
                                        filterStatus === item.id
                                            ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 font-bold shadow-sm'
                                            : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'
                                    }`}
                                >
                                    {item.label}
                                </button>
                            ))}
                        </div>

                        <div className="flex items-center gap-1 bg-slate-100 dark:bg-slate-950 p-1 rounded-xl border border-slate-200 dark:border-slate-800 text-xs font-medium">
                            {[
                                { id: 'all', label: 'All Modes' },
                                { id: 'full', label: 'Full Access' },
                                { id: 'selected', label: 'Selected Pages' },
                            ].map((item) => (
                                <button
                                    key={item.id}
                                    onClick={() => setFilterAccess(item.id as any)}
                                    className={`px-3 py-1.5 rounded-lg transition-all ${
                                        filterAccess === item.id
                                            ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 font-bold shadow-sm'
                                            : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'
                                    }`}
                                >
                                    {item.label}
                                </button>
                            ))}
                        </div>
                    </div>
                </div>

                {/* Sub Admin Cards Grid */}
                <div className="grid gap-4 md:grid-cols-2">
                    {filteredSubAdmins.map((subAdmin) => {
                        const initials = subAdmin.name
                            .split(' ')
                            .map((n) => n[0])
                            .join('')
                            .substring(0, 2)
                            .toUpperCase();

                        return (
                            <Card
                                key={subAdmin.id}
                                className="border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm hover:shadow-md transition-all rounded-2xl overflow-hidden"
                            >
                                <CardContent className="space-y-4 p-5">
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="flex items-center gap-3">
                                            <div className="size-11 rounded-2xl bg-gradient-to-tr from-violet-600 to-indigo-600 text-white font-bold text-sm flex items-center justify-center shadow-md shadow-violet-500/20">
                                                {initials}
                                            </div>
                                            <div>
                                                <h3 className="font-bold text-base text-slate-900 dark:text-slate-100">
                                                    {subAdmin.name}
                                                </h3>
                                                <p className="text-xs text-slate-500 dark:text-slate-400">
                                                    {subAdmin.email}
                                                </p>
                                            </div>
                                        </div>
                                        <Badge
                                            variant="outline"
                                            className={`text-xs font-bold px-2.5 py-1 rounded-full border-0 ${
                                                subAdmin.is_blocked
                                                    ? 'bg-red-100 text-red-700 dark:bg-red-950/80 dark:text-red-300'
                                                    : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/80 dark:text-emerald-300'
                                            }`}
                                        >
                                            {subAdmin.is_blocked ? '● Blocked' : '● Active'}
                                        </Badge>
                                    </div>

                                    {/* Access Mode Indicator */}
                                    <div className="rounded-xl bg-slate-50 dark:bg-slate-950 p-3 border border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-xs">
                                        <div className="flex items-center gap-2 font-medium text-slate-700 dark:text-slate-300">
                                            <ShieldCheck className="size-4 text-violet-600" />
                                            <span>
                                                {subAdmin.access_mode === 'all'
                                                    ? 'All current and future admin pages'
                                                    : `${subAdmin.admin_permissions.length} selected pages`}
                                            </span>
                                        </div>
                                        <Badge
                                            className={
                                                subAdmin.access_mode === 'all'
                                                    ? 'bg-purple-600 text-white border-0'
                                                    : 'bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-0'
                                            }
                                        >
                                            {subAdmin.access_mode === 'all' ? 'Super Admin' : 'Custom'}
                                        </Badge>
                                    </div>

                                    {/* Action Buttons */}
                                    <div className="flex items-center justify-end gap-2 pt-1 border-t border-slate-100 dark:border-slate-800">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            className="h-8 rounded-lg text-xs font-semibold"
                                            onClick={() => beginEdit(subAdmin)}
                                        >
                                            <Edit3 className="mr-1.5 size-3.5" />
                                            Edit
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            className={`h-8 rounded-lg text-xs font-semibold ${
                                                subAdmin.is_blocked
                                                    ? 'text-emerald-600 hover:text-emerald-700'
                                                    : 'text-amber-600 hover:text-amber-700'
                                            }`}
                                            onClick={() =>
                                                router.post(
                                                    `/admin/sub-admins/${subAdmin.id}/block`,
                                                )
                                            }
                                        >
                                            <Ban className="mr-1.5 size-3.5" />
                                            {subAdmin.is_blocked ? 'Unblock' : 'Block'}
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="destructive"
                                            className="h-8 rounded-lg text-xs font-semibold"
                                            onClick={() => {
                                                if (
                                                    window.confirm(
                                                        `Delete ${subAdmin.name}? This action cannot be undone.`,
                                                    )
                                                ) {
                                                    router.delete(
                                                        `/admin/sub-admins/${subAdmin.id}`,
                                                    );
                                                }
                                            }}
                                        >
                                            <Trash2 className="mr-1.5 size-3.5" />
                                            Delete
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>
                        );
                    })}

                    {filteredSubAdmins.length === 0 && (
                        <Card className="col-span-full border-dashed border-2 border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/30 rounded-2xl">
                            <CardContent className="p-10 text-center flex flex-col items-center justify-center">
                                <Users className="size-10 text-slate-400 mb-3" />
                                <h4 className="font-bold text-slate-800 dark:text-slate-200 mb-1">
                                    No Sub Super Admins Found
                                </h4>
                                <p className="text-xs text-slate-500 max-w-sm mb-4">
                                    {searchQuery || filterStatus !== 'all' || filterAccess !== 'all'
                                        ? 'No sub-admin matches your current search or filter rules.'
                                        : 'No sub super admin accounts created yet. Click below to add one.'}
                                </p>
                                <Button
                                    onClick={beginCreate}
                                    size="sm"
                                    className="bg-violet-600 text-white font-semibold rounded-xl"
                                >
                                    <Plus className="mr-1.5 size-4" /> Add Sub Super Admin
                                </Button>
                            </CardContent>
                        </Card>
                    )}
                </div>
            </div>

            {/* Add / Edit Sub Admin Modal Dialog */}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] max-w-3xl overflow-y-auto rounded-3xl p-6 bg-white dark:bg-slate-950 border-slate-200 dark:border-slate-800 shadow-2xl">
                    <DialogHeader>
                        <DialogTitle className="text-xl font-bold flex items-center gap-2">
                            <ShieldCheck className="size-5 text-violet-600" />
                            {editing ? 'Edit Sub Super Admin' : 'Add Sub Super Admin'}
                        </DialogTitle>
                    </DialogHeader>

                    <form onSubmit={submit} className="space-y-6 pt-2">
                        {/* Account Details */}
                        <div className="grid gap-4 md:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="sub-name" className="text-xs font-bold uppercase tracking-wider">
                                    Full Name
                                </Label>
                                <Input
                                    id="sub-name"
                                    value={form.data.name}
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
                                    }
                                    placeholder="Jane Doe"
                                    className="h-10 rounded-xl"
                                />
                                <InputError message={form.errors.name} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="sub-email" className="text-xs font-bold uppercase tracking-wider">
                                    Email Address
                                </Label>
                                <Input
                                    id="sub-email"
                                    type="email"
                                    value={form.data.email}
                                    onChange={(event) =>
                                        form.setData('email', event.target.value)
                                    }
                                    placeholder="jane@company.com"
                                    className="h-10 rounded-xl"
                                />
                                <InputError message={form.errors.email} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="sub-password" className="text-xs font-bold uppercase tracking-wider">
                                    Password {editing && '(leave blank to keep)'}
                                </Label>
                                <Input
                                    id="sub-password"
                                    type="password"
                                    value={form.data.password}
                                    onChange={(event) =>
                                        form.setData('password', event.target.value)
                                    }
                                    placeholder="••••••••"
                                    className="h-10 rounded-xl"
                                />
                                <InputError message={form.errors.password} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="sub-password-confirmation" className="text-xs font-bold uppercase tracking-wider">
                                    Confirm Password
                                </Label>
                                <Input
                                    id="sub-password-confirmation"
                                    type="password"
                                    value={form.data.password_confirmation}
                                    onChange={(event) =>
                                        form.setData(
                                            'password_confirmation',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="••••••••"
                                    className="h-10 rounded-xl"
                                />
                            </div>
                        </div>

                        {/* Access Mode Selector */}
                        <div className="space-y-3">
                            <Label className="text-xs font-bold uppercase tracking-wider">
                                Admin Access Mode
                            </Label>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <label
                                    onClick={() => form.setData('access_mode', 'selected')}
                                    className={`p-4 rounded-2xl border text-xs cursor-pointer transition-all flex items-start gap-3 ${
                                        form.data.access_mode === 'selected'
                                            ? 'bg-violet-50/80 dark:bg-violet-950/40 border-violet-500 shadow-sm'
                                            : 'bg-slate-50 dark:bg-slate-900 border-slate-200 dark:border-slate-800'
                                    }`}
                                >
                                    <input
                                        type="radio"
                                        name="access_mode"
                                        checked={form.data.access_mode === 'selected'}
                                        onChange={() => form.setData('access_mode', 'selected')}
                                        className="mt-0.5 text-violet-600 focus:ring-violet-500"
                                    />
                                    <div>
                                        <p className="font-bold text-slate-900 dark:text-slate-100">
                                            Selected Pages Only
                                        </p>
                                        <p className="text-slate-500 dark:text-slate-400 text-[11px] mt-0.5">
                                            Grant permissions to specific admin pages only.
                                        </p>
                                    </div>
                                </label>

                                {canGrantAll && (
                                    <label
                                        onClick={() => form.setData('access_mode', 'all')}
                                        className={`p-4 rounded-2xl border text-xs cursor-pointer transition-all flex items-start gap-3 ${
                                            form.data.access_mode === 'all'
                                                ? 'bg-purple-50/80 dark:bg-purple-950/40 border-purple-500 shadow-sm'
                                                : 'bg-slate-50 dark:bg-slate-900 border-slate-200 dark:border-slate-800'
                                        }`}
                                    >
                                        <input
                                            type="radio"
                                            name="access_mode"
                                            checked={form.data.access_mode === 'all'}
                                            onChange={() => form.setData('access_mode', 'all')}
                                            className="mt-0.5 text-purple-600 focus:ring-purple-500"
                                        />
                                        <div>
                                            <p className="font-bold text-slate-900 dark:text-slate-100">
                                                All Pages (Super Admin)
                                            </p>
                                            <p className="text-slate-500 dark:text-slate-400 text-[11px] mt-0.5">
                                                Grant full live access to all current and future admin pages.
                                            </p>
                                        </div>
                                    </label>
                                )}
                            </div>
                            <InputError message={form.errors.access_mode} />
                        </div>

                        {/* Permission Selector Component */}
                        {form.data.access_mode === 'selected' && (
                            <PermissionSelector
                                groups={permissionGroups}
                                grantable={grantable}
                                selected={form.data.permissions}
                                onChange={(permissions) =>
                                    form.setData('permissions', permissions)
                                }
                            />
                        )}
                        <InputError message={form.errors.permissions} />

                        {/* Modal Action Buttons */}
                        <DialogFooter className="pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                className="rounded-xl"
                                onClick={() => setOpen(false)}
                            >
                                Cancel
                            </Button>
                            <Button
                                disabled={form.processing}
                                className="bg-violet-600 hover:bg-violet-700 text-white font-bold rounded-xl shadow-md shadow-violet-500/20"
                            >
                                {editing ? 'Save Changes' : 'Create Account'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}
