import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarClock,
    Image as ImageIcon,
    LoaderCircle,
    Pause,
    Pencil,
    Play,
    Plus,
    Sparkles,
    Trash2,
    UploadCloud,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { ReactNode } from 'react';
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
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { apiFetch } from '@/lib/api';
import { cn } from '@/lib/utils';

type Platform = 'instagram' | 'facebook' | 'youtube';
type Schedule = {
    id: number;
    type: 'post' | 'reel';
    content_source: 'uploaded' | 'ai';
    platforms: Platform[];
    generation_option: string | null;
    topic_guidance: string | null;
    title: string | null;
    caption: string;
    frequency: 'once' | 'daily' | 'weekly';
    scheduled_time: string;
    weekdays: number[] | null;
    start_date: string;
    end_date: string | null;
    timezone: string;
    status: string;
    run_count: number;
    last_error: string | null;
    next_run_at: string | null;
    last_run_at: string | null;
    media_url: string | null;
    media_library_image_id: number | null;
    marketplace_purchase_id: number | null;
};

type Props = {
    mode: 'index' | 'create' | 'edit';
    schedules: Schedule[];
    editingSchedule: Schedule | null;
    preselectedVideo: { id: string; url: string } | null;
    platforms: Record<
        Platform,
        {
            connected: boolean;
            account_name: string | null;
            available: boolean;
            requires_package: boolean;
            access_message: string | null;
            billing_url: string | null;
        }
    >;
    libraryImages: Array<{ id: number; name: string; url: string }>;
    marketplaceMedia: Array<{
        purchase_id: number;
        name: string;
        url: string;
        media_type: 'image' | 'video';
    }>;
    preselectedMarketplacePurchaseId: number | null;
    generationOptions: Array<{ key: string; label: string; credits: number }>;
};

const weekdayNames = [
    'Sunday',
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday',
];
const platformNames: Record<Platform, string> = {
    instagram: 'Instagram',
    facebook: 'Facebook',
    youtube: 'YouTube',
};

