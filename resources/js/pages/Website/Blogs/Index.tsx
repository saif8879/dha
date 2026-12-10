import { Head, Link } from '@inertiajs/react';
import { ArrowRight, CalendarDays, Newspaper, Sparkles } from 'lucide-react';
import WebsiteLayout from '@/layouts/website-layout';

type BlogCard = {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    header_image_url: string | null;
    is_featured: boolean;
    published_at: string | null;
    author: { id: number; name: string } | null;
};

type Props = {
    blogs: BlogCard[];
    featuredBlog: BlogCard | null;
};

export default function BlogIndex({ blogs, featuredBlog }: Props) {
    const regularBlogs = blogs.filter((blog) => blog.id !== featuredBlog?.id);

    return (
        <WebsiteLayout>
            <Head title="Blogs - Dhanode" />

            <section className="relative overflow-hidden bg-[linear-gradient(180deg,#ffffff_0%,#f0f8ff_100%)] px-5 py-20">
                <div className="pointer-events-none absolute top-10 left-[12%] h-80 w-80 rounded-full bg-[#0082fb]/10 blur-[100px]" />
                <div className="pointer-events-none absolute right-[8%] bottom-0 h-72 w-72 rounded-full bg-cyan-300/14 blur-[100px]" />
                <div className="relative mx-auto max-w-[1140px] text-center">
                    <p className="mx-auto inline-flex items-center gap-2 rounded-full border border-blue-100 bg-white/80 px-4 py-2 text-sm font-extrabold text-[#0082fb] shadow-[0_10px_30px_rgba(0,130,251,0.08)] backdrop-blur-xl">
                        <Newspaper className="h-4 w-4" />
                        Dhanode Blog
                    </p>
                    <h1 className="mx-auto mt-6 max-w-[900px] text-[clamp(40px,6vw,76px)] leading-[0.98] font-black tracking-[-0.05em] text-slate-900">
                        Steal the playbooks that stop your leads from slipping away.
                    </h1>
                    <p className="mx-auto mt-5 max-w-[690px] text-lg leading-8 text-slate-600">
                        Practical, no-fluff guides on WhatsApp CRM, automation, AI
                        follow-up, sales ops and customer engagement.
                    </p>
                </div>
            </section>

            {featuredBlog ? (
                <section className="bg-[#f0f8ff] px-5 py-14">
                    <div className="mx-auto max-w-[1140px]">
                        <Link
                            href={`/website/blogs/${featuredBlog.slug}`}
                            className="grid overflow-hidden rounded-[34px] border border-blue-100 bg-white/88 shadow-[0_28px_80px_rgba(0,130,251,0.12)] backdrop-blur-xl transition hover:-translate-y-1 hover:shadow-[0_34px_90px_rgba(0,130,251,0.16)] lg:grid-cols-[1.05fr_0.95fr]"
                        >
                            <div className="p-8 md:p-10">
                                <p className="inline-flex items-center gap-2 rounded-full bg-blue-50 px-4 py-2 text-xs font-extrabold tracking-[0.14em] text-[#0082fb] uppercase ring-1 ring-blue-100">
                                    <Sparkles className="h-4 w-4" />
                                    Featured article
                                </p>
                                <h2 className="mt-6 text-[clamp(30px,4vw,52px)] leading-tight font-black tracking-[-0.035em] text-slate-950">
                                    {featuredBlog.title}
                                </h2>
                                {featuredBlog.excerpt && (
                                    <p className="mt-5 text-lg leading-8 text-slate-600">
                                        {featuredBlog.excerpt}
                                    </p>
                                )}
                                <BlogMeta blog={featuredBlog} />
                                <span className="mt-8 inline-flex items-center gap-2 text-sm font-extrabold text-[#0082fb]">
                                    Read article
                                    <ArrowRight className="h-4 w-4" />
                                </span>
                            </div>
                            <BlogImage blog={featuredBlog} large />
                        </Link>
                    </div>
                </section>
            ) : (
                <section className="bg-[#f0f8ff] px-5 py-20">
                    <div className="mx-auto max-w-[760px] rounded-[28px] border border-dashed border-blue-200 bg-white p-10 text-center shadow-[0_20px_50px_rgba(0,130,251,0.08)]">
                        <Newspaper className="mx-auto h-12 w-12 text-[#0082fb]" />
                        <h2 className="mt-4 text-3xl font-black text-slate-950">
                            No blogs published yet
                        </h2>
                        <p className="mt-3 text-slate-600">
                            Published blogs from the admin panel will appear
                            here automatically.
                        </p>
                    </div>
                </section>
            )}

            {regularBlogs.length > 0 && (
                <section className="bg-white px-5 py-14">
                    <div className="mx-auto max-w-[1140px]">
                        <div className="mb-8 flex items-end justify-between gap-4">
                            <div>
                                <p className="text-sm font-extrabold tracking-[0.24em] text-[#0082fb] uppercase">
                                    Latest posts
                                </p>
                                <h2 className="mt-3 text-3xl font-black text-slate-950">
                                    More from Dhanode
                                </h2>
                            </div>
                        </div>

                        <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            {regularBlogs.map((blog) => (
                                <Link
                                    key={blog.id}
                                    href={`/website/blogs/${blog.slug}`}
                                    className="group overflow-hidden rounded-[26px] border border-blue-100 bg-white shadow-[0_18px_45px_rgba(15,71,122,0.08)] transition hover:-translate-y-1 hover:shadow-[0_24px_60px_rgba(0,130,251,0.12)]"
                                >
                                    <BlogImage blog={blog} />
                                    <div className="p-6">
                                        <BlogMeta blog={blog} compact />
                                        <h3 className="mt-4 text-2xl leading-tight font-black text-slate-950 group-hover:text-[#0082fb]">
                                            {blog.title}
                                        </h3>
                                        {blog.excerpt && (
                                            <p className="mt-3 line-clamp-3 text-sm leading-6 text-slate-600">
                                                {blog.excerpt}
                                            </p>
                                        )}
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

function BlogImage({
    blog,
    large = false,
}: {
    blog: BlogCard;
    large?: boolean;
}) {
    return (
        <div
            className={
                large
                    ? 'min-h-[320px] bg-blue-50 lg:min-h-full'
                    : 'aspect-video bg-blue-50'
            }
        >
            {blog.header_image_url ? (
                <img
                    src={blog.header_image_url}
                    alt={blog.title}
                    className="h-full w-full object-cover"
                />
            ) : (
                <div className="grid h-full min-h-[220px] place-items-center bg-[radial-gradient(circle_at_50%_30%,rgba(0,130,251,0.18),transparent_42%),linear-gradient(135deg,#ffffff,#eaf5ff)]">
                    <Newspaper className="h-14 w-14 text-[#0082fb]" />
                </div>
            )}
        </div>
    );
}

function BlogMeta({
    blog,
    compact = false,
}: {
    blog: BlogCard;
    compact?: boolean;
}) {
    return (
        <div
            className={`flex flex-wrap items-center gap-3 text-sm font-bold text-slate-500 ${
                compact ? '' : 'mt-6'
            }`}
        >
            <span className="flex items-center gap-2">
                <CalendarDays className="h-4 w-4 text-[#0082fb]" />
                {blog.published_at ?? 'Recently published'}
            </span>
            {blog.author?.name && <span>By {blog.author.name}</span>}
        </div>
    );
}
