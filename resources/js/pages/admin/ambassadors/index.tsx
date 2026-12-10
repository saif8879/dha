import { Head, router, useForm } from '@inertiajs/react';
import {
    Archive,
    CirclePlay,
    Maximize2,
    Pencil,
    Plus,
    Trash2,
    UserRoundCheck,
} from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { FullScreenImagePreview } from '@/components/full-screen-image-preview';
import type { PreviewImage } from '@/components/full-screen-image-preview';
import { FullScreenVideoPreview } from '@/components/full-screen-video-preview';
import type { PreviewVideo } from '@/components/full-screen-video-preview';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

type Ambassador = {
    id: number;
    name: string;
    reference_prompt: string | null;
    trained_prompt: string | null;
    industry: string | null;
    is_all_industries: boolean;
    price_credits: number;
    photo_url: string;
    video_url: string | null;
    purchase_count: number;
    is_active: boolean;
    archived_at: string | null;
    status: 'available' | 'assigned' | 'archived';
    purchaser: { id: number; name: string; email: string } | null;
    claimed_at: string | null;
};

type AmbassadorForm = {
    name: string;
    reference_prompt: string;
    trained_prompt: string;
    industry: string;
    is_all_industries: boolean;
    price_credits: number;
    photo: File | null;
    video_upload_token: string;
    is_active: boolean;
};

const emptyForm: AmbassadorForm = {
    name: '',
    reference_prompt: '',
    trained_prompt: '',
    industry: '',
    is_all_industries: true,
    price_credits: 0,
    photo: null,
    video_upload_token: '',
    is_active: true,
};

