import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarClock,
    CheckCircle2,
    ChevronDown,
    Clock3,
    Film,
    Image as ImageIcon,
    Link2,
    ListChecks,
    Pencil,
    PlusCircle,
    Sparkles,
    Trash2,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import type { ElementType, FormEvent, ReactNode } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

type DashboardMedia = {
    id: number;
    title: string;
    subtitle: string | null;
    mediaType: 'image' | 'video';
    media_type: 'image' | 'video';
    url: string | null;
    media_url: string | null;
    linkUrl: string | null;
    link_url: string | null;
    starts_at: string;
    ends_at: string | null;
    is_active: boolean;
    sort_order: number;
    originalFilename: string | null;
    mimeType: string | null;
    industry: string | null;
    is_all_industries: boolean;
    is_marketplace: boolean;
    price_credits: number;
    is_exclusive: boolean;
    category_ids: number[];
    categories: string[];
    is_all_categories: boolean;
    previewUrl: string | null;
    previewOriginalFilename: string | null;
    version: number;
};

type Props = {
    mode: 'list' | 'create';
    items: DashboardMedia[];
    categories: Array<{ id: number; name: string }>;
    storageDisk: string;
};

type MediaForm = {
    title: string;
    subtitle: string;
    media_type: 'image' | 'video';
    media_url: string;
    media_file: File | null;
    preview_file: File | null;
    link_url: string;
    starts_at: string;
    ends_at: string;
    is_active: '1' | '0';
    sort_order: string;
    category_ids: number[];
    is_all_categories: '1' | '0';
    is_marketplace: '1' | '0';
    price_credits: string;
    is_exclusive: '1' | '0';
};

const nowLocal = () => {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());

    return now.toISOString().slice(0, 16);
};

const emptyForm: MediaForm = {
    title: '',
    subtitle: '',
    media_type: 'image',
    media_url: '',
    media_file: null,
    preview_file: null,
    link_url: '',
    starts_at: nowLocal(),
    ends_at: '',
    is_active: '1',
    sort_order: '0',
    category_ids: [],
    is_all_categories: '1',
    is_marketplace: '1',
    price_credits: '0',
    is_exclusive: '0',
};

