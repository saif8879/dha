import { Head, Link } from '@inertiajs/react';
import {
    CalendarClock,
    CheckCircle2,
    Download,
    Film,
    LoaderCircle,
    RefreshCw,
    Sparkles,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { apiFetch } from '@/lib/api';

type Provider = {
    key: string;
    label: string;
    model: string;
    enabled: boolean;
    configured: boolean;
    durations: number[];
    aspect_ratios: string[];
    resolutions: string[];
};
type VideoItem = {
    id: string;
    type: 'automated' | 'managed';
    provider: string | null;
    brief: string;
    duration_seconds: number | null;
    aspect_ratio: string | null;
    resolution: string | null;
    status: string;
    progress: number;
    download_url: string | null;
    credits_charged: number;
    revision_count: number;
    revision_notes: string | null;
    error_message: string | null;
    metadata: { eta_min_hours?: number; eta_max_hours?: number } | null;
    created_at: string;
};
type Props = {
    videos: VideoItem[];
    providers: Provider[];
    trainingComplete: boolean;
    credits: { balance: number; per_second: number };
    managed: { credits: number; eta_min_hours: number; eta_max_hours: number };
    referenceImages: Array<{ id: number; name: string; url: string }>;
};

const terminal = new Set([
    'completed',
    'delivered',
    'approved',
    'failed',
    'cancelled',
]);

export default function VideoGenerationPage({
    videos: initialVideos,
    providers,
    trainingComplete,
    credits,
    managed,
    referenceImages,
}: Props) {
    const first = providers.find((provider) => provider.enabled);
    const [videos, setVideos] = useState(initialVideos);
    const [balance, setBalance] = useState(credits.balance);
    const [mode, setMode] = useState<'automated' | 'managed'>('automated');
    const [providerKey, setProviderKey] = useState(first?.key ?? '');
    const selected = providers.find((provider) => provider.key === providerKey);
    const [duration, setDuration] = useState(first?.durations[0] ?? 8);
    const [ratio, setRatio] = useState(first?.aspect_ratios[0] ?? '16:9');
    const [resolution, setResolution] = useState(
        first?.resolutions[0] ?? '720p',
    );
    const [brief, setBrief] = useState('');
    const [referenceImageId, setReferenceImageId] = useState('none');
    const [voiceInstructions, setVoiceInstructions] = useState('');
    const [busy, setBusy] = useState(false);
    const [revision, setRevision] = useState<Record<string, string>>({});

    function chooseProvider(value: string) {
        const next = providers.find((provider) => provider.key === value);
        setProviderKey(value);
        setDuration(next?.durations[0] ?? 8);
        setRatio(next?.aspect_ratios[0] ?? '16:9');
        setResolution(next?.resolutions[0] ?? '720p');
    }

    async function submit(event: FormEvent) {
        event.preventDefault();
        setBusy(true);

        try {
            const path =
                mode === 'automated'
                    ? '/api/video-generations'
                    : '/api/video-generations/managed';
            const payload =
                mode === 'automated'
                    ? {
                          provider: providerKey,
                          brief,
                          duration_seconds: duration,
                          aspect_ratio: ratio,
                          resolution,
                          media_library_image_id:
                              referenceImageId === 'none'
                                  ? null
                                  : Number(referenceImageId),
                          voice_instructions: voiceInstructions,
                      }
                    : {
                          brief,
                          duration_seconds: duration,
                          aspect_ratio: ratio,
                      };
            const response = await apiFetch<{
                message: string;
                video: VideoItem;
                credits: { balance: number };
            }>(path, { method: 'POST', body: JSON.stringify(payload) });
            setVideos((current) => [response.video, ...current]);
            setBalance(response.credits.balance);
            setBrief('');
            toast.success(response.message);
        } catch (error) {
            toast.error(
                error instanceof Error
                    ? error.message
                    : 'Unable to submit video.',
            );
        } finally {
            setBusy(false);
        }
    }

    async function refresh(video: VideoItem) {
        try {
            const response = await apiFetch<{ video: VideoItem }>(
                `/api/video-generations/${video.id}`,
            );
            setVideos((current) =>
                current.map((item) =>
                    item.id === video.id ? response.video : item,
                ),
            );
        } catch (error) {
            toast.error(
                error instanceof Error ? error.message : 'Unable to refresh.',
            );
        }
    }

    async function action(video: VideoItem, type: 'approve' | 'revision') {
        try {
            const response = await apiFetch<{
                message: string;
                video: VideoItem;
            }>(`/api/video-generations/${video.id}/${type}`, {
                method: 'POST',
                body:
                    type === 'revision'
                        ? JSON.stringify({ notes: revision[video.id] ?? '' })
                        : undefined,
            });
            setVideos((current) =>
                current.map((item) =>
                    item.id === video.id ? response.video : item,
                ),
            );
            toast.success(response.message);
        } catch (error) {
            toast.error(
                error instanceof Error
                    ? error.message
                    : 'Unable to update video.',
            );
        }
    }

    return (
        <>
            <Head title="Video Studio" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="AI Video Studio"
                    description="Generate a video automatically, or send a detailed brief to our managed production team."
                />
                <div className="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
                    <Card>
                        <CardHeader>
                            <CardTitle>Create a video</CardTitle>
                            <CardDescription>
                                Balance: {balance} credits · automated videos
                                cost {credits.per_second} credits/second.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div className="mb-5 grid grid-cols-2 gap-2">
                                <Button
                                    type="button"
                                    variant={
                                        mode === 'automated'
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() => setMode('automated')}
                                >
                                    <Sparkles className="size-4" /> Automated
                                </Button>
                                <Button
                                    type="button"
                                    variant={
                                        mode === 'managed'
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() => setMode('managed')}
                                >
                                    <Users className="size-4" /> Expert managed
                                </Button>
                            </div>
                            <form onSubmit={submit} className="space-y-4">
                                {mode === 'automated' && (
                                    <div className="space-y-2">
                                        <Label>Provider</Label>
                                        <Select
                                            value={providerKey}
                                            onValueChange={chooseProvider}
                                        >
                                            <SelectTrigger>
                                                <SelectValue placeholder="Choose an enabled provider" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {providers.map((provider) => (
                                                    <SelectItem
                                                        key={provider.key}
                                                        value={provider.key}
                                                        disabled={
                                                            !provider.enabled
                                                        }
                                                    >
                                                        {provider.label}
                                                        {provider.enabled
                                                            ? ''
                                                            : ' — unavailable'}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                )}
                                <div className="grid grid-cols-3 gap-3">
                                    <div className="space-y-2">
                                        <Label>Duration</Label>
                                        <Select
                                            value={String(duration)}
                                            onValueChange={(value) =>
                                                setDuration(Number(value))
                                            }
                                        >
                                            <SelectTrigger>
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {(mode === 'automated'
                                                    ? (selected?.durations ??
                                                      [])
                                                    : [8, 10, 15, 30]
                                                ).map((value) => (
                                                    <SelectItem
                                                        key={value}
                                                        value={String(value)}
                                                    >
                                                        {value}s
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div className="space-y-2">
                                        <Label>Ratio</Label>
                                        <Select
                                            value={ratio}
                                            onValueChange={setRatio}
                                        >
                                            <SelectTrigger>
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {(mode === 'automated'
                                                    ? (selected?.aspect_ratios ??
                                                      [])
                                                    : ['16:9', '9:16', '1:1']
                                                ).map((value) => (
                                                    <SelectItem
                                                        key={value}
                                                        value={value}
                                                    >
                                                        {value}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    {mode === 'automated' && (
                                        <div className="space-y-2">
                                            <Label>Quality</Label>
                                            <Select
                                                value={resolution}
                                                onValueChange={setResolution}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {(
                                                        selected?.resolutions ??
                                                        []
                                                    ).map((value) => (
                                                        <SelectItem
                                                            key={value}
                                                            value={value}
                                                        >
                                                            {value}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                    )}
                                </div>
                                <div className="space-y-2">
                                    <Label>Creative brief</Label>
                                    <Textarea
                                        value={brief}
                                        onChange={(event) =>
                                            setBrief(event.target.value)
                                        }
                                        rows={7}
                                        placeholder="Describe the audience, goal, visuals, message and call to action…"
                                        required
                                    />
                                </div>
                                {mode === 'automated' && (
                                    <div className="grid gap-4 md:grid-cols-2">
                                        <div className="space-y-2">
                                            <Label>
                                                Reference image (optional)
                                            </Label>
                                            <Select
                                                value={referenceImageId}
                                                onValueChange={
                                                    setReferenceImageId
                                                }
                                            >
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="none">
                                                        No reference image
                                                    </SelectItem>
                                                    {referenceImages.map(
                                                        (image) => (
                                                            <SelectItem
                                                                key={image.id}
                                                                value={String(
                                                                    image.id,
                                                                )}
                                                            >
                                                                {image.name}
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                        <div className="space-y-2">
                                            <Label>
                                                Voice / audio instructions
                                                (optional)
                                            </Label>
                                            <Textarea
                                                value={voiceInstructions}
                                                onChange={(event) =>
                                                    setVoiceInstructions(
                                                        event.target.value,
                                                    )
                                                }
                                                rows={3}
                                                placeholder="Warm Hindi voice, light music, pronounce brand name clearly…"
                                            />
                                        </div>
                                    </div>
                                )}
                                {mode === 'automated' && !trainingComplete && (
                                    <p className="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                                        Complete AI training to 100% before
                                        automated generation.
                                    </p>
                                )}
                                {mode === 'managed' && (
                                    <p className="rounded-lg bg-blue-50 p-3 text-sm text-blue-800">
                                        {managed.credits} credits · estimated
                                        delivery {managed.eta_min_hours}–
                                        {managed.eta_max_hours} hours.
                                    </p>
                                )}
                                <Button
                                    className="w-full"
                                    disabled={
                                        busy ||
                                        (mode === 'automated' &&
                                            (!trainingComplete ||
                                                !selected?.enabled))
                                    }
                                >
                                    {busy && (
                                        <LoaderCircle className="size-4 animate-spin" />
                                    )}
                                    {mode === 'automated'
                                        ? `Generate for ${duration * credits.per_second} credits`
                                        : `Submit project for ${managed.credits} credits`}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                    <div className="space-y-4">
                        {videos.length === 0 && (
                            <Card>
                                <CardContent className="flex min-h-48 items-center justify-center text-muted-foreground">
                                    No video projects yet.
                                </CardContent>
                            </Card>
                        )}
                        {videos.map((video) => (
                            <Card key={video.id}>
                                <CardHeader className="pb-3">
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <CardTitle className="flex items-center gap-2 text-base">
                                                <Film className="size-5 text-violet-600" />
                                                {video.type === 'managed'
                                                    ? 'Managed project'
                                                    : `${video.provider} video`}
                                            </CardTitle>
                                            <CardDescription>
                                                {video.duration_seconds}s ·{' '}
                                                {video.aspect_ratio} ·{' '}
                                                {video.credits_charged} credits
                                            </CardDescription>
                                        </div>
                                        <Badge
                                            variant={
                                                video.status === 'failed'
                                                    ? 'destructive'
                                                    : 'secondary'
                                            }
                                        >
                                            {video.status.replaceAll('_', ' ')}
                                        </Badge>
                                    </div>
                                </CardHeader>
                                <CardContent className="space-y-3">
                                    <p className="text-sm text-muted-foreground">
                                        {video.brief}
                                    </p>
                                    {!terminal.has(video.status) && (
                                        <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                                            <div
                                                className="h-full bg-blue-600 transition-all"
                                                style={{
                                                    width: `${video.progress}%`,
                                                }}
                                            />
                                        </div>
                                    )}
                                    {video.error_message && (
                                        <p className="text-sm text-red-600">
                                            {video.error_message} Credits were
                                            refunded.
                                        </p>
                                    )}
                                    {video.download_url && (
                                        <video
                                            controls
                                            className="aspect-video w-full rounded-xl bg-black"
                                            src={video.download_url}
                                        />
                                    )}
                                    {video.type === 'managed' &&
                                        video.status === 'delivered' && (
                                            <Textarea
                                                value={revision[video.id] ?? ''}
                                                onChange={(event) =>
                                                    setRevision((current) => ({
                                                        ...current,
                                                        [video.id]:
                                                            event.target.value,
                                                    }))
                                                }
                                                placeholder="Revision notes (optional if approving)"
                                            />
                                        )}
                                    <div className="flex flex-wrap gap-2">
                                        {!terminal.has(video.status) && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    void refresh(video)
                                                }
                                            >
                                                <RefreshCw className="size-4" />{' '}
                                                Refresh
                                            </Button>
                                        )}
                                        {video.download_url && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <a
                                                    href={video.download_url}
                                                    download
                                                >
                                                    <Download className="size-4" />{' '}
                                                    Download
                                                </a>
                                            </Button>
                                        )}
                                        {video.download_url && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/marketing/social-posts/schedules/create?video=${video.id}`}
                                                >
                                                    <CalendarClock className="size-4" />{' '}
                                                    Schedule
                                                </Link>
                                            </Button>
                                        )}
                                        {['completed', 'delivered'].includes(
                                            video.status,
                                        ) && (
                                            <Button
                                                size="sm"
                                                onClick={() =>
                                                    void action(
                                                        video,
                                                        'approve',
                                                    )
                                                }
                                            >
                                                <CheckCircle2 className="size-4" />{' '}
                                                Approve
                                            </Button>
                                        )}
                                        {video.type === 'managed' &&
                                            video.status === 'delivered' && (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    disabled={
                                                        (
                                                            revision[
                                                                video.id
                                                            ] ?? ''
                                                        ).trim().length < 10
                                                    }
                                                    onClick={() =>
                                                        void action(
                                                            video,
                                                            'revision',
                                                        )
                                                    }
                                                >
                                                    Request revision
                                                </Button>
                                            )}
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                </div>
            </div>
        </>
    );
}
