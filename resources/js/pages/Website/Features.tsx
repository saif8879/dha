import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    BarChart3,
    Bot,
    CheckCircle2,
    ClipboardCheck,
    CreditCard,
    FileCheck2,
    Globe2,
    Headphones,
    Instagram,
    Mail,
    Megaphone,
    MessageCircle,
    PhoneCall,
    RefreshCw,
    Rocket,
    ShieldCheck,
    Sparkles,
    Target,
    UserCheck,
    Users,
    Workflow,
    Zap,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import WebsiteLayout from '@/layouts/website-layout';

const sourceChannels = [
    {
        name: 'Instagram',
        body: 'DMs, story replies and campaign clicks flow straight into one clean CRM view.',
        tone: 'from-[#feda75] via-[#d62976] to-[#4f5bd5]',
        icon: Instagram,
    },
    {
        name: 'Justdial',
        body: 'Local calls, missed enquiries and service requests — organised before chaos starts.',
        tone: 'from-[#ff8a00] via-[#ff5a00] to-[#ef4444]',
        icon: PhoneCall,
    },
    {
        name: 'IndiaMART',
        body: 'B2B buyers move from enquiry to quotation to follow-up without manual pushing.',
        tone: 'from-[#0ea5e9] via-[#2563eb] to-[#1d4ed8]',
        icon: Globe2,
    },
    {
        name: 'WhatsApp',
        body: 'Every chat becomes a customer record with replies, reminders and clear next actions.',
        tone: 'from-[#25d366] via-[#10b981] to-[#059669]',
        icon: MessageCircle,
    },
];

const journeySteps = [
    {
        title: 'Ads / Website / WhatsApp',
        body: 'Buyers arrive from campaigns, landing pages, search, Instagram, Justdial, IndiaMART and WhatsApp.',
        icon: Megaphone,
    },
    {
        title: 'Lead Captured',
        body: 'Name, phone, requirement, source, intent and urgency — captured clean, every single time.',
        icon: ClipboardCheck,
    },
    {
        title: 'CRM Record Created',
        body: 'Each enquiry turns into a full customer profile — history, notes, tags and next actions.',
        icon: Users,
    },
    {
        title: 'AI Qualification',
        body: 'AI asks the smart questions and learns need, budget, location and buying timeline.',
        icon: Bot,
    },
    {
        title: 'Lead Scoring',
        body: 'Hot, warm and cold get separated — your team spends time only where money is closest.',
        icon: Target,
    },
    {
        title: 'Auto Assignment',
        body: 'Every lead reaches the right person by product, city, source, priority or workload.',
        icon: UserCheck,
    },
    {
        title: 'Sales Pipeline',
        body: 'Watch every deal move — enquiry, call, demo, quotation, negotiation and final payment.',
        icon: BarChart3,
    },
    {
        title: 'WhatsApp + Email + AI Calls',
        body: 'Follow up on WhatsApp, email and AI-assisted calls — with full conversation context in hand.',
        icon: PhoneCall,
    },
    {
        title: 'Meeting / Demo Scheduled',
        body: 'Demos get booked, reminders go out, and the customer never forgets to show up.',
        icon: Rocket,
    },
    {
        title: 'Proposal / Quotation',
        body: 'Proposals, pricing, service details and quotation updates go out from one workspace.',
        icon: FileCheck2,
    },
    {
        title: 'Negotiation',
        body: 'Objections, discounts, approvals and decision timelines stay visible to the whole team.',
        icon: Workflow,
    },
    {
        title: 'Payment',
        body: 'Won deals roll straight into payment tracking, invoice follow-up and finance view.',
        icon: CreditCard,
    },
    {
        title: 'Customer Onboarding',
        body: 'New customers get guided through setup, documents, training and their first success.',
        icon: CheckCircle2,
    },
    {
        title: 'Support & Success Management',
        body: 'Questions, service issues, renewals and customer health — handled from the same record.',
        icon: Headphones,
    },
    {
        title: 'Renewal / Upsell / Referral',
        body: 'History and happiness signals trigger renewals, upsells and referrals at the right moment.',
        icon: RefreshCw,
    },
    {
        title: 'Long-Term Customer',
        body: 'Turn one-time buyers into customers who keep coming back.',
        icon: ShieldCheck,
    },
];

