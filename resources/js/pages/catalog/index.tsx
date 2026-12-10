import { Head, router } from '@inertiajs/react';
import { usePage } from '@inertiajs/react';
import {
    Check,
    ImagePlus,
    PackageOpen,
    Pencil,
    Plus,
    Scissors,
    Sparkles,
    Trash2,
    X,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { apiFetch } from '@/lib/api';
import type { Auth } from '@/types';

type Category = {
    id: number;
    name: string;
    items_count?: number;
};

type CatalogItem = {
    id: number;
    type: 'product' | 'service';
    title: string;
    description: string | null;
    image_url: string | null;
    mrp: string;
    sale_price: string;
    is_active: boolean;
    appointment_duration_minutes: number | null;
    appointment_capacity: number | null;
    requires_booking_payment: boolean;
    categories: Category[];
};

type Props = {
    catalogItems: CatalogItem[];
    categories: Category[];
};

type FormState = {
    type: 'product' | 'service';
    title: string;
    description: string;
    mrp: string;
    salePrice: string;
    isActive: boolean;
    categoryIds: number[];
    image: File | null;
    imageUrl: string | null;
    appointmentDuration: string;
    appointmentCapacity: string;
    requiresBookingPayment: boolean;
};

const emptyForm: FormState = {
    type: 'product',
    title: '',
    description: '',
    mrp: '',
    salePrice: '',
    isActive: true,
    categoryIds: [],
    image: null,
    imageUrl: null,
    appointmentDuration: '30',
    appointmentCapacity: '1',
    requiresBookingPayment: false,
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

export default function CatalogPage({ catalogItems, categories }: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const canGenerate =
        auth.user?.plan?.entitlements?.ai_text_generation ?? true;
    const [form, setForm] = useState<FormState>(emptyForm);
    const [editingId, setEditingId] = useState<number | null>(null);
    const [saving, setSaving] = useState(false);
    const [generating, setGenerating] = useState(false);
    const [search, setSearch] = useState('');
    const [typeFilter, setTypeFilter] = useState<'all' | 'product' | 'service'>(
        'all',
    );
    const [categoryFilter, setCategoryFilter] = useState<number | null>(null);

    const previewUrl = useMemo(
        () => (form.image ? URL.createObjectURL(form.image) : form.imageUrl),
        [form.image, form.imageUrl],
    );

    const filteredItems = catalogItems.filter((item) => {
        const matchesSearch = `${item.title} ${item.description ?? ''}`
            .toLowerCase()
            .includes(search.toLowerCase());
        const matchesType = typeFilter === 'all' || item.type === typeFilter;
        const matchesCategory =
            categoryFilter === null ||
            item.categories.some((category) => category.id === categoryFilter);

        return matchesSearch && matchesType && matchesCategory;
    });

    const resetForm = () => {
        setForm(emptyForm);
        setEditingId(null);
    };

    const toggleCategory = (id: number) => {
        setForm((current) => ({
            ...current,
            categoryIds: current.categoryIds.includes(id)
                ? current.categoryIds.filter((categoryId) => categoryId !== id)
                : [...current.categoryIds, id],
        }));
    };

    const generateDescription = async () => {
        if (!form.title.trim()) {
            toast.error('Please fill title first.');

            return;
        }

        setGenerating(true);

        try {
            const result = await apiFetch<{ description: string }>(
                '/api/catalog-items/generate-description',
                {
                    method: 'POST',
                    body: JSON.stringify({
                        title: form.title.trim(),
                        type: form.type,
                    }),
                },
            );
            setForm((current) => ({
                ...current,
                description: result.description,
            }));
            toast.success(
                'Description generated. You can edit it before saving.',
            );
        } catch (error) {
            toast.error(
                errorMessage(error, 'Could not generate a description.'),
            );
        } finally {
            setGenerating(false);
        }
    };

    const saveItem = async (event: FormEvent) => {
        event.preventDefault();

        if (!form.title.trim()) {
            toast.error('Please fill title first.');

            return;
        }

        const data = new FormData();
        data.append('type', form.type);
        data.append('title', form.title.trim());
        data.append('description', form.description.trim());
        data.append('mrp', form.mrp);
        data.append('sale_price', form.salePrice);
        data.append('is_active', form.isActive ? '1' : '0');

        if (form.type === 'service') {
            data.append(
                'appointment_duration_minutes',
                form.appointmentDuration,
            );
            data.append('appointment_capacity', form.appointmentCapacity);
            data.append(
                'requires_booking_payment',
                form.requiresBookingPayment ? '1' : '0',
            );
        }

        form.categoryIds.forEach((id) =>
            data.append('category_ids[]', String(id)),
        );

        if (form.image) {
            data.append('image', form.image);
        }

        if (editingId) {
            data.append('_method', 'PUT');
        }

        setSaving(true);

        try {
            await apiFetch(
                editingId
                    ? `/api/catalog-items/${editingId}`
                    : '/api/catalog-items',
                {
                    method: 'POST',
                    body: data,
                },
            );
            toast.success(
                editingId ? 'Catalog item updated.' : 'Catalog item created.',
            );
            resetForm();
            router.reload({ only: ['catalogItems', 'categories'] });
        } catch (error) {
            toast.error(
                errorMessage(error, 'Could not save this catalog item.'),
            );
        } finally {
            setSaving(false);
        }
    };

    const editItem = (item: CatalogItem) => {
        setEditingId(item.id);
        setForm({
            type: item.type,
            title: item.title,
            description: item.description ?? '',
            mrp: item.mrp,
            salePrice: item.sale_price,
            isActive: item.is_active,
            categoryIds: item.categories.map((category) => category.id),
            image: null,
            imageUrl: item.image_url,
            appointmentDuration: String(
                item.appointment_duration_minutes ?? 30,
            ),
            appointmentCapacity: String(item.appointment_capacity ?? 1),
            requiresBookingPayment: item.requires_booking_payment,
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const deleteItem = async (item: CatalogItem) => {
        if (!window.confirm(`Delete “${item.title}”?`)) {
            return;
        }

        try {
            await apiFetch(`/api/catalog-items/${item.id}`, {
                method: 'DELETE',
            });
            toast.success('Catalog item deleted.');

            if (editingId === item.id) {
                resetForm();
            }

            router.reload({ only: ['catalogItems', 'categories'] });
        } catch (error) {
            toast.error(
                errorMessage(error, 'Could not delete this catalog item.'),
            );
        }
    };

    return (
        <>
            <Head title="Products & Services" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title="Products & services"
                        description="Build the catalog your AI assistant can use when helping customers."
                    />
                    <Button asChild variant="outline">
                        <a href="/catalog/categories">Manage categories</a>
                    </Button>
                </div>

                <div className="max-w-4xl">
                    <Card className="overflow-hidden border-border bg-white shadow-sm">
                        <CardHeader className="border-b bg-slate-50/70">
                            <div className="flex items-start justify-between gap-4">
                                <div>
                                    <CardTitle>
                                        {editingId
                                            ? 'Edit offering'
                                            : 'Add an offering'}
                                    </CardTitle>
                                    <CardDescription className="mt-1">
                                        Add a product or a service, then assign
                                        as many categories as needed.
                                    </CardDescription>
                                </div>
                                {editingId && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={resetForm}
                                    >
                                        <X className="mr-1 h-4 w-4" /> Cancel
                                    </Button>
                                )}
                            </div>
                        </CardHeader>
                        <CardContent className="pt-6">
                            <form className="space-y-5" onSubmit={saveItem}>
                                <div className="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1">
                                    {(['product', 'service'] as const).map(
                                        (type) => (
                                            <button
                                                key={type}
                                                type="button"
                                                onClick={() =>
                                                    setForm((current) => ({
                                                        ...current,
                                                        type,
                                                        requiresBookingPayment:
                                                            type === 'service'
                                                                ? current.requiresBookingPayment
                                                                : false,
                                                    }))
                                                }
                                                className={`flex items-center justify-center gap-2 rounded-lg px-3 py-2.5 text-sm font-medium transition ${
                                                    form.type === type
                                                        ? 'bg-white text-slate-950 shadow-sm'
                                                        : 'text-slate-500 hover:text-slate-800'
                                                }`}
                                            >
                                                {type === 'product' ? (
                                                    <PackageOpen className="h-4 w-4" />
                                                ) : (
                                                    <Scissors className="h-4 w-4" />
                                                )}
                                                {type === 'product'
                                                    ? 'Product'
                                                    : 'Service'}
                                            </button>
                                        ),
                                    )}
                                </div>

                                <div>
                                    <label className="mb-1.5 block text-sm font-medium">
                                        Title *
                                    </label>
                                    <Input
                                        value={form.title}
                                        onChange={(event) =>
                                            setForm((current) => ({
                                                ...current,
                                                title: event.target.value,
                                            }))
                                        }
                                        placeholder={
                                            form.type === 'product'
                                                ? 'e.g. Blue T-shirt'
                                                : 'e.g. Hair cutting'
                                        }
                                    />
                                </div>

                                <div>
                                    <div className="mb-1.5 flex items-center justify-between gap-3">
                                        <label className="text-sm font-medium">
                                            Description
                                        </label>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={generateDescription}
                                            disabled={
                                                generating || !canGenerate
                                            }
                                            title={
                                                canGenerate
                                                    ? undefined
                                                    : 'Upgrade your plan to use AI Auto Generate'
                                            }
                                        >
                                            <Sparkles className="mr-1.5 h-4 w-4 text-violet-500" />
                                            {generating
                                                ? 'Generating…'
                                                : canGenerate
                                                  ? 'Generate with AI'
                                                  : 'Upgrade to generate'}
                                        </Button>
                                    </div>
                                    <Textarea
                                        value={form.description}
                                        onChange={(event) =>
                                            setForm((current) => ({
                                                ...current,
                                                description: event.target.value,
                                            }))
                                        }
                                        placeholder="Write a description or generate one with AI…"
                                        className="min-h-32 resize-y"
                                    />
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        AI-generated text stays fully editable.
                                    </p>
                                </div>

                                <div>
                                    <label className="mb-2 block text-sm font-medium">
                                        Categories
                                    </label>
                                    {categories.length ? (
                                        <div className="flex flex-wrap gap-2">
                                            {categories.map((category) => {
                                                const selected =
                                                    form.categoryIds.includes(
                                                        category.id,
                                                    );

                                                return (
                                                    <button
                                                        key={category.id}
                                                        type="button"
                                                        onClick={() =>
                                                            toggleCategory(
                                                                category.id,
                                                            )
                                                        }
                                                        className={`flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm transition ${
                                                            selected
                                                                ? 'border-violet-300 bg-violet-50 text-violet-700'
                                                                : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300'
                                                        }`}
                                                    >
                                                        {selected && (
                                                            <Check className="h-3.5 w-3.5" />
                                                        )}
                                                        {category.name}
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    ) : (
                                        <p className="rounded-lg border border-dashed p-3 text-sm text-muted-foreground">
                                            Create a category in the panel to
                                            organize this item.
                                        </p>
                                    )}
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label className="mb-1.5 block text-sm font-medium">
                                            MRP *
                                        </label>
                                        <div className="relative">
                                            <span className="absolute top-1/2 left-3 -translate-y-1/2 text-sm text-muted-foreground">
                                                ₹
                                            </span>
                                            <Input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={form.mrp}
                                                onChange={(event) =>
                                                    setForm((current) => ({
                                                        ...current,
                                                        mrp: event.target.value,
                                                    }))
                                                }
                                                className="pl-7"
                                                placeholder="0.00"
                                            />
                                        </div>
                                    </div>
                                    <div>
                                        <label className="mb-1.5 block text-sm font-medium">
                                            Sale price *
                                        </label>
                                        <div className="relative">
                                            <span className="absolute top-1/2 left-3 -translate-y-1/2 text-sm text-muted-foreground">
                                                ₹
                                            </span>
                                            <Input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                value={form.salePrice}
                                                onChange={(event) =>
                                                    setForm((current) => ({
                                                        ...current,
                                                        salePrice:
                                                            event.target.value,
                                                    }))
                                                }
                                                className="pl-7"
                                                placeholder="0.00"
                                            />
                                        </div>
                                    </div>
                                </div>

                                {form.type === 'service' && (
                                    <div className="space-y-4 rounded-xl border border-violet-100 bg-violet-50/40 p-4">
                                        <div className="grid gap-4 sm:grid-cols-2">
                                            <div>
                                                <label className="mb-1.5 block text-sm font-medium">
                                                    Duration (minutes)
                                                </label>
                                                <Input
                                                    type="number"
                                                    min="15"
                                                    max="480"
                                                    step="15"
                                                    value={
                                                        form.appointmentDuration
                                                    }
                                                    onChange={(event) =>
                                                        setForm((current) => ({
                                                            ...current,
                                                            appointmentDuration:
                                                                event.target
                                                                    .value,
                                                        }))
                                                    }
                                                />
                                            </div>
                                            <div>
                                                <label className="mb-1.5 block text-sm font-medium">
                                                    Maximum concurrent bookings
                                                </label>
                                                <Input
                                                    type="number"
                                                    min="1"
                                                    max="100"
                                                    value={
                                                        form.appointmentCapacity
                                                    }
                                                    onChange={(event) =>
                                                        setForm((current) => ({
                                                            ...current,
                                                            appointmentCapacity:
                                                                event.target
                                                                    .value,
                                                        }))
                                                    }
                                                />
                                            </div>
                                        </div>
                                        <label className="flex items-center justify-between gap-4 rounded-lg border border-violet-100 bg-white p-3">
                                            <span>
                                                <span className="block text-sm font-medium">
                                                    Collect payment after
                                                    booking
                                                </span>
                                                <span className="text-xs text-muted-foreground">
                                                    Send a payment link for the
                                                    full sale price after the
                                                    appointment is confirmed.
                                                </span>
                                            </span>
                                            <input
                                                type="checkbox"
                                                checked={
                                                    form.requiresBookingPayment
                                                }
                                                onChange={(event) =>
                                                    setForm((current) => ({
                                                        ...current,
                                                        requiresBookingPayment:
                                                            event.target
                                                                .checked,
                                                    }))
                                                }
                                                className="h-4 w-4 rounded border-slate-300"
                                            />
                                        </label>
                                    </div>
                                )}

                                <div>
                                    <label className="mb-1.5 block text-sm font-medium">
                                        Image
                                    </label>
                                    <label className="flex cursor-pointer items-center gap-4 rounded-xl border border-dashed p-3 transition hover:border-violet-300 hover:bg-violet-50/30">
                                        {previewUrl ? (
                                            <img
                                                src={previewUrl}
                                                alt="Preview"
                                                className="h-16 w-16 rounded-lg object-cover"
                                            />
                                        ) : (
                                            <span className="flex h-16 w-16 items-center justify-center rounded-lg bg-slate-100">
                                                <ImagePlus className="h-6 w-6 text-slate-400" />
                                            </span>
                                        )}
                                        <span>
                                            <span className="block text-sm font-medium">
                                                Choose an image
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                JPG, PNG or WebP up to 5 MB
                                            </span>
                                        </span>
                                        <input
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            className="sr-only"
                                            onChange={(event) =>
                                                setForm((current) => ({
                                                    ...current,
                                                    image:
                                                        event.target
                                                            .files?.[0] ?? null,
                                                }))
                                            }
                                        />
                                    </label>
                                </div>

                                <label className="flex items-center justify-between gap-4 rounded-xl border p-4">
                                    <span>
                                        <span className="block text-sm font-medium">
                                            Available to customers
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            Inactive offerings are hidden from
                                            WhatsApp lists and cannot be
                                            ordered.
                                        </span>
                                    </span>
                                    <input
                                        type="checkbox"
                                        checked={form.isActive}
                                        onChange={(event) =>
                                            setForm((current) => ({
                                                ...current,
                                                isActive: event.target.checked,
                                            }))
                                        }
                                        className="h-4 w-4 rounded border-slate-300"
                                    />
                                </label>

                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={saving}
                                >
                                    {editingId ? (
                                        <Check className="mr-2 h-4 w-4" />
                                    ) : (
                                        <Plus className="mr-2 h-4 w-4" />
                                    )}
                                    {saving
                                        ? 'Saving…'
                                        : editingId
                                          ? 'Update offering'
                                          : 'Add to catalog'}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>

                <section className="space-y-4">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 className="text-xl font-medium tracking-tight">
                                Your catalog
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                {filteredItems.length} of {catalogItems.length}{' '}
                                offerings
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Search catalog…"
                                className="w-full sm:w-52"
                            />
                            <select
                                value={typeFilter}
                                onChange={(event) =>
                                    setTypeFilter(
                                        event.target.value as typeof typeFilter,
                                    )
                                }
                                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus:border-ring focus:ring-1 focus:ring-ring"
                            >
                                <option value="all">All types</option>
                                <option value="product">Products</option>
                                <option value="service">Services</option>
                            </select>
                            {categoryFilter && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setCategoryFilter(null)}
                                >
                                    {
                                        categories.find(
                                            (category) =>
                                                category.id === categoryFilter,
                                        )?.name
                                    }
                                    <X className="ml-1.5 h-3.5 w-3.5" />
                                </Button>
                            )}
                        </div>
                    </div>

                    {filteredItems.length ? (
                        <div className="grid gap-4 sm:grid-cols-2 2xl:grid-cols-3">
                            {filteredItems.map((item) => {
                                const mrp = Number(item.mrp);
                                const salePrice = Number(item.sale_price);
                                const discount =
                                    mrp > salePrice && mrp > 0
                                        ? Math.round(
                                              ((mrp - salePrice) / mrp) * 100,
                                          )
                                        : 0;

                                return (
                                    <Card
                                        key={item.id}
                                        className="group overflow-hidden border-border bg-white p-0 shadow-sm"
                                    >
                                        <div className="relative aspect-[16/10] bg-slate-100">
                                            {item.image_url ? (
                                                <img
                                                    src={item.image_url}
                                                    alt={item.title}
                                                    className="h-full w-full object-cover"
                                                />
                                            ) : (
                                                <div className="flex h-full items-center justify-center">
                                                    {item.type === 'product' ? (
                                                        <PackageOpen className="h-12 w-12 text-slate-300" />
                                                    ) : (
                                                        <Scissors className="h-12 w-12 text-slate-300" />
                                                    )}
                                                </div>
                                            )}
                                            <Badge
                                                className="absolute top-3 left-3 capitalize"
                                                variant="secondary"
                                            >
                                                {item.type}
                                            </Badge>
                                            {!item.is_active && (
                                                <Badge
                                                    className="absolute top-11 left-3"
                                                    variant="outline"
                                                >
                                                    Unavailable
                                                </Badge>
                                            )}
                                            {discount > 0 && (
                                                <Badge className="absolute top-3 right-3 bg-emerald-600">
                                                    {discount}% off
                                                </Badge>
                                            )}
                                        </div>
                                        <CardContent className="p-4">
                                            <div className="flex items-start justify-between gap-3">
                                                <div className="min-w-0">
                                                    <h3 className="truncate font-medium">
                                                        {item.title}
                                                    </h3>
                                                    <div className="mt-1 flex items-baseline gap-2">
                                                        <span className="text-lg font-medium">
                                                            ₹
                                                            {salePrice.toLocaleString(
                                                                'en-IN',
                                                            )}
                                                        </span>
                                                        {mrp !== salePrice && (
                                                            <span className="text-sm text-muted-foreground line-through">
                                                                ₹
                                                                {mrp.toLocaleString(
                                                                    'en-IN',
                                                                )}
                                                            </span>
                                                        )}
                                                    </div>
                                                </div>
                                                <div className="flex shrink-0">
                                                    <Button
                                                        type="button"
                                                        size="icon"
                                                        variant="ghost"
                                                        className="h-8 w-8"
                                                        onClick={() =>
                                                            editItem(item)
                                                        }
                                                    >
                                                        <Pencil className="h-4 w-4" />
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        size="icon"
                                                        variant="ghost"
                                                        className="h-8 w-8 text-red-500"
                                                        onClick={() =>
                                                            deleteItem(item)
                                                        }
                                                    >
                                                        <Trash2 className="h-4 w-4" />
                                                    </Button>
                                                </div>
                                            </div>
                                            {item.description && (
                                                <p className="mt-3 line-clamp-3 text-sm text-muted-foreground">
                                                    {item.description}
                                                </p>
                                            )}
                                            {!!item.categories.length && (
                                                <div className="mt-3 flex flex-wrap gap-1.5">
                                                    {item.categories.map(
                                                        (category) => (
                                                            <button
                                                                key={
                                                                    category.id
                                                                }
                                                                type="button"
                                                                onClick={() =>
                                                                    setCategoryFilter(
                                                                        category.id,
                                                                    )
                                                                }
                                                                className="rounded-full bg-violet-50 px-2.5 py-1 text-xs text-violet-700 hover:bg-violet-100"
                                                            >
                                                                {category.name}
                                                            </button>
                                                        ),
                                                    )}
                                                </div>
                                            )}
                                        </CardContent>
                                    </Card>
                                );
                            })}
                        </div>
                    ) : (
                        <div className="rounded-2xl border border-dashed bg-white py-14 text-center">
                            <PackageOpen className="mx-auto h-10 w-10 text-slate-300" />
                            <h3 className="mt-3 font-medium">
                                No offerings found
                            </h3>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Add your first product or service above.
                            </p>
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}