export default function SocialPostSchedulesPage(props: Props) {
    return (
        <>
            <Head title="Social post schedules" />
            <div className="space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title="Social post schedules"
                        description="Create recurring image and Reel posts, including fresh AI-generated image campaigns."
                    />
                    <div className="flex gap-2">
                        <Button asChild variant="outline">
                            <Link href="/marketing/social-posts">
                                Back to social posts
                            </Link>
                        </Button>
                        {props.mode === 'index' && (
                            <Button asChild>
                                <Link href="/marketing/social-posts/schedules/create">
                                    <Plus /> Create schedule
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>
                {props.mode !== 'index' && <ScheduleForm {...props} />}
                <ScheduleList schedules={props.schedules} />
            </div>
        </>
    );
}

function ScheduleForm({
    editingSchedule,
    preselectedVideo,
    platforms,
    libraryImages,
    marketplaceMedia,
    preselectedMarketplacePurchaseId,
    generationOptions,
}: Props) {
    const editing = editingSchedule;
    const preselectedMarketplace = marketplaceMedia.find(
        (asset) => asset.purchase_id === preselectedMarketplacePurchaseId,
    );
    const [type, setType] = useState<'post' | 'reel'>(
        editing?.type ??
            (preselectedVideo || preselectedMarketplace?.media_type === 'video'
                ? 'reel'
                : 'post'),
    );
    const [source, setSource] = useState<'uploaded' | 'ai'>(
        editing?.content_source ?? 'uploaded',
    );
    const [destinations, setDestinations] = useState<Platform[]>(
        editing?.platforms.filter(
            (platform) => platforms[platform].available,
        ) ??
            (platforms.instagram.connected
                ? ['instagram']
                : platforms.facebook.connected
                  ? ['facebook']
                  : []),
    );
    const [title, setTitle] = useState(editing?.title ?? '');
    const [caption, setCaption] = useState(editing?.caption ?? '');
    const [guidance, setGuidance] = useState(editing?.topic_guidance ?? '');
    const [generationOption, setGenerationOption] = useState(
        editing?.generation_option ?? generationOptions[0]?.key ?? 'chatgpt',
    );
    const [frequency, setFrequency] = useState<'once' | 'daily' | 'weekly'>(
        editing?.frequency ?? 'daily',
    );
    const [time, setTime] = useState(
        editing?.scheduled_time?.slice(0, 5) ?? '09:00',
    );
    const [startDate, setStartDate] = useState(
        editing?.start_date ?? new Date().toISOString().slice(0, 10),
    );
    const [endDate, setEndDate] = useState(editing?.end_date ?? '');
    const [timezone, setTimezone] = useState(
        editing?.timezone ?? 'Asia/Kolkata',
    );
    const [weekdays, setWeekdays] = useState<number[]>(
        editing?.weekdays ?? [new Date().getDay()],
    );
    const [libraryImageId, setLibraryImageId] = useState<number | null>(
        editing?.media_library_image_id ?? null,
    );
    const [marketplacePurchaseId, setMarketplacePurchaseId] = useState<
        number | null
    >(
        editing?.marketplace_purchase_id ??
            preselectedMarketplacePurchaseId ??
            null,
    );
    const [media, setMedia] = useState<File | null>(null);
    const [busy, setBusy] = useState(false);
    const [suggestedTime, setSuggestedTime] = useState<string | null>(null);
    const fileRef = useRef<HTMLInputElement>(null);
    const compatible: Platform[] =
        type === 'reel'
            ? (['instagram', 'facebook', 'youtube'] as Platform[]).filter(
                  (platform) => platforms[platform].available,
              )
            : ['instagram', 'facebook'];
    const selectableMarketplaceMedia = marketplaceMedia.filter((asset) =>
        type === 'reel'
            ? asset.media_type === 'video'
            : asset.media_type === 'image',
    );
    const preview = useMemo(
        () =>
            media
                ? URL.createObjectURL(media)
                : (marketplaceMedia.find(
                      (asset) => asset.purchase_id === marketplacePurchaseId,
                  )?.url ??
                  preselectedVideo?.url ??
                  editing?.media_url),
        [media, marketplacePurchaseId, marketplaceMedia, preselectedVideo?.url, editing?.media_url],
    );

    useEffect(
        () => () => {
            if (media && preview) {
                URL.revokeObjectURL(preview);
            }
        },
        [media, preview],
    );

    function changeType(next: 'post' | 'reel') {
        setType(next);
        setSource('uploaded');
        setLibraryImageId(null);
        setMarketplacePurchaseId(null);
        setMedia(null);
        setDestinations((current) =>
            current.filter(
                (platform) => next === 'reel' || platform !== 'youtube',
            ),
        );
    }

    function togglePlatform(platform: Platform) {
        setDestinations((current) =>
            current.includes(platform)
                ? current.filter((item) => item !== platform)
                : [...current, platform],
        );
    }

    async function save() {
        if (destinations.length === 0) {
            toast.error(
                'Select at least one connected publishing destination.',
            );

            return;
        }

        const form = new FormData();
        form.append('type', type);
        form.append('content_source', source);
        destinations.forEach((platform) =>
            form.append('platforms[]', platform),
        );
        form.append('title', title);
        form.append('caption', caption);
        form.append('topic_guidance', guidance);
        form.append('generation_option', generationOption);
        form.append('frequency', frequency);
        form.append('scheduled_time', time);
        form.append('start_date', startDate);
        form.append('end_date', endDate);
        form.append('timezone', timezone);

        if (frequency === 'weekly') {
            weekdays.forEach((day) => form.append('weekdays[]', String(day)));
        }

        if (source === 'uploaded' && media) {
            form.append('media', media);
        }

        if (source === 'uploaded' && !media && libraryImageId) {
            form.append('library_image_id', String(libraryImageId));
        }

        if (source === 'uploaded' && !media && marketplacePurchaseId) {
            form.append(
                'marketplace_purchase_id',
                String(marketplacePurchaseId),
            );
        }

        if (
            source === 'uploaded' &&
            !media &&
            !marketplacePurchaseId &&
            preselectedVideo
        ) {
            form.append('video_generation_id', preselectedVideo.id);
        }

        if (editing) {
            form.append('_method', 'PATCH');
        }

        setBusy(true);
        setSuggestedTime(null);

        try {
            const response = await apiFetch<{ message: string }>(
                editing
                    ? `/api/social-post-schedules/${editing.id}`
                    : '/api/social-post-schedules',
                { method: 'POST', body: form },
            );
            toast.success(response.message);
            router.visit('/marketing/social-posts/schedules');
        } catch (error) {
            const failure = error as Error & {
                payload?: { suggested_time?: string };
            };
            setSuggestedTime(failure.payload?.suggested_time ?? null);
            toast.error(failure.message);
        } finally {
            setBusy(false);
        }
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>
                    {editing ? 'Edit schedule' : 'Create schedule'}
                </CardTitle>
                <CardDescription>
                    Only one active post may occupy a minute. AI image schedules
                    generate a fresh image and caption on every run.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-6">
                <div className="grid gap-4 md:grid-cols-2">
                    <Field label="Content type">
                        <div className="flex gap-2">
                            <Choice
                                active={type === 'post'}
                                onClick={() => changeType('post')}
                            >
                                Image post
                            </Choice>
                            <Choice
                                active={type === 'reel'}
                                onClick={() => changeType('reel')}
                            >
                                Reel
                            </Choice>
                        </div>
                    </Field>
                    {type === 'post' && (
                        <Field label="Source">
                            <div className="flex gap-2">
                                <Choice
                                    active={source === 'uploaded'}
                                    onClick={() => setSource('uploaded')}
                                >
                                    <UploadCloud /> Upload/library
                                </Choice>
                                <Choice
                                    active={source === 'ai'}
                                    onClick={() => setSource('ai')}
                                >
                                    <Sparkles /> Fresh AI image
                                </Choice>
                            </div>
                        </Field>
                    )}
                </div>

                <Field label="Publishing destinations">
                    <div className="flex flex-wrap gap-2">
                        {compatible.map((platform) => (
                            <Button
                                key={platform}
                                type="button"
                                variant={
                                    destinations.includes(platform)
                                        ? 'default'
                                        : 'outline'
                                }
                                disabled={!platforms[platform].connected}
                                onClick={() => togglePlatform(platform)}
                            >
                                {platformNames[platform]}
                                {platforms[platform].connected
                                    ? platforms[platform].account_name
                                        ? ` · ${platforms[platform].account_name}`
                                        : ''
                                    : ' · Not connected'}
                            </Button>
                        ))}
                        {!platforms.youtube.available && type === 'reel' && (
                            <Button asChild type="button" variant="outline">
                                <Link
                                    href={
                                        platforms.youtube.billing_url ??
                                        '/billing/plans'
                                    }
                                >
                                    YouTube · Unlock with first package
                                </Link>
                            </Button>
                        )}
                    </div>
                </Field>

                {source === 'ai' ? (
                    <div className="grid gap-4 md:grid-cols-2">
                        <Field label="Image generator">
                            <select
                                className="h-10 w-full rounded-md border bg-background px-3"
                                value={generationOption}
                                onChange={(event) =>
                                    setGenerationOption(event.target.value)
                                }
                            >
                                {generationOptions.map((option) => (
                                    <option key={option.key} value={option.key}>
                                        {option.label} · {option.credits}{' '}
                                        credits per run
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Optional topic guidance">
                            <Textarea
                                value={guidance}
                                onChange={(event) =>
                                    setGuidance(event.target.value)
                                }
                                placeholder="Example: alternate product education, customer tips, and seasonal brand stories"
                            />
                        </Field>
                    </div>
                ) : (
                    <Field
                        label={
                            type === 'reel' ? 'MP4 or MOV Reel' : 'JPG image'
                        }
                    >
                        <p className="mb-2 text-sm font-medium">
                            Select from your Dhanode collection
                        </p>
                        <div className="mb-3 grid max-h-64 grid-cols-2 gap-2 overflow-y-auto sm:grid-cols-4">
                                {type === 'post' && libraryImages.map((image) => (
                                    <button
                                        type="button"
                                        key={image.id}
                                        className={cn(
                                            'overflow-hidden rounded-lg border-2 text-left',
                                            libraryImageId === image.id
                                                ? 'border-primary'
                                                : 'border-transparent',
                                        )}
                                        onClick={() => {
                                            setLibraryImageId(image.id);
                                            setMarketplacePurchaseId(null);
                                            setMedia(null);
                                        }}
                                    >
                                        <img
                                            className="aspect-square w-full object-cover"
                                            src={image.url}
                                            alt={image.name}
                                        />
                                        <span className="block truncate p-2 text-xs">
                                            {image.name}
                                        </span>
                                    </button>
                                ))}
                                {selectableMarketplaceMedia.map((asset) => (
                                    <button
                                        type="button"
                                        key={`marketplace-${asset.purchase_id}`}
                                        className={cn(
                                            'overflow-hidden rounded-lg border-2 text-left',
                                            marketplacePurchaseId === asset.purchase_id
                                                ? 'border-primary'
                                                : 'border-transparent',
                                        )}
                                        onClick={() => {
                                            setMarketplacePurchaseId(asset.purchase_id);
                                            setLibraryImageId(null);
                                            setMedia(null);
                                        }}
                                    >
                                        {asset.media_type === 'video' ? (
                                            <video className="aspect-square w-full object-cover" src={asset.url} />
                                        ) : (
                                            <img className="aspect-square w-full object-cover" src={asset.url} alt={asset.name} />
                                        )}
                                        <span className="block truncate p-2 text-xs">
                                            {asset.name} · Marketplace
                                        </span>
                                    </button>
                                ))}
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => fileRef.current?.click()}
                        >
                            <UploadCloud /> Choose file
                        </Button>
                        <input
                            ref={fileRef}
                            className="sr-only"
                            type="file"
                            accept={
                                type === 'reel'
                                    ? 'video/mp4,video/quicktime'
                                    : 'image/jpeg'
                            }
                            onChange={(event) => {
                                setMedia(event.target.files?.[0] ?? null);
                                setLibraryImageId(null);
                                setMarketplacePurchaseId(null);
                            }}
                        />
                        {media && (
                            <p className="mt-2 text-sm text-muted-foreground">
                                {media.name}
                            </p>
                        )}
                        {preview && !media && (
                            <p className="mt-2 text-sm text-muted-foreground">
                                Existing media will be retained unless replaced.
                            </p>
                        )}
                    </Field>
                )}

                <div className="grid gap-4 md:grid-cols-2">
                    {type === 'reel' && (
                        <Field label="Reel title">
                            <Input
                                value={title}
                                onChange={(event) =>
                                    setTitle(event.target.value)
                                }
                                maxLength={100}
                            />
                        </Field>
                    )}
                    {source === 'uploaded' && (
                        <Field label="Caption">
                            <Textarea
                                value={caption}
                                onChange={(event) =>
                                    setCaption(event.target.value)
                                }
                                maxLength={2200}
                            />
                        </Field>
                    )}
                </div>

                <div className="grid gap-4 md:grid-cols-3">
                    <Field label="Frequency">
                        <select
                            className="h-10 w-full rounded-md border bg-background px-3"
                            value={frequency}
                            onChange={(event) =>
                                setFrequency(
                                    event.target.value as typeof frequency,
                                )
                            }
                        >
                            <option value="once">Once</option>
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                        </select>
                    </Field>
                    <Field label="Time">
                        <Input
                            type="time"
                            value={time}
                            onChange={(event) => setTime(event.target.value)}
                        />
                    </Field>
                    <Field label="Timezone">
                        <Input
                            value={timezone}
                            onChange={(event) =>
                                setTimezone(event.target.value)
                            }
                            placeholder="Asia/Kolkata"
                        />
                    </Field>
                    <Field label="Start date">
                        <Input
                            type="date"
                            value={startDate}
                            onChange={(event) =>
                                setStartDate(event.target.value)
                            }
                        />
                    </Field>
                    <Field label="Optional end date">
                        <Input
                            type="date"
                            value={endDate}
                            onChange={(event) => setEndDate(event.target.value)}
                        />
                    </Field>
                </div>
                {frequency === 'weekly' && (
                    <Field label="Weekdays">
                        <div className="flex flex-wrap gap-2">
                            {weekdayNames.map((name, day) => (
                                <Choice
                                    key={name}
                                    active={weekdays.includes(day)}
                                    onClick={() =>
                                        setWeekdays((current) =>
                                            current.includes(day)
                                                ? current.filter(
                                                      (item) => item !== day,
                                                  )
                                                : [...current, day],
                                        )
                                    }
                                >
                                    {name.slice(0, 3)}
                                </Choice>
                            ))}
                        </div>
                    </Field>
                )}
                {suggestedTime && (
                    <div className="flex items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm dark:bg-amber-950/20">
                        <span>
                            That minute is occupied. The next available time is{' '}
                            {suggestedTime}.
                        </span>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => {
                                setTime(suggestedTime);
                                setSuggestedTime(null);
                            }}
                        >
                            Use suggested time
                        </Button>
                    </div>
                )}
                <div className="flex gap-2">
                    <Button type="button" disabled={busy} onClick={save}>
                        {busy ? (
                            <LoaderCircle className="animate-spin" />
                        ) : (
                            <CalendarClock />
                        )}
                        {editing ? 'Save changes' : 'Create schedule'}
                    </Button>
                    <Button asChild variant="outline">
                        <Link href="/marketing/social-posts/schedules">
                            Cancel
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

function ScheduleList({ schedules }: { schedules: Schedule[] }) {
    async function status(schedule: Schedule, next: 'active' | 'paused') {
        try {
            const response = await apiFetch<{ message: string }>(
                `/api/social-post-schedules/${schedule.id}`,
                { method: 'PATCH', body: JSON.stringify({ status: next }) },
            );
            toast.success(response.message);
            router.reload();
        } catch (error) {
            toast.error((error as Error).message);
        }
    }

    async function remove(schedule: Schedule) {
        if (
            !window.confirm(
                'Delete this schedule? Its run history will be kept.',
            )
        ) {
            return;
        }

        try {
            const response = await apiFetch<{ message: string }>(
                `/api/social-post-schedules/${schedule.id}`,
                { method: 'DELETE' },
            );
            toast.success(response.message);
            router.reload();
        } catch (error) {
            toast.error((error as Error).message);
        }
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Schedules</CardTitle>
                <CardDescription>
                    {schedules.length} active or paused schedules. There is no
                    schedule-count limit.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-3">
                {schedules.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-8 text-center text-muted-foreground">
                        No schedules yet.
                    </p>
                ) : (
                    schedules.map((schedule) => (
                        <div
                            key={schedule.id}
                            className="flex flex-wrap items-center gap-3 rounded-xl border p-4"
                        >
                            <span className="rounded-lg bg-muted p-2">
                                {schedule.content_source === 'ai' ? (
                                    <Sparkles />
                                ) : (
                                    <ImageIcon />
                                )}
                            </span>
                            <div className="min-w-56 flex-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    <strong>
                                        {schedule.content_source === 'ai'
                                            ? 'AI image post'
                                            : schedule.type === 'reel'
                                              ? 'Reel'
                                              : 'Image post'}
                                    </strong>
                                    <Badge
                                        variant={
                                            schedule.status === 'active'
                                                ? 'default'
                                                : 'secondary'
                                        }
                                    >
                                        {schedule.status}
                                    </Badge>
                                    {schedule.platforms.map((platform) => (
                                        <Badge key={platform} variant="outline">
                                            {platformNames[platform]}
                                        </Badge>
                                    ))}
                                </div>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {schedule.frequency} ·{' '}
                                    {schedule.scheduled_time.slice(0, 5)} ·{' '}
                                    {schedule.timezone} · Next:{' '}
                                    {schedule.next_run_at
                                        ? new Date(
                                              schedule.next_run_at,
                                          ).toLocaleString()
                                        : 'none'}{' '}
                                    · Runs: {schedule.run_count}
                                </p>
                                {schedule.last_error && (
                                    <p className="mt-1 text-sm text-red-600">
                                        {schedule.last_error}
                                    </p>
                                )}
                            </div>
                            <Button asChild size="sm" variant="outline">
                                <Link
                                    href={`/marketing/social-posts/schedules/${schedule.id}/edit`}
                                >
                                    <Pencil /> Edit
                                </Link>
                            </Button>
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    status(
                                        schedule,
                                        schedule.status === 'active'
                                            ? 'paused'
                                            : 'active',
                                    )
                                }
                            >
                                {schedule.status === 'active' ? (
                                    <>
                                        <Pause /> Pause
                                    </>
                                ) : (
                                    <>
                                        <Play /> Resume
                                    </>
                                )}
                            </Button>
                            <Button
                                size="sm"
                                variant="destructive"
                                onClick={() => remove(schedule)}
                            >
                                <Trash2 /> Delete
                            </Button>
                        </div>
                    ))
                )}
            </CardContent>
        </Card>
    );
}

function Field({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="space-y-1.5">
            <Label>{label}</Label>
            {children}
        </div>
    );
}
function Choice({
    active,
    onClick,
    children,
}: {
    active: boolean;
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <Button
            type="button"
            variant={active ? 'default' : 'outline'}
            onClick={onClick}
        >
            {children}
        </Button>
    );
}
