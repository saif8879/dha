import { usePage } from '@inertiajs/react';
import TutorialLink from '@/components/tutorial-link';

export default function Heading({
    title,
    description,
    variant = 'default',
}: {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
}) {
    const { url } = usePage();
    const heroPrefixes = [
        '/admin',
        '/whatsapp',
        '/customers',
        '/sales',
        '/automation',
        '/marketing',
    ];
    const isWorkspaceHero =
        variant === 'default' &&
        heroPrefixes.some((prefix) => url.startsWith(prefix));

    if (isWorkspaceHero) {
        return (
            <section className="relative w-full min-w-0 flex-1 overflow-hidden rounded-3xl bg-[linear-gradient(125deg,#172554_0%,#312e81_52%,#4f46e5_100%)] px-6 py-7 text-white shadow-[0_24px_70px_rgba(49,46,129,0.24)] md:px-8 md:py-8 print:hidden">
                <div className="absolute -top-20 -right-16 size-64 rounded-full bg-blue-400/20 blur-3xl" />
                <div className="absolute -bottom-24 left-1/3 size-56 rounded-full bg-violet-300/15 blur-3xl" />
                <div className="relative max-w-3xl">
                    <div className="mb-3 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-semibold tracking-[0.14em] text-indigo-100 uppercase backdrop-blur">
                        Admin workspace
                    </div>
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <h1 className="text-3xl font-bold tracking-tight md:text-4xl">
                            {title}
                        </h1>
                        <TutorialLink />
                    </div>
                    {description && (
                        <p className="mt-3 max-w-2xl text-sm leading-6 text-indigo-100 md:text-base">
                            {description}
                        </p>
                    )}
                </div>
            </section>
        );
    }

    return (
        <header className={variant === 'small' ? '' : 'mb-8 space-y-1'}>
            <div className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                <h2
                    className={
                        variant === 'small'
                            ? 'mb-0.5 text-base font-medium text-slate-950 dark:text-white'
                            : 'text-xl font-medium tracking-tight text-slate-950 md:text-2xl dark:text-white'
                    }
                >
                    {title}
                </h2>
                <TutorialLink />
            </div>
            {description && (
                <p className="max-w-3xl text-sm leading-6 font-medium text-slate-600 dark:text-slate-300">
                    {description}
                </p>
            )}
        </header>
    );
}
