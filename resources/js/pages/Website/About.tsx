import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    Bot,
    Building2,
    HeartHandshake,
    Target,
    Users,
    Zap,
    Sparkles,
    CheckCircle2,
    ShieldCheck,
} from 'lucide-react';
import WebsiteLayout from '@/layouts/website-layout';

const values = [
    {
        icon: Target,
        title: 'Business-first AI',
        body: 'Your AI should speak your pricing, your policies, your tone and your ground reality — never generic internet guesses.',
        badge: 'Accuracy First',
    },
    {
        icon: HeartHandshake,
        title: 'Humans stay in control',
        body: 'AI clears the repetitive questions. Anything serious, sensitive or complex reaches a human fast.',
        badge: 'Safety Net',
    },
    {
        icon: Zap,
        title: 'Fast setup, useful output',
        body: 'Replying faster to customers should never need a six-month IT project. Here it takes minutes.',
        badge: '5-Min Onboarding',
    },
];

const milestones = [
    ['India-first', 'built around local business follow-up'],
    ['5 min', 'guided onboarding promise'],
    ['24/7', 'customer response coverage'],
    ['Multi', 'business admin support'],
];

export default function About() {
    return (
        <WebsiteLayout>
            <Head title="Our Story - Dhanode" />

            {/* Hero Section */}
            <section className="relative overflow-hidden bg-[linear-gradient(180deg,#ffffff_0%,#f0f8ff_60%,#ffffff_100%)] px-5 pb-20 pt-24">
                <div className="pointer-events-none absolute inset-0">
                    <div className="absolute top-10 right-[15%] h-96 w-96 rounded-full bg-[#0082fb]/12 blur-[120px]" />
                    <div className="absolute top-32 left-[10%] h-[400px] w-[400px] rounded-full bg-cyan-300/18 blur-[130px]" />
                    <div className="absolute inset-0 bg-[linear-gradient(rgba(0,130,251,0.03)_1px,transparent_1px),linear-gradient(90deg,rgba(0,130,251,0.03)_1px,transparent_1px)] bg-[length:64px_64px]" />
                </div>
                
                <div className="relative mx-auto grid max-w-[1240px] gap-12 lg:grid-cols-[0.9fr_1.1fr] lg:items-center">
                    <div>
                        <span className="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-white/80 px-4 py-2 text-xs font-black tracking-wider text-[#0082fb] shadow-[0_10px_30px_rgba(0,130,251,0.08)] backdrop-blur-xl uppercase">
                            <Sparkles className="h-4 w-4" />
                            Our story & mission
                        </span>
                        <h1 className="mt-6 text-[clamp(42px,6vw,76px)] leading-[0.96] font-black tracking-[-0.05em] text-slate-900">
                            Built for businesses where one missed lead{' '}
                            <span className="bg-gradient-to-r from-[#0082fb] via-blue-600 to-indigo-600 bg-clip-text text-transparent">
                                means lost money.
                            </span>
                        </h1>
                        <p className="mt-6 max-w-xl text-lg leading-8 text-slate-600">
                            Dhanode exists for businesses that get questions all day — WhatsApp, campaigns, calls, appointments, forms — and lose money every time a reply comes late.
                        </p>
                        <div className="mt-10 flex flex-wrap items-center gap-4">
                            <Link
                                href="/website/demo"
                                className="group inline-flex h-14 items-center gap-3 rounded-2xl bg-[#0082fb] px-8 text-base font-black text-white shadow-[0_18px_42px_rgba(0,130,251,0.28)] transition-all duration-300 hover:-translate-y-1 hover:bg-[#006fd6] hover:shadow-[0_24px_50px_rgba(0,130,251,0.35)]"
                            >
                                Book Free Demo
                                <ArrowRight className="h-5 w-5 transition-transform group-hover:translate-x-1" />
                            </Link>
                            <Link
                                href="/website/features"
                                className="inline-flex h-14 items-center gap-2 rounded-2xl border border-slate-200 bg-white/80 px-7 text-base font-extrabold text-slate-700 shadow-sm backdrop-blur-md transition-all duration-300 hover:-translate-y-1 hover:border-[#0082fb] hover:text-[#0082fb] hover:shadow-md"
                            >
                                Explore Features
                            </Link>
                        </div>
                    </div>

                    <div className="relative">
                        <div className="absolute -inset-4 rounded-[36px] bg-gradient-to-r from-blue-200/50 to-cyan-200/50 opacity-60 blur-3xl" />
                        <div className="relative overflow-hidden rounded-[32px] border border-blue-100 bg-white/70 p-4 shadow-[0_30px_80px_rgba(15,71,122,0.14)] backdrop-blur-2xl md:p-6 transition-all duration-500 hover:scale-[1.01]">
                            <img
                                src="/images/website/dhanode-dashboard-trust.png"
                                alt="Dhanode dashboard product visual"
                                className="rounded-[22px] shadow-sm border border-slate-100"
                            />
                            <div className="absolute bottom-8 right-8 hidden md:block rounded-2xl border border-blue-100 bg-white/95 p-4 shadow-xl backdrop-blur-xl">
                                <div className="flex items-center gap-3">
                                    <div className="grid h-10 w-10 place-items-center rounded-xl bg-blue-50 text-[#0082fb]">
                                        <ShieldCheck className="h-5 w-5" />
                                    </div>
                                    <div>
                                        <p className="text-xs font-black text-slate-900">100% Privacy Protected</p>
                                        <p className="text-[11px] font-extrabold text-emerald-600">Enterprise Guardrails</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* Milestones / Stats */}
            <section className="bg-slate-50/70 border-y border-slate-100 px-5 py-16">
                <div className="mx-auto max-w-[1240px]">
                    <div className="grid gap-5 grid-cols-2 lg:grid-cols-4">
                        {milestones.map(([value, label]) => (
                            <div
                                key={label}
                                className="group relative overflow-hidden rounded-[26px] border border-slate-200/80 bg-white p-7 text-center shadow-sm backdrop-blur-xl transition-all duration-300 hover:-translate-y-1.5 hover:border-blue-300 hover:shadow-[0_20px_48px_rgba(0,130,251,0.12)]"
                            >
                                <div className="absolute -right-10 -top-10 h-28 w-28 rounded-full bg-blue-50/60 blur-2xl transition group-hover:bg-blue-100/80" />
                                <p className="relative bg-gradient-to-r from-[#0082fb] to-indigo-600 bg-clip-text text-[clamp(36px,4vw,52px)] font-black tracking-tight text-transparent transition-transform duration-300 group-hover:scale-110">
                                    {value}
                                </p>
                                <p className="relative mt-2 text-xs font-extrabold tracking-wider text-slate-500 uppercase sm:text-sm">
                                    {label}
                                </p>
                            </div>
                        ))}
                    </div>
                </div>
            </section>

            {/* Values / Bento Grid */}
            <section className="relative overflow-hidden bg-white px-5 py-24">
                <div className="mx-auto max-w-[1240px]">
                    <div className="mx-auto max-w-3xl text-center">
                        <p className="text-xs font-black tracking-[0.24em] text-[#0082fb] uppercase">
                            Why we build
                        </p>
                        <h2 className="mt-4 text-[clamp(34px,4.5vw,56px)] leading-tight font-black tracking-tight text-slate-900">
                            Follow-up is where growing businesses quietly bleed revenue.
                        </h2>
                        <p className="mt-5 text-lg leading-8 text-slate-600">
                            The goal is simple: answer in seconds, capture cleaner leads and hand over the right chats while the buyer is still hot.
                        </p>
                    </div>

                    <div className="mt-16 grid gap-8 grid-cols-1 md:grid-cols-3">
                        {values.map((value) => {
                            const Icon = value.icon;

                            return (
                                <article
                                    key={value.title}
                                    className="group relative flex flex-col justify-between overflow-hidden rounded-[30px] border border-slate-200/80 bg-white p-8 shadow-sm transition-all duration-300 hover:-translate-y-2 hover:border-blue-300 hover:shadow-[0_24px_60px_rgba(0,130,251,0.14)]"
                                >
                                    <div className="absolute -top-14 -right-14 h-36 w-36 rounded-full bg-blue-50/80 blur-2xl transition-transform duration-500 group-hover:scale-150" />
                                    <div>
                                        <div className="flex items-center justify-between mb-6">
                                            <div className="grid h-14 w-14 place-items-center rounded-2xl bg-blue-50 text-[#0082fb] ring-1 ring-blue-100 transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3">
                                                <Icon className="h-7 w-7" />
                                            </div>
                                            <span className="rounded-full bg-slate-100 px-3 py-1 text-[11px] font-black text-slate-600 uppercase tracking-wider">
                                                {value.badge}
                                            </span>
                                        </div>
                                        <h3 className="text-2xl font-black tracking-tight text-slate-900 transition-colors group-hover:text-[#0082fb]">
                                            {value.title}
                                        </h3>
                                        <p className="mt-4 leading-7 text-slate-600">
                                            {value.body}
                                        </p>
                                    </div>
                                </article>
                            );
                        })}
                    </div>
                </div>
            </section>

            {/* Final Premium Bento Box */}
            <section className="bg-[linear-gradient(180deg,#ffffff_0%,#f0f7ff_100%)] px-5 py-20 pb-32">
                <div className="relative mx-auto overflow-hidden rounded-[40px] border border-blue-100 bg-white shadow-[0_36px_90px_rgba(0,130,251,0.12)] max-w-[1240px]">
                    <div className="absolute top-0 right-0 h-96 w-96 rounded-full bg-cyan-200/30 blur-[100px]" />
                    <div className="absolute bottom-0 left-0 h-80 w-80 rounded-full bg-[#0082fb]/15 blur-[100px]" />
                    
                    <div className="relative grid gap-10 lg:grid-cols-[0.85fr_1.15fr] lg:items-center p-8 md:p-16">
                        <div>
                            <span className="inline-flex items-center gap-2 rounded-full bg-blue-50 px-4 py-2 text-xs font-black tracking-wider text-[#0082fb] uppercase">
                                Global + Local Workflows
                            </span>
                            <h2 className="mt-5 text-[clamp(34px,4.5vw,56px)] leading-[1.02] font-black tracking-[-0.04em] text-slate-900">
                                Built for people who run businesses, not IT departments.
                            </h2>
                            <p className="mt-6 text-lg leading-8 text-slate-600">
                                We obsess over simple setup, straight talk, clean dashboards and automation you can trust at 7 PM on a busy Saturday.
                            </p>
                            <Link
                                href="/website/contact"
                                className="group mt-8 inline-flex h-13 items-center gap-2 rounded-2xl bg-slate-900 px-7 text-sm font-extrabold text-white shadow-md transition-all hover:bg-slate-800 hover:-translate-y-0.5"
                            >
                                Contact Our Team
                                <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1" />
                            </Link>
                        </div>
                        
                        <div className="grid gap-5 sm:grid-cols-2">
                            {[
                                [Bot, 'AI insights for your business'],
                                [Users, 'Lead context for your team'],
                                [Building2, 'Multi-location workflows'],
                                [HeartHandshake, 'Human handover by default'],
                            ].map(([Icon, text]) => {
                                const ItemIcon = Icon as any;
                                return (
                                    <div
                                        key={text as string}
                                        className="group rounded-[24px] border border-blue-50 bg-slate-50/60 p-6 backdrop-blur-md transition-all duration-300 hover:-translate-y-1 hover:border-blue-200 hover:bg-white hover:shadow-[0_16px_40px_rgba(0,130,251,0.10)]"
                                    >
                                        <div className="grid h-12 w-12 place-items-center rounded-xl bg-blue-50 text-[#0082fb] transition-transform group-hover:scale-110">
                                            <ItemIcon className="h-6 w-6" />
                                        </div>
                                        <p className="mt-4 text-base font-black leading-tight text-slate-900">
                                            {text as string}
                                        </p>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                </div>
            </section>
        </WebsiteLayout>
    );
}
