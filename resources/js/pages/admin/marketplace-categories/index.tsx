import { Head, router, useForm } from '@inertiajs/react';
import {
    Check,
    Layers3,
    Pencil,
    Plus,
    Power,
    Tags,
    Trash2,
    X,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type Category = {
    id: number;
    name: string;
    is_active: boolean;
    sort_order: number;
    ambassador_count: number;
    banner_count: number;
    created_at: string;
    updated_at: string;
};

type Props = {
    categories: Category[];
    summary: { total: number; active: number; disabled: number };
};

export default function MarketplaceCategories({ categories, summary }: Props) {
    const createForm = useForm({ name: '' });
    const [editing, setEditing] = useState<Category | null>(null);
    const editForm = useForm({ name: '', is_active: true });

    const create = (event: FormEvent) => {
        event.preventDefault();
        createForm.post('/admin/settings/marketplace-categories', {
            preserveScroll: true,
            onSuccess: () => createForm.reset(),
        });
    };

    const startEdit = (category: Category) => {
        setEditing(category);
        editForm.setData({
            name: category.name,
            is_active: category.is_active,
        });
        editForm.clearErrors();
    };

    const update = (event: FormEvent) => {
        event.preventDefault();

        if (!editing) {
            return;
        }

        editForm.put('/admin/settings/marketplace-categories/' + editing.id, {
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        });
    };

    const toggle = (category: Category) => {
        router.put(
            '/admin/settings/marketplace-categories/' + category.id,
            {
                name: category.name,
                is_active: !category.is_active,
            },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Industries" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Industries"
                    description="Add industries once, then select them from Dashboard Media and Brand Ambassador dropdowns."
                />

                <div className="grid gap-4 sm:grid-cols-3">
                    <SummaryCard
                        label="Total industries"
                        value={summary.total}
                        icon={Tags}
                        tone="indigo"
                    />
                    <SummaryCard
                        label="Active industries"
                        value={summary.active}
                        icon={Check}
                        tone="emerald"
                    />
                    <SummaryCard
                        label="Disabled industries"
                        value={summary.disabled}
                        icon={Power}
                        tone="slate"
                    />
                </div>

                <Card className="border-slate-200 shadow-sm">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Plus className="size-5 text-indigo-600" /> Add new
                            industry
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={create}
                            className="flex flex-col gap-3 sm:flex-row"
                        >
                            <div className="flex-1">
                                <Input
                                    value={createForm.data.name}
                                    onChange={(event) =>
                                        createForm.setData(
                                            'name',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Industry name, e.g. Beauty & Wellness"
                                    className="h-11"
                                />
                                <InputError message={createForm.errors.name} />
                            </div>
                            <Button
                                className="h-11 sm:min-w-40"
                                disabled={createForm.processing}
                            >
                                <Plus className="mr-2 size-4" />
                                {createForm.processing
                                    ? 'Adding...'
                                    : 'Add industry'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card className="overflow-hidden border-slate-200 shadow-sm">
                    <CardHeader className="border-b bg-slate-50/70 dark:bg-slate-900/40">
                        <CardTitle className="flex items-center gap-2">
                            <Layers3 className="size-5 text-indigo-600" />{' '}
                            Current industries
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[950px] text-sm">
                                <thead className="border-b bg-muted/40 text-left text-xs tracking-wide text-muted-foreground uppercase">
                                    <tr>
                                        <th className="px-5 py-4">ID</th>
                                        <th className="px-5 py-4">Industry</th>
                                        <th className="px-5 py-4">Status</th>
                                        <th className="px-5 py-4 text-center">
                                            Ambassadors
                                        </th>
                                        <th className="px-5 py-4 text-center">
                                            Banners
                                        </th>
                                        <th className="px-5 py-4">Created</th>
                                        <th className="px-5 py-4">
                                            Last updated
                                        </th>
                                        <th className="px-5 py-4 text-right">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {categories.map((category) => (
                                        <tr
                                            key={category.id}
                                            className="transition-colors hover:bg-muted/30"
                                        >
                                            <td className="px-5 py-4 font-mono text-xs text-muted-foreground">
                                                #{category.id}
                                            </td>
                                            <td className="px-5 py-4">
                                                {editing?.id === category.id ? (
                                                    <form
                                                        onSubmit={update}
                                                        className="flex min-w-80 items-center gap-2"
                                                    >
                                                        <Input
                                                            value={
                                                                editForm.data
                                                                    .name
                                                            }
                                                            onChange={(event) =>
                                                                editForm.setData(
                                                                    'name',
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            className="h-9"
                                                        />
                                                        <Button size="sm">
                                                            <Check className="size-4" />
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                setEditing(null)
                                                            }
                                                        >
                                                            <X className="size-4" />
                                                        </Button>
                                                    </form>
                                                ) : (
                                                    <div>
                                                        <div className="font-semibold text-foreground">
                                                            {category.name}
                                                        </div>
                                                        <div className="mt-1 text-xs text-muted-foreground">
                                                            Available in media
                                                            and brand ambassador
                                                            dropdowns
                                                        </div>
                                                    </div>
                                                )}
                                            </td>
                                            <td className="px-5 py-4">
                                                <Badge
                                                    variant={
                                                        category.is_active
                                                            ? 'default'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {category.is_active
                                                        ? 'Active'
                                                        : 'Disabled'}
                                                </Badge>
                                            </td>
                                            <td className="px-5 py-4 text-center font-semibold">
                                                {category.ambassador_count}
                                            </td>
                                            <td className="px-5 py-4 text-center font-semibold">
                                                {category.banner_count}
                                            </td>
                                            <td className="px-5 py-4 text-muted-foreground">
                                                {new Date(
                                                    category.created_at,
                                                ).toLocaleDateString()}
                                            </td>
                                            <td className="px-5 py-4 text-muted-foreground">
                                                {new Date(
                                                    category.updated_at,
                                                ).toLocaleDateString()}
                                            </td>
                                            <td className="px-5 py-4">
                                                <div className="flex justify-end gap-2">
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            startEdit(category)
                                                        }
                                                        disabled={
                                                            editing?.id ===
                                                            category.id
                                                        }
                                                    >
                                                        <Pencil className="mr-1 size-4" />{' '}
                                                        Edit
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            toggle(category)
                                                        }
                                                    >
                                                        <Power className="mr-1 size-4" />{' '}
                                                        {category.is_active
                                                            ? 'Disable'
                                                            : 'Enable'}
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="destructive"
                                                        disabled={
                                                            category.ambassador_count +
                                                                category.banner_count >
                                                            0
                                                        }
                                                        title={
                                                            category.ambassador_count +
                                                                category.banner_count >
                                                            0
                                                                ? 'Industry is in use; disable it instead.'
                                                                : 'Delete industry'
                                                        }
                                                        onClick={() =>
                                                            confirm(
                                                                'Delete industry ' +
                                                                    category.name +
                                                                    '?',
                                                            ) &&
                                                            router.delete(
                                                                '/admin/settings/marketplace-categories/' +
                                                                    category.id,
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        <Trash2 className="mr-1 size-4" />{' '}
                                                        Delete
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                    {categories.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={8}
                                                className="p-12 text-center text-muted-foreground"
                                            >
                                                No industries available. Add
                                                your first industry above.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function SummaryCard({
    label,
    value,
    icon: Icon,
    tone,
}: {
    label: string;
    value: number;
    icon: typeof Tags;
    tone: 'indigo' | 'emerald' | 'slate';
}) {
    const styles = {
        indigo: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300',
        emerald:
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300',
        slate: 'bg-slate-100 text-slate-700 dark:bg-slate-900 dark:text-slate-300',
    };

    return (
        <Card className="border-slate-200 shadow-sm">
            <CardContent className="flex items-center gap-4 p-5">
                <span className={'rounded-xl p-3 ' + styles[tone]}>
                    <Icon className="size-5" />
                </span>
                <div>
                    <p className="text-sm text-muted-foreground">{label}</p>
                    <p className="text-2xl font-bold">{value}</p>
                </div>
            </CardContent>
        </Card>
    );
}