export default function DashboardMediaPage({
    items,
    mode,
    categories,
    storageDisk,
}: Props) {
    const [editing, setEditing] = useState<DashboardMedia | null>(null);
    const createForm = useForm<MediaForm>(emptyForm);
    const editForm = useForm<MediaForm>(emptyForm);

    const activeItems = useMemo(
        () => items.filter((item) => item.is_active),
        [items],
    );
    const isCreateMode = mode === 'create';

    const createItem = (event: FormEvent) => {
        event.preventDefault();
        createForm.post('/admin/dashboard-media', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => createForm.setData(emptyForm),
        });
    };

    const openEdit = (item: DashboardMedia) => {
        editForm.setData({
            title: item.title,
            subtitle: item.subtitle ?? '',
            media_type: item.media_type,
            media_url: item.media_url ?? '',
            media_file: null,
            preview_file: null,
            link_url: item.link_url ?? '',
            starts_at: item.starts_at,
            ends_at: item.ends_at ?? '',
            is_active: item.is_active ? '1' : '0',
            sort_order: String(item.sort_order ?? 0),
            category_ids: item.category_ids ?? [],
            is_all_categories: item.is_all_categories ? '1' : '0',
            is_marketplace: item.is_marketplace ? '1' : '0',
            price_credits: String(item.price_credits ?? 0),
            is_exclusive: item.is_exclusive ? '1' : '0',
        });
        editForm.clearErrors();
        setEditing(item);
    };

    const updateItem = (event: FormEvent) => {
        event.preventDefault();

        if (!editing) {
            return;
        }

        editForm.post(`/admin/dashboard-media/${editing.id}`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        });
    };

    const deleteItem = (item: DashboardMedia) => {
        if (confirm(`Delete "${item.title}" from dashboard media?`)) {
            router.delete(`/admin/dashboard-media/${item.id}`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <>
            <Head
                title={
                    isCreateMode
                        ? 'Add Dashboard Media'
                        : 'Scheduled Dashboard Media'
                }
            />
            <div className="flex min-w-0 flex-1 flex-col gap-4 p-3 sm:gap-5 sm:p-4 md:p-6">
                <div className="rounded-2xl border border-blue-100 bg-white/90 p-4 shadow-sm shadow-blue-100/70 sm:rounded-[1.75rem] sm:p-5 dark:border-slate-800 dark:bg-slate-950">
                    <div className="flex min-w-0 flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                        <Heading
                            title={
                                isCreateMode
                                    ? 'Add dashboard media'
                                    : 'Scheduled media'
                            }
                            description={
                                isCreateMode
                                    ? 'Create one dashboard image, GIF, or video slot for the mobile app.'
                                    : 'Manage images, GIFs, and videos scheduled by calendar date.'
                            }
                        />
                        <div className="flex flex-col gap-3 lg:items-end">
                            <PageActions isCreateMode={isCreateMode} />
                            {!isCreateMode && (
                                <div className="grid grid-cols-1 gap-2 sm:grid-cols-3 lg:min-w-[430px]">
                                    <StatPill
                                        icon={ImageIcon}
                                        label="Total slots"
                                        value={items.length}
                                    />
                                    <StatPill
                                        icon={CheckCircle2}
                                        label="Active"
                                        value={activeItems.length}
                                    />
                                    <StatPill
                                        icon={Clock3}
                                        label="Queued"
                                        value={
                                            items.length - activeItems.length
                                        }
                                    />
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                {isCreateMode ? (
                    <div className="mx-auto grid w-full max-w-5xl min-w-0 gap-4 xl:grid-cols-[minmax(0,1fr)_300px]">
                        <Card className="h-fit min-w-0 overflow-hidden border-blue-100 shadow-sm shadow-blue-100/70 dark:border-slate-800">
                            <CardHeader className="border-b border-blue-50 bg-gradient-to-br from-white to-blue-50/70 p-4 sm:p-5 dark:border-slate-800 dark:from-slate-950 dark:to-slate-900">
                                <CardTitle className="flex items-center gap-2 text-lg sm:text-xl">
                                    <PlusCircle className="size-5 text-blue-600" />
                                    Add media slot
                                </CardTitle>
                                <p className="text-sm text-muted-foreground">
                                    Upload media or paste a hosted URL, then
                                    choose when it should appear in the mobile
                                    app.
                                </p>
                            </CardHeader>
                            <CardContent className="p-4 sm:p-5">
                                <form
                                    onSubmit={createItem}
                                    className="space-y-4"
                                >
                                    <MediaFields
                                        form={createForm}
                                        mode="create"
                                        categories={categories}
                                        storageDisk={storageDisk}
                                    />
                                    <div className="grid gap-3 sm:grid-cols-[1fr_auto]">
                                        <Button
                                            type="submit"
                                            disabled={createForm.processing}
                                            className="h-12 rounded-xl bg-blue-600 text-white shadow-lg shadow-blue-200 hover:bg-blue-700"
                                        >
                                            {createForm.processing
                                                ? 'Saving...'
                                                : 'Schedule media'}
                                        </Button>
                                        <Button
                                            asChild
                                            type="button"
                                            variant="outline"
                                            className="h-12 rounded-xl"
                                        >
                                            <Link href="/admin/dashboard-media">
                                                <ListChecks className="size-4" />
                                                View scheduled
                                            </Link>
                                        </Button>
                                    </div>
                                </form>
                            </CardContent>
                        </Card>

                        <Card className="h-fit border-blue-100 bg-gradient-to-br from-blue-50/90 to-white shadow-sm dark:border-slate-800 dark:from-slate-900 dark:to-slate-950">
                            <CardContent className="p-5">
                                <div className="flex size-12 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-lg shadow-blue-200">
                                    <CalendarClock className="size-6" />
                                </div>
                                <h3 className="mt-4 text-base font-semibold text-slate-950 dark:text-white">
                                    Calendar based display
                                </h3>
                                <p className="mt-2 text-sm text-muted-foreground">
                                    Active slots appear only between start and
                                    end dates. Keep order low for higher
                                    priority.
                                </p>
                                <div className="mt-4 rounded-2xl bg-white/80 p-3 text-sm dark:bg-slate-950">
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">
                                            Existing slots
                                        </span>
                                        <span className="font-semibold text-slate-950 dark:text-white">
                                            {items.length}
                                        </span>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                ) : (
                    <Card className="min-w-0 overflow-hidden border-blue-100 shadow-sm shadow-blue-100/70 dark:border-slate-800">
                        <CardHeader className="border-b border-blue-50 bg-white p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-950">
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <CardTitle className="text-xl">
                                        Scheduled media
                                    </CardTitle>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        Items are shown on mobile by active
                                        status, date range, and order.
                                    </p>
                                </div>
                                <Badge className="w-fit rounded-full bg-blue-600 px-4 py-1.5 text-white">
                                    {items.length} slots
                                </Badge>
                            </div>
                        </CardHeader>
                        <CardContent className="p-4 sm:p-5">
                            <div className="grid min-w-0 gap-4 xl:grid-cols-2">
                                {items.map((item) => (
                                    <MediaCard
                                        key={item.id}
                                        item={item}
                                        onEdit={() => openEdit(item)}
                                        onDelete={() => deleteItem(item)}
                                    />
                                ))}

                                {items.length === 0 && <EmptyState />}
                            </div>
                        </CardContent>
                    </Card>
                )}
            </div>

            <Dialog
                open={editing !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setEditing(null);
                    }
                }}
            >
                <DialogContent className="flex max-h-[92dvh] w-[calc(100vw-1rem)] max-w-3xl flex-col overflow-hidden rounded-2xl p-0 sm:w-[calc(100vw-2rem)]">
                    <DialogHeader className="border-b border-slate-200 bg-white px-4 py-4 sm:px-6 dark:border-slate-800 dark:bg-slate-950">
                        <DialogTitle className="text-lg">
                            Edit dashboard media
                        </DialogTitle>
                        <DialogDescription>
                            Update content, date range, file, URL, or active
                            status.
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        onSubmit={updateItem}
                        className="flex min-h-0 flex-1 flex-col"
                    >
                        <div className="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-6">
                            <MediaFields
                                form={editForm}
                                mode="edit"
                                compact
                                categories={categories}
                                storageDisk={storageDisk}
                            />
                        </div>
                        <DialogFooter className="sticky bottom-0 border-t border-slate-200 bg-white px-4 py-3 sm:px-6 dark:border-slate-800 dark:bg-slate-950">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditing(null)}
                                className="w-full sm:w-auto"
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={editForm.processing}
                                className="w-full bg-blue-600 text-white hover:bg-blue-700 sm:w-auto"
                            >
                                {editForm.processing
                                    ? 'Saving...'
                                    : 'Save changes'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

function MediaFields({
    form,
    mode,
    compact = false,
    categories,
    storageDisk,
}: {
    form: ReturnType<typeof useForm<MediaForm>>;
    mode: 'create' | 'edit';
    compact?: boolean;
    categories: Array<{ id: number; name: string }>;
    storageDisk: string;
}) {
    return (
        <div className={compact ? 'space-y-4' : 'space-y-5'}>
            <div className="rounded-2xl border border-blue-100 bg-blue-50/45 p-3 sm:p-4 dark:border-slate-800 dark:bg-slate-900/60">
                <div className="mb-3 flex items-center gap-2 text-sm font-semibold text-slate-900 sm:mb-4 dark:text-white">
                    <Sparkles className="size-4 text-blue-600" />
                    Content
                </div>
                <div className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Marketplace">
                            <select
                                className="h-10 rounded-xl border px-3"
                                value={form.data.is_marketplace}
                                onChange={(event) =>
                                    form.setData(
                                        'is_marketplace',
                                        event.target.value as '1' | '0',
                                    )
                                }
                            >
                                <option value="1">User marketplace</option>
                                <option value="0">
                                    Dashboard display only
                                </option>
                            </select>
                        </Field>
                        <Field label="Industry visibility">
                            <select
                                className="h-10 rounded-xl border px-3"
                                value={form.data.is_all_categories}
                                onChange={(event) =>
                                    form.setData(
                                        'is_all_categories',
                                        event.target.value as '1' | '0',
                                    )
                                }
                            >
                                <option value="1">All industries</option>
                                <option value="0">Selected industries</option>
                            </select>
                        </Field>
                    </div>
                    {form.data.is_all_categories === '0' && (
                        <Field
                            label="Industries"
                            error={form.errors.category_ids}
                        >
                            <IndustryDropdown
                                categories={categories}
                                value={form.data.category_ids}
                                onChange={(categoryIds) =>
                                    form.setData('category_ids', categoryIds)
                                }
                            />
                        </Field>
                    )}
                    <Field label="Price in credits">
                        <Input
                            type="number"
                            min="0"
                            value={form.data.price_credits}
                            onChange={(e) =>
                                form.setData('price_credits', e.target.value)
                            }
                        />
                        <p className="mt-1 text-xs text-muted-foreground">
                            0 is free. Paid and free media can be acquired by
                            every eligible workspace.
                        </p>
                    </Field>
                    <p className="text-xs text-muted-foreground">
                        Marketplace originals use private storage; previews use
                        the configured {storageDisk} disk.
                    </p>
                    <Field label="Title" error={form.errors.title}>
                        <Input
                            value={form.data.title}
                            onChange={(event) =>
                                form.setData('title', event.target.value)
                            }
                            placeholder="Friendship Day offer..."
                            className="h-10 rounded-xl bg-white sm:h-11"
                        />
                    </Field>

                    <Field label="Subtitle" error={form.errors.subtitle}>
                        <Textarea
                            value={form.data.subtitle}
                            onChange={(event) =>
                                form.setData('subtitle', event.target.value)
                            }
                            placeholder="Short line shown below the media title"
                            rows={compact ? 2 : 3}
                            className="rounded-xl bg-white"
                        />
                    </Field>
                </div>
            </div>

            <div className="rounded-2xl border border-slate-200 bg-white p-3 sm:p-4 dark:border-slate-800 dark:bg-slate-950">
                <div className="mb-3 flex items-center gap-2 text-sm font-semibold text-slate-900 sm:mb-4 dark:text-white">
                    <Film className="size-4 text-blue-600" />
                    Media
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Media type" error={form.errors.media_type}>
                        <select
                            value={form.data.media_type}
                            onChange={(event) =>
                                form.setData(
                                    'media_type',
                                    event.target
                                        .value as MediaForm['media_type'],
                                )
                            }
                            className="h-10 rounded-xl border border-input bg-background px-3 text-sm sm:h-11"
                        >
                            <option value="image">Image</option>
                            <option value="video">Video</option>
                        </select>
                    </Field>
                    <Field label="Status" error={form.errors.is_active}>
                        <select
                            value={form.data.is_active}
                            onChange={(event) =>
                                form.setData(
                                    'is_active',
                                    event.target.value as '1' | '0',
                                )
                            }
                            className="h-10 rounded-xl border border-input bg-background px-3 text-sm sm:h-11"
                        >
                            <option value="1">Active</option>
                            <option value="0">Paused</option>
                        </select>
                    </Field>
                </div>

                <div className="mt-4 grid gap-4">
                    <Field label="Upload file" error={form.errors.media_file}>
                        <Input
                            type="file"
                            accept="image/jpeg,video/mp4,video/quicktime"
                            onChange={(event) =>
                                form.setData(
                                    'media_file',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                            className="h-10 rounded-xl bg-white text-sm sm:h-11"
                        />
                        <p className="mt-2 text-xs text-muted-foreground">
                            {mode === 'edit'
                                ? 'Leave empty to keep the existing file or URL.'
                                : 'Upload a JPG image or MP4/MOV video.'}
                        </p>
                    </Field>

                    <Field
                        label="Protected preview"
                        error={form.errors.preview_file}
                    >
                        <Input
                            type="file"
                            accept="image/jpeg,video/mp4,video/quicktime"
                            onChange={(event) =>
                                form.setData(
                                    'preview_file',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                            className="h-10 rounded-xl bg-white text-sm sm:h-11"
                        />
                        <p className="mt-2 text-xs text-muted-foreground">
                            Required for paid marketplace media. Upload a
                            watermarked image or short video matching the
                            selected media type.
                        </p>
                    </Field>

                    {form.data.is_marketplace === '0' && (
                        <Field
                            label="Or media URL"
                            error={form.errors.media_url}
                        >
                            <Input
                                value={form.data.media_url}
                                onChange={(event) =>
                                    form.setData(
                                        'media_url',
                                        event.target.value,
                                    )
                                }
                                placeholder="https://example.com/banner.gif"
                                className="h-10 rounded-xl bg-white sm:h-11"
                            />
                        </Field>
                    )}

                    <Field label="Tap link URL" error={form.errors.link_url}>
                        <Input
                            value={form.data.link_url}
                            onChange={(event) =>
                                form.setData('link_url', event.target.value)
                            }
                            placeholder="Optional link opened from the mobile section"
                            className="h-10 rounded-xl bg-white sm:h-11"
                        />
                    </Field>
                </div>
            </div>

            <div className="rounded-2xl border border-slate-200 bg-white p-3 sm:p-4 dark:border-slate-800 dark:bg-slate-950">
                <div className="mb-3 flex items-center gap-2 text-sm font-semibold text-slate-900 sm:mb-4 dark:text-white">
                    <CalendarClock className="size-4 text-blue-600" />
                    Schedule
                </div>
                <div className="grid gap-4 md:grid-cols-3">
                    <Field label="Starts at" error={form.errors.starts_at}>
                        <Input
                            type="datetime-local"
                            value={form.data.starts_at}
                            onChange={(event) =>
                                form.setData('starts_at', event.target.value)
                            }
                            className="h-10 rounded-xl bg-white sm:h-11"
                        />
                    </Field>
                    <Field label="Ends at" error={form.errors.ends_at}>
                        <Input
                            type="datetime-local"
                            value={form.data.ends_at}
                            onChange={(event) =>
                                form.setData('ends_at', event.target.value)
                            }
                            className="h-10 rounded-xl bg-white sm:h-11"
                        />
                    </Field>
                    <Field label="Order" error={form.errors.sort_order}>
                        <Input
                            type="number"
                            min="0"
                            value={form.data.sort_order}
                            onChange={(event) =>
                                form.setData('sort_order', event.target.value)
                            }
                            className="h-10 rounded-xl bg-white sm:h-11"
                        />
                    </Field>
                </div>
            </div>
        </div>
    );
}

function IndustryDropdown({
    categories,
    value,
    onChange,
}: {
    categories: Array<{ id: number; name: string }>;
    value: number[];
    onChange: (categoryIds: number[]) => void;
}) {
    const selected = categories.filter((category) =>
        value.includes(category.id),
    );
    const selectionLabel =
        selected.length === 0
            ? 'Select industries'
            : selected.length <= 2
              ? selected.map((category) => category.name).join(', ')
              : `${selected.length} industries selected`;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    className="h-11 w-full justify-between rounded-xl bg-white px-3 font-normal"
                >
                    <span className="truncate">{selectionLabel}</span>
                    <ChevronDown className="size-4 shrink-0 text-muted-foreground" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="start"
                className="max-h-72 w-[var(--radix-dropdown-menu-trigger-width)] overflow-y-auto"
            >
                <DropdownMenuLabel>Select industries</DropdownMenuLabel>
                <DropdownMenuSeparator />
                {categories.map((category) => (
                    <DropdownMenuCheckboxItem
                        key={category.id}
                        checked={value.includes(category.id)}
                        onCheckedChange={(checked) =>
                            onChange(
                                checked
                                    ? Array.from(
                                          new Set([...value, category.id]),
                                      )
                                    : value.filter(
                                          (categoryId) =>
                                              categoryId !== category.id,
                                      ),
                            )
                        }
                        onSelect={(event) => event.preventDefault()}
                    >
                        {category.name}
                    </DropdownMenuCheckboxItem>
                ))}
                {categories.length === 0 && (
                    <p className="px-2 py-4 text-center text-sm text-muted-foreground">
                        Add an industry from the last sidebar option first.
                    </p>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function PageActions({ isCreateMode }: { isCreateMode: boolean }) {
    if (isCreateMode) {
        return (
            <Button asChild variant="outline" className="w-full sm:w-auto">
                <Link href="/admin/dashboard-media">
                    <ArrowLeft className="size-4" />
                    Scheduled media
                </Link>
            </Button>
        );
    }

    return (
        <Button
            asChild
            className="w-full bg-blue-600 text-white hover:bg-blue-700 sm:w-auto"
        >
            <Link href="/admin/dashboard-media/create">
                <PlusCircle className="size-4" />
                Add media
            </Link>
        </Button>
    );
}

function MediaCard({
    item,
    onEdit,
    onDelete,
}: {
    item: DashboardMedia;
    onEdit: () => void;
    onDelete: () => void;
}) {
    return (
        <div className="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg sm:rounded-[1.5rem] dark:border-slate-800 dark:bg-slate-950">
            <div className="relative aspect-[16/9] bg-gradient-to-br from-blue-50 via-white to-sky-100 dark:from-slate-900 dark:via-slate-950 dark:to-blue-950">
                {item.mediaType === 'video' ? (
                    <div className="flex h-full items-center justify-center">
                        <div className="rounded-full bg-blue-600 p-5 text-white shadow-xl shadow-blue-300">
                            <Film className="size-10" />
                        </div>
                    </div>
                ) : item.url ? (
                    <img
                        src={item.url}
                        alt={item.title}
                        className="h-full w-full object-cover"
                    />
                ) : (
                    <div className="flex h-full items-center justify-center">
                        <ImageIcon className="size-12 text-blue-600" />
                    </div>
                )}

                <div className="absolute top-3 left-3 flex flex-wrap gap-2">
                    <Badge className="rounded-full bg-blue-600 px-3 py-1 text-white">
                        {item.mediaType.toUpperCase()}
                    </Badge>
                    <Badge
                        className={
                            item.is_active
                                ? 'rounded-full bg-slate-950 px-3 py-1 text-white'
                                : 'rounded-full bg-white px-3 py-1 text-slate-700'
                        }
                    >
                        {item.is_active ? 'Active' : 'Paused'}
                    </Badge>
                </div>
            </div>

            <div className="space-y-3 p-3 sm:space-y-4 sm:p-4">
                <div>
                    <h3 className="truncate text-sm font-semibold text-slate-950 sm:text-base dark:text-white">
                        {item.title}
                    </h3>
                    {item.subtitle && (
                        <p className="mt-1 line-clamp-2 text-sm text-muted-foreground">
                            {item.subtitle}
                        </p>
                    )}
                </div>

                <div className="grid min-w-0 gap-2 rounded-xl bg-slate-50 p-3 text-xs sm:rounded-2xl dark:bg-slate-900">
                    <DateRow
                        label="Starts"
                        value={formatDate(item.starts_at)}
                    />
                    <DateRow
                        label="Ends"
                        value={
                            item.ends_at ? formatDate(item.ends_at) : 'No end'
                        }
                    />
                    {item.linkUrl && (
                        <div className="flex items-center justify-between gap-3">
                            <span className="text-muted-foreground">Link</span>
                            <span className="flex min-w-0 items-center gap-1 font-medium text-blue-600">
                                <Link2 className="size-3.5 shrink-0" />
                                <span className="truncate">Connected</span>
                            </span>
                        </div>
                    )}
                </div>

                <div className="grid grid-cols-2 gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={onEdit}
                        className="rounded-xl"
                    >
                        <Pencil className="mr-2 size-4" />
                        Edit
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        size="sm"
                        onClick={onDelete}
                        className="rounded-xl"
                    >
                        <Trash2 className="mr-2 size-4" />
                        Delete
                    </Button>
                </div>
            </div>
        </div>
    );
}

function Field({
    label,
    error,
    children,
}: {
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid gap-2">
            <Label>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

function DateRow({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex min-w-0 items-center justify-between gap-3">
            <span className="shrink-0 text-muted-foreground">{label}</span>
            <span className="truncate text-right font-medium text-foreground">
                {value}
            </span>
        </div>
    );
}

function StatPill({
    icon: Icon,
    label,
    value,
}: {
    icon: ElementType;
    label: string;
    value: number;
}) {
    return (
        <div className="min-w-0 rounded-2xl border border-blue-100 bg-blue-50/70 px-3 py-3 sm:px-4 dark:border-slate-800 dark:bg-slate-900">
            <div className="flex items-center gap-3">
                <span className="rounded-xl bg-white p-2 text-blue-600 shadow-sm dark:bg-slate-950">
                    <Icon className="size-4" />
                </span>
                <div className="min-w-0">
                    <div className="text-xl font-semibold text-slate-950 dark:text-white">
                        {value}
                    </div>
                    <div className="truncate text-xs text-muted-foreground">
                        {label}
                    </div>
                </div>
            </div>
        </div>
    );
}

function EmptyState() {
    return (
        <div className="col-span-full min-h-80 rounded-[1.5rem] border border-dashed border-blue-200 bg-gradient-to-br from-blue-50/80 via-white to-sky-50 px-6 py-16 text-center dark:border-slate-700 dark:from-slate-900 dark:via-slate-950 dark:to-blue-950">
            <div className="mx-auto flex size-16 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-xl shadow-blue-200">
                <CalendarClock className="size-8" />
            </div>
            <h3 className="mt-5 text-lg font-semibold text-slate-950 dark:text-white">
                No dashboard media yet
            </h3>
            <p className="mx-auto mt-2 max-w-md text-sm text-muted-foreground">
                Add a calendar-based banner, GIF, or video and it will appear on
                the mobile dashboard during the selected date range.
            </p>
        </div>
    );
}

function formatDate(value: string) {
    return new Date(value).toLocaleString();
}