export default function AdminAmbassadors({
    ambassadors,
    storageDisk,
    categories,
    imageGenerationSettings,
    imageGenerationTiers,
}: {
    ambassadors: Ambassador[];
    storageDisk: string;
    categories: string[];
    imageGenerationSettings: {
        free_ambassador_surcharge_percent: number;
    };
    imageGenerationTiers: Array<{
        key: string;
        label: string;
        provider: string;
        model: string;
        credits: number;
        minimum_plan_level: number;
        estimated_provider_cost_usd: number;
    }>;
}) {
    const [editing, setEditing] = useState<Ambassador | null>(null);
    const [previewImage, setPreviewImage] = useState<PreviewImage | null>(null);
    const [previewVideo, setPreviewVideo] = useState<PreviewVideo | null>(null);
    const [createVideoReady, setCreateVideoReady] = useState(true);
    const [createFieldsKey, setCreateFieldsKey] = useState(0);
    const [editVideoReady, setEditVideoReady] = useState(true);
    const createForm = useForm<AmbassadorForm>(emptyForm);
    const editForm = useForm<AmbassadorForm>(emptyForm);
    const pricingForm = useForm({
        free_ambassador_surcharge_percent:
            imageGenerationSettings.free_ambassador_surcharge_percent,
    });

    function create(event: FormEvent) {
        event.preventDefault();
        createForm.post('/admin/ambassadors', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                createForm.reset();
                setCreateVideoReady(true);
                setCreateFieldsKey((key) => key + 1);
            },
        });
    }

    function startEdit(ambassador: Ambassador) {
        editForm.setData({
            name: ambassador.name,
            reference_prompt: ambassador.reference_prompt ?? '',
            trained_prompt: ambassador.trained_prompt ?? '',
            industry: ambassador.industry ?? '',
            is_all_industries: ambassador.is_all_industries,
            price_credits: ambassador.price_credits,
            photo: null,
            video_upload_token: '',
            is_active: ambassador.is_active,
        });
        editForm.clearErrors();
        setEditVideoReady(true);
        setEditing(ambassador);
    }

    function update(event: FormEvent) {
        event.preventDefault();

        if (!editing) {
            return;
        }

        editForm.post(`/admin/ambassadors/${editing.id}`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        });
    }

    return (
        <>
            <Head title="Brand Ambassadors" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Brand ambassadors"
                    description={`Upload photos/videos to ${storageDisk}. Published ambassadors are visible to all users.`}
                />
                <Card className="border-violet-200 shadow-sm">
                    <CardHeader>
                        <CardTitle>Image generation tiers & pricing</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-5">
                        <div className="grid gap-3 md:grid-cols-3">
                            {imageGenerationTiers.map((tier) => (
                                <div
                                    key={tier.key}
                                    className="rounded-xl border bg-muted/30 p-4 text-sm"
                                >
                                    <div className="flex items-center justify-between gap-2">
                                        <strong>{tier.label}</strong>
                                        <Badge variant="outline">
                                            {tier.credits} credits
                                        </Badge>
                                    </div>
                                    <p className="mt-2 text-muted-foreground">
                                        {tier.provider} · {tier.model}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Plan level {tier.minimum_plan_level}+ ·
                                        estimated provider cost $
                                        {tier.estimated_provider_cost_usd.toFixed(
                                            3,
                                        )}
                                    </p>
                                </div>
                            ))}
                        </div>
                        <form
                            className="flex flex-col gap-3 sm:flex-row sm:items-end"
                            onSubmit={(event) => {
                                event.preventDefault();
                                pricingForm.put(
                                    '/admin/ambassadors/image-generation-settings',
                                    { preserveScroll: true },
                                );
                            }}
                        >
                            <div className="w-full max-w-sm space-y-2">
                                <Label htmlFor="free-ambassador-surcharge">
                                    Free-user ambassador surcharge (%)
                                </Label>
                                <Input
                                    id="free-ambassador-surcharge"
                                    type="number"
                                    min={0}
                                    max={500}
                                    value={
                                        pricingForm.data
                                            .free_ambassador_surcharge_percent
                                    }
                                    onChange={(event) =>
                                        pricingForm.setData(
                                            'free_ambassador_surcharge_percent',
                                            Number(event.target.value),
                                        )
                                    }
                                />
                                <InputError
                                    message={
                                        pricingForm.errors
                                            .free_ambassador_surcharge_percent
                                    }
                                />
                            </div>
                            <Button disabled={pricingForm.processing}>
                                Save pricing
                            </Button>
                        </form>
                    </CardContent>
                </Card>
                <div className="grid items-start gap-6 2xl:grid-cols-[420px_minmax(0,1fr)]">
                    <Card className="h-fit border-slate-200 shadow-sm 2xl:sticky 2xl:top-6">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Plus className="size-5" /> Add ambassador
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={create} className="space-y-4">
                                <AmbassadorFields
                                    key={createFieldsKey}
                                    form={createForm}
                                    prefix="create"
                                    photoRequired
                                    categories={categories}
                                    onVideoReadyChange={setCreateVideoReady}
                                />
                                <Button
                                    className="w-full"
                                    disabled={
                                        createForm.processing ||
                                        !createVideoReady
                                    }
                                >
                                    Publish ambassador
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                    <div className="grid min-w-0 gap-5 lg:grid-cols-2">
                        {ambassadors.map((ambassador) => (
                            <Card
                                key={ambassador.id}
                                className="overflow-hidden border-slate-200 shadow-sm transition-shadow hover:shadow-md"
                            >
                                <button
                                    type="button"
                                    className={`group relative flex h-[440px] w-full items-center justify-center overflow-hidden bg-slate-100 p-3 text-left dark:bg-slate-950 ${ambassador.video_url ? 'cursor-pointer' : 'cursor-zoom-in'}`}
                                    onClick={() => {
                                        if (ambassador.video_url) {
                                            setPreviewVideo({
                                                src: ambassador.video_url,
                                                title: ambassador.name,
                                                poster: ambassador.photo_url,
                                            });

                                            return;
                                        }

                                        setPreviewImage({
                                            src: ambassador.photo_url,
                                            alt: ambassador.name,
                                        });
                                    }}
                                    aria-label={
                                        ambassador.video_url
                                            ? `Play ${ambassador.name} video full screen`
                                            : `Preview ${ambassador.name} photo`
                                    }
                                >
                                    <img
                                        src={ambassador.photo_url}
                                        alt={ambassador.name}
                                        className="h-full w-full object-contain transition-transform duration-200 group-hover:scale-[1.01]"
                                    />
                                    {ambassador.video_url ? (
                                        <span className="absolute inset-0 flex items-center justify-center bg-black/15 transition-colors group-hover:bg-black/25">
                                            <span className="flex items-center gap-2 rounded-full bg-black/75 px-5 py-3 font-semibold text-white shadow-lg">
                                                <CirclePlay className="size-7" />
                                                Play video
                                            </span>
                                        </span>
                                    ) : (
                                        <span className="absolute right-3 bottom-3 rounded-full bg-black/65 p-2 text-white opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">
                                            <Maximize2 className="size-4" />
                                        </span>
                                    )}
                                </button>
                                <CardContent className="space-y-3 p-4">
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <h3 className="font-semibold">
                                                {ambassador.name}
                                            </h3>
                                            <p className="text-sm font-medium text-indigo-600">
                                                {ambassador.price_credits === 0
                                                    ? 'Free'
                                                    : `${ambassador.price_credits} credits`}
                                            </p>
                                        </div>
                                        <Badge
                                            variant={
                                                ambassador.status ===
                                                'available'
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {ambassador.status === 'assigned'
                                                ? 'Assigned'
                                                : ambassador.status}
                                        </Badge>
                                    </div>
                                    {ambassador.purchaser && (
                                        <div className="rounded-lg bg-muted p-3 text-xs">
                                            <div className="flex items-center gap-2 font-medium">
                                                <UserRoundCheck className="size-4" />{' '}
                                                {ambassador.purchaser.name}
                                            </div>
                                            <div className="mt-1 text-muted-foreground">
                                                {ambassador.purchaser.email}
                                            </div>
                                        </div>
                                    )}
                                    <div className="flex flex-wrap gap-2">
                                        {ambassador.status === 'available' && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    startEdit(ambassador)
                                                }
                                            >
                                                <Pencil className="mr-1 size-4" />{' '}
                                                Edit
                                            </Button>
                                        )}
                                        {ambassador.status !== 'archived' && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    router.patch(
                                                        `/admin/ambassadors/${ambassador.id}/archive`,
                                                        {},
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <Archive className="mr-1 size-4" />{' '}
                                                Archive
                                            </Button>
                                        )}
                                        {ambassador.status === 'available' && (
                                            <Button
                                                size="sm"
                                                variant="destructive"
                                                onClick={() =>
                                                    confirm(
                                                        `Delete ${ambassador.name}?`,
                                                    ) &&
                                                    router.delete(
                                                        `/admin/ambassadors/${ambassador.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <Trash2 className="mr-1 size-4" />{' '}
                                                Delete
                                            </Button>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                        {ambassadors.length === 0 && (
                            <Card className="md:col-span-2">
                                <CardContent className="p-10 text-center text-muted-foreground">
                                    No brand ambassadors have been created.
                                </CardContent>
                            </Card>
                        )}
                    </div>
                </div>
            </div>
            {editing && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                    onMouseDown={() => setEditing(null)}
                >
                    <Card
                        className="max-h-[90vh] w-full max-w-lg overflow-y-auto"
                        onMouseDown={(event) => event.stopPropagation()}
                    >
                        <CardHeader>
                            <CardTitle>Edit {editing.name}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={update} className="space-y-4">
                                <AmbassadorFields
                                    form={editForm}
                                    prefix="edit"
                                    categories={categories}
                                    onVideoReadyChange={setEditVideoReady}
                                />
                                <div className="flex justify-end gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setEditing(null)}
                                    >
                                        Cancel
                                    </Button>
                                    <Button
                                        disabled={
                                            editForm.processing ||
                                            !editVideoReady
                                        }
                                    >
                                        Save changes
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            )}
            <FullScreenImagePreview
                image={previewImage}
                onClose={() => setPreviewImage(null)}
            />
            <FullScreenVideoPreview
                video={previewVideo}
                onClose={() => setPreviewVideo(null)}
            />
        </>
    );
}

function AmbassadorFields({
    form,
    prefix,
    photoRequired = false,
    categories,
    onVideoReadyChange,
}: {
    form: ReturnType<typeof useForm<AmbassadorForm>>;
    prefix: string;
    photoRequired?: boolean;
    categories: string[];
    onVideoReadyChange: (ready: boolean) => void;
}) {
    return (
        <>
            <div className="space-y-2">
                <Label htmlFor={`${prefix}-name`}>Name</Label>
                <Input
                    id={`${prefix}-name`}
                    value={form.data.name}
                    onChange={(e) => form.setData('name', e.target.value)}
                />
                <InputError message={form.errors.name} />
            </div>
            <div className="space-y-2">
                <Label htmlFor={`${prefix}-price`}>Price in credits</Label>
                <Input
                    id={`${prefix}-price`}
                    type="number"
                    min={0}
                    value={form.data.price_credits}
                    onChange={(e) =>
                        form.setData('price_credits', Number(e.target.value))
                    }
                />
                <InputError message={form.errors.price_credits} />
                <p className="text-xs text-muted-foreground">
                    Use 0 for a free ambassador.
                </p>
            </div>
            <div className="space-y-2">
                <Label htmlFor={`${prefix}-industry`}>
                    Industry visibility
                </Label>
                <select
                    id={`${prefix}-industry`}
                    value={
                        form.data.is_all_industries
                            ? '__all__'
                            : form.data.industry
                    }
                    onChange={(event) => {
                        const all = event.target.value === '__all__';
                        form.setData('is_all_industries', all);
                        form.setData('industry', all ? '' : event.target.value);
                    }}
                    className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option value="__all__">All industries</option>
                    {categories.map((category) => (
                        <option key={category} value={category}>
                            {category}
                        </option>
                    ))}
                </select>
                <InputError message={form.errors.industry} />
            </div>
            <div className="space-y-2">
                <Label htmlFor={`${prefix}-reference-prompt`}>
                    Reference-match prompt
                </Label>
                <Textarea
                    id={`${prefix}-reference-prompt`}
                    rows={4}
                    maxLength={4000}
                    value={form.data.reference_prompt}
                    onChange={(e) =>
                        form.setData('reference_prompt', e.target.value)
                    }
                    placeholder="Instructions for generating an image close to the uploaded reference photo..."
                />
                <InputError message={form.errors.reference_prompt} />
            </div>
            <div className="space-y-2">
                <Label htmlFor={`${prefix}-trained-prompt`}>
                    AI-trained generation prompt
                </Label>
                <Textarea
                    id={`${prefix}-trained-prompt`}
                    rows={4}
                    maxLength={4000}
                    value={form.data.trained_prompt}
                    onChange={(e) =>
                        form.setData('trained_prompt', e.target.value)
                    }
                    placeholder="Instructions for fresh variations using the completed business training profile..."
                />
                <InputError message={form.errors.trained_prompt} />
            </div>
            <div className="space-y-2">
                <Label htmlFor={`${prefix}-photo`}>
                    Photo {photoRequired ? '' : '(leave empty to keep current)'}
                </Label>
                <Input
                    id={`${prefix}-photo`}
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    onChange={(e) =>
                        form.setData('photo', e.target.files?.[0] ?? null)
                    }
                />
                <InputError message={form.errors.photo} />
            </div>
            <VideoUploader
                prefix={prefix}
                token={form.data.video_upload_token}
                onTokenChange={(token) =>
                    form.setData('video_upload_token', token)
                }
                onReadyChange={onVideoReadyChange}
                error={form.errors.video_upload_token}
            />
            <label className="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    checked={form.data.is_active}
                    onChange={(e) =>
                        form.setData('is_active', e.target.checked)
                    }
                />{' '}
                Available for purchase
            </label>
        </>
    );
}

function VideoUploader({
    prefix,
    token,
    onTokenChange,
    onReadyChange,
    error,
}: {
    prefix: string;
    token: string;
    onTokenChange: (token: string) => void;
    onReadyChange: (ready: boolean) => void;
    error?: string;
}) {
    const inputRef = useRef<HTMLInputElement>(null);
    const requestRef = useRef<XMLHttpRequest | null>(null);
    const [filename, setFilename] = useState('');
    const [progress, setProgress] = useState<number | null>(null);
    const [uploadError, setUploadError] = useState('');
    const [finalizing, setFinalizing] = useState(false);

    function upload(file: File | undefined) {
        if (!file) {
            return;
        }

        requestRef.current?.abort();
        const previousToken = token;
        onTokenChange('');
        onReadyChange(false);
        setFilename(file.name);
        setProgress(0);
        setFinalizing(false);
        setUploadError('');

        const body = new FormData();
        body.append('video', file);

        if (previousToken) {
            body.append('previous_upload_token', previousToken);
        }

        const request = new XMLHttpRequest();
        requestRef.current = request;
        request.open('POST', '/admin/ambassadors/video-upload');
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        const csrf = document.querySelector<HTMLMetaElement>(
            'meta[name="csrf-token"]',
        )?.content;

        if (csrf) {
            request.setRequestHeader('X-CSRF-TOKEN', csrf);
        }

        request.upload.onprogress = (event) => {
            if (!event.lengthComputable) {
                return;
            }

            const percentage = Math.min(
                100,
                Math.round((event.loaded / event.total) * 100),
            );
            setProgress(percentage);
            setFinalizing(percentage === 100);
        };
        request.onload = () => {
            requestRef.current = null;
            let response: {
                token?: string;
                message?: string;
                errors?: Record<string, string[]>;
            } = {};

            try {
                response = JSON.parse(request.responseText);
            } catch {
                /* Server returned a non-JSON error page. */
            }

            if (
                request.status >= 200 &&
                request.status < 300 &&
                response.token
            ) {
                setProgress(100);
                setFinalizing(false);
                onTokenChange(response.token);
                onReadyChange(true);

                return;
            }

            setFinalizing(false);
            setUploadError(
                response.errors?.video?.[0] ??
                    response.message ??
                    'Video upload failed. Please try again.',
            );
        };
        request.onerror = () => {
            requestRef.current = null;
            setFinalizing(false);
            setUploadError(
                'Video upload failed. Check your connection and try again.',
            );
        };
        request.onabort = () => {
            requestRef.current = null;
        };
        request.send(body);
    }

    function remove() {
        requestRef.current?.abort();
        requestRef.current = null;

        if (inputRef.current) {
            inputRef.current.value = '';
        }

        setFilename('');
        setProgress(null);
        setFinalizing(false);
        setUploadError('');
        onTokenChange('');
        onReadyChange(true);
    }

    return (
        <div className="space-y-2">
            <Label htmlFor={`${prefix}-video`}>Video (optional)</Label>
            <Input
                ref={inputRef}
                id={`${prefix}-video`}
                type="file"
                accept="video/mp4,video/quicktime,video/webm"
                onChange={(event) => upload(event.target.files?.[0])}
            />
            {progress !== null && (
                <div
                    className="space-y-2 rounded-lg border bg-muted/40 p-3"
                    aria-live="polite"
                >
                    <div className="flex items-center justify-between gap-3 text-xs">
                        <span className="truncate font-medium">{filename}</span>
                        <span className="shrink-0 font-semibold">
                            {progress}%
                        </span>
                    </div>
                    <div className="h-2 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                        <div
                            className={`h-full rounded-full transition-[width] duration-200 ${token ? 'bg-emerald-500' : 'bg-indigo-600'}`}
                            style={{ width: `${progress}%` }}
                        />
                    </div>
                    <div className="flex items-center justify-between gap-3 text-xs">
                        <span
                            className={
                                token
                                    ? 'font-medium text-emerald-600'
                                    : 'text-muted-foreground'
                            }
                        >
                            {token
                                ? '100% uploaded — ready to publish'
                                : finalizing
                                  ? 'Upload complete — processing…'
                                  : 'Uploading video…'}
                        </span>
                        <button
                            type="button"
                            className="font-medium text-destructive hover:underline"
                            onClick={remove}
                        >
                            Remove
                        </button>
                    </div>
                </div>
            )}
            {(uploadError || error) && (
                <InputError message={uploadError || error} />
            )}
        </div>
    );
}
