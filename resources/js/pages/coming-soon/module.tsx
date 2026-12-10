import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarClock,
    CheckCircle2,
    Linkedin,
    Megaphone,
    PhoneCall,
    ShieldCheck,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type Props = {
    module: 'meta_ads' | 'linkedin_automation' | 'ai_voice_calling';
    title: string;
    eyebrow: string;
    description: string;
    capabilities: string[];
    launchDate: string | null;
    launchLabel: string;
    daysRemaining: number | null;
    status: 'coming_soon';
};

const moduleStyles = {
    meta_ads: {
        icon: Megaphone,
        gradient: 'from-blue-600 via-indigo-600 to-violet-600',
        glow: 'bg-blue-300/30',
    },
    linkedin_automation: {
        icon: Linkedin,
        gradient: 'from-sky-600 via-blue-700 to-indigo-700',
        glow: 'bg-sky-300/30',
    },
    ai_voice_calling: {
        icon: PhoneCall,
        gradient: 'from-violet-600 via-fuchsia-600 to-rose-500',
        glow: 'bg-fuchsia-300/30',
    },
} as const;

export default function ComingSoonModule({
    module,
    title,
    eyebrow,
    description,
    capabilities,
    launchDate,
    launchLabel,
    daysRemaining,
}: Props) {
    const style = moduleStyles[module];
    const Icon = style.icon;

    return (
        <>
            <Head title={`${title} — Coming soon`} />
            <div className="relative flex min-h-full flex-1 overflow-hidden bg-slate-50 px-4 py-8 sm:px-6 lg:px-8 dark:bg-slate-950">
                <div className={`pointer-events-none absolute -top-24 -right-16 size-80 rounded-full blur-3xl ${style.glow}`} />
                <div className="mx-auto flex w-full max-w-6xl flex-col gap-6">
                    <Button asChild variant="ghost" className="w-fit">
                        <Link href="/dashboard">
                            <ArrowLeft className="size-4" />
                            Back to dashboard
                        </Link>
                    </Button>

                    <section className={`relative overflow-hidden rounded-[32px] bg-gradient-to-br ${style.gradient} px-6 py-10 text-white shadow-2xl sm:px-10 sm:py-14`}>
                        <div className="absolute top-0 right-0 size-72 translate-x-1/3 -translate-y-1/3 rounded-full bg-white/15 blur-3xl" />
                        <div className="relative max-w-3xl">
                            <div className="flex size-14 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/25 backdrop-blur">
                                <Icon className="size-7" />
                            </div>
                            <p className="mt-6 text-xs font-bold tracking-[0.22em] text-white/75 uppercase">{eyebrow}</p>
                            <div className="mt-3 flex flex-wrap items-center gap-3">
                                <h1 className="text-4xl font-black tracking-tight sm:text-5xl">{title}</h1>
                                <Badge className="border-white/20 bg-white/15 text-white hover:bg-white/15">Coming soon</Badge>
                            </div>
                            <p className="mt-5 max-w-2xl text-base leading-7 text-white/85 sm:text-lg">{description}</p>

                            <div className="mt-8 inline-flex flex-wrap items-center gap-3 rounded-2xl border border-white/20 bg-white/10 px-4 py-3 backdrop-blur">
                                <CalendarClock className="size-5" />
                                <div>
                                    <div className="text-xs font-semibold tracking-wide text-white/70 uppercase">Planned availability</div>
                                    <div className="font-bold">
                                        {launchLabel}
                                        {launchDate && daysRemaining !== null && ` · ${daysRemaining} days remaining`}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <div className="grid gap-6 lg:grid-cols-[1fr_320px]">
                        <Card className="rounded-3xl border-slate-200/80 shadow-sm dark:border-slate-800">
                            <CardContent className="p-6 sm:p-8">
                                <h2 className="text-xl font-bold">What is planned</h2>
                                <div className="mt-5 grid gap-4 sm:grid-cols-2">
                                    {capabilities.map((capability) => (
                                        <div key={capability} className="flex gap-3 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                                            <CheckCircle2 className="mt-0.5 size-5 shrink-0 text-emerald-600" />
                                            <span className="text-sm leading-6 text-slate-700 dark:text-slate-200">{capability}</span>
                                        </div>
                                    ))}
                                </div>
                            </CardContent>
                        </Card>

                        <Card className="rounded-3xl border-amber-200 bg-amber-50/70 shadow-sm dark:border-amber-900 dark:bg-amber-950/20">
                            <CardContent className="p-6">
                                <ShieldCheck className="size-8 text-amber-700 dark:text-amber-400" />
                                <h2 className="mt-4 text-lg font-bold">Not active yet</h2>
                                <p className="mt-2 text-sm leading-6 text-muted-foreground">
                                    This page is a release preview. No provider connection, campaign, outreach or call will be started from it.
                                </p>
                                <Button asChild variant="outline" className="mt-5 w-full bg-white dark:bg-slate-900">
                                    <Link href="/support">Contact support</Link>
                                </Button>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}
