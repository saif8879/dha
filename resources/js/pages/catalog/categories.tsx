import { Head, router } from '@inertiajs/react';
import {
    FolderOpen,
    PackageOpen,
    Pencil,
    Plus,
    Tags,
    Trash2,
    X,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { apiFetch } from '@/lib/api';

type Category = {
    id: number;
    name: string;
    items_count: number;
};

type Props = {
    categories: Category[];
};

function errorMessage(error: unknown, fallback: string) {
    if (!(error instanceof Error)) {
        return fallback;
    }

    try {
        const payload = JSON.parse(error.message) as {
            message?: string;
            errors?: Record<string, string[]>;
        };

        return (
            Object.values(payload.errors ?? {})[0]?.[0] ??
            payload.message ??
            fallback
        );
    } catch {
        return fallback;
    }
}

export default function CatalogCategoriesPage({ categories }: Props) {
    const [name, setName] = useState('');
    const [editingId, setEditingId] = useState<number | null>(null);
    const [busy, setBusy] = useState(false);
    const [search, setSearch] = useState('');

    const filteredCategories = categories.filter((category) =>
        category.name.toLowerCase().includes(search.toLowerCase()),
    );

    const resetForm = () => {
        setName('');
        setEditingId(null);
    };

    const saveCategory = async (event: FormEvent) => {
        event.preventDefault();

        if (!name.trim()) {
            toast.error('Please enter a category name.');

            return;
        }

        setBusy(true);

        try {
            await apiFetch(
                editingId
                    ? `/api/catalog-categories/${editingId}`
                    : '/api/catalog-categories',
                {
                    method: editingId ? 'PUT' : 'POST',
                    body: JSON.stringify({ name: name.trim() }),
                },
            );
            toast.success(
                editingId ? 'Category renamed.' : 'Category created.',
            );
            resetForm();
            router.reload({ only: ['categories'] });
        } catch (error) {
            toast.error(errorMessage(error, 'Could not save this category.'));
        } finally {
            setBusy(false);
        }
    };

    const editCategory = (category: Category) => {
        setEditingId(category.id);
        setName(category.name);
    };

    const deleteCategory = async (category: Category) => {
        if (
            !window.confirm(
                `Delete “${category.name}”? Products and services will remain in your catalog.`,
            )
        ) {
            return;
        }

        try {
            await apiFetch(`/api/catalog-categories/${category.id}`, {
                method: 'DELETE',
            });

            if (editingId === category.id) {
                resetForm();
            }

            toast.success('Category deleted.');
            router.reload({ only: ['categories'] });
        } catch (error) {
            toast.error(errorMessage(error, 'Could not delete this category.'));
        }
    };

    return (
        <>
            <Head title="Categories" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Categories"
                    description="Organize products and services into reusable groups such as Top Wear, T-shirts, or Hair Services."
                />

                <div className="grid gap-6 lg:grid-cols-[360px_minmax(0,1fr)]">
                    <Card className="h-fit border-border bg-white shadow-sm">
                        <CardHeader>
                            <CardTitle>
                                {editingId ? 'Rename category' : 'New category'}
                            </CardTitle>
                            <CardDescription>
                                Categories can be assigned to multiple products
                                and services.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form className="space-y-4" onSubmit={saveCategory}>
                                <div>
                                    <label className="mb-1.5 block text-sm font-medium">
                                        Category name *
                                    </label>
                                    <Input
                                        value={name}
                                        onChange={(event) =>
                                            setName(event.target.value)
                                        }
                                        placeholder="e.g. Top Wear"
                                        autoFocus
                                    />
                                </div>
                                <div className="flex gap-2">
                                    <Button
                                        type="submit"
                                        className="flex-1"
                                        disabled={busy}
                                    >
                                        {editingId ? (
                                            <Pencil className="mr-2 h-4 w-4" />
                                        ) : (
                                            <Plus className="mr-2 h-4 w-4" />
                                        )}
                                        {busy
                                            ? 'Saving…'
                                            : editingId
                                              ? 'Update category'
                                              : 'Create category'}
                                    </Button>
                                    {editingId && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="icon"
                                            onClick={resetForm}
                                        >
                                            <X className="h-4 w-4" />
                                        </Button>
                                    )}
                                </div>
                            </form>
                        </CardContent>
                    </Card>

                    <Card className="border-border bg-white shadow-sm">
                        <CardHeader>
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <CardTitle className="flex items-center gap-2">
                                        <Tags className="h-5 w-5 text-violet-500" />{' '}
                                        Category library
                                    </CardTitle>
                                    <CardDescription className="mt-1">
                                        {categories.length}{' '}
                                        {categories.length === 1
                                            ? 'category'
                                            : 'categories'}
                                    </CardDescription>
                                </div>
                                <Input
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    placeholder="Search categories…"
                                    className="sm:w-56"
                                />
                            </div>
                        </CardHeader>
                        <CardContent>
                            {filteredCategories.length ? (
                                <div className="divide-y rounded-xl border">
                                    {filteredCategories.map((category) => (
                                        <div
                                            key={category.id}
                                            className="group flex items-center gap-3 p-4"
                                        >
                                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-violet-50 text-violet-600">
                                                <FolderOpen className="h-5 w-5" />
                                            </div>
                                            <div className="min-w-0 flex-1">
                                                <p className="truncate font-medium">
                                                    {category.name}
                                                </p>
                                                <p className="flex items-center gap-1 text-xs text-muted-foreground">
                                                    <PackageOpen className="h-3 w-3" />
                                                    {category.items_count}{' '}
                                                    {category.items_count === 1
                                                        ? 'offering'
                                                        : 'offerings'}
                                                </p>
                                            </div>
                                            <Button
                                                type="button"
                                                size="icon"
                                                variant="ghost"
                                                onClick={() =>
                                                    editCategory(category)
                                                }
                                            >
                                                <Pencil className="h-4 w-4" />
                                            </Button>
                                            <Button
                                                type="button"
                                                size="icon"
                                                variant="ghost"
                                                className="text-red-500 hover:text-red-600"
                                                onClick={() =>
                                                    deleteCategory(category)
                                                }
                                            >
                                                <Trash2 className="h-4 w-4" />
                                            </Button>
                                        </div>
                                    ))}
                                </div>
                            ) : (
                                <div className="rounded-xl border border-dashed py-12 text-center">
                                    <Tags className="mx-auto h-10 w-10 text-slate-300" />
                                    <h3 className="mt-3 font-medium">
                                        No categories found
                                    </h3>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {search
                                            ? 'Try a different search.'
                                            : 'Create your first category using the form.'}
                                    </p>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
