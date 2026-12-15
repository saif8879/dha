import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { formatDate } from '@/lib/utils';

type Props = {
    documentTitle: string;
    icon: LucideIcon;
    page: {
        title: string;
        content: string;
        updated_at: string | null;
    };
};

export default function LegalPage({ documentTitle, icon: Icon, page }: Props) {
    return (
        <>
            <Head title={`${documentTitle} | Dhanode`} />
            <div className="relative min-h-screen overflow-hidden bg-slate-50 font-sans text-slate-900 selection:bg-indigo-500/20">
                <div className="pointer-events-none absolute top-[-20%] left-[-10%] h-[60%] w-[60%] rounded-full bg-indigo-300/40 blur-[120px]" />
                <div className="pointer-events-none absolute right-[-10%] bottom-[-20%] h-[50%] w-[50%] rounded-full bg-blue-300/30 blur-[120px]" />

                <header className="relative z-10 mx-auto flex w-full max-w-7xl items-center justify-between px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
                    <Link href="/" className="flex items-center gap-2">
                        <img
                            src="/assets/images/logo-mark.png?v=2"
                            alt="Dhanode Logo"
                            className="h-20 w-auto object-contain sm:h-28"
                        />
                        <div>
                            <div className="text-xl font-medium tracking-tight">
                                Dhanode
                            </div>
                            <div className="hidden text-[0.65rem] font-medium tracking-[0.2em] text-indigo-600 uppercase sm:block">
                                Secure AI Automation
                            </div>
                        </div>
                    </Link>
                    <Link
                        href="/"
                        className="group inline-flex items-center gap-2 rounded-full border border-slate-200/60 bg-white/70 px-4 py-2 text-sm font-medium text-slate-700 shadow-sm backdrop-blur-md transition hover:bg-white sm:px-6 sm:py-2.5"
                    >
                        <ArrowLeft className="size-4 transition-transform group-hover:-translate-x-1" />
                        Back to Home
                    </Link>
                </header>

                <main className="relative z-10 mx-auto max-w-4xl px-4 py-10 sm:px-6 sm:py-16">
                    <div className="rounded-3xl border border-white/60 bg-white/70 p-8 shadow-[0_8px_30px_rgb(0,0,0,0.04)] backdrop-blur-xl sm:p-14">
                        <div className="mb-10 flex flex-col items-start gap-5 border-b border-slate-200/60 pb-8 sm:flex-row sm:items-center">
                            <div className="flex size-14 shrink-0 items-center justify-center rounded-2xl border border-indigo-200/50 bg-gradient-to-br from-indigo-100 to-purple-100 text-indigo-600 shadow-sm">
                                <Icon className="size-7" />
                            </div>
                            <div>
                                <h1 className="text-3xl font-extrabold tracking-tight text-slate-950 sm:text-4xl">
                                    {page.title}
                                </h1>
                                {page.updated_at && (
                                    <p className="mt-2 text-sm font-bold tracking-widest text-indigo-500/80 uppercase">
                                        Last Updated:{' '}
                                        {formatDate(
                                            new Date(page.updated_at),
                                            '',
                                            {
                                                month: 'long',
                                                day: 'numeric',
                                                year: 'numeric',
                                            },
                                        )}
                                    </p>
                                )}
                            </div>
                        </div>

                        <div
                            className="space-y-4 text-[0.95rem] leading-relaxed font-medium text-slate-600 sm:text-base [&_a]:font-semibold [&_a]:text-indigo-600 [&_a]:underline [&_blockquote]:border-l-4 [&_blockquote]:border-indigo-200 [&_blockquote]:pl-4 [&_h2]:mt-8 [&_h2]:mb-3 [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-slate-950 [&_h3]:mt-6 [&_h3]:mb-2 [&_h3]:text-lg [&_h3]:font-bold [&_h3]:text-slate-900 [&_li]:ml-5 [&_ol]:list-decimal [&_p]:mb-4 [&_table]:w-full [&_table]:border-collapse [&_td]:border [&_td]:border-slate-200 [&_td]:p-2 [&_th]:border [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:p-2 [&_ul]:list-disc"
                            dangerouslySetInnerHTML={{ __html: page.content }}
                        />
                    </div>
                </main>
            </div>
        </>
    );
}
