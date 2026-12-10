import { Head, Link, router } from '@inertiajs/react';
import { Bot, UploadCloud, PlusCircle, Film } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

type AdminImage = {
    id: number;
    name: string;
    source: 'uploaded' | 'generated';
    url: string;
    mime_type: string;
    size_bytes: number;
    width: number | null;
    height: number | null;
    prompt: string | null;
    enhanced_prompt: string | null;
    ai_provider: string | null;
    ai_model: string | null;
    used_training_data: boolean;
    ambassador: {
        id: number;
        name: string;
        photo_url: string;
    } | null;
    created_at: string;
    user: {
        id: number;
        name: string;
        email: string;
        business_name: string | null;
    };
};

type Props = {
    images: AdminImage[];
    users: { id: number; name: string; email: string }[];
    filters: { user_id?: string; source?: string };
    marketplaceContent: Array<{
        id: number;
        title: string;
        media_type: 'image' | 'video';
        preview_url: string | null;
        price_credits: number;
        categories: string[];
        is_all_categories: boolean;
        is_active: boolean;
        version: number;
        purchase_count: number;
    }>;
};

export default function AdminMediaLibrary({ images, users, filters, marketplaceContent }: Props) {
    function filter(key: 'user_id' | 'source', value: string) {
        router.get(
            '/admin/media-library',
            {
                ...filters,
                [key]: value === 'all' ? undefined : value,
            },
            { preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title="All Images" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Media Library"
                    description="Publish category-targeted marketplace content and review workspace uploads."
                />
                <section className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-xl font-semibold">Marketplace content</h2>
                            <p className="text-sm text-muted-foreground">Images and videos available to matching business categories.</p>
                        </div>
                        <Button asChild><Link href="/admin/dashboard-media/create"><PlusCircle /> Add marketplace media</Link></Button>
                    </div>
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {marketplaceContent.map((item) => (
                            <Card key={item.id} className="overflow-hidden">
                                <div className="aspect-video bg-slate-100 dark:bg-slate-900">
                                    {item.preview_url ? item.media_type === 'video' ? <video src={item.preview_url} className="h-full w-full object-cover" /> : <img src={item.preview_url} alt={item.title} className="h-full w-full object-cover" /> : <div className="flex h-full items-center justify-center"><Film className="size-10 text-muted-foreground" /></div>}
                                </div>
                                <CardContent className="space-y-2 pt-4">
                                    <div className="flex justify-between gap-2"><p className="font-semibold">{item.title}</p><Badge variant={item.is_active ? 'default' : 'secondary'}>{item.is_active ? 'Active' : 'Paused'}</Badge></div>
                                    <p className="text-xs text-muted-foreground">{item.is_all_categories ? 'All categories' : item.categories.join(', ')} · {item.price_credits === 0 ? 'Free' : `${item.price_credits} credits`} · v{item.version} · {item.purchase_count} acquisitions</p>
                                    <Button asChild size="sm" variant="outline"><Link href="/admin/dashboard-media">Manage</Link></Button>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                </section>
                <h2 className="text-xl font-semibold">Workspace images</h2>
                <div className="flex flex-wrap gap-3">
                    <Select
                        value={filters.user_id || 'all'}
                        onValueChange={(value) => filter('user_id', value)}
                    >
                        <SelectTrigger className="w-64">
                            <SelectValue placeholder="All users" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All users</SelectItem>
                            {users.map((user) => (
                                <SelectItem
                                    key={user.id}
                                    value={String(user.id)}
                                >
                                    {user.name} · {user.email}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Select
                        value={filters.source || 'all'}
                        onValueChange={(value) => filter('source', value)}
                    >
                        <SelectTrigger className="w-48">
                            <SelectValue placeholder="All sources" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All sources</SelectItem>
                            <SelectItem value="uploaded">Uploaded</SelectItem>
                            <SelectItem value="generated">
                                AI generated
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                {images.length === 0 ? (
                    <Card>
                        <CardContent className="flex min-h-56 items-center justify-center text-muted-foreground">
                            No images match these filters.
                        </CardContent>
                    </Card>
                ) : (
                    <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {images.map((image) => (
                            <Card key={image.id} className="overflow-hidden">
                                <div className="aspect-video bg-slate-100 dark:bg-slate-900">
                                    <img
                                        src={image.url}
                                        alt={image.name}
                                        className="h-full w-full object-contain"
                                    />
                                </div>
                                <CardHeader className="pb-3">
                                    <div className="flex items-start gap-3">
                                        {image.source === 'generated' ? (
                                            <Bot className="mt-0.5 h-5 w-5 text-violet-600" />
                                        ) : (
                                            <UploadCloud className="mt-0.5 h-5 w-5 text-blue-600" />
                                        )}
                                        <div className="min-w-0 flex-1">
                                            <CardTitle className="truncate text-base">
                                                {image.name}
                                            </CardTitle>
                                            <p className="text-xs text-muted-foreground">
                                                {image.user.name} ·{' '}
                                                {image.user.email}
                                            </p>
                                        </div>
                                        <Badge variant="secondary">
                                            {image.source}
                                        </Badge>
                                    </div>
                                </CardHeader>
                                <CardContent className="space-y-3 text-sm">
                                    <dl className="grid grid-cols-2 gap-2 text-xs">
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Details
                                            </dt>
                                            <dd>
                                                {image.width ?? '—'} ×{' '}
                                                {image.height ?? '—'} ·{' '}
                                                {image.mime_type}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Created
                                            </dt>
                                            <dd>
                                                {new Date(
                                                    image.created_at,
                                                ).toLocaleString()}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                AI provider/model
                                            </dt>
                                            <dd>
                                                {image.ai_provider
                                                    ? `${image.ai_provider} · ${image.ai_model}`
                                                    : 'Not applicable'}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Training data
                                            </dt>
                                            <dd>
                                                {image.used_training_data
                                                    ? 'Used'
                                                    : 'Not used'}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Brand ambassador
                                            </dt>
                                            <dd>
                                                {image.ambassador?.name ??
                                                    'Not used'}
                                            </dd>
                                        </div>
                                    </dl>
                                    {image.prompt && (
                                        <div className="rounded-lg bg-slate-50 p-3 dark:bg-slate-900">
                                            <p className="mb-1 text-xs font-medium">
                                                User prompt
                                            </p>
                                            <p className="text-xs whitespace-pre-wrap text-muted-foreground">
                                                {image.prompt}
                                            </p>
                                        </div>
                                    )}
                                    {image.enhanced_prompt && (
                                        <details>
                                            <summary className="cursor-pointer text-xs font-medium text-primary">
                                                View full AI prompt
                                            </summary>
                                            <p className="mt-2 rounded-lg border p-3 text-xs whitespace-pre-wrap text-muted-foreground">
                                                {image.enhanced_prompt}
                                            </p>
                                        </details>
                                    )}
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}
