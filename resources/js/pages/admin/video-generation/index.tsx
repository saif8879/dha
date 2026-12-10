import { Head, router, useForm } from '@inertiajs/react';
import { Film, Save, Upload } from 'lucide-react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

type Provider = {
    key: string;
    label: string;
    configured: boolean;
    admin_enabled: boolean;
    model: string;
};
type AdminVideo = {
    id: string;
    type: string;
    provider: string | null;
    brief: string;
    status: string;
    credits_charged: number;
    revision_count: number;
    revision_notes: string | null;
    download_url: string | null;
    created_at: string;
    user: { name: string; email: string; business_name: string | null };
};
type Settings = {
    google_enabled: boolean;
    grok_enabled: boolean;
    meta_enabled: boolean;
    automated_credits_per_second: number;
    managed_project_credits: number;
    managed_eta_min_hours: number;
    managed_eta_max_hours: number;
};

export default function AdminVideoGeneration({
    videos,
    providers,
    settings,
    filters,
}: {
    videos: AdminVideo[];
    providers: Provider[];
    settings: Settings;
    filters: { status?: string; type?: string };
}) {
    const form = useForm(settings);
    function save(event: FormEvent) {
        event.preventDefault();
        form.put('/admin/video-generation/settings', { preserveScroll: true });
    }
    function filter(key: 'status' | 'type', value: string) {
        router.get(
            '/admin/video-generation',
            { ...filters, [key]: value === 'all' ? undefined : value },
            { preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title="Video Generation" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Video Generation"
                    description="Configure provider availability and manage expert-produced video projects."
                />
                <Card>
                    <CardHeader>
                        <CardTitle>Provider & pricing settings</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={save} className="space-y-5">
                            <div className="grid gap-3 md:grid-cols-3">
                                {providers.map((provider) => {
                                    const key = `${provider.key}_enabled` as
                                        | 'google_enabled'
                                        | 'grok_enabled'
                                        | 'meta_enabled';

                                    return (
                                        <label
                                            key={provider.key}
                                            className="flex items-start gap-3 rounded-xl border p-4"
                                        >
                                            <Checkbox
                                                checked={form.data[key]}
                                                onCheckedChange={(value) =>
                                                    form.setData(
                                                        key,
                                                        value === true,
                                                    )
                                                }
                                                disabled={!provider.configured}
                                            />
                                            <span>
                                                <strong className="block">
                                                    {provider.label}
                                                </strong>
                                                <span className="text-xs text-muted-foreground">
                                                    {provider.configured
                                                        ? provider.model
                                                        : 'API credentials not configured'}
                                                </span>
                                            </span>
                                        </label>
                                    );
                                })}
                            </div>
                            <div className="grid gap-4 md:grid-cols-4">
                                <div>
                                    <Label>Credits / second</Label>
                                    <Input
                                        type="number"
                                        min="0"
                                        value={
                                            form.data
                                                .automated_credits_per_second
                                        }
                                        onChange={(e) =>
                                            form.setData(
                                                'automated_credits_per_second',
                                                Number(e.target.value),
                                            )
                                        }
                                    />
                                </div>
                                <div>
                                    <Label>Managed credits</Label>
                                    <Input
                                        type="number"
                                        min="0"
                                        value={
                                            form.data.managed_project_credits
                                        }
                                        onChange={(e) =>
                                            form.setData(
                                                'managed_project_credits',
                                                Number(e.target.value),
                                            )
                                        }
                                    />
                                </div>
                                <div>
                                    <Label>ETA minimum hours</Label>
                                    <Input
                                        type="number"
                                        min="1"
                                        value={form.data.managed_eta_min_hours}
                                        onChange={(e) =>
                                            form.setData(
                                                'managed_eta_min_hours',
                                                Number(e.target.value),
                                            )
                                        }
                                    />
                                </div>
                                <div>
                                    <Label>ETA maximum hours</Label>
                                    <Input
                                        type="number"
                                        min="1"
                                        value={form.data.managed_eta_max_hours}
                                        onChange={(e) =>
                                            form.setData(
                                                'managed_eta_max_hours',
                                                Number(e.target.value),
                                            )
                                        }
                                    />
                                </div>
                            </div>
                            <Button disabled={form.processing}>
                                <Save className="size-4" /> Save settings
                            </Button>
                        </form>
                    </CardContent>
                </Card>
                <div className="flex flex-wrap gap-3">
                    <Select
                        value={filters.type || 'all'}
                        onValueChange={(value) => filter('type', value)}
                    >
                        <SelectTrigger className="w-48">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All types</SelectItem>
                            <SelectItem value="automated">Automated</SelectItem>
                            <SelectItem value="managed">Managed</SelectItem>
                        </SelectContent>
                    </Select>
                    <Select
                        value={filters.status || 'all'}
                        onValueChange={(value) => filter('status', value)}
                    >
                        <SelectTrigger className="w-52">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {[
                                'all',
                                'queued',
                                'processing',
                                'awaiting_review',
                                'in_production',
                                'revision_requested',
                                'delivered',
                                'approved',
                                'completed',
                                'failed',
                                'cancelled',
                            ].map((status) => (
                                <SelectItem key={status} value={status}>
                                    {status.replaceAll('_', ' ')}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                <div className="space-y-4">
                    {videos.length === 0 && (
                        <Card>
                            <CardContent className="py-16 text-center text-muted-foreground">
                                No video projects match these filters.
                            </CardContent>
                        </Card>
                    )}
                    {videos.map((video) => (
                        <Project key={video.id} video={video} />
                    ))}
                </div>
            </div>
        </>
    );
}

function Project({ video }: { video: AdminVideo }) {
    const form = useForm<{ status: string; video: File | null }>({
        status: video.status,
        video: null,
    });
    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(`/admin/video-generation/${video.id}`, {
            forceFormData: true,
            preserveScroll: true,
        });
    }

    return (
        <Card>
            <CardHeader className="pb-3">
                <div className="flex items-start justify-between">
                    <div>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Film className="size-5 text-violet-600" />
                            {video.user.name} ·{' '}
                            {video.user.business_name ?? video.user.email}
                        </CardTitle>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {video.type} · {video.provider ?? 'expert team'} ·{' '}
                            {video.credits_charged} credits ·{' '}
                            {new Date(video.created_at).toLocaleString()}
                        </p>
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
            <CardContent className="space-y-4">
                <p className="text-sm">{video.brief}</p>
                {video.revision_notes && (
                    <div className="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                        <strong>Revision {video.revision_count}:</strong>{' '}
                        {video.revision_notes}
                    </div>
                )}
                {video.download_url && (
                    <video
                        controls
                        className="max-h-80 w-full rounded-xl bg-black"
                        src={video.download_url}
                    />
                )}
                {video.type === 'managed' && (
                    <form
                        onSubmit={submit}
                        className="grid items-end gap-3 md:grid-cols-[220px_1fr_auto]"
                    >
                        <div>
                            <Label>Status</Label>
                            <Select
                                value={form.data.status}
                                onValueChange={(value) =>
                                    form.setData('status', value)
                                }
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {[
                                        'awaiting_review',
                                        'in_production',
                                        'revision_requested',
                                        'delivered',
                                        'cancelled',
                                    ].map((status) => (
                                        <SelectItem key={status} value={status}>
                                            {status.replaceAll('_', ' ')}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div>
                            <Label>
                                Final video{' '}
                                {form.data.status === 'delivered'
                                    ? '(required)'
                                    : '(optional)'}
                            </Label>
                            <Input
                                type="file"
                                accept="video/mp4,video/quicktime,video/webm"
                                onChange={(event) =>
                                    form.setData(
                                        'video',
                                        event.target.files?.[0] ?? null,
                                    )
                                }
                            />
                        </div>
                        <Button disabled={form.processing}>
                            <Upload className="size-4" /> Update
                        </Button>
                    </form>
                )}
            </CardContent>
        </Card>
    );
}
