import { Head, router, useForm } from '@inertiajs/react';
import {
    BadgeIndianRupee,
    Boxes,
    Check,
    CheckCircle2,
    Layers3,
    Plus,
    Route,
    ShieldCheck,
    Trash2,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

type PermissionOption = {
    id: number;
    key: string;
    label: string;
    route: string | null;
    packages: string[];
    is_custom: boolean;
};

type PermissionGroup = {
    group: string;
    permissions: PermissionOption[];
};

type Package = {
    id: number;
    name: string;
    level: number;
    price: string;
    currency: string;
    is_active: boolean;
    permissions: string[];
    users_count: number;
};

type Props = {
    permissionGroups: PermissionGroup[];
    packages: Package[];
    groups: string[];
    nextPackageLevel: number;
};

type PackageForm = {
    price: string;
    currency: string;
    is_active: boolean;
    permissions: string[];
    apply_to_existing_users: boolean;
};

export default function AdminPermissionsPage({
    permissionGroups,
    packages,
    groups,
    nextPackageLevel,
}: Props) {
    const [section, setSection] = useState<'catalogue' | 'packages'>(
        'catalogue',
    );
    const [selectedPackageId, setSelectedPackageId] = useState<number | null>(
        packages[0]?.id ?? null,
    );
    const selectedPackage =
        packages.find((item) => item.id === selectedPackageId) ?? null;
    const allPermissionKeys = useMemo(
        () =>
            permissionGroups.flatMap((group) =>
                group.permissions.map((permission) => permission.key),
            ),
        [permissionGroups],
    );
    const form = useForm<PackageForm>({
        price: selectedPackage?.price ?? '0.00',
        currency: selectedPackage?.currency ?? 'INR',
        is_active: selectedPackage?.is_active ?? true,
        permissions: selectedPackage?.permissions ?? [],
        apply_to_existing_users: true,
    });
    const permissionForm = useForm({
        label: '',
        key: '',
        group: groups[0] ?? 'General',
    });
    const packageCreateForm = useForm({
        name: '',
        level: String(nextPackageLevel),
        price: '0.00',
        currency: 'INR',
        is_active: true,
        permissions: [] as string[],
    });

    const choosePackage = (item: Package) => {
        setSelectedPackageId(item.id);
        form.setData({
            price: item.price,
            currency: item.currency,
            is_active: item.is_active,
            permissions: item.permissions,
            apply_to_existing_users: true,
        });
        form.clearErrors();
    };

    const togglePermission = (key: string, checked: boolean) => {
        form.setData(
            'permissions',
            checked
                ? Array.from(new Set([...form.data.permissions, key]))
                : form.data.permissions.filter((item) => item !== key),
        );
    };

    const toggleGroup = (group: PermissionGroup, select: boolean) => {
        const keys = group.permissions.map((permission) => permission.key);
        form.setData(
            'permissions',
            select
                ? Array.from(new Set([...form.data.permissions, ...keys]))
                : form.data.permissions.filter((item) => !keys.includes(item)),
        );
    };

    const savePackage = (event: FormEvent) => {
        event.preventDefault();
        if (!selectedPackage) return;

        form.put(`/admin/permissions/packages/${selectedPackage.id}`, {
            preserveScroll: true,
        });
    };
    const addPermission = (event: FormEvent) => {
        event.preventDefault();
        permissionForm.post('/admin/permissions/common', {
            preserveScroll: true,
            onSuccess: () => permissionForm.reset('label', 'key'),
        });
    };

    const createPackage = (event: FormEvent) => {
        event.preventDefault();
        packageCreateForm.post('/admin/permissions/packages', {
            preserveScroll: true,
            onSuccess: () => packageCreateForm.reset(),
        });
    };
    const removePermission = (permission: PermissionOption) => {
        if (!permission.is_custom) return;
        if (
            !window.confirm(
                `Remove “${permission.label}”? It will also be removed from all packages and assigned users.`,
            )
        )
            return;

        router.delete(`/admin/permissions/common/${permission.id}`, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Permissions and Package Pricing" />
            <div className="flex min-w-0 flex-1 flex-col gap-6 overflow-hidden p-4 md:p-6">
                <section className="overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-indigo-950 to-indigo-700 p-6 text-white shadow-xl shadow-indigo-950/15 md:p-8">
                    <div className="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                        <div className="max-w-3xl">
                            <div className="mb-4 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-semibold tracking-[0.16em] uppercase">
                                <ShieldCheck className="size-4" /> Access
                                architecture
                            </div>
                            <h1 className="text-3xl font-semibold tracking-tight md:text-4xl">
                                Permissions and Package Pricing
                            </h1>
                            <p className="mt-3 max-w-2xl text-sm leading-6 text-indigo-100 md:text-base">
                                Maintain one common permission catalogue, then
                                decide which capabilities and price belong to
                                each package.
                            </p>
                        </div>
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <Metric
                                value={allPermissionKeys.length}
                                label="Permissions"
                            />
                            <Metric
                                value={permissionGroups.length}
                                label="Groups"
                            />
                            <Metric
                                value={packages.length}
                                label="Packages"
                                className="col-span-2 sm:col-span-1"
                            />
                        </div>
                    </div>
                </section>

                <div className="inline-flex w-fit rounded-xl border border-slate-200 bg-white p-1 shadow-sm">
                    <SectionButton
                        active={section === 'catalogue'}
                        onClick={() => setSection('catalogue')}
                        icon={<Layers3 className="size-4" />}
                    >
                        Common Permissions
                    </SectionButton>
                    <SectionButton
                        active={section === 'packages'}
                        onClick={() => setSection('packages')}
                        icon={<Boxes className="size-4" />}
                    >
                        Package Permissions & Pricing
                    </SectionButton>
                </div>

                {section === 'catalogue' ? (
                    <div className="space-y-6">
                        <Card className="rounded-2xl border-indigo-200 bg-indigo-50/40 shadow-sm">
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-lg">
                                    <Plus className="size-5 text-indigo-600" />{' '}
                                    Add Common Permission
                                </CardTitle>
                                <p className="text-sm text-slate-500">
                                    Create an additional capability under AI or
                                    any existing/new group.
                                </p>
                            </CardHeader>
                            <CardContent>
                                <form
                                    onSubmit={addPermission}
                                    className="grid gap-4 md:grid-cols-4"
                                >
                                    <div className="space-y-2">
                                        <Label htmlFor="permission-label">
                                            Permission name
                                        </Label>
                                        <Input
                                            id="permission-label"
                                            value={permissionForm.data.label}
                                            onChange={(event) =>
                                                permissionForm.setData(
                                                    'label',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="AI Voice Assistant"
                                            maxLength={80}
                                            required
                                        />
                                        <InputError
                                            message={
                                                permissionForm.errors.label
                                            }
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="permission-key">
                                            Permission key
                                        </Label>
                                        <Input
                                            id="permission-key"
                                            value={permissionForm.data.key}
                                            onChange={(event) =>
                                                permissionForm.setData(
                                                    'key',
                                                    event.target.value
                                                        .toLowerCase()
                                                        .replace(/\s+/g, '.'),
                                                )
                                            }
                                            placeholder="ai.voice-assistant"
                                            maxLength={100}
                                            pattern="[a-z][a-z0-9]*(?:[._-][a-z0-9]+)*"
                                            required
                                        />
                                        <InputError
                                            message={permissionForm.errors.key}
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="permission-group">
                                            Group
                                        </Label>
                                        <Input
                                            id="permission-group"
                                            list="permission-groups"
                                            value={permissionForm.data.group}
                                            onChange={(event) =>
                                                permissionForm.setData(
                                                    'group',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="AI"
                                            maxLength={50}
                                            required
                                        />
                                        <datalist id="permission-groups">
                                            {groups.map((group) => (
                                                <option
                                                    key={group}
                                                    value={group}
                                                />
                                            ))}
                                        </datalist>
                                        <InputError
                                            message={
                                                permissionForm.errors.group
                                            }
                                        />
                                    </div>
                                    <div className="flex items-end">
                                        <Button
                                            type="submit"
                                            disabled={permissionForm.processing}
                                            className="w-full bg-indigo-600 hover:bg-indigo-700"
                                        >
                                            <Plus className="mr-2 size-4" /> Add
                                            Permission
                                        </Button>
                                    </div>
                                </form>
                                <p className="mt-3 text-xs text-slate-500">
                                    Custom permissions are capability flags.
                                    Assign them to packages now; connect the key
                                    in feature code when access enforcement is
                                    required.
                                </p>
                            </CardContent>
                        </Card>
                        <CommonCatalogue
                            groups={permissionGroups}
                            onRemove={removePermission}
                        />
                    </div>
                ) : (
                    <div className="space-y-6">
                        <Card className="rounded-2xl border-indigo-200 bg-indigo-50/40 shadow-sm">
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-lg">
                                    <Plus className="size-5 text-indigo-600" />{' '}
                                    Create New Package
                                </CardTitle>
                                <p className="text-sm text-slate-500">
                                    Create a new plan here, then configure its
                                    permissions and advanced limits.
                                </p>
                            </CardHeader>
                            <CardContent>
                                <form
                                    onSubmit={createPackage}
                                    className="grid gap-4 md:grid-cols-2 xl:grid-cols-6"
                                >
                                    <div className="space-y-2 xl:col-span-2">
                                        <Label htmlFor="new-package-name">
                                            Package name
                                        </Label>
                                        <Input
                                            id="new-package-name"
                                            value={packageCreateForm.data.name}
                                            onChange={(event) =>
                                                packageCreateForm.setData(
                                                    'name',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Enterprise AI"
                                            maxLength={100}
                                            required
                                        />
                                        <InputError
                                            message={
                                                packageCreateForm.errors.name
                                            }
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="new-package-level">
                                            Level
                                        </Label>
                                        <Input
                                            id="new-package-level"
                                            type="number"
                                            min="1"
                                            max="999"
                                            value={packageCreateForm.data.level}
                                            onChange={(event) =>
                                                packageCreateForm.setData(
                                                    'level',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={
                                                packageCreateForm.errors.level
                                            }
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="new-package-price">
                                            Price
                                        </Label>
                                        <Input
                                            id="new-package-price"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            value={packageCreateForm.data.price}
                                            onChange={(event) =>
                                                packageCreateForm.setData(
                                                    'price',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={
                                                packageCreateForm.errors.price
                                            }
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="new-package-currency">
                                            Currency
                                        </Label>
                                        <Input
                                            id="new-package-currency"
                                            maxLength={3}
                                            pattern="[A-Za-z]{3}"
                                            value={
                                                packageCreateForm.data.currency
                                            }
                                            onChange={(event) =>
                                                packageCreateForm.setData(
                                                    'currency',
                                                    event.target.value.toUpperCase(),
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={
                                                packageCreateForm.errors
                                                    .currency
                                            }
                                        />
                                    </div>
                                    <div className="flex items-end">
                                        <Button
                                            type="submit"
                                            disabled={
                                                packageCreateForm.processing
                                            }
                                            className="w-full bg-indigo-600 hover:bg-indigo-700"
                                        >
                                            <Plus className="mr-2 size-4" />{' '}
                                            Create Package
                                        </Button>
                                    </div>
                                </form>
                            </CardContent>
                        </Card>
                        <div className="grid min-w-0 gap-6 xl:grid-cols-[300px_minmax(0,1fr)]">
                            <Card className="h-fit rounded-2xl border-slate-200 shadow-sm">
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 text-lg">
                                        <Boxes className="size-5 text-indigo-600" />{' '}
                                        Packages
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-2">
                                    {packages.map((item) => (
                                        <button
                                            key={item.id}
                                            type="button"
                                            onClick={() => choosePackage(item)}
                                            className={cn(
                                                'w-full rounded-xl border p-4 text-left transition-all',
                                                selectedPackageId === item.id
                                                    ? 'border-indigo-300 bg-indigo-50 shadow-sm'
                                                    : 'border-slate-200 hover:border-indigo-200 hover:bg-slate-50',
                                            )}
                                        >
                                            <div className="flex items-start justify-between gap-3">
                                                <div>
                                                    <div className="font-semibold text-slate-900">
                                                        {item.name}
                                                    </div>
                                                    <div className="mt-1 text-xs text-slate-500">
                                                        Level {item.level} ·{' '}
                                                        {item.users_count}{' '}
                                                        assigned users
                                                    </div>
                                                </div>
                                                <span
                                                    className={cn(
                                                        'rounded-full px-2 py-1 text-[11px] font-semibold',
                                                        item.is_active
                                                            ? 'bg-emerald-100 text-emerald-700'
                                                            : 'bg-slate-100 text-slate-600',
                                                    )}
                                                >
                                                    {item.is_active
                                                        ? 'Active'
                                                        : 'Inactive'}
                                                </span>
                                            </div>
                                            <div className="mt-3 flex items-center justify-between text-sm">
                                                <span className="font-semibold text-indigo-700">
                                                    {item.currency}{' '}
                                                    {Number(
                                                        item.price,
                                                    ).toLocaleString()}
                                                </span>
                                                <span className="text-slate-500">
                                                    {item.permissions.length}{' '}
                                                    permissions
                                                </span>
                                            </div>
                                        </button>
                                    ))}
                                    {packages.length === 0 && (
                                        <p className="py-8 text-center text-sm text-slate-500">
                                            Create a package from Plan
                                            Management first.
                                        </p>
                                    )}
                                </CardContent>
                            </Card>

                            {selectedPackage ? (
                                <form
                                    onSubmit={savePackage}
                                    className="min-w-0 space-y-6"
                                >
                                    <Card className="rounded-2xl border-slate-200 shadow-sm">
                                        <CardHeader className="border-b border-slate-100">
                                            <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                                                <div>
                                                    <CardTitle className="text-xl">
                                                        {selectedPackage.name}
                                                    </CardTitle>
                                                    <p className="mt-1 text-sm text-slate-500">
                                                        Set package pricing and
                                                        availability.
                                                    </p>
                                                </div>
                                                <Button
                                                    type="submit"
                                                    disabled={form.processing}
                                                    className="bg-indigo-600 hover:bg-indigo-700"
                                                >
                                                    <Check className="mr-2 size-4" />{' '}
                                                    Save Package
                                                </Button>
                                            </div>
                                        </CardHeader>
                                        <CardContent className="grid gap-5 pt-6 sm:grid-cols-2 lg:grid-cols-4">
                                            <div className="space-y-2 lg:col-span-2">
                                                <Label htmlFor="package-price">
                                                    Package price
                                                </Label>
                                                <div className="relative">
                                                    <BadgeIndianRupee className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                                                    <Input
                                                        id="package-price"
                                                        type="number"
                                                        min="0"
                                                        max="99999999.99"
                                                        step="0.01"
                                                        className="pl-9"
                                                        value={form.data.price}
                                                        onChange={(event) =>
                                                            form.setData(
                                                                'price',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        required
                                                    />
                                                </div>
                                                <InputError
                                                    message={form.errors.price}
                                                />
                                            </div>
                                            <div className="space-y-2">
                                                <Label htmlFor="package-currency">
                                                    Currency
                                                </Label>
                                                <Input
                                                    id="package-currency"
                                                    value={form.data.currency}
                                                    maxLength={3}
                                                    pattern="[A-Za-z]{3}"
                                                    onChange={(event) =>
                                                        form.setData(
                                                            'currency',
                                                            event.target.value.toUpperCase(),
                                                        )
                                                    }
                                                    required
                                                />
                                                <InputError
                                                    message={
                                                        form.errors.currency
                                                    }
                                                />
                                            </div>
                                            <div className="space-y-2">
                                                <Label>Package status</Label>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        form.setData(
                                                            'is_active',
                                                            !form.data
                                                                .is_active,
                                                        )
                                                    }
                                                    className={cn(
                                                        'flex h-9 w-full items-center justify-center gap-2 rounded-md border text-sm font-medium',
                                                        form.data.is_active
                                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                            : 'border-slate-200 bg-slate-50 text-slate-600',
                                                    )}
                                                >
                                                    <CheckCircle2 className="size-4" />{' '}
                                                    {form.data.is_active
                                                        ? 'Active'
                                                        : 'Inactive'}
                                                </button>
                                            </div>
                                        </CardContent>
                                    </Card>

                                    <Card className="rounded-2xl border-slate-200 shadow-sm">
                                        <CardHeader className="border-b border-slate-100">
                                            <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                                                <div>
                                                    <CardTitle className="flex items-center gap-2 text-lg">
                                                        <ShieldCheck className="size-5 text-indigo-600" />{' '}
                                                        Package Permissions
                                                    </CardTitle>
                                                    <p className="mt-1 text-sm text-slate-500">
                                                        {
                                                            form.data
                                                                .permissions
                                                                .length
                                                        }{' '}
                                                        of{' '}
                                                        {
                                                            allPermissionKeys.length
                                                        }{' '}
                                                        permissions included.
                                                    </p>
                                                </div>
                                                <div className="flex gap-2">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        onClick={() =>
                                                            form.setData(
                                                                'permissions',
                                                                [],
                                                            )
                                                        }
                                                    >
                                                        Clear
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        onClick={() =>
                                                            form.setData(
                                                                'permissions',
                                                                allPermissionKeys,
                                                            )
                                                        }
                                                    >
                                                        Select all
                                                    </Button>
                                                </div>
                                            </div>
                                        </CardHeader>
                                        <CardContent className="grid gap-4 pt-6 md:grid-cols-2 2xl:grid-cols-3">
                                            {permissionGroups.map((group) => {
                                                const keys =
                                                    group.permissions.map(
                                                        (permission) =>
                                                            permission.key,
                                                    );
                                                const groupSelected =
                                                    keys.every((key) =>
                                                        form.data.permissions.includes(
                                                            key,
                                                        ),
                                                    );
                                                return (
                                                    <section
                                                        key={group.group}
                                                        className="rounded-xl border border-slate-200 bg-slate-50/50 p-4"
                                                    >
                                                        <div className="mb-4 flex items-center justify-between gap-3">
                                                            <h2 className="font-semibold text-slate-900">
                                                                {group.group}
                                                            </h2>
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="ghost"
                                                                onClick={() =>
                                                                    toggleGroup(
                                                                        group,
                                                                        !groupSelected,
                                                                    )
                                                                }
                                                            >
                                                                {groupSelected
                                                                    ? 'Clear group'
                                                                    : 'Select group'}
                                                            </Button>
                                                        </div>
                                                        <div className="space-y-3">
                                                            {group.permissions.map(
                                                                (
                                                                    permission,
                                                                ) => {
                                                                    const id = `package-${selectedPackage.id}-${permission.key}`;
                                                                    return (
                                                                        <div
                                                                            key={
                                                                                permission.key
                                                                            }
                                                                            className="flex items-center gap-3"
                                                                        >
                                                                            <Checkbox
                                                                                id={
                                                                                    id
                                                                                }
                                                                                checked={form.data.permissions.includes(
                                                                                    permission.key,
                                                                                )}
                                                                                onCheckedChange={(
                                                                                    checked,
                                                                                ) =>
                                                                                    togglePermission(
                                                                                        permission.key,
                                                                                        checked ===
                                                                                            true,
                                                                                    )
                                                                                }
                                                                            />
                                                                            <Label
                                                                                htmlFor={
                                                                                    id
                                                                                }
                                                                                className="cursor-pointer font-medium"
                                                                            >
                                                                                {
                                                                                    permission.label
                                                                                }
                                                                            </Label>
                                                                        </div>
                                                                    );
                                                                },
                                                            )}
                                                        </div>
                                                    </section>
                                                );
                                            })}
                                            <InputError
                                                message={
                                                    form.errors.permissions
                                                }
                                            />
                                        </CardContent>
                                        <div className="flex items-start gap-3 border-t border-slate-100 bg-indigo-50/50 px-6 py-4">
                                            <Checkbox
                                                id="apply-users"
                                                checked={
                                                    form.data
                                                        .apply_to_existing_users
                                                }
                                                onCheckedChange={(checked) =>
                                                    form.setData(
                                                        'apply_to_existing_users',
                                                        checked === true,
                                                    )
                                                }
                                            />
                                            <div>
                                                <Label
                                                    htmlFor="apply-users"
                                                    className="cursor-pointer font-semibold text-slate-900"
                                                >
                                                    Apply permissions to
                                                    existing users
                                                </Label>
                                                <p className="mt-1 text-xs text-slate-500">
                                                    Update all{' '}
                                                    {
                                                        selectedPackage.users_count
                                                    }{' '}
                                                    system users currently
                                                    assigned to this package.
                                                </p>
                                            </div>
                                        </div>
                                    </Card>
                                </form>
                            ) : (
                                <Card className="rounded-2xl border-dashed">
                                    <CardContent className="py-20 text-center text-slate-500">
                                        Select a package to configure
                                        permissions and pricing.
                                    </CardContent>
                                </Card>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

function CommonCatalogue({
    groups,
    onRemove,
}: {
    groups: PermissionGroup[];
    onRemove: (permission: PermissionOption) => void;
}) {
    return (
        <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            {groups.map((group) => (
                <Card
                    key={group.group}
                    className="rounded-2xl border-slate-200 shadow-sm"
                >
                    <CardHeader className="border-b border-slate-100">
                        <CardTitle className="flex items-center justify-between text-lg">
                            <span>{group.group}</span>
                            <span className="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                                {group.permissions.length}
                            </span>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 pt-5">
                        {group.permissions.map((permission) => (
                            <div
                                key={permission.key}
                                className="rounded-xl border border-slate-200 p-3"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2 font-semibold text-slate-900">
                                            {permission.label}
                                            {permission.is_custom && (
                                                <span className="rounded-full bg-violet-100 px-2 py-0.5 text-[10px] font-semibold text-violet-700">
                                                    Custom
                                                </span>
                                            )}
                                        </div>
                                        <div className="mt-1 flex items-center gap-1 text-xs text-slate-400">
                                            <Route className="size-3" />{' '}
                                            {permission.route ??
                                                'Internal access'}
                                        </div>
                                    </div>
                                    {permission.is_custom ? (
                                        <Button
                                            type="button"
                                            size="icon"
                                            variant="ghost"
                                            aria-label={`Remove ${permission.label}`}
                                            title="Remove custom permission"
                                            className="size-8 shrink-0 text-red-500 hover:bg-red-50 hover:text-red-700"
                                            onClick={() => onRemove(permission)}
                                        >
                                            <Trash2 className="size-4" />
                                        </Button>
                                    ) : (
                                        <ShieldCheck className="size-4 shrink-0 text-emerald-600" />
                                    )}
                                </div>
                                <div className="mt-3 flex flex-wrap gap-1.5">
                                    {permission.packages.length > 0 ? (
                                        permission.packages.map((name) => (
                                            <span
                                                key={name}
                                                className="rounded-full bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-600"
                                            >
                                                {name}
                                            </span>
                                        ))
                                    ) : (
                                        <span className="text-xs text-amber-600">
                                            Not included in any package
                                        </span>
                                    )}
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            ))}
        </div>
    );
}

function Metric({
    value,
    label,
    className,
}: {
    value: number;
    label: string;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'min-w-28 rounded-2xl border border-white/10 bg-white/10 px-4 py-3 backdrop-blur',
                className,
            )}
        >
            <div className="text-2xl font-semibold">{value}</div>
            <div className="mt-1 text-xs text-indigo-100">{label}</div>
        </div>
    );
}

function SectionButton({
    active,
    onClick,
    icon,
    children,
}: {
    active: boolean;
    onClick: () => void;
    icon: React.ReactNode;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            className={cn(
                'flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition-colors',
                active
                    ? 'bg-indigo-600 text-white shadow-sm'
                    : 'text-slate-600 hover:bg-slate-50',
            )}
        >
            <span>{icon}</span>
            {children}
        </button>
    );
}