const featureCards = [
    {
        icon: MessageCircle,
        title: 'WhatsApp command center',
        body: 'Chats, lead context, reminders, templates and handovers — commanded from one single screen.',
    },
    {
        icon: Bot,
        title: 'AI qualification engine',
        body: 'Asks the right questions, reads buyer intent, summarises chats and suggests the next move.',
    },
    {
        icon: PhoneCall,
        title: 'AI voice follow-up',
        body: 'Your team walks into every call with AI-built context, prompts and full readiness.',
    },
    {
        icon: Workflow,
        title: 'Automation workflows',
        body: 'Build flows for assignment, reminders, status updates, lost-lead revival and onboarding.',
    },
    {
        icon: Mail,
        title: 'Email + campaign follow-up',
        body: 'WhatsApp, email and sales follow-up stay in sync — no lead falls between the tools.',
    },
    {
        icon: BarChart3,
        title: 'Revenue visibility',
        body: 'Contacts, lead analytics, live deals, revenue movement and team workload — one clean view.',
    },
];

export default function Features() {
    return (
        <WebsiteLayout>
            <Head title="Features - Dhanode" />

            <section className="relative overflow-hidden bg-[linear-gradient(180deg,#ffffff_0%,#f4f9ff_54%,#ffffff_100%)] px-5 pt-16 pb-12">
                <div className="pointer-events-none absolute inset-0">
                    <div className="absolute top-24 left-[7%] h-72 w-72 rounded-full bg-[#0082fb]/14 blur-[100px]" />
                    <div className="absolute right-[4%] bottom-10 h-96 w-96 rounded-full bg-cyan-300/20 blur-[120px]" />
                    <div className="absolute inset-0 bg-[linear-gradient(rgba(0,130,251,0.035)_1px,transparent_1px),linear-gradient(90deg,rgba(0,130,251,0.035)_1px,transparent_1px)] bg-[length:76px_76px]" />
                </div>

                <div className="relative mx-auto max-w-[1240px]">
                    <div className="grid gap-10 lg:grid-cols-[0.9fr_1.1fr] lg:items-center">
                        <div>
                            <span className="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-white/80 px-4 py-2 text-sm font-extrabold text-[#0082fb] shadow-[0_10px_30px_rgba(0,130,251,0.08)] backdrop-blur-xl">
                                <Sparkles className="h-4 w-4" />
                                Complete customer journey
                            </span>
                            <h1 className="mt-6 text-[clamp(42px,6vw,78px)] leading-[0.95] font-black tracking-[-0.055em] text-slate-900">
                                From first "Hello" to{' '}
                                <span className="bg-gradient-to-r from-[#0082fb] via-[#2563eb] to-cyan-500 bg-clip-text text-transparent">
                                    lifelong customer.
                                </span>
                            </h1>
                            <p className="mt-6 max-w-2xl text-lg leading-8 text-slate-600">
                                Instagram, Justdial, IndiaMART, WhatsApp, CRM, AI
                                qualification, pipeline, payments, onboarding,
                                support and renewal — one premium operating
                                system runs it all.
                            </p>
                            <div className="mt-8 flex flex-wrap gap-3">
                                <Link
                                    href="/website/demo"
                                    className="inline-flex h-12 items-center justify-center rounded-2xl bg-[#0082fb] px-7 text-sm font-black text-white shadow-[0_16px_36px_rgba(0,130,251,0.25)] transition hover:-translate-y-0.5 hover:bg-[#006fd6]"
                                >
                                    Book premium demo
                                </Link>
                                <Link
                                    href="/website/contact"
                                    className="inline-flex h-12 items-center justify-center gap-2 rounded-2xl border border-blue-100 bg-white px-7 text-sm font-black text-slate-700 transition hover:border-[#0082fb] hover:text-[#0082fb]"
                                >
                                    Talk to us
                                    <ArrowRight className="h-4 w-4" />
                                </Link>
                            </div>
                        </div>

                        <JourneyPreview />
                    </div>
                </div>
            </section>

            <section className="bg-white px-5 py-14">
                <div className="mx-auto max-w-[1240px]">
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        {sourceChannels.map((source) => (
                            <SourceCard key={source.name} {...source} />
                        ))}
                    </div>
                </div>
            </section>

            <section className="relative overflow-hidden bg-[linear-gradient(180deg,#ffffff_0%,#f5faff_100%)] px-5 py-20 text-slate-900">
                <div className="pointer-events-none absolute inset-0">
                    <div className="absolute top-10 right-[15%] h-96 w-96 rounded-full bg-[#0082fb]/10 blur-[120px]" />
                    <div className="absolute bottom-20 left-[10%] h-80 w-80 rounded-full bg-cyan-300/15 blur-[100px]" />
                </div>
                <div className="relative mx-auto max-w-[1240px]">
                    <div className="grid gap-12 lg:grid-cols-[0.75fr_1.25fr] lg:items-start">
                        <div className="lg:sticky lg:top-32">
                            <p className="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-white/80 px-4 py-2 text-sm font-extrabold text-[#0082fb] shadow-sm backdrop-blur-xl">
                                <Sparkles className="h-4 w-4" />
                                Journey automation
                            </p>
                            <h2 className="mt-6 text-[clamp(38px,5vw,60px)] leading-[1.02] font-black tracking-[-0.045em]">
                                One flow. Zero leads falling between tools.
                            </h2>
                            <p className="mt-5 text-lg leading-8 text-slate-600">
                                Replace seven scattered tools with one living
                                customer timeline — capture, qualify, assign,
                                sell, collect, onboard and grow.
                            </p>
                            <div className="mt-8 grid gap-4 sm:grid-cols-3 lg:grid-cols-1">
                                {[
                                    ['0 lost context', 'Conversation history'],
                                    ['24/7 ready', 'AI + automation'],
                                    ['Team aligned', 'Sales + support'],
                                ].map(([value, label]) => (
                                    <div
                                        key={label}
                                        className="rounded-2xl border border-blue-100 bg-white/60 p-5 shadow-sm backdrop-blur-xl"
                                    >
                                        <p className="text-2xl font-black text-[#0082fb]">
                                            {value}
                                        </p>
                                        <p className="mt-1.5 text-xs font-bold tracking-[0.16em] text-slate-400 uppercase">
                                            {label}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            {journeySteps.map((step, index) => (
                                <JourneyStep
                                    key={step.title}
                                    step={step}
                                    index={index}
                                />
                            ))}
                        </div>
                    </div>
                </div>
            </section>

            <section className="bg-[linear-gradient(180deg,#ffffff_0%,#f5faff_100%)] px-5 py-16">
                <div className="mx-auto max-w-[1240px]">
                    <div className="mx-auto max-w-3xl text-center">
                        <p className="text-sm font-black tracking-[0.24em] text-[#0082fb] uppercase">
                            Core modules
                        </p>
                        <h2 className="mt-4 text-[clamp(34px,4.4vw,56px)] leading-tight font-black tracking-[-0.045em] text-slate-900">
                            Everything your team needs after a customer says
                            “interested”.
                        </h2>
                    </div>

                    <div className="mt-9 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                        {featureCards.map((feature) => (
                            <FeatureCard key={feature.title} {...feature} />
                        ))}
                    </div>
                </div>
            </section>

            <section className="bg-white px-5 py-16">
                <div className="mx-auto grid max-w-[1240px] gap-6 rounded-[34px] border border-blue-100 bg-[linear-gradient(135deg,#f0f8ff_0%,#ffffff_50%,#ecfeff_100%)] p-6 shadow-[0_26px_70px_rgba(15,71,122,0.09)] md:p-8 lg:grid-cols-[1fr_auto] lg:items-center">
                    <div>
                        <p className="text-sm font-black tracking-[0.24em] text-[#0082fb] uppercase">
                            Built for real business follow-up
                        </p>
                        <h2 className="mt-3 text-3xl font-black tracking-[-0.04em] text-slate-900 md:text-5xl">
                            Catch every lead, close it faster, and never let a
                            customer go cold.
                        </h2>
                        <p className="mt-4 max-w-3xl text-base leading-7 text-slate-600 md:text-lg">
                            Instagram, Justdial, IndiaMART, WhatsApp, website, ads
                            or a direct call — wherever it starts, the next action
                            stays visible on one screen.
                        </p>
                    </div>
                    <Link
                        href="/website/demo"
                        className="inline-flex h-14 items-center justify-center gap-3 rounded-2xl bg-[#0082fb] px-8 text-base font-black text-white shadow-[0_18px_42px_rgba(0,130,251,0.28)] transition hover:-translate-y-0.5 hover:bg-[#006fd6]"
                    >
                        See live workflow
                        <ArrowRight className="h-5 w-5" />
                    </Link>
                </div>
            </section>
        </WebsiteLayout>
    );
}

