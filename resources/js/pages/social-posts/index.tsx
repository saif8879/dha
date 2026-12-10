import { Head, Link, router } from '@inertiajs/react';
import {
    AlertCircle,
    CalendarClock,
    CheckCircle2,
    Facebook,
    Film,
    History,
    Image as ImageIcon,
    Images,
    Instagram,
    Linkedin,
    ListFilter,
    LoaderCircle,
    Send,
    Twitter,
    UploadCloud,
    Youtube,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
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

type ContentType = 'post' | 'reel';
type Platform = 'instagram' | 'facebook' | 'youtube';

type Props = {
    platforms: Record<
        Platform,
        {
            connected: boolean;
            account_name: string | null;
            app_configured: boolean;
            connect_url: string;
            disconnect_url: string;
            available: boolean;
            requires_package: boolean;
            access_message: string | null;
            billing_url: string | null;
        }
    >;
    mediaUrl: string;
    featureAccess?: {
        facebookAdAutomation: boolean;
        fallback: string;
    };
    libraryImages: {
        id: number;
        name: string;
        url: string;
        source: 'uploaded' | 'generated';
        created_at: string;
    }[];
    marketplaceMedia: {
        id: number;
        purchase_id: number;
        name: string;
        url: string;
        media_type: 'image' | 'video';
        source: 'marketplace';
    }[];
    preselectedMarketplacePurchaseId: number | null;
    history: SocialPostHistory[];
    liveStatus: {
        activeSchedules: number;
        pausedSchedules: number;
        latestPostStatus: string;
        latestPostAt: string | null;
        leadStatusCounts: Record<string, number>;
    };
    filterOptions: {
        postStatuses: string[];
        leadStatuses: string[];
    };
};

type SocialPostHistory = {
    id: number;
    schedule_id: number | null;
    type: ContentType;
    title: string | null;
    caption: string;
    source: 'manual' | 'scheduled';
    aggregate_status: string;
    results: PublishResult[];
    lead_status_snapshot: Record<string, number>;
    attempted_at: string | null;
    completed_at: string | null;
    error_message: string | null;
    media_url: string;
};

type PublishResult = {
    platform: Platform;
    status: 'published' | 'failed';
    message: string;
    external_id: string | null;
    url: string | null;
};

type PublishResponse = {
    message: string;
    results: PublishResult[];
};

const platformDetails = {
    instagram: {
        label: 'Instagram',
        icon: Instagram,
        color: 'text-fuchsia-600',
        surface: 'bg-fuchsia-50 dark:bg-fuchsia-950/30',
    },
    facebook: {
        label: 'Facebook',
        icon: Facebook,
        color: 'text-blue-600',
        surface: 'bg-blue-50 dark:bg-blue-950/30',
    },
    youtube: {
        label: 'YouTube',
        icon: Youtube,
        color: 'text-red-600',
        surface: 'bg-red-50 dark:bg-red-950/30',
    },
} satisfies Record<
    Platform,
    {
        label: string;
        icon: typeof Instagram;
        color: string;
        surface: string;
    }
>;

export default function SocialPostsPage({
    platforms,
    mediaUrl,
    featureAccess,
    libraryImages,
    marketplaceMedia,
    preselectedMarketplacePurchaseId,
    history,
    liveStatus,
    filterOptions,
}: Props) {
    const preselectedMarketplace = marketplaceMedia.find(
        (asset) => asset.purchase_id === preselectedMarketplacePurchaseId,
    );
    const [type, setType] = useState<ContentType>(
        preselectedMarketplace?.media_type === 'video' ? 'reel' : 'post',
    );
    const [title, setTitle] = useState('');
    const [caption, setCaption] = useState('');
    const [media, setMedia] = useState<File | null>(null);
    const [libraryImageId, setLibraryImageId] = useState<number | null>(null);
    const [marketplacePurchaseId, setMarketplacePurchaseId] = useState<
        number | null
    >(preselectedMarketplacePurchaseId);
    const [showLibrary, setShowLibrary] = useState(
        preselectedMarketplacePurchaseId !== null,
    );
    const [busy, setBusy] = useState(false);
    const [results, setResults] = useState<PublishResult[]>([]);
    const [historyPostStatus, setHistoryPostStatus] = useState('');
    const [historyLeadStatus, setHistoryLeadStatus] = useState('');
    const [historySource, setHistorySource] = useState('');
    const [historyFrom, setHistoryFrom] = useState('');
    const [historyTo, setHistoryTo] = useState('');
    const fileInputRef = useRef<HTMLInputElement>(null);

    const targets: Platform[] =
        type === 'reel'
            ? [
                  'instagram',
                  'facebook',
                  ...(platforms.youtube.available
                      ? (['youtube'] as Platform[])
                      : []),
              ]
            : ['instagram', 'facebook'];
    const visibleDestinations: Platform[] =
        type === 'reel'
            ? ['instagram', 'facebook', 'youtube']
            : ['instagram', 'facebook'];
    const selectableMarketplaceMedia = marketplaceMedia.filter((asset) =>
        type === 'reel'
            ? asset.media_type === 'video'
            : asset.media_type === 'image',
    );
    const previewUrl = useMemo(
        () =>
            media
                ? URL.createObjectURL(media)
                : (marketplaceMedia.find(
                      (asset) => asset.purchase_id === marketplacePurchaseId,
                  )?.url ??
                  libraryImages.find((image) => image.id === libraryImageId)
                      ?.url ??
                  null),
        [media, marketplacePurchaseId, marketplaceMedia, libraryImageId, libraryImages],
    );
    const publicMediaReady =
        /^https:\/\//.test(mediaUrl) &&
        !/(localhost|127\.0\.0\.1)/i.test(mediaUrl);
    const filteredHistory = history.filter((item) => {
        if (historyPostStatus && item.aggregate_status !== historyPostStatus) {
            return false;
        }

        if (historySource && item.source !== historySource) {
            return false;
        }

        if (
            historyLeadStatus &&
            !(item.lead_status_snapshot?.[historyLeadStatus] > 0)
        ) {
            return false;
        }

        const attemptedDate = item.attempted_at
            ? item.attempted_at.slice(0, 10)
            : '';

        if (historyFrom && attemptedDate < historyFrom) {
            return false;
        }

        if (historyTo && attemptedDate > historyTo) {
            return false;
        }

        return true;
    });

    useEffect(() => {
        return () => {
            if (media && previewUrl) {
                URL.revokeObjectURL(previewUrl);
            }
        };
    }, [media, previewUrl]);

    function changeType(nextType: ContentType) {
        setType(nextType);
        setMedia(null);
        setLibraryImageId(null);
        setMarketplacePurchaseId(null);
        setShowLibrary(false);
        setResults([]);

        if (fileInputRef.current) {
            fileInputRef.current.value = '';
        }
    }

    async function publish() {
        if (
            (!media && !libraryImageId && !marketplacePurchaseId) ||
            !caption.trim() ||
            (type === 'reel' && !title.trim())
        ) {
            toast.error(
                type === 'reel'
                    ? 'Add a title, caption, and video before publishing.'
                    : 'Add a caption and JPG image before publishing.',
            );

            return;
        }

        const form = new FormData();
        form.append('type', type);
        form.append('title', title.trim());
        form.append('caption', caption.trim());

        if (media) {
            form.append('media', media);
        } else if (libraryImageId) {
            form.append('library_image_id', String(libraryImageId));
        } else if (marketplacePurchaseId) {
            form.append(
                'marketplace_purchase_id',
                String(marketplacePurchaseId),
            );
        }

        setBusy(true);
        setResults([]);

        try {
            const response = await apiFetch<PublishResponse>(
                '/api/social-posts',
                {
                    method: 'POST',
                    body: form,
                },
            );
            setResults(response.results);

            const published = response.results.filter(
                (result) => result.status === 'published',
            ).length;

            if (published === response.results.length) {
                toast.success(response.message);
            } else if (published > 0) {
                toast.warning(
                    `Published on ${published} of ${response.results.length} platforms.`,
                );
            } else {
                toast.error('No platform accepted the post.');
            }
        } catch (error) {
            toast.error(readError(error));
        } finally {
            setBusy(false);
        }
    }

    return (
        <>
            <Head title="Social Posts" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title="Social Posts"
                        description="Create once and publish to your connected social channels."
                    />
                    <Button asChild>
                        <Link href="/marketing/social-posts/schedules">
                            <CalendarClock /> Schedule post
                        </Link>
                    </Button>
                </div>

                <Card className="border-blue-100 bg-blue-50/70 dark:border-blue-900 dark:bg-blue-950/20">
                    <CardContent className="flex flex-col gap-3 p-4 text-sm sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p className="font-semibold text-blue-900 dark:text-blue-100">
                                Facebook ad automation:{' '}
                                {featureAccess?.facebookAdAutomation
                                    ? 'Approved in this package'
                                    : 'Not approved in this package'}
                            </p>
                            <p className="text-blue-800/80 dark:text-blue-200/80">
                                {featureAccess?.fallback ??
                                    'Manual posting and normal lead pull stay available.'}
                            </p>
                        </div>
                        <Badge
                            variant={
                                featureAccess?.facebookAdAutomation
                                    ? 'default'
                                    : 'secondary'
                            }
                        >
                            {featureAccess?.facebookAdAutomation
                                ? 'Auto ads allowed'
                                : 'Manual mode'}
                        </Badge>
                    </CardContent>
                </Card>

                <div className="grid gap-4 md:grid-cols-4">
                    <StatusTile
                        label="Active schedules"
                        value={String(liveStatus.activeSchedules)}
                        tone="emerald"
                    />
                    <StatusTile
                        label="Paused schedules"
                        value={String(liveStatus.pausedSchedules)}
                        tone="amber"
                    />
                    <StatusTile
                        label="Latest post"
                        value={statusLabel(liveStatus.latestPostStatus)}
                        tone="blue"
                    />
                    <StatusTile
                        label="Latest run"
                        value={
                            liveStatus.latestPostAt
                                ? formatDateTime(liveStatus.latestPostAt)
                                : 'No history'
                        }
                        tone="slate"
                    />
                </div>

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
                    <Card className="overflow-hidden">
                        <CardHeader className="border-b bg-slate-50/60 dark:bg-slate-900/30">
                            <CardTitle>Create a new post</CardTitle>
                            <CardDescription>
                                Choose the content format. The correct platforms
                                are selected automatically.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-6 pt-6">
                            <div className="grid gap-3 sm:grid-cols-2">
                                <FormatButton
                                    active={type === 'post'}
                                    icon={ImageIcon}
                                    title="Image post"
                                    description="Instagram + Facebook"
                                    onClick={() => changeType('post')}
                                />
                                <FormatButton
                                    active={type === 'reel'}
                                    icon={Film}
                                    title="Video / reel"
                                    description={
                                        platforms.youtube.available
                                            ? 'Instagram + Facebook + YouTube'
                                            : 'Instagram + Facebook · YouTube unlocks with first package'
                                    }
                                    onClick={() => changeType('reel')}
                                />
                            </div>

                            {type === 'reel' && (
                                <div className="space-y-2">
                                    <Label htmlFor="social-title">
                                        Video title
                                    </Label>
                                    <Input
                                        id="social-title"
                                        value={title}
                                        onChange={(event) =>
                                            setTitle(event.target.value)
                                        }
                                        maxLength={100}
                                        placeholder="Title shown on YouTube"
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        {title.length}/100 characters
                                    </p>
                                </div>
                            )}

                            <div className="space-y-2">
                                <div className="flex items-center justify-between gap-4">
                                    <Label htmlFor="social-caption">
                                        Caption
                                    </Label>
                                    <span className="text-xs text-muted-foreground">
                                        {caption.length}/2,200
                                    </span>
                                </div>
                                <Textarea
                                    id="social-caption"
                                    value={caption}
                                    onChange={(event) =>
                                        setCaption(event.target.value)
                                    }
                                    maxLength={2200}
                                    rows={7}
                                    placeholder="Write your caption, hashtags, and call to action..."
                                    className="resize-y"
                                />
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="social-media">
                                    {type === 'reel'
                                        ? 'Video file'
                                        : 'Image file'}
                                </Label>
                                <div className="flex flex-wrap gap-2">
                                        <Button
                                            type="button"
                                            variant={
                                                showLibrary
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            onClick={() => setShowLibrary(true)}
                                        >
                                            <Images /> Dhanode collection
                                        </Button>
                                        <Button
                                            type="button"
                                            variant={
                                                showLibrary
                                                    ? 'outline'
                                                    : 'default'
                                            }
                                            onClick={() => {
                                                setShowLibrary(false);
                                                setLibraryImageId(null);
                                                setMarketplacePurchaseId(null);
                                                fileInputRef.current?.click();
                                            }}
                                        >
                                            <UploadCloud /> Upload new
                                        </Button>
                                </div>
                                {showLibrary && (
                                    <div className="rounded-xl border p-3">
                                        {(type === 'reel' || libraryImages.length === 0) && selectableMarketplaceMedia.length === 0 ? (
                                            <div className="py-6 text-center text-sm text-muted-foreground">
                                                Your Dhanode collection is
                                                empty for this post type. Add category-matched media in the Library first.
                                            </div>
                                        ) : (
                                            <div className="grid max-h-80 grid-cols-2 gap-3 overflow-y-auto sm:grid-cols-3">
                                                {type === 'post' && libraryImages.map((image) => (
                                                    <button
                                                        key={image.id}
                                                        type="button"
                                                        className={cn(
                                                            'overflow-hidden rounded-lg border-2 text-left transition',
                                                            libraryImageId ===
                                                                image.id
                                                                ? 'border-primary ring-2 ring-primary/20'
                                                                : 'border-transparent hover:border-slate-300',
                                                        )}
                                                        onClick={() => {
                                                            setLibraryImageId(
                                                                image.id,
                                                            );
                                                            setMarketplacePurchaseId(null);
                                                            setMedia(null);
                                                            setResults([]);

                                                            if (
                                                                fileInputRef.current
                                                            ) {
                                                                fileInputRef.current.value =
                                                                    '';
                                                            }
                                                        }}
                                                    >
                                                        <img
                                                            src={image.url}
                                                            alt={image.name}
                                                            className="aspect-square w-full object-cover"
                                                        />
                                                        <span className="block truncate px-2 py-1.5 text-xs font-medium">
                                                            {image.name}
                                                        </span>
                                                    </button>
                                                ))}
                                                {selectableMarketplaceMedia.map((asset) => (
                                                    <button
                                                        key={`marketplace-${asset.purchase_id}`}
                                                        type="button"
                                                        className={cn(
                                                            'overflow-hidden rounded-lg border-2 text-left transition',
                                                            marketplacePurchaseId === asset.purchase_id
                                                                ? 'border-primary ring-2 ring-primary/20'
                                                                : 'border-transparent hover:border-slate-300',
                                                        )}
                                                        onClick={() => {
                                                            setMarketplacePurchaseId(asset.purchase_id);
                                                            setLibraryImageId(null);
                                                            setMedia(null);
                                                            setResults([]);

                                                            if (fileInputRef.current) {
                                                                fileInputRef.current.value = '';
                                                            }
                                                        }}
                                                    >
                                                        {asset.media_type === 'video' ? (
                                                            <video src={asset.url} className="aspect-square w-full object-cover" />
                                                        ) : (
                                                            <img src={asset.url} alt={asset.name} className="aspect-square w-full object-cover" />
                                                        )}
                                                        <span className="block truncate px-2 py-1.5 text-xs font-medium">
                                                            {asset.name} · Marketplace
                                                        </span>
                                                    </button>
                                                ))}
                                            </div>
                                        )}
                                    </div>
                                )}
                                <label
                                    htmlFor="social-media"
                                    className={cn(
                                        'min-h-48 cursor-pointer flex-col items-center justify-center overflow-hidden rounded-xl border-2 border-dashed transition',
                                        showLibrary
                                            ? 'hidden'
                                            : 'flex',
                                        media
                                            ? 'border-primary/40 bg-slate-950'
                                            : 'border-slate-300 bg-slate-50/70 hover:border-primary/50 hover:bg-primary/5 dark:border-slate-700 dark:bg-slate-900/40',
                                    )}
                                >
                                    {previewUrl ? (
                                        type === 'reel' ? (
                                            <video
                                                src={previewUrl}
                                                controls
                                                className="max-h-80 w-full object-contain"
                                            />
                                        ) : (
                                            <img
                                                src={previewUrl}
                                                alt="Selected post preview"
                                                className="max-h-80 w-full object-contain"
                                            />
                                        )
                                    ) : (
                                        <>
                                            <UploadCloud className="mb-3 h-9 w-9 text-slate-400" />
                                            <span className="font-medium">
                                                Choose{' '}
                                                {type === 'reel'
                                                    ? 'an MP4 or MOV video'
                                                    : 'a JPG image'}
                                            </span>
                                            <span className="mt-1 text-xs text-muted-foreground">
                                                Maximum file size: 100 MB
                                            </span>
                                        </>
                                    )}
                                </label>
                                <input
                                    ref={fileInputRef}
                                    id="social-media"
                                    type="file"
                                    className="sr-only"
                                    accept={
                                        type === 'reel'
                                            ? 'video/mp4,video/quicktime'
                                            : 'image/jpeg'
                                    }
                                    onChange={(event) => {
                                        setMedia(
                                            event.target.files?.[0] ?? null,
                                        );
                                        setLibraryImageId(null);
                                        setMarketplacePurchaseId(null);
                                        setResults([]);
                                    }}
                                />
                                {media && (
                                    <p className="text-xs text-muted-foreground">
                                        {media.name} ·{' '}
                                        {(media.size / 1024 / 1024).toFixed(1)}{' '}
                                        MB
                                    </p>
                                )}
                                {libraryImageId && (
                                    <p className="text-xs text-muted-foreground">
                                        Selected from Image Library
                                    </p>
                                )}
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-slate-50/60 p-4 dark:bg-slate-900/30">
                                <div>
                                    <div className="flex items-center gap-2 font-semibold">
                                        <CalendarClock className="h-4 w-4" />{' '}
                                        Automatic schedules
                                    </div>
                                    <p className="text-xs text-muted-foreground">
                                        Manage daily, weekly, one-time, Reel,
                                        and fresh AI image schedules on the
                                        dedicated page.
                                    </p>
                                </div>
                                <Button asChild variant="outline">
                                    <Link href="/marketing/social-posts/schedules/create">
                                        Create schedule
                                    </Link>
                                </Button>
                            </div>

                            <Button
                                size="lg"
                                className="w-full sm:w-auto"
                                disabled={busy}
                                onClick={publish}
                            >
                                {busy ? (
                                    <LoaderCircle className="animate-spin" />
                                ) : (
                                    <Send />
                                )}
                                {busy
                                    ? 'Publishing to all platforms...'
                                    : `Publish to ${targets.length} platforms`}
                            </Button>
                        </CardContent>
                    </Card>

                    <div className="space-y-6">
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Publishing destinations
                                </CardTitle>
                                <CardDescription>
                                    Connect your accounts once, then approve
                                    publishing on each platform.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {visibleDestinations.map((platform) => (
                                    <PlatformRow
                                        key={platform}
                                        platform={platform}
                                        connection={platforms[platform]}
                                    />
                                ))}
                                <ComingSoonPlatformRow
                                    label="LinkedIn"
                                    icon={Linkedin}
                                    color="text-sky-700"
                                    surface="bg-sky-50 dark:bg-sky-950/30"
                                />
                                <ComingSoonPlatformRow
                                    label="Twitter / X"
                                    icon={Twitter}
                                    color="text-slate-900 dark:text-slate-100"
                                    surface="bg-slate-100 dark:bg-slate-800"
                                />
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <CalendarClock className="h-4 w-4" />{' '}
                                    Schedule summary
                                </CardTitle>
                                <CardDescription>
                                    Manage schedules, run errors, editing, and
                                    pause/resume on the scheduler page.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="flex flex-wrap items-center justify-between gap-3">
                                <p className="text-sm text-muted-foreground">
                                    {liveStatus.activeSchedules} active and{' '}
                                    {liveStatus.pausedSchedules} paused
                                    schedules.
                                </p>
                                <Button asChild variant="outline">
                                    <Link href="/marketing/social-posts/schedules">
                                        Manage schedules
                                    </Link>
                                </Button>
                            </CardContent>
                        </Card>

                        {!publicMediaReady && (
                            <Card className="border-amber-300 bg-amber-50/60 dark:border-amber-900 dark:bg-amber-950/20">
                                <CardContent className="flex gap-3 pt-6 text-sm">
                                    <AlertCircle className="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                                    <p>
                                        Set APP_URL to a public HTTPS address
                                        and run{' '}
                                        <code>php artisan storage:link</code>.
                                        Meta must be able to download the
                                        uploaded media.
                                    </p>
                                </CardContent>
                            </Card>
                        )}

                        {results.length > 0 && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Publish results
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-3">
                                    {results.map((result) => (
                                        <ResultRow
                                            key={result.platform}
                                            result={result}
                                        />
                                    ))}
                                </CardContent>
                            </Card>
                        )}
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <History className="h-5 w-5" /> Posting history and
                            filters
                        </CardTitle>
                        <CardDescription>
                            Manual and scheduled post history appears here, with
                            filters for post status, lead status, and date.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="grid gap-3 md:grid-cols-5">
                            <select
                                className="h-10 rounded-md border bg-background px-3 text-sm"
                                value={historyPostStatus}
                                onChange={(event) =>
                                    setHistoryPostStatus(event.target.value)
                                }
                            >
                                <option value="">All post statuses</option>
                                {filterOptions.postStatuses.map((status) => (
                                    <option key={status} value={status}>
                                        {statusLabel(status)}
                                    </option>
                                ))}
                            </select>
                            <select
                                className="h-10 rounded-md border bg-background px-3 text-sm"
                                value={historyLeadStatus}
                                onChange={(event) =>
                                    setHistoryLeadStatus(event.target.value)
                                }
                            >
                                <option value="">All lead statuses</option>
                                {filterOptions.leadStatuses.map((status) => (
                                    <option key={status} value={status}>
                                        {statusLabel(status)}
                                    </option>
                                ))}
                            </select>
                            <select
                                className="h-10 rounded-md border bg-background px-3 text-sm"
                                value={historySource}
                                onChange={(event) =>
                                    setHistorySource(event.target.value)
                                }
                            >
                                <option value="">Manual + scheduled</option>
                                <option value="manual">Manual posts</option>
                                <option value="scheduled">
                                    Auto scheduled
                                </option>
                            </select>
                            <Input
                                type="date"
                                value={historyFrom}
                                onChange={(event) =>
                                    setHistoryFrom(event.target.value)
                                }
                            />
                            <Input
                                type="date"
                                value={historyTo}
                                onChange={(event) =>
                                    setHistoryTo(event.target.value)
                                }
                            />
                        </div>
                        {filteredHistory.length === 0 ? (
                            <div className="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                                <ListFilter className="mx-auto mb-2 h-5 w-5" />{' '}
                                No history matches the selected filters.
                            </div>
                        ) : (
                            <div className="space-y-3">
                                {filteredHistory.map((item) => (
                                    <HistoryRow key={item.id} item={item} />
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function StatusTile({
    label,
    value,
    tone,
}: {
    label: string;
    value: string;
    tone: 'emerald' | 'amber' | 'blue' | 'slate';
}) {
    const tones = {
        emerald:
            'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/20 dark:text-emerald-100',
        amber: 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950/20 dark:text-amber-100',
        blue: 'border-blue-200 bg-blue-50 text-blue-900 dark:border-blue-900 dark:bg-blue-950/20 dark:text-blue-100',
        slate: 'border-slate-200 bg-slate-50 text-slate-900 dark:border-slate-800 dark:bg-slate-900/30 dark:text-slate-100',
    };

    return (
        <Card className={tones[tone]}>
            <CardContent className="p-4">
                <p className="text-xs font-medium tracking-wide uppercase opacity-70">
                    {label}
                </p>
                <p className="mt-1 text-lg font-semibold">{value}</p>
            </CardContent>
        </Card>
    );
}

function HistoryRow({ item }: { item: SocialPostHistory }) {
    return (
        <div className="grid gap-3 rounded-xl border p-3 text-sm md:grid-cols-[72px_minmax(0,1fr)_180px]">
            <img
                src={item.media_url}
                alt="Post media"
                className="h-16 w-16 rounded-lg object-cover"
            />
            <div className="min-w-0">
                <div className="flex flex-wrap items-center gap-2">
                    <Badge
                        variant={
                            item.aggregate_status === 'published'
                                ? 'default'
                                : item.aggregate_status === 'failed'
                                  ? 'destructive'
                                  : 'secondary'
                        }
                    >
                        {statusLabel(item.aggregate_status)}
                    </Badge>
                    <Badge variant="outline">
                        {item.source === 'scheduled'
                            ? 'Auto scheduled'
                            : 'Manual'}
                    </Badge>
                    <span className="text-xs text-muted-foreground">
                        {item.attempted_at
                            ? formatDateTime(item.attempted_at)
                            : 'No date'}
                    </span>
                </div>
                <p className="mt-2 line-clamp-2 font-medium">
                    {item.title || item.caption}
                </p>
                <p className="mt-1 text-xs text-muted-foreground">
                    Lead snapshot:{' '}
                    {Object.keys(item.lead_status_snapshot ?? {}).length
                        ? Object.entries(item.lead_status_snapshot)
                              .map(
                                  ([status, count]) =>
                                      `${statusLabel(status)} ${count}`,
                              )
                              .join(', ')
                        : 'No leads matched'}
                </p>
                {item.error_message && (
                    <p className="mt-1 text-xs text-red-600">
                        {item.error_message}
                    </p>
                )}
            </div>
            <div className="space-y-1">
                {item.results.map((result) => (
                    <ResultRow
                        key={`${item.id}-${result.platform}`}
                        result={result}
                    />
                ))}
            </div>
        </div>
    );
}

function statusLabel(status: string) {
    return status
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

function formatDateTime(value: string) {
    return new Intl.DateTimeFormat('en-IN', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

function FormatButton({
    active,
    icon: Icon,
    title,
    description,
    onClick,
}: {
    active: boolean;
    icon: typeof ImageIcon;
    title: string;
    description: string;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            className={cn(
                'flex items-center gap-4 rounded-xl border p-4 text-left transition',
                active
                    ? 'border-primary bg-primary/5 ring-2 ring-primary/15'
                    : 'border-slate-200 hover:border-slate-300 dark:border-slate-800',
            )}
        >
            <span
                className={cn(
                    'rounded-lg p-2.5',
                    active
                        ? 'bg-primary text-primary-foreground'
                        : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                )}
            >
                <Icon className="h-5 w-5" />
            </span>
            <span>
                <span className="block font-medium">{title}</span>
                <span className="text-xs text-muted-foreground">
                    {description}
                </span>
            </span>
        </button>
    );
}

function PlatformRow({
    platform,
    connection,
}: {
    platform: Platform;
    connection: Props['platforms'][Platform];
}) {
    const details = platformDetails[platform];
    const Icon = details.icon;

    return (
        <div className="rounded-xl border p-3">
            <div className="flex items-center gap-3">
                <span
                    className={cn('shrink-0 rounded-lg p-2', details.surface)}
                >
                    <Icon className={cn('h-5 w-5', details.color)} />
                </span>
                <span className="min-w-0 flex-1">
                    <span className="block font-medium">{details.label}</span>
                    <span className="block truncate text-xs text-muted-foreground">
                        {!connection.available
                            ? connection.access_message
                            : connection.connected
                              ? connection.account_name
                              : connection.app_configured
                                ? 'Not connected'
                                : 'Connection unavailable'}
                    </span>
                </span>
                {!connection.available && connection.billing_url ? (
                    <Button asChild type="button" size="sm" variant="outline">
                        <Link href={connection.billing_url}>Unlock</Link>
                    </Button>
                ) : !connection.connected ? (
                    <Button
                        type="button"
                        size="sm"
                        className="shrink-0"
                        disabled={!connection.app_configured}
                        onClick={() =>
                            window.location.assign(connection.connect_url)
                        }
                    >
                        Connect
                    </Button>
                ) : null}
            </div>
            {connection.connected ? (
                <div className="mt-3 flex items-center justify-end gap-2 border-t pt-3">
                    <Badge
                        variant={connection.available ? 'default' : 'secondary'}
                    >
                        {connection.available
                            ? 'Connected'
                            : 'Package required'}
                    </Badge>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={() =>
                            router.delete(connection.disconnect_url, {
                                preserveScroll: true,
                            })
                        }
                    >
                        Disconnect
                    </Button>
                </div>
            ) : null}
        </div>
    );
}

function ComingSoonPlatformRow({
    label,
    icon: Icon,
    color,
    surface,
}: {
    label: string;
    icon: typeof Instagram;
    color: string;
    surface: string;
}) {
    return (
        <button
            type="button"
            className="flex w-full items-center gap-3 rounded-xl border p-3 text-left transition hover:border-primary/40 hover:bg-muted/40"
            onClick={() => toast.info(`${label} publishing is coming soon.`)}
        >
            <span className={cn('rounded-lg p-2', surface)}>
                <Icon className={cn('h-5 w-5', color)} />
            </span>
            <span className="min-w-0 flex-1">
                <span className="block font-medium">{label}</span>
                <span className="block text-xs text-muted-foreground">
                    Click to view availability
                </span>
            </span>
            <Badge variant="secondary">Coming Soon</Badge>
        </button>
    );
}

function ResultRow({ result }: { result: PublishResult }) {
    const details = platformDetails[result.platform];
    const Icon = details.icon;
    const success = result.status === 'published';

    return (
        <div className="rounded-xl border p-3">
            <div className="flex items-center gap-3">
                <Icon className={cn('h-5 w-5', details.color)} />
                <span className="flex-1 font-medium">{details.label}</span>
                {success ? (
                    <CheckCircle2 className="h-5 w-5 text-emerald-600" />
                ) : (
                    <AlertCircle className="h-5 w-5 text-red-600" />
                )}
            </div>
            <p
                className={cn(
                    'mt-2 text-xs',
                    success ? 'text-muted-foreground' : 'text-red-600',
                )}
            >
                {result.message}
            </p>
            {result.url && (
                <a
                    href={result.url}
                    target="_blank"
                    rel="noreferrer"
                    className="mt-2 inline-block text-xs font-medium text-primary hover:underline"
                >
                    View published video
                </a>
            )}
        </div>
    );
}

function readError(error: unknown): string {
    if (!(error instanceof Error)) {
        return 'The social post could not be published.';
    }

    try {
        const payload = JSON.parse(error.message) as {
            message?: string;
            errors?: Record<string, string[]>;
        };
        const validationError = Object.values(payload.errors ?? {})[0]?.[0];

        return (
            validationError ??
            payload.message ??
            'The social post could not be published.'
        );
    } catch {
        return error.message || 'The social post could not be published.';
    }
}
