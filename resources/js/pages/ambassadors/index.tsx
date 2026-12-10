import { Head } from '@inertiajs/react';
import {
    Bookmark,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    CirclePlay,
    Coins,
    Megaphone,
    Search,
    Send,
    SlidersHorizontal,
    Users,
    Video,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import { FullScreenImagePreview } from '@/components/full-screen-image-preview';
import type { PreviewImage } from '@/components/full-screen-image-preview';
import { FullScreenVideoPreview } from '@/components/full-screen-video-preview';
import type { PreviewVideo } from '@/components/full-screen-video-preview';
import { apiFetch } from '@/lib/api';
type A = {
    id: number;
    name: string;
    bio: string;
    price_credits: number;
    photo_url: string;
    video_url: string | null;
    industry: string | null;
    is_all_industries: boolean;
    owned: boolean;
    exclusive: boolean;
    languages?: string[];
    availability?: string;
};
type P = {
    id: number;
    name: string;
    industry: string | null;
    price_credits: number;
    purchased_at: string;
};
export default function Page(p: {
    available: A[];
    owned: A[];
    creditBalance: number;
    canPurchase: boolean;
    industry: string | null;
    purchaseHistory: P[];
}) {
    const [items, setItems] = useState(p.available),
        [owned, setOwned] = useState(p.owned),
        [selected, setSelected] = useState<A | null>(
            p.available[0] || p.owned[0] || null,
        ),
        [q, setQ] = useState(''),
        [tab, setTab] = useState<'market' | 'owned' | 'history'>('market'),
        [busy, setBusy] = useState<number | null>(null),
        [preview, setPreview] = useState<PreviewImage | null>(null),
        [videoPreview, setVideoPreview] = useState<PreviewVideo | null>(null);
    const shown = useMemo(
        () =>
            items.filter((x) =>
                (x.name + ' ' + x.bio + ' ' + x.industry)
                    .toLowerCase()
                    .includes(q.toLowerCase()),
            ),
        [items, q],
    );
    function previewMedia(x: A) {
        if (x.video_url) {
            setVideoPreview({
                src: x.video_url,
                title: x.name,
                poster: x.photo_url,
            });

            return;
        }

        setPreview({ src: x.photo_url, alt: x.name });
    }
    async function add(x: A) {
        if (
            !confirm(
                x.price_credits
                    ? `Purchase ${x.name} for ${x.price_credits} credits?`
                    : `Add ${x.name}?`,
            )
        ) {
            return;
        }

        setBusy(x.id);

        try {
            const r = await apiFetch<any>(
                `/marketing/ambassadors/${x.id}/purchase`,
                { method: 'POST', body: '{}' },
            );
            setItems((v) => v.filter((i) => i.id !== x.id));
            setOwned((v) => [r.ambassador, ...v]);
            setSelected(r.ambassador);
            toast.success(r.message);
        } catch (e) {
            toast.error(e instanceof Error ? e.message : 'Unable to add');
        } finally {
            setBusy(null);
        }
    }

    return (
        <>
            <Head title="Brand Ambassadors" />
            <main className="min-h-full bg-[#f7faff] p-3 md:p-5">
                <div className="mx-auto max-w-[1550px]">
                    <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_440px]">
                        <section className="min-w-0">
                            <div className="flex items-center justify-between">
                                <h1 className="text-3xl font-bold text-[#0b1735]">
                                    Brand Ambassadors
                                </h1>
                                <button
                                    onClick={() =>
                                        document
                                            .getElementById('amb-grid')
                                            ?.scrollIntoView()
                                    }
                                    className="rounded-lg bg-[#0868ed] px-5 py-3 font-semibold text-white"
                                >
                                    <span className="mr-2 text-xl">＋</span>Add
                                    Ambassador
                                </button>
                            </div>
                            <div className="mt-4 flex border-b text-sm font-semibold">
                                <Tab
                                    on={() => setTab('market')}
                                    active={tab === 'market'}
                                >
                                    Marketplace
                                </Tab>
                                <Tab
                                    on={() => setTab('owned')}
                                    active={tab === 'owned'}
                                >
                                    My Ambassadors
                                </Tab>
                                <Tab
                                    on={() => setTab('history')}
                                    active={tab === 'history'}
                                >
                                    Purchase History
                                </Tab>
                            </div>
                            {tab !== 'history' && (
                                <div className="my-4 flex flex-wrap gap-3">
                                    <Select label="All Industries" />
                                    <Select label="All Languages" />
                                    <Select label="Availability" />
                                    <label className="ml-auto flex items-center gap-2 rounded-lg border bg-white px-3">
                                        <Search className="size-4" />
                                        <input
                                            value={q}
                                            onChange={(e) =>
                                                setQ(e.target.value)
                                            }
                                            placeholder="Search..."
                                            className="h-10 w-36 border-0 outline-none"
                                        />
                                    </label>
                                    <Select label="Sort by: Featured" />
                                    <button className="rounded-lg border bg-white px-3">
                                        <SlidersHorizontal className="size-4" />
                                    </button>
                                </div>
                            )}
                            {tab === 'history' ? (
                                <History items={p.purchaseHistory} />
                            ) : (
                                <div
                                    id="amb-grid"
                                    className="grid gap-4 md:grid-cols-2 2xl:grid-cols-3"
                                >
                                    {(tab === 'market' ? shown : owned).map(
                                        (x) => (
                                            <Card
                                                key={x.id}
                                                x={x}
                                                active={selected?.id === x.id}
                                                select={() => setSelected(x)}
                                                preview={() => previewMedia(x)}
                                                add={() => add(x)}
                                                busy={busy === x.id}
                                                owned={tab === 'owned'}
                                            />
                                        ),
                                    )}
                                </div>
                            )}
                            {tab !== 'history' &&
                                !(tab === 'market' ? shown : owned).length && (
                                    <div className="rounded-xl border border-dashed bg-white py-20 text-center text-slate-500">
                                        No ambassadors available.
                                    </div>
                                )}
                            <div className="mt-8 flex items-center justify-center gap-2 text-sm text-slate-500">
                                1–{(tab === 'market' ? shown : owned).length} of{' '}
                                {(tab === 'market' ? shown : owned).length}
                                <button className="ml-5 rounded border p-2">
                                    <ChevronLeft className="size-4" />
                                </button>
                                <button className="rounded border border-blue-500 px-3 py-2 text-blue-600">
                                    1
                                </button>
                                <button className="rounded border p-2">
                                    <ChevronRight className="size-4" />
                                </button>
                            </div>
                        </section>
                        {selected && (
                            <Detail
                                x={selected}
                                preview={() => previewMedia(selected)}
                            />
                        )}
                    </div>
                </div>
            </main>
            <FullScreenImagePreview
                image={preview}
                onClose={() => setPreview(null)}
            />
            <FullScreenVideoPreview
                video={videoPreview}
                onClose={() => setVideoPreview(null)}
            />
        </>
    );
}
function Tab({
    children,
    active,
    on,
}: {
    children: React.ReactNode;
    active: boolean;
    on: () => void;
}) {
    return (
        <button
            onClick={on}
            className={`border-b-2 px-5 py-3 ${active ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500'}`}
        >
            {children}
        </button>
    );
}
function Select({ label }: { label: string }) {
    return (
        <button className="flex h-10 items-center gap-3 rounded-lg border bg-white px-4 text-sm text-slate-700">
            {label}
            <ChevronRight className="size-3 rotate-90" />
        </button>
    );
}
function Card({
    x,
    active,
    select,
    preview,
    add,
    busy,
    owned,
}: {
    x: A;
    active: boolean;
    select: () => void;
    preview: () => void;
    add: () => void;
    busy: boolean;
    owned: boolean;
}) {
    return (
        <article
            onClick={select}
            className={`cursor-pointer rounded-xl border bg-white p-3 shadow-sm ${active ? 'border-blue-500 ring-1 ring-blue-500' : 'border-slate-200'}`}
        >
            <div className="flex gap-4">
                <button
                    aria-label={
                        x.video_url
                            ? `Play ${x.name} video full screen`
                            : `Preview ${x.name} photo`
                    }
                    onClick={(e) => {
                        e.stopPropagation();
                        preview();
                    }}
                    className="relative size-[122px] shrink-0 overflow-hidden rounded-lg bg-slate-100"
                >
                    <img
                        src={x.photo_url}
                        alt={x.name}
                        className="h-full w-full object-contain"
                    />
                    {x.video_url && (
                        <span className="absolute inset-0 flex items-center justify-center bg-black/20">
                            <CirclePlay className="size-11 fill-black/50 text-white drop-shadow" />
                        </span>
                    )}
                </button>
                <div className="min-w-0 flex-1">
                    <div className="flex justify-between">
                        <h3 className="font-bold text-[#0b1735]">{x.name}</h3>
                        <Bookmark className="size-4 text-slate-500" />
                    </div>
                    <p className="mt-1 text-sm text-slate-500">
                        {x.is_all_industries ? 'All Industries' : x.industry}
                    </p>
                    <p className="mt-4 text-xs text-slate-500">Languages</p>
                    <p className="text-sm font-semibold">
                        {(x.languages || ['EN', 'HI']).join(', ')}
                    </p>
                    <p className="mt-3 text-xs text-slate-500">Availability</p>
                    <p className="text-sm font-semibold text-emerald-600">
                        ● Available
                    </p>
                </div>
            </div>
            <div className="mt-3 flex items-center justify-between border-t pt-3">
                <span className="text-xs text-slate-500">
                    Credits / Campaign
                </span>
                <span className="font-bold text-blue-600">
                    <Coins className="mr-1 inline size-4" />
                    {x.price_credits
                        ? x.price_credits.toLocaleString()
                        : 'Free'}
                </span>
            </div>
            <div className="mt-3 grid grid-cols-2 gap-3">
                <button
                    onClick={(e) => {
                        e.stopPropagation();
                        preview();
                    }}
                    className="rounded-lg border py-2 text-sm font-semibold text-blue-600"
                >
                    {x.video_url ? 'Play Video' : 'Preview'}
                </button>
                <button
                    disabled={busy || owned}
                    onClick={(e) => {
                        e.stopPropagation();
                        add();
                    }}
                    className="rounded-lg bg-[#0868ed] py-2 text-sm font-semibold text-white disabled:bg-slate-300"
                >
                    {busy ? 'Adding...' : owned ? 'Owned' : 'Add'}
                </button>
            </div>
        </article>
    );
}
function Detail({ x, preview }: { x: A; preview: () => void }) {
    return (
        <aside className="h-fit rounded-xl border bg-white p-4 shadow-sm xl:sticky xl:top-[88px]">
            <div className="flex gap-4">
                <button
                    aria-label={
                        x.video_url
                            ? `Play ${x.name} video full screen`
                            : `Preview ${x.name} photo`
                    }
                    onClick={preview}
                    className="relative size-40 overflow-hidden rounded-lg bg-slate-100"
                >
                    <img
                        src={x.photo_url}
                        alt={x.name}
                        className="h-full w-full object-contain"
                    />
                    {x.video_url && (
                        <span className="absolute inset-0 flex flex-col items-center justify-center gap-1 bg-black/20 font-semibold text-white">
                            <CirclePlay className="size-12 fill-black/50 drop-shadow" />
                            <span className="rounded bg-black/65 px-2 py-1 text-xs">
                                Play video
                            </span>
                        </span>
                    )}
                </button>
                <div>
                    <h2 className="text-2xl font-bold">{x.name}</h2>
                    <p className="mt-2 text-slate-500">
                        {x.is_all_industries ? 'All Industries' : x.industry}
                    </p>
                    <span className="mt-3 inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-sm font-semibold text-emerald-600">
                        <CheckCircle2 className="mr-1 size-4" />
                        Active
                    </span>
                    <p className="mt-4 text-xs text-slate-500">
                        Ambassador ID: AMB-{String(x.id).padStart(7, '0')}
                    </p>
                </div>
            </div>
            <Box title="Overview">
                <div className="grid grid-cols-3 gap-3">
                    <Stat icon={Megaphone} n="12" t="Campaigns Used" />
                    <Stat icon={Video} n="48" t="Content Pieces" />
                    <Stat icon={Users} n="98%" t="Performance" />
                </div>
            </Box>
            <Box title="Languages">
                <div className="flex gap-2">
                    {(x.languages || ['EN', 'HI']).map((l) => (
                        <span
                            className="rounded bg-blue-50 px-3 py-1 text-sm font-semibold text-blue-700"
                            key={l}
                        >
                            {l}
                        </span>
                    ))}
                </div>
            </Box>
            <Box title="About">
                <p className="text-sm leading-6 text-slate-600">{x.bio}</p>
                <div className="mt-4 border-t pt-4">
                    <h4 className="font-bold">Content Permissions</h4>
                    <div className="mt-3 grid grid-cols-2 gap-2 text-xs">
                        {[
                            'Social Media Posts',
                            'Product Reviews',
                            'Live Sessions',
                            'Paid Promotions',
                            'Email Usage',
                            'Whitelisting',
                        ].map((v) => (
                            <div key={v} className="rounded-lg border p-3">
                                <b>{v}</b>
                                <span className="float-right text-emerald-600">
                                    Allowed
                                </span>
                            </div>
                        ))}
                    </div>
                </div>
            </Box>
            <button className="mt-4 w-full rounded-lg bg-[#0868ed] py-4 font-bold text-white">
                <Send className="mr-2 inline size-5" />
                Use in Creative
            </button>
        </aside>
    );
}
function Box({
    title,
    children,
}: {
    title: string;
    children: React.ReactNode;
}) {
    return (
        <div className="mt-4 rounded-xl border p-4">
            <h3 className="mb-4 font-bold">{title}</h3>
            {children}
        </div>
    );
}
function Stat({ icon: Icon, n, t }: { icon: any; n: string; t: string }) {
    return (
        <div>
            <Icon className="size-5 text-blue-600" />
            <b className="ml-2 text-xl">{n}</b>
            <p className="mt-2 text-xs text-slate-500">{t}</p>
        </div>
    );
}
function History({ items }: { items: P[] }) {
    return (
        <div className="mt-4 overflow-hidden rounded-xl border bg-white">
            <table className="w-full text-left text-sm">
                <thead className="bg-slate-50">
                    <tr>
                        <th className="p-4">Ambassador</th>
                        <th>Industry</th>
                        <th>Credits</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    {items.map((x) => (
                        <tr className="border-t" key={x.id}>
                            <td className="p-4 font-semibold">{x.name}</td>
                            <td>{x.industry || 'All Industries'}</td>
                            <td>{x.price_credits}</td>
                            <td>
                                {new Date(x.purchased_at).toLocaleDateString()}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