function JourneyPreview() {
    return (
        <div className="relative overflow-hidden rounded-[34px] border border-blue-100 bg-white/88 p-5 shadow-[0_28px_80px_rgba(15,71,122,0.12)] backdrop-blur-xl md:p-7">
            <div className="absolute -top-20 right-10 h-56 w-56 rounded-full bg-cyan-200/40 blur-3xl" />
            <div className="absolute -bottom-28 left-8 h-72 w-72 rounded-full bg-[#0082fb]/12 blur-3xl" />
            <div className="relative rounded-[28px] border border-blue-100 bg-[linear-gradient(180deg,#ffffff_0%,#f6fbff_100%)] p-5">
                <div className="flex items-center justify-between gap-4">
                    <div>
                        <p className="text-xs font-black tracking-[0.18em] text-slate-400 uppercase">
                            Live customer path
                        </p>
                        <h2 className="mt-1 text-2xl font-black tracking-[-0.04em] text-slate-900">
                            Capture → Convert → Grow
                        </h2>
                    </div>
                    <span className="grid h-12 w-12 place-items-center rounded-2xl bg-[#0082fb] text-white shadow-[0_14px_32px_rgba(0,130,251,0.25)]">
                        <Zap className="h-6 w-6" />
                    </span>
                </div>

                <div className="mt-6 grid gap-3">
                    {[
                        ['New enquiry', 'Instagram / WhatsApp / IndiaMART'],
                        ['AI qualification', 'Need, budget, urgency, source'],
                        ['Sales action', 'Assigned, followed-up, scheduled'],
                        ['Revenue loop', 'Payment, onboarding, renewal'],
                    ].map(([title, detail], index) => (
                        <div
                            key={title}
                            className="flex items-center gap-4 rounded-2xl border border-blue-100 bg-white p-4 shadow-sm"
                        >
                            <span className="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-blue-50 text-sm font-black text-[#0082fb]">
                                {index + 1}
                            </span>
                            <div>
                                <p className="font-black text-slate-900">
                                    {title}
                                </p>
                                <p className="text-sm font-semibold text-slate-500">
                                    {detail}
                                </p>
                            </div>
                            <CheckCircle2 className="ml-auto h-5 w-5 text-emerald-500" />
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}

function SourceCard({
    name,
    body,
    tone,
    icon: Icon,
}: {
    name: string;
    body: string;
    tone: string;
    icon: LucideIcon;
}) {
    return (
        <article className="group relative flex flex-col justify-between min-h-[240px] overflow-hidden rounded-[28px] border border-blue-100 bg-white p-6 shadow-sm transition-all duration-300 hover:-translate-y-2 hover:border-blue-300 hover:shadow-[0_24px_54px_rgba(15,71,122,0.14)]">
            <div
                className={`absolute -top-16 -right-14 h-40 w-40 rounded-full bg-gradient-to-br ${tone} opacity-20 blur-2xl transition-all duration-500 group-hover:scale-150 group-hover:opacity-30`}
            />
            <div>
                <div
                    className={`grid h-14 w-14 place-items-center rounded-2xl bg-gradient-to-br ${tone} text-white shadow-[0_16px_34px_rgba(15,23,42,0.12)] transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3`}
                >
                    <Icon className="h-7 w-7" />
                </div>
                <h3 className="mt-6 text-2xl font-black tracking-[-0.03em] text-slate-900 transition-colors group-hover:text-[#0082fb]">
                    {name}
                </h3>
                <p className="mt-3 text-sm leading-relaxed text-slate-600">{body}</p>
            </div>
            <div className="mt-5 inline-flex items-center gap-2 rounded-full bg-blue-50/80 px-3.5 py-1.5 text-xs font-extrabold text-[#0082fb] transition-colors group-hover:bg-blue-100">
                <span className="h-2 w-2 rounded-full bg-current transition-transform group-hover:scale-125" />
                Connect lead source
            </div>
        </article>
    );
}

function JourneyStep({
    step,
    index,
}: {
    step: {
        title: string;
        body: string;
        icon: LucideIcon;
    };
    index: number;
}) {
    const Icon = step.icon;

    return (
        <article className="group relative rounded-[24px] border border-blue-50 bg-white/90 p-6 shadow-[0_12px_32px_rgba(15,71,122,0.06)] backdrop-blur-xl transition-all duration-300 hover:-translate-y-1.5 hover:border-blue-300 hover:shadow-[0_22px_48px_rgba(0,130,251,0.14)]">
            <div className="flex items-start gap-4">
                <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-blue-50 text-[#0082fb] shadow-sm transition-transform duration-300 group-hover:scale-110 group-hover:bg-[#0082fb] group-hover:text-white">
                    <Icon className="h-6 w-6" />
                </span>
                <div>
                    <p className="text-xs font-black tracking-[0.18em] text-[#0082fb] uppercase">
                        Step {String(index + 1).padStart(2, '0')}
                    </p>
                    <h3 className="mt-1.5 text-lg font-black text-slate-900 transition-colors group-hover:text-[#0082fb]">
                        {step.title}
                    </h3>
                    <p className="mt-2 text-sm leading-relaxed text-slate-600">
                        {step.body}
                    </p>
                </div>
            </div>
        </article>
    );
}

function FeatureCard({
    icon: Icon,
    title,
    body,
}: {
    icon: LucideIcon;
    title: string;
    body: string;
}) {
    return (
        <article className="group relative overflow-hidden rounded-[26px] border border-blue-100 bg-white p-7 shadow-sm transition-all duration-300 hover:-translate-y-2 hover:border-blue-300 hover:shadow-[0_22px_50px_rgba(0,130,251,0.14)]">
            <div className="absolute -top-12 -right-12 h-32 w-32 rounded-full bg-blue-50/60 blur-xl transition-transform duration-500 group-hover:scale-150" />
            <div className="relative z-10">
                <div className="grid h-13 w-13 place-items-center rounded-2xl bg-blue-50 text-[#0082fb] transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3">
                    <Icon className="h-6 w-6" />
                </div>
                <h3 className="mt-6 text-2xl font-black tracking-[-0.03em] text-slate-900 transition-colors group-hover:text-[#0082fb]">
                    {title}
                </h3>
                <p className="mt-3 text-base leading-7 text-slate-600">{body}</p>
            </div>
        </article>
    );
}
