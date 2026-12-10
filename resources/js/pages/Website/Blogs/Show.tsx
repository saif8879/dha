import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, CalendarDays, Newspaper } from 'lucide-react';
import WebsiteLayout from '@/layouts/website-layout';

type BlogCard = {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    content: string;
    header_image_url: string | null;
    is_featured: boolean;
    published_at: string | null;
    author: { id: number; name: string } | null;
};

type Props = {
    blog: BlogCard;
    moreBlogs: BlogCard[];
};

export default function BlogShow({ blog, moreBlogs }: Props) {
    return (
        <WebsiteLayout>
            <Head title={`${blog.title} - Dhanode Blog`} />

            <article className="relative overflow-hidden bg-[linear-gradient(180deg,#ffffff_0%,#f0f8ff_48%,#ffffff_100%)] px-5 py-16">
                <div className="pointer-events-none absolute top-12 left-[10%] h-80 w-80 rounded-full bg-[#0082fb]/10 blur-[100px]" />
                <div className="pointer-events-none absolute right-[8%] top-52 h-72 w-72 rounded-full bg-cyan-300/14 blur-[100px]" />
                <div className="relative mx-auto max-w-[920px]">
                    <Link
                        href="/website/blogs"
                        className="inline-flex items-center gap-2 text-sm font-extrabold text-[#0082fb]"
                    >
                        <ArrowLeft className="h-4 w-4" />
                        Back to blogs
                    </Link>

                    <div className="mt-8 text-center">
                        <p className="mx-auto inline-flex items-center gap-2 rounded-full border border-blue-100 bg-white/80 px-4 py-2 text-sm font-extrabold text-[#0082fb] shadow-[0_10px_30px_rgba(0,130,251,0.08)] backdrop-blur-xl">
                            <Newspaper className="h-4 w-4" />
                            Dhanode Blog
                        </p>
                        <h1 className="mt-6 text-[clamp(38px,6vw,72px)] leading-[0.98] font-black tracking-[-0.05em] text-slate-950">
                            {blog.title}
                        </h1>
                        <div className="mt-5 flex flex-wrap items-center justify-center gap-3 text-sm font-bold text-slate-500">
                            <span className="flex items-center gap-2">
                                <CalendarDays className="h-4 w-4 text-[#0082fb]" />
                                {blog.published_at ?? 'Recently published'}
                            </span>
                            {blog.author?.name && (
                                <span>By {blog.author.name}</span>
                            )}
                        </div>
                        {blog.excerpt && (
                            <p className="mx-auto mt-6 max-w-[760px] text-xl leading-8 text-slate-600">
                                {blog.excerpt}
                            </p>
                        )}
                    </div>

                    <div className="mt-10 overflow-hidden rounded-[34px] border border-blue-100 bg-blue-50 shadow-[0_28px_80px_rgba(0,130,251,0.12)]">
                        {blog.header_image_url ? (
                            <img
                                src={blog.header_image_url}
                                alt={blog.title}
                                className="max-h-[520px] w-full object-cover"
                            />
                        ) : (
                            <div className="grid min-h-[320px] place-items-center bg-[radial-gradient(circle_at_50%_30%,rgba(0,130,251,0.18),transparent_42%),linear-gradient(135deg,#ffffff,#eaf5ff)]">
                                <Newspaper className="h-16 w-16 text-[#0082fb]" />
                            </div>
                        )}
                    </div>

                    <div className="mx-auto mt-10 max-w-[760px]">
                        <div className="rounded-[30px] border border-blue-100 bg-white/90 p-7 shadow-[0_18px_45px_rgba(15,71,122,0.08)] backdrop-blur-xl md:p-10">
                            <div className="space-y-6 text-lg leading-9 text-slate-700">
                                {blog.content
                                    .split(/\n{2,}/)
                                    .map((paragraph) => paragraph.trim())
                                    .filter(Boolean)
                                    .map((paragraph, index) => (
                                        <p
                                            key={index}
                                            className="whitespace-pre-line"
                                        >
                                            {paragraph}
                                        </p>
                                    ))}
                            </div>
                        </div>
                    </div>
                </div>
            </article>

            {moreBlogs.length > 0 && (
                <section className="bg-[#f0f8ff] px-5 py-14">
                    <div className="mx-auto max-w-[1140px]">
                        <div className="mb-8 flex items-end justify-between gap-4">
                            <div>
                                <p className="text-sm font-extrabold tracking-[0.24em] text-[#0082fb] uppercase">
                                    Keep reading
                                </p>
                                <h2 className="mt-3 text-3xl font-black text-slate-950">
                                    Worth your next 5 minutes
                                </h2>
                            </div>
                            <Link
                                href="/website/blogs"
                                className="hidden items-center gap-2 text-sm font-extrabold text-[#0082fb] md:inline-flex"
                            >
                                All blogs
                                <ArrowRight className="h-4 w-4" />
                            </Link>
                        </div>
                        <div className="grid gap-6 md:grid-cols-3">
                            {moreBlogs.map((item) => (
                                <Link
                                    key={item.id}
                                    href={`/website/blogs/${item.slug}`}
                                    className="overflow-hidden rounded-[24px] border border-blue-100 bg-white shadow-[0_18px_45px_rgba(15,71,122,0.08)] transition hover:-translate-y-1 hover:shadow-[0_24px_60px_rgba(0,130,251,0.12)]"
                                >
                                    <div className="aspect-video bg-blue-50">
                                        {item.header_image_url ? (
                                            <img
                                                src={item.header_image_url}
                                                alt={item.title}
                                                className="h-full w-full object-cover"
                                            />
                                        ) : (
                                            <div className="grid h-full place-items-center">
                                                <Newspaper className="h-10 w-10 text-[#0082fb]" />
                                            </div>
                                        )}
                                    </div>
                                    <div className="p-5">
                                        <p className="text-xs font-bold text-slate-500">
                                            {item.published_at ??
                                                'Recently published'}
                                        </p>
                                        <h3 className="mt-3 text-xl leading-tight font-black text-slate-950">
                                            {item.title}
                                        </h3>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </div>
                </section>
            )}
        </WebsiteLayout>
    );
}
