import { Head, router, useForm } from '@inertiajs/react';
import {
    CalendarDays,
    Eye,
    FileText,
    ImagePlus,
    Pencil,
    PlusCircle,
    Star,
    Trash2,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

type Blog = {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    content: string;
    header_image_url: string | null;
    is_published: boolean;
    is_featured: boolean;
    published_at: string | null;
    updated_at: string | null;
    author: { id: number; name: string } | null;
};

type BlogForm = {
    title: string;
    slug: string;
    excerpt: string;
    content: string;
    header_image: File | null;
    remove_header_image: boolean;
    is_published: boolean;
    is_featured: boolean;
    published_at: string;
};

type Props = {
    blogs: Blog[];
};

const emptyForm: BlogForm = {
    title: '',
    slug: '',
    excerpt: '',
    content: '',
    header_image: null,
    remove_header_image: false,
    is_published: true,
    is_featured: false,
    published_at: '',
};

export default function AdminBlogsPage({ blogs }: Props) {
    const [editingBlog, setEditingBlog] = useState<Blog | null>(null);
    const form = useForm<BlogForm>(emptyForm);

    const imagePreview = useMemo(() => {
        if (form.data.header_image) {
            return URL.createObjectURL(form.data.header_image);
        }

        return editingBlog?.header_image_url ?? null;
    }, [editingBlog?.header_image_url, form.data.header_image]);

    const submitBlog = (event: FormEvent) => {
        event.preventDefault();

        if (editingBlog) {
            form.post(`/admin/blogs/${editingBlog.id}`, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setEditingBlog(null);
                    form.reset();
                    form.clearErrors();
                },
            });

            return;
        }

        form.post('/admin/blogs', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const editBlog = (blog: Blog) => {
        setEditingBlog(blog);
        form.clearErrors();
        form.setData({
            title: blog.title,
            slug: blog.slug,
            excerpt: blog.excerpt ?? '',
            content: blog.content,
            header_image: null,
            remove_header_image: false,
            is_published: blog.is_published,
            is_featured: blog.is_featured,
            published_at: blog.published_at ?? '',
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const cancelEdit = () => {
        setEditingBlog(null);
        form.reset();
        form.clearErrors();
    };

    const deleteBlog = (blog: Blog) => {
        if (confirm(`Delete "${blog.title}" permanently?`)) {
            router.delete(`/admin/blogs/${blog.id}`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <>
            <Head title="Blogs" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                    <Heading
                        title="Blogs"
                        description="Create professional website blogs with a header image, summary, content, featured status, and publish control."
                    />
                    <a
                        href="/website/blogs"
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-indigo-200 hover:text-indigo-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200"
                    >
                        <Eye className="h-4 w-4" />
                        View public blog
                    </a>
                </div>

                <div className="grid gap-6 xl:grid-cols-[420px_1fr]">
                    <Card className="h-fit overflow-hidden">
                        <CardHeader className="border-b border-slate-100 bg-gradient-to-br from-indigo-50 to-white dark:border-slate-800 dark:from-slate-900 dark:to-slate-950">
                            <CardTitle className="flex items-center gap-2">
                                {editingBlog ? (
                                    <Pencil className="size-5 text-indigo-600" />
                                ) : (
                                    <PlusCircle className="size-5 text-indigo-600" />
                                )}
                                {editingBlog ? 'Edit blog' : 'Add blog'}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="pt-6">
                            <form onSubmit={submitBlog} className="space-y-5">
                                <BlogFields
                                    form={form}
                                    imagePreview={imagePreview}
                                    existingImage={Boolean(
                                        editingBlog?.header_image_url,
                                    )}
                                />

                                <div className="flex gap-3">
                                    {editingBlog && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="flex-1"
                                            onClick={cancelEdit}
                                        >
                                            Cancel
                                        </Button>
                                    )}
                                    <Button
                                        type="submit"
                                        disabled={form.processing}
                                        className="flex-1 bg-indigo-600 text-white hover:bg-indigo-700"
                                    >
                                        {form.processing
                                            ? 'Saving...'
                                            : editingBlog
                                              ? 'Save blog'
                                              : 'Publish blog'}
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>All blogs ({blogs.length})</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {blogs.length === 0 ? (
                                <div className="grid min-h-72 place-items-center rounded-2xl border border-dashed border-slate-300 bg-slate-50 text-center dark:border-slate-700 dark:bg-slate-900/40">
                                    <div>
                                        <FileText className="mx-auto h-10 w-10 text-slate-400" />
                                        <p className="mt-3 font-semibold text-slate-700 dark:text-slate-200">
                                            No blogs yet
                                        </p>
                                        <p className="mt-1 text-sm text-slate-500">
                                            Add your first blog with title,
                                            content and header image.
                                        </p>
                                    </div>
                                </div>
                            ) : (
                                <div className="space-y-4">
                                    {blogs.map((blog) => (
                                        <article
                                            key={blog.id}
                                            className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-indigo-100 hover:shadow-md md:grid-cols-[180px_1fr_auto] dark:border-slate-800 dark:bg-slate-950"
                                        >
                                            <div className="aspect-video overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-900">
                                                {blog.header_image_url ? (
                                                    <img
                                                        src={
                                                            blog.header_image_url
                                                        }
                                                        alt={blog.title}
                                                        className="h-full w-full object-cover"
                                                    />
                                                ) : (
                                                    <div className="grid h-full place-items-center text-slate-400">
                                                        <ImagePlus className="h-8 w-8" />
                                                    </div>
                                                )}
                                            </div>

                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <Badge
                                                        variant={
                                                            blog.is_published
                                                                ? 'default'
                                                                : 'secondary'
                                                        }
                                                    >
                                                        {blog.is_published
                                                            ? 'Published'
                                                            : 'Draft'}
                                                    </Badge>
                                                    {blog.is_featured && (
                                                        <Badge variant="outline">
                                                            <Star className="h-3 w-3 fill-amber-400 text-amber-500" />
                                                            Featured
                                                        </Badge>
                                                    )}
                                                </div>
                                                <h3 className="mt-3 truncate text-lg font-bold text-slate-950 dark:text-white">
                                                    {blog.title}
                                                </h3>
                                                <p className="mt-1 text-sm text-slate-500">
                                                    /website/blogs/{blog.slug}
                                                </p>
                                                {blog.excerpt && (
                                                    <p className="mt-2 line-clamp-2 text-sm leading-6 text-slate-600 dark:text-slate-300">
                                                        {blog.excerpt}
                                                    </p>
                                                )}
                                                <p className="mt-3 flex items-center gap-2 text-xs text-slate-500">
                                                    <CalendarDays className="h-3.5 w-3.5" />
                                                    {blog.published_at
                                                        ? `Publish date: ${new Date(blog.published_at).toLocaleString()}`
                                                        : 'Not scheduled'}
                                                </p>
                                            </div>

                                            <div className="flex items-center gap-2 md:flex-col md:items-end">
                                                {blog.is_published && (
                                                    <a
                                                        href={`/website/blogs/${blog.slug}`}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-indigo-200 hover:text-indigo-600 dark:border-slate-800"
                                                        title="Open blog"
                                                    >
                                                        <Eye className="h-4 w-4" />
                                                    </a>
                                                )}
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="icon"
                                                    onClick={() =>
                                                        editBlog(blog)
                                                    }
                                                    title={`Edit ${blog.title}`}
                                                >
                                                    <Pencil className="h-4 w-4" />
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="destructive"
                                                    size="icon"
                                                    onClick={() =>
                                                        deleteBlog(blog)
                                                    }
                                                    title={`Delete ${blog.title}`}
                                                >
                                                    <Trash2 className="h-4 w-4" />
                                                </Button>
                                            </div>
                                        </article>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

function BlogFields({
    form,
    imagePreview,
    existingImage,
}: {
    form: ReturnType<typeof useForm<BlogForm>>;
    imagePreview: string | null;
    existingImage: boolean;
}) {
    return (
        <>
            <div className="space-y-2">
                <Label htmlFor="blog-title">Blog title</Label>
                <Input
                    id="blog-title"
                    value={form.data.title}
                    onChange={(event) =>
                        form.setData('title', event.target.value)
                    }
                    placeholder="Example: How WhatsApp CRM helps small teams close faster"
                />
                <InputError message={form.errors.title} />
            </div>

            <div className="space-y-2">
                <Label htmlFor="blog-slug">Slug</Label>
                <Input
                    id="blog-slug"
                    value={form.data.slug}
                    onChange={(event) =>
                        form.setData(
                            'slug',
                            event.target.value
                                .toLowerCase()
                                .replace(/[^a-z0-9-]/g, '-')
                                .replace(/-+/g, '-')
                                .replace(/^-|-$/g, ''),
                        )
                    }
                    placeholder="auto-created if empty"
                />
                <InputError message={form.errors.slug} />
            </div>

            <div className="space-y-2">
                <Label htmlFor="blog-excerpt">Short summary</Label>
                <Textarea
                    id="blog-excerpt"
                    value={form.data.excerpt}
                    onChange={(event) =>
                        form.setData('excerpt', event.target.value)
                    }
                    placeholder="A short intro shown on the blog listing page."
                    className="min-h-24"
                />
                <InputError message={form.errors.excerpt} />
            </div>

            <div className="space-y-2">
                <Label htmlFor="blog-content">Blog content</Label>
                <Textarea
                    id="blog-content"
                    value={form.data.content}
                    onChange={(event) =>
                        form.setData('content', event.target.value)
                    }
                    placeholder="Write the full blog content here. Use line breaks for paragraphs."
                    className="min-h-56"
                />
                <InputError message={form.errors.content} />
            </div>

            <div className="space-y-3">
                <Label htmlFor="blog-image">Header image</Label>
                {imagePreview && (
                    <div className="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900">
                        <img
                            src={imagePreview}
                            alt="Header preview"
                            className="h-44 w-full object-cover"
                        />
                    </div>
                )}
                <Input
                    id="blog-image"
                    type="file"
                    accept="image/*"
                    onChange={(event) =>
                        form.setData(
                            'header_image',
                            event.target.files?.[0] ?? null,
                        )
                    }
                />
                {existingImage && (
                    <label className="flex items-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-300">
                        <Checkbox
                            checked={form.data.remove_header_image}
                            onCheckedChange={(checked) =>
                                form.setData(
                                    'remove_header_image',
                                    checked === true,
                                )
                            }
                        />
                        Remove current image
                    </label>
                )}
                <InputError message={form.errors.header_image} />
            </div>

            <div className="grid gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-900/50">
                <label className="flex items-center gap-3 text-sm font-semibold text-slate-700 dark:text-slate-200">
                    <Checkbox
                        checked={form.data.is_published}
                        onCheckedChange={(checked) =>
                            form.setData('is_published', checked === true)
                        }
                    />
                    Publish on website
                </label>
                <label className="flex items-center gap-3 text-sm font-semibold text-slate-700 dark:text-slate-200">
                    <Checkbox
                        checked={form.data.is_featured}
                        onCheckedChange={(checked) =>
                            form.setData('is_featured', checked === true)
                        }
                    />
                    Mark as featured
                </label>
                <div className="space-y-2">
                    <Label htmlFor="blog-published-at">
                        Publish date & time
                    </Label>
                    <Input
                        id="blog-published-at"
                        type="datetime-local"
                        value={form.data.published_at}
                        onChange={(event) =>
                            form.setData('published_at', event.target.value)
                        }
                    />
                    <InputError message={form.errors.published_at} />
                </div>
            </div>
        </>
    );
}
