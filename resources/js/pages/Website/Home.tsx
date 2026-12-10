import { useEffect, useRef, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import gsap from 'gsap';
import {
    ArrowRight,
    Bot,
    Building2,
    Calculator,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronUp,
    FileText,
    Flame,
    GraduationCap,
    Handshake,
    HelpCircle,
    Home as HomeIcon,
    MessageCircle,
    Mic,
    Pause,
    Plane,
    Play,
    RotateCcw,
    ShieldCheck,
    Sparkles,
    Stethoscope,
    Store,
    Target,
    TrendingUp,
    Upload,
    Users,
    WalletCards,
    Zap,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import WebsiteLayout from '@/layouts/website-layout';

const brand = {
    name: 'Dhanode',
    dashboardAlt: 'Dhanode dashboard',
};

const heroStats = [
    ['Under 5 min', 'business setup path'],
    ['24/7', 'lead capture visibility'],
    ['Human safe', 'handover with context'],
];

const trustSignals = [
    'India, UAE & global-ready workflows',
    'WhatsApp-first lead capture',
    'Human handover with full context',
    'Privacy-aware business knowledge',
];

const trustProof = [
    {
        icon: ShieldCheck,
        title: 'Your AI speaks your ground reality',
        body: 'Replies are grounded in your uploaded pricing, brochures, service rules, FAQs, and policies — never generic guesses.',
    },
    {
        icon: MessageCircle,
        title: 'Built around real customer conversations',
        body: 'WhatsApp chats, missed enquiries, ad leads, appointments, and handovers stay organized in one visible timeline.',
    },
    {
        icon: Upload,
        title: 'Fast setup for non-technical teams',
        body: 'Upload documents, test responses live, connect WhatsApp, and start capturing leads in under 5 minutes.',
    },
];

const promoCapabilities = [
    {
        icon: Users,
        title: 'Lead Management CRM',
        body: 'Capture every enquiry with source, buying intent, urgency, and assigned owner.',
        stat: '100+ channels',
    },
    {
        icon: Mic,
        title: 'AI Voice Agent',
        body: 'Natural human-like AI voice that dials, answers questions, and qualifies buyer readiness.',
        stat: '24/7 support',
    },
    {
        icon: MessageCircle,
        title: 'WhatsApp Call & Message',
        body: 'Reply, qualify, launch campaigns, and follow up directly on WhatsApp.',
        stat: 'No extra app',
    },
];

const guardrailSteps = [
    ['Customer asks', 'Pricing + delivery timeline'],
    ['AI checks', 'Files, products, policies'],
    ['Lead captured', 'Phone, budget, intent'],
    ['Team action', 'Assign, call, close'],
];

const industryThemes = [
    {
        badge: 'bg-red-50 text-red-500 ring-red-100',
        glow: 'group-hover:bg-red-50/40',
    },
    {
        badge: 'bg-blue-50 text-blue-500 ring-blue-100',
        glow: 'group-hover:bg-blue-50/40',
    },
    {
        badge: 'bg-emerald-50 text-emerald-500 ring-emerald-100',
        glow: 'group-hover:bg-emerald-50/40',
    },
    {
        badge: 'bg-purple-50 text-purple-500 ring-purple-100',
        glow: 'group-hover:bg-purple-50/40',
    },
    {
        badge: 'bg-amber-50 text-amber-500 ring-amber-100',
        glow: 'group-hover:bg-amber-50/40',
    },
    {
        badge: 'bg-pink-50 text-pink-500 ring-pink-100',
        glow: 'group-hover:bg-pink-50/40',
    },
    {
        badge: 'bg-cyan-50 text-cyan-500 ring-cyan-100',
        glow: 'group-hover:bg-cyan-50/40',
    },
    {
        badge: 'bg-indigo-50 text-indigo-500 ring-indigo-100',
        glow: 'group-hover:bg-indigo-50/40',
    },
];

const modules = [
    {
        icon: Users,
        title: 'Lead Management',
        body: 'Every enquiry becomes a clean lead record with phone, need, source, and urgency.',
        bullets: ['Hot lead tags', 'Team handover', 'Follow-up reminders'],
    },
    {
        icon: Bot,
        title: 'AI Knowledge & Replies',
        body: 'Train business-specific AI support from PDFs, docs, sheets, FAQs, and catalogues.',
        bullets: [
            'Knowledge-based replies',
            'Guardrails',
            'Multilingual answers',
        ],
    },
    {
        icon: MessageCircle,
        title: 'WhatsApp + Marketing Automation',
        body: 'Connect WhatsApp, run campaigns, publish social posts, and route customers.',
        bullets: [
            'WhatsApp connection',
            'Campaign templates',
            'Social post publishing',
        ],
    },
];

const darkFeatures = [
    {
        icon: ShieldCheck,
        title: 'Replies from Business Knowledge',
        body: 'Answers are grounded in your uploaded files, services, pricing, FAQs, policies, and sales scripts.',
        metric: '100%',
        label: 'business-trained',
        bullets: ['PDF, DOC, Excel, CSV', 'Guarded replies', 'Human fallback'],
        tone: 'from-[#0082fb] to-[#38bdf8]',
    },
    {
        icon: Target,
        title: 'Lead Capture Built In',
        body: 'Name, phone, requirement, budget, source, city, and intent are captured naturally during the chat.',
        metric: '0',
        label: 'manual copy-paste',
        bullets: ['Auto lead profile', 'Source tracking', 'Priority signals'],
        tone: 'from-[#7c3aed] to-[#0082fb]',
    },
    {
        icon: Users,
        title: 'Human Handover Ready',
        body: 'When a customer is serious, stuck, or high-value, the right person gets notified with full context.',
        metric: '<1m',
        label: 'handover alert',
        bullets: ['Owner assignment', 'Conversation summary', 'Next action'],
        tone: 'from-[#10b981] to-[#22d3ee]',
    },
    {
        icon: Building2,
        title: 'Multi-Business Admin Panel',
        body: 'Run separate workspaces for branches, brands, teams, services, or clients without mixing data.',
        metric: 'Unlimited',
        label: 'workspace control',
        bullets: ['Branch-wise CRM', 'Team roles', 'Clean reports'],
        tone: 'from-[#f59e0b] to-[#0082fb]',
    },
];

const timeline = [
    [
        'Add business details',
        'Tell the AI what you sell, where you operate, and how you speak.',
    ],
    [
        'Upload PDF, DOC, Excel, or CSV',
        'Drop your knowledge files and let the platform prepare answers.',
    ],
    [
        'Preview AI answers',
        'Test real customer questions before anything goes live.',
    ],
    ['Connect WhatsApp', 'Go live with WhatsApp customer conversations.'],
    [
        'Start capturing leads',
        'Receive serious buyer alerts with complete context.',
    ],
];

type Industry = {
    name: string;
    icon: LucideIcon;
    useCase: string;
    field: string;
    benefit: string;
};

const industries: Industry[] = [
    {
        name: 'Real Estate',
        icon: HomeIcon,
        useCase: 'Qualify property buyers',
        field: 'Budget + location',
        benefit: 'Broker gets hot alerts',
    },
    {
        name: 'Education',
        icon: GraduationCap,
        useCase: 'Answer admission questions',
        field: 'Course interest',
        benefit: 'Counsellor follow-up',
    },
    {
        name: 'Clinics',
        icon: Stethoscope,
        useCase: 'Handle appointment queries',
        field: 'Preferred slot',
        benefit: 'Reception handover',
    },
    {
        name: 'Travel',
        icon: Plane,
        useCase: 'Collect trip requirements',
        field: 'Destination + dates',
        benefit: 'Faster quote routing',
    },
    {
        name: 'Local Services',
        icon: Building2,
        useCase: 'Book service enquiries',
        field: 'Area + issue',
        benefit: 'Technician assignment',
    },
    {
        name: 'Finance',
        icon: WalletCards,
        useCase: 'Pre-screen product fit',
        field: 'Income range',
        benefit: 'Advisor callback',
    },
    {
        name: 'Retail',
        icon: Store,
        useCase: 'Reply on product availability',
        field: 'SKU + quantity',
        benefit: 'Store lead capture',
    },
    {
        name: 'Agencies',
        icon: Handshake,
        useCase: 'Qualify project briefs',
        field: 'Scope + budget',
        benefit: 'Sales team alert',
    },
];

const metrics = [
    ['5 min', 'setup time'],
    ['24/7', 'support availability'],
    ['100%', 'business-specific knowledge'],
    ['<1 min', 'hot lead notification'],
    ['Multi', 'business support'],
];

const stories = [
    [
        'Education team',
        'Admission questions are answered from approved course data, then serious enquiries move to counsellor follow-up.',
        '24/7',
        'student enquiry coverage',
    ],
    [
        'Real estate sales',
        'Property buyers are qualified by budget, location, and urgency before handover to the right broker.',
        '<1 min',
        'hot-lead routing',
    ],
    [
        'Service business',
        'Missed WhatsApp messages become trackable customer records with owner, source, and next follow-up.',
        '0',
        'lost conversations',
    ],
];

const clientLogos = [
    { src: '/images/clients/AKC-hub.jpg', alt: 'AKC Hub' },
    { src: '/images/clients/Artist-eye.jpg', alt: 'Artist Eye' },
    { src: '/images/clients/assembage.png', alt: 'Assembage' },
    { src: '/images/clients/cherry-holiday.jpg', alt: 'Cherry Holiday' },
    { src: '/images/clients/dreemtree.jpg', alt: 'Dreemtree' },
    { src: '/images/clients/enriching.jpg', alt: 'Enriching' },
    { src: '/images/clients/maya.png', alt: 'Maya' },
    {
        src: '/images/clients/nileegames_logo_opaque.png',
        alt: 'Nilee Games',
    },
    { src: '/images/clients/png-diamonds.jpg', alt: 'PNG Diamonds' },
    { src: '/images/clients/toonz.png', alt: 'Toonz' },
    { src: '/images/clients/vaas-global.jpg', alt: 'Vaas Global' },
    { src: '/images/clients/z-academy.jpg', alt: 'Z Academy' },
];

function ThreeDWheelShowcase() {
    const wheelRef = useRef<HTMLDivElement>(null);
    const tweenRef = useRef<gsap.core.Tween | null>(null);
    const [isPlaying, setIsPlaying] = useState(true);
    const [, setCurrentAngle] = useState(0);

    const wheelItems = [
        {
            title: 'WhatsApp Automation',
            icon: MessageCircle,
            badge: 'Instant Replies',
            desc: 'Auto-reply to incoming customer chats 24/7 with zero delay.',
            color: 'from-[#0082fb] to-indigo-600',
            bgGlow: 'rgba(0,130,251,0.25)',
        },
        {
            title: 'AI PDF Knowledge',
            icon: Bot,
            badge: 'Grounding',
            desc: 'Train AI from your catalogues, pricing sheets & policy PDFs.',
            color: 'from-purple-600 to-indigo-600',
            bgGlow: 'rgba(147,51,234,0.25)',
        },
        {
            title: 'Lead Capture CRM',
            icon: Target,
            badge: 'Auto Scoring',
            desc: 'Identify high-intent buyers and assign intent tags automatically.',
            color: 'from-emerald-500 to-teal-600',
            bgGlow: 'rgba(16,185,129,0.25)',
        },
        {
            title: 'AI Voice Agent',
            icon: Mic,
            badge: 'Smart Calls',
            desc: 'Handle voice callbacks with context-aware AI conversation.',
            color: 'from-cyan-500 to-blue-600',
            bgGlow: 'rgba(6,182,212,0.25)',
        },
        {
            title: 'Human Handover',
            icon: Users,
            badge: 'Context Safe',
            desc: 'Pass high-value leads to human agents with complete history.',
            color: 'from-amber-500 to-orange-600',
            bgGlow: 'rgba(245,158,11,0.25)',
        },
        {
            title: 'Revenue Pipeline',
            icon: Zap,
            badge: 'Live Analytics',
            desc: 'Track conversation conversion rates and team performance.',
            color: 'from-pink-500 to-rose-600',
            bgGlow: 'rgba(236,72,153,0.25)',
        },
    ];

    useEffect(() => {
        if (!wheelRef.current) return;

        tweenRef.current = gsap.to(wheelRef.current, {
            rotationY: '+=360',
            duration: 24,
            ease: 'none',
            repeat: -1,
            onUpdate: () => {
                const currentRotY = gsap.getProperty(wheelRef.current, 'rotationY') as number;
                setCurrentAngle(Math.round(currentRotY % 360));
            },
        });

        return () => {
            tweenRef.current?.kill();
        };
    }, []);

    const togglePlay = () => {
        if (!tweenRef.current) return;
        if (isPlaying) {
            tweenRef.current.pause();
        } else {
            tweenRef.current.play();
        }
        setIsPlaying(!isPlaying);
    };

    const rotateWheel = (direction: 'next' | 'prev') => {
        if (!wheelRef.current) return;
        const step = direction === 'next' ? -60 : 60;
        const currentRot = gsap.getProperty(wheelRef.current, 'rotationY') as number;
        const targetRot = currentRot + step;

        if (tweenRef.current) tweenRef.current.pause();
        setIsPlaying(false);

        gsap.to(wheelRef.current, {
            rotationY: targetRot,
            duration: 0.8,
            ease: 'power2.out',
            onUpdate: () => {
                const rot = gsap.getProperty(wheelRef.current, 'rotationY') as number;
                setCurrentAngle(Math.round(rot % 360));
            },
        });
    };

    return (
        <section className="relative isolate overflow-hidden bg-slate-950 py-24 text-white">
            <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_50%_30%,rgba(0,130,251,0.18),transparent_50%)]" />

            <div className="relative mx-auto max-w-[1240px] px-5 text-center">
                <SectionHeader
                    eyebrow="3D GSAP Feature Wheel"
                    title="Interactive 3D Engine Showcase"
                    body="Spin the 3D wheel to explore how Dhanode powers automated customer conversations across every channel."
                    dark
                />

                <div className="mt-8 flex items-center justify-center gap-4">
                    <button
                        type="button"
                        onClick={() => rotateWheel('prev')}
                        className="grid h-12 w-12 place-items-center rounded-full border border-slate-800 bg-slate-900/80 text-slate-300 shadow-lg backdrop-blur-md transition hover:border-[#0082fb] hover:bg-[#0082fb] hover:text-white"
                        aria-label="Previous card"
                    >
                        <ChevronLeft className="h-5 w-5" />
                    </button>

                    <button
                        type="button"
                        onClick={togglePlay}
                        className="inline-flex h-12 items-center gap-2 rounded-full border border-blue-500/30 bg-blue-600/20 px-6 text-sm font-extrabold text-blue-400 backdrop-blur-md transition hover:bg-blue-600 hover:text-white"
                    >
                        {isPlaying ? <Pause className="h-4 w-4" /> : <Play className="h-4 w-4" />}
                        {isPlaying ? 'Pause Auto-Spin' : 'Start Auto-Spin'}
                    </button>

                    <button
                        type="button"
                        onClick={() => rotateWheel('next')}
                        className="grid h-12 w-12 place-items-center rounded-full border border-slate-800 bg-slate-900/80 text-slate-300 shadow-lg backdrop-blur-md transition hover:border-[#0082fb] hover:bg-[#0082fb] hover:text-white"
                        aria-label="Next card"
                    >
                        <ChevronRight className="h-5 w-5" />
                    </button>
                </div>

                <div className="relative mx-auto mt-16 h-[380px] w-full max-w-[900px] overflow-visible [perspective:1200px]">
                    <div
                        ref={wheelRef}
                        className="relative mx-auto h-full w-full [transform-style:preserve-3d]"
                    >
                        {wheelItems.map((item, index) => {
                            const Icon = item.icon;
                            const angle = index * (360 / wheelItems.length);
                            return (
                                <div
                                    key={item.title}
                                    className="absolute left-1/2 top-1/2 h-[260px] w-[280px] -translate-x-1/2 -translate-y-1/2 rounded-[28px] border border-slate-800 bg-slate-900/90 p-6 text-left shadow-2xl backdrop-blur-xl transition-transform duration-300 hover:border-blue-400/60"
                                    style={{
                                        transform: `rotateY(${angle}deg) translateZ(360px)`,
                                        boxShadow: `0 20px 50px ${item.bgGlow}`,
                                    }}
                                >
                                    <div className="flex items-center justify-between">
                                        <span className={`grid h-12 w-12 place-items-center rounded-2xl bg-gradient-to-br ${item.color} text-white shadow-lg`}>
                                            <Icon className="h-6 w-6" />
                                        </span>
                                        <span className="rounded-full border border-slate-700 bg-slate-800/80 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-blue-400">
                                            {item.badge}
                                        </span>
                                    </div>
                                    <h3 className="mt-6 text-xl font-extrabold text-white">
                                        {item.title}
                                    </h3>
                                    <p className="mt-3 text-xs font-medium leading-relaxed text-slate-400">
                                        {item.desc}
                                    </p>
                                    <div className="mt-6 flex items-center gap-2 text-xs font-bold text-[#0082fb]">
                                        Explore workflow <ArrowRight className="h-3.5 w-3.5" />
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>
            </div>
        </section>
    );
}

export default function Home() {
    return (
        <WebsiteLayout>
            <Head title={`${brand.name} - AI Business Command Center`} />

            <section className="relative isolate overflow-hidden bg-[#f6fbff] px-5 pt-8 pb-20 text-slate-950">
                <div className="absolute inset-0 bg-[linear-gradient(180deg,#ffffff_0%,#f6fbff_48%,#eef8ff_100%)]" />
                <div className="atb-award-grid" />
                <LightHeroMotion />
                <div className="relative z-10 mx-auto max-w-[1140px] text-center">
                    <p className="mx-auto inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50/50 px-4 py-2 text-sm font-bold text-[#0082fb] backdrop-blur-md">
                        <Sparkles className="h-4 w-4" />
                        WhatsApp CRM for India, UAE, and global service teams
                    </p>
                    <h1 className="mx-auto mt-6 max-w-[980px] text-center text-[clamp(38px,6vw,74px)] leading-[1.12] font-extrabold tracking-tight text-slate-800">
                        Catch Every Lead. Reply in 5s.{' '}
                        <span className="bg-gradient-to-r from-[#0082fb] to-indigo-600 bg-clip-text text-transparent">
                            Never Lose Money
                        </span>{' '}
                        to Slow Follow-Up.
                    </h1>
                    <p className="mx-auto mt-6 max-w-[670px] text-center text-lg leading-8 text-slate-500">
                        Dhanode catches every enquiry from WhatsApp, Instagram & Meta ads, replies with human-like AI in seconds, and alerts your sales team before the buyer goes cold.
                    </p>
                    <div className="mt-8 flex flex-wrap justify-center gap-4">
                        <Link
                            href="/website/demo"
                            className="group inline-flex h-12 items-center justify-center gap-2 rounded-full bg-[#0082fb] px-8 text-sm font-extrabold text-white shadow-[0_8px_20px_rgba(0,130,251,0.25)] transition-all hover:-translate-y-0.5 hover:bg-[#006fd6] hover:shadow-[0_12px_25px_rgba(0,130,251,0.35)]"
                        >
                            Book free demo
                            <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1" />
                        </Link>
                        <Link
                            href="/login"
                            className="inline-flex h-12 items-center justify-center rounded-full border border-slate-200 bg-white/60 px-8 text-sm font-extrabold text-slate-700 shadow-sm backdrop-blur-md transition-all hover:-translate-y-0.5 hover:border-[#0082fb] hover:bg-white hover:text-[#0082fb] hover:shadow-md"
                        >
                            Open Dashboard
                        </Link>
                    </div>

                    <div className="mx-auto mt-8 grid max-w-[760px] grid-cols-1 gap-3 text-left sm:grid-cols-3">
                        {[
                            ['Under 5 min', 'business setup path'],
                            ['24/7', 'lead capture visibility'],
                            ['Human safe', 'handover with context'],
                        ].map(([value, label]) => (
                            <div
                                key={label}
                                className="rounded-2xl border border-white/70 bg-white/70 px-5 py-4 shadow-[0_12px_30px_rgba(15,23,42,0.06)] ring-1 ring-slate-900/5 backdrop-blur-xl"
                            >
                                <div className="text-lg font-extrabold text-slate-900">
                                    {value}
                                </div>
                                <div className="mt-1 text-[0.68rem] font-black tracking-[0.16em] text-slate-400 uppercase">
                                    {label}
                                </div>
                            </div>
                        ))}
                    </div>

                    <div className="atb-hero-command relative mx-auto w-full max-w-[820px]">
                        <div className="atb-command-orb">
                            <Bot className="h-11 w-11 text-white" />
                        </div>
                        <div className="atb-command-ring atb-command-ring-one" />
                        <div className="atb-command-ring atb-command-ring-two" />

                        <div className="atb-command-card atb-command-card-one">
                            <MessageCircle className="h-5 w-5 text-emerald-300" />
                            <div>
                                <p className="text-xs font-black text-slate-950">
                                    WhatsApp lead
                                </p>
                                <p className="text-[11px] text-slate-500">
                                    Budget + city captured
                                </p>
                            </div>
                        </div>
                        <div className="atb-command-card atb-command-card-two">
                            <Mic className="h-5 w-5 text-cyan-300" />
                            <div>
                                <p className="text-xs font-black text-slate-950">
                                    Voice follow-up
                                </p>
                                <p className="text-[11px] text-slate-500">
                                    Callback queued
                                </p>
                            </div>
                        </div>
                        <div className="atb-command-card atb-command-card-three">
                            <Zap className="h-5 w-5 text-amber-300" />
                            <div>
                                <p className="text-xs font-black text-slate-950">
                                    Hot buyer alert
                                </p>
                                <p className="text-[11px] text-slate-500">
                                    Owner assigned
                                </p>
                            </div>
                        </div>

                        <div className="atb-dashboard-tilt overflow-hidden rounded-[28px] border border-blue-100 bg-white/90 p-2.5 shadow-[0_30px_80px_rgba(14,116,144,0.14)] backdrop-blur-xl">
                            <div className="atb-dashboard-scan" />
                            <div className="absolute top-6 left-6 z-10 flex gap-2">
                                <span className="h-2.5 w-2.5 rounded-full bg-red-400/80" />
                                <span className="h-2.5 w-2.5 rounded-full bg-amber-300/80" />
                                <span className="h-2.5 w-2.5 rounded-full bg-emerald-300/80" />
                            </div>
                            <img
                                src="/images/website/dhanode-dashboard-trust.png"
                                alt="Dhanode dashboard"
                                className="w-full rounded-[18px] border border-white shadow-sm"
                            />
                            <div className="absolute right-5 bottom-5 hidden rounded-2xl border border-blue-100 bg-white/92 p-4 text-left shadow-[0_16px_38px_rgba(14,116,144,0.12)] backdrop-blur-xl md:block">
                                <p className="text-[11px] font-black tracking-[0.16em] text-blue-500 uppercase">
                                    Live funnel
                                </p>
                                <p className="mt-1 text-xl font-black text-slate-950">
                                    4 / 5 ready
                                </p>
                                <div className="mt-3 h-2 w-40 rounded-full bg-blue-100">
                                    <div className="h-full w-4/5 rounded-full bg-gradient-to-r from-cyan-300 to-[#0082fb] shadow-[0_0_18px_rgba(34,211,238,0.7)]" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <TrustStrip />
            <GlobalTrustPanel />
            <ThreeDWheelShowcase />
            <ClientLogoCarousel />
            <PromoCapabilities />
            <ProductModules />
            <LightFeatureBand />
            <VideoWalkthrough />
            <SetupTimeline />
            <IndustryGrid />
            <MetricsBand />
            <RoiCalculator />
            <Stories />
            <FaqAccordion />
            <PricingPreview />
            <FinalCta />
        </WebsiteLayout>
    );
}

function LightHeroMotion() {
    return (
        <div className="pointer-events-none absolute inset-0 z-0 hidden overflow-hidden lg:block">
            <Link
                href="/login"
                aria-label="Register - go to login page"
                className="atb-register-bubble atb-register-bubble-one atb-motion-bubble-left pointer-events-auto"
            >
                Register
            </Link>
            <Link
                href="/login"
                aria-label="Register - go to login page"
                className="atb-register-bubble atb-register-bubble-two atb-motion-bubble-right pointer-events-auto"
            >
                Register
            </Link>
            <div className="atb-orbit atb-orbit-one" />
            <div className="atb-orbit atb-orbit-two" />
            <div className="atb-motion-dot atb-motion-dot-one" />
            <div className="atb-motion-dot atb-motion-dot-two" />
            <div className="atb-motion-dot atb-motion-dot-three" />
        </div>
    );
}

function TrustStrip() {
    return (
        <section className="border-y border-blue-100 bg-white px-5 py-8 text-slate-950">
            <div className="mx-auto grid max-w-[1140px] grid-cols-1 gap-4 text-center sm:grid-cols-2 lg:grid-cols-4">
                {[
                    'India, UAE & global-ready workflows',
                    'WhatsApp-first lead capture',
                    'Human handover with full context',
                    'Privacy-aware business knowledge',
                ].map((item) => (
                    <div
                        key={item}
                        className="group rounded-[18px] border border-blue-100 bg-[#f6fbff] px-4 py-4 text-sm font-extrabold text-slate-700 shadow-sm backdrop-blur-xl transition-all duration-300 hover:-translate-y-1 hover:border-blue-300 hover:bg-white hover:shadow-md hover:text-[#0082fb]"
                    >
                        <span className="flex items-center justify-center gap-2">
                            <span className="h-2 w-2 rounded-full bg-[#0082fb] transition-transform group-hover:scale-150" />
                            {item}
                        </span>
                    </div>
                ))}
            </div>
        </section>
    );
}

function GlobalTrustPanel() {
    return (
        <section className="relative overflow-hidden bg-[#f8fbff] px-5 py-16 text-slate-950">
            <div className="absolute inset-0 bg-[radial-gradient(circle_at_80%_15%,rgba(0,130,251,0.11),transparent_30%),radial-gradient(circle_at_20%_90%,rgba(124,58,237,0.10),transparent_34%)]" />
            <div className="relative mx-auto max-w-[1140px] overflow-hidden rounded-[36px] border border-blue-100 bg-white/82 p-8 shadow-[0_28px_90px_rgba(0,130,251,0.12)] backdrop-blur-xl md:p-10">
                <div className="grid gap-8 lg:grid-cols-[0.8fr_1.2fr] lg:items-center">
                    <div>
                        <p className="text-sm font-extrabold tracking-[0.22em] text-blue-500 uppercase">
                            Control room
                        </p>
                        <h2 className="mt-4 text-[clamp(32px,4.5vw,56px)] leading-[0.98] font-black tracking-[-0.065em] text-slate-950">
                            One brain for chat, calls, files, and follow-up.
                        </h2>
                        <p className="mt-4 text-lg leading-8 text-slate-600">
                            Dhanode is positioned for service businesses that
                            need fast response, clean lead ownership, and
                            reliable follow-up without adding another messy
                            tool.
                        </p>
                    </div>

                    <div className="grid gap-4">
                        {trustProof.map(({ icon: Icon, title, body }) => (
                            <article
                                key={title}
                                className="rounded-[24px] border border-blue-100 bg-white/78 p-5 shadow-[0_16px_38px_rgba(15,23,42,0.07)] backdrop-blur-xl"
                            >
                                <div className="flex gap-4">
                                    <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-blue-50 text-[#0082fb] ring-1 ring-blue-100">
                                        <Icon className="h-6 w-6" />
                                    </span>
                                    <div>
                                        <h3 className="font-extrabold text-slate-950">
                                            {title}
                                        </h3>
                                        <p className="mt-1.5 text-sm leading-6 text-slate-600">
                                            {body}
                                        </p>
                                    </div>
                                </div>
                            </article>
                        ))}
                    </div>
                </div>
            </div>
        </section>
    );
}

function ClientLogoCarousel() {
    const scrollingLogos = [...clientLogos, ...clientLogos];

    return (
        <section className="border-b border-blue-100 bg-white px-5 py-10 text-slate-950">
            <div className="mx-auto max-w-[1240px]">
                <div className="mb-6 text-center">
                    <p className="text-xs font-extrabold tracking-[0.24em] text-blue-400 uppercase">
                        Used by growing teams
                    </p>
                </div>
                <div className="atb-client-carousel relative overflow-hidden opacity-95">
                    <div className="atb-client-track flex w-max items-center gap-[22px]">
                        {scrollingLogos.map((logo, index) => (
                            <figure
                                key={`${logo.src}-${index}`}
                                className="grid h-[74px] w-[220px] shrink-0 place-items-center rounded-[18px] border border-blue-100 bg-white px-8 shadow-[0_12px_32px_rgba(15,23,42,0.06)] backdrop-blur-xl"
                            >
                                <img
                                    src={logo.src}
                                    alt={logo.alt}
                                    className="max-h-[46px] max-w-[155px] object-contain opacity-80 grayscale"
                                    loading="lazy"
                                />
                            </figure>
                        ))}
                    </div>
                </div>
            </div>
        </section>
    );
}

function PromoCapabilities() {
    return (
        <section className="relative overflow-hidden bg-[#f8fbff] px-5 py-16 text-slate-950">
            <div className="absolute inset-0 bg-[radial-gradient(circle_at_15%_40%,rgba(34,211,238,0.10),transparent_26%),radial-gradient(circle_at_85%_60%,rgba(0,130,251,0.12),transparent_30%)]" />
            <div className="relative mx-auto max-w-[1180px]">
                <div className="grid gap-6 grid-cols-1 md:grid-cols-2 lg:grid-cols-3">
                    {promoCapabilities.map(
                        ({ icon: Icon, title, body, stat }) => (
                            <article
                                key={title}
                                className="group relative overflow-hidden rounded-[28px] border border-blue-100 bg-white p-8 shadow-[0_16px_42px_rgba(15,23,42,0.06)] transition-all duration-300 hover:-translate-y-2 hover:border-blue-300 hover:shadow-[0_24px_60px_rgba(0,130,251,0.14)]"
                            >
                                <div className="absolute -right-12 -bottom-12 h-36 w-36 rounded-full bg-blue-50 transition-transform duration-500 group-hover:scale-150 group-hover:bg-blue-100/60" />
                                <div className="relative z-10 flex items-start gap-5">
                                    <span className="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-[#0082fb] text-white shadow-[0_12px_24px_rgba(0,130,251,0.22)] transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3">
                                        <Icon className="h-6 w-6" />
                                    </span>
                                    <div>
                                        <h3 className="text-2xl font-black tracking-[-0.03em] text-slate-900 transition-colors group-hover:text-[#0082fb]">
                                            {title}
                                        </h3>
                                        <p className="mt-3 text-base leading-7 text-slate-600">
                                            {body}
                                        </p>
                                        <p className="mt-5 inline-flex rounded-full bg-blue-50 px-4 py-2 text-xs font-black tracking-[0.12em] text-[#0082fb] uppercase transition-colors group-hover:bg-blue-100">
                                            {stat}
                                        </p>
                                    </div>
                                </div>
                            </article>
                        ),
                    )}
                </div>
            </div>
        </section>
    );
}

function CrmMotion() {
    const logos = [
        { brand: 'excel', className: 'left-[6%] top-[10%] -rotate-12' },
        { brand: 'slack', className: 'left-[22%] top-[22%]' },
        { brand: 'google', className: 'left-[3%] top-[45%]', count: '32' },
        { brand: 'wix', className: 'left-[14%] top-[65%]' },
        { brand: 'zapier', className: 'left-[6%] bottom-[8%]' },
        { brand: 'word', className: 'left-[32%] bottom-[12%]' },
        { brand: 'whatsapp', className: 'left-[50%] bottom-[8%]', count: '18' },
        { brand: 'meta', className: 'left-[50%] top-[14%]', count: '39' },
        { brand: 'instagram', className: 'right-[22%] top-[22%]' },
        { brand: 'manychat', className: 'right-[8%] top-[12%]' },
        { brand: 'wordpress', className: 'right-[6%] top-[45%]' },
        { brand: 'forms', className: 'right-[26%] top-[56%]', count: '41' },
        { brand: 'shopify', className: 'right-[12%] bottom-[15%]' },
        { brand: 'linkedin', className: 'right-[30%] bottom-[8%]' },
    ];

    return (
        <div className="absolute inset-0">
            <div className="atb-dotted-loop atb-loop-one absolute top-[5%] left-[9%] h-[110px] w-[58%]" />
            <div className="atb-dotted-loop atb-loop-two absolute top-[35%] left-[4%] h-[110px] w-[58%]" />
            <div className="atb-dotted-loop atb-loop-three absolute right-[2%] bottom-[5%] h-[110px] w-[54%]" />

            {logos.map((logo, index) => (
                <ConnectorLogo
                    key={`${logo.brand}-${index}`}
                    brand={logo.brand}
                    className={logo.className}
                    count={logo.count}
                    delay={index * 0.12}
                />
            ))}
        </div>
    );
}

function VoiceMotion() {
    return (
        <div className="atb-voice-stage absolute inset-0 grid place-items-center">
            <div className="relative flex h-[250px] w-full items-center justify-center">
                <div className="atb-voice-halo atb-voice-halo-one" />
                <div className="atb-voice-halo atb-voice-halo-two" />
                <div className="atb-voice-halo atb-voice-halo-three" />

                <div className="atb-voice-ring atb-voice-ring-one" />
                <div className="atb-voice-ring atb-voice-ring-two" />
                <div className="atb-voice-ring atb-voice-ring-three" />

                <div className="atb-voice-orb">
                    <span className="atb-voice-orb-shine" />
                    <Mic
                        className="relative z-10 h-16 w-16 text-white drop-shadow-[0_8px_18px_rgba(0,58,145,0.28)]"
                        strokeWidth={2.7}
                    />
                </div>

                <div className="absolute top-[14%] left-[9%] rounded-full border border-blue-100 bg-white/90 px-4 py-2 text-xs font-extrabold text-slate-600 shadow-[0_14px_34px_rgba(15,23,42,0.08)] backdrop-blur-md">
                    Lead context ready
                </div>
                <div className="absolute right-[8%] bottom-[14%] inline-flex items-center gap-2 rounded-full border border-cyan-100 bg-cyan-50/95 px-4 py-2 text-xs font-black text-cyan-700 shadow-[0_14px_34px_rgba(6,182,212,0.10)]">
                    <span className="h-2 w-2 rounded-full bg-cyan-400 shadow-[0_0_0_5px_rgba(34,211,238,0.18)]" />
                    Listening
                </div>
            </div>
        </div>
    );
}

function ConnectorLogo({
    brand,
    className = '',
    count,
    delay = 0,
}: {
    brand: string;
    className?: string;
    count?: string;
    delay?: number;
}) {
    const baseClass = `atb-brand-mark atb-promo-float absolute ${className}`;

    return (
        <div className={baseClass} style={{ animationDelay: `${delay}s` }}>
            <BrandLogo brand={brand} />
            {count && <b>{count}</b>}
        </div>
    );
}
function BrandLogo({ brand }: { brand: string }) {
    if (brand === 'excel') {
        return (
            <svg
                viewBox="0 0 56 56"
                aria-label="Microsoft Excel"
                className="brand-logo-svg"
            >
                <rect width="56" height="56" rx="10" fill="#107C41" />
                <path
                    d="M23 10h22a3 3 0 0 1 3 3v30a3 3 0 0 1-3 3H23z"
                    fill="#21A366"
                />
                <path
                    d="M23 17h25v6H23zm0 10h25v6H23zm0 10h25v6H23z"
                    fill="#33C481"
                    opacity=".82"
                />
                <path
                    d="M8 15h22v26H8a4 4 0 0 1-4-4V19a4 4 0 0 1 4-4z"
                    fill="#185C37"
                />
                <path
                    d="m12 21 5.2 7L12 35h4.6l3-4.5 3.1 4.5h4.8l-5.3-7.2 5-6.8h-4.6l-2.8 4.2L17 21z"
                    fill="#fff"
                />
            </svg>
        );
    }

    if (brand === 'slack') {
        return (
            <svg
                viewBox="0 0 56 56"
                aria-label="Slack"
                className="brand-logo-svg"
            >
                <path
                    d="M21.2 8a5 5 0 0 0 0 10h5V13a5 5 0 0 0-5-5zM8 21.2a5 5 0 0 0 5 5h5v-5a5 5 0 0 0-10 0z"
                    fill="#36C5F0"
                />
                <path
                    d="M48 21.2a5 5 0 0 0-10 0v5h5a5 5 0 0 0 5-5zM34.8 8a5 5 0 0 0-5 5v13h5a5 5 0 0 0 5-5v-8a5 5 0 0 0-5-5z"
                    fill="#2EB67D"
                />
                <path
                    d="M34.8 48a5 5 0 0 0 0-10h-5v5a5 5 0 0 0 5 5zM48 34.8a5 5 0 0 0-5-5h-13v5a5 5 0 0 0 5 5h8a5 5 0 0 0 5-5z"
                    fill="#ECB22E"
                />
                <path
                    d="M8 34.8a5 5 0 0 0 10 0v-5h-5a5 5 0 0 0-5 5zM21.2 48a5 5 0 0 0 5-5V30h-5a5 5 0 0 0-5 5v8a5 5 0 0 0 5 5z"
                    fill="#E01E5A"
                />
            </svg>
        );
    }

    if (brand === 'google') {
        return (
            <svg
                viewBox="0 0 56 56"
                aria-label="Google"
                className="brand-logo-svg"
            >
                <path
                    d="M50.5 28.6c0-1.7-.2-3.4-.5-5H28v9.4h12.6a10.8 10.8 0 0 1-4.7 7.1v5.9h7.6c4.4-4.1 7-10.1 7-17.4z"
                    fill="#4285F4"
                />
                <path
                    d="M28 51c6.3 0 11.6-2.1 15.5-5.7l-7.6-5.9c-2.1 1.4-4.8 2.2-7.9 2.2-6.1 0-11.3-4.1-13.1-9.7H7.1v6.1A23.4 23.4 0 0 0 28 51z"
                    fill="#34A853"
                />
                <path
                    d="M14.9 31.9a14 14 0 0 1 0-7.8V18H7.1a23.4 23.4 0 0 0 0 20z"
                    fill="#FBBC05"
                />
                <path
                    d="M28 14.4c3.4 0 6.5 1.2 8.9 3.5l6.7-6.7A22.5 22.5 0 0 0 28 5 23.4 23.4 0 0 0 7.1 18l7.8 6.1c1.8-5.6 7-9.7 13.1-9.7z"
                    fill="#EA4335"
                />
            </svg>
        );
    }

    if (brand === 'wix') {
        return <span className="brand-wix-logo">WIX</span>;
    }

    if (brand === 'zapier') {
        return (
            <svg
                viewBox="0 0 56 56"
                aria-label="Zapier"
                className="brand-logo-svg"
            >
                <circle cx="28" cy="28" r="26" fill="#FF4A00" />
                <path
                    d="M28 11v34M11 28h34M16 16l24 24M40 16 16 40"
                    stroke="#fff"
                    strokeWidth="4.5"
                    strokeLinecap="round"
                />
                <circle cx="28" cy="28" r="6" fill="#FF4A00" />
            </svg>
        );
    }

    if (brand === 'word') {
        return (
            <svg
                viewBox="0 0 56 56"
                aria-label="Microsoft Word"
                className="brand-logo-svg"
            >
                <rect width="56" height="56" rx="10" fill="#185ABD" />
                <path
                    d="M23 10h23a3 3 0 0 1 3 3v30a3 3 0 0 1-3 3H23z"
                    fill="#2B7CD3"
                />
                <path
                    d="M23 18h22v5H23zm0 9h22v5H23zm0 9h17v5H23z"
                    fill="#9CC2F2"
                />
                <path
                    d="M8 15h22v26H8a4 4 0 0 1-4-4V19a4 4 0 0 1 4-4z"
                    fill="#103F91"
                />
                <path
                    d="m11 21 3.1 14h4l2.4-8.2 2.4 8.2h4L30 21h-3.7l-1.8 8.6L22 21h-3.1l-2.5 8.6-1.8-8.6z"
                    fill="#fff"
                />
            </svg>
        );
    }

    if (brand === 'whatsapp') {
        return (
            <svg
                viewBox="0 0 56 56"
                aria-label="WhatsApp"
                className="brand-logo-svg"
            >
                <circle cx="28" cy="28" r="26" fill="#25D366" />
                <path d="M14 43.5 16.5 35A17 17 0 1 1 23 41.4z" fill="#fff" />
                <path
                    d="M19.2 34.1a13.2 13.2 0 1 0 3.9-18.2 13.2 13.2 0 0 0-3 15l.4.8-1.3 4.7 4.8-1.3.8.4a13.2 13.2 0 0 0 14.5-2.7z"
                    fill="#25D366"
                />
                <path
                    d="M23.7 20.8c-.3-.7-.6-.7-.9-.7h-.8c-.3 0-.7.1-1.1.5s-1.4 1.4-1.4 3.3 1.4 3.8 1.6 4.1 2.8 4.5 6.9 6.1c3.4 1.3 4.1 1 4.8.9s2.3-.9 2.6-1.9.3-1.8.2-1.9-.4-.3-.8-.5l-2.5-1.2c-.4-.1-.7-.2-1 .2l-1.1 1.4c-.3.4-.6.4-1 .1-.5-.2-2-.7-3.8-2.3-1.4-1.2-2.3-2.7-2.6-3.2s0-.7.2-.9l.7-.8c.2-.3.3-.5.5-.8.1-.3.1-.6 0-.8z"
                    fill="#fff"
                />
            </svg>
        );
    }

    if (brand === 'meta') {
        return <span className="brand-meta-logo">∞</span>;
    }

    if (brand === 'instagram') {
        return (
            <svg
                viewBox="0 0 56 56"
                aria-label="Instagram"
                className="brand-logo-svg"
            >
                <defs>
                    <radialGradient
                        id="instagramGradient"
                        cx="30%"
                        cy="105%"
                        r="95%"
                    >
                        <stop offset="0%" stopColor="#FEDA75" />
                        <stop offset="28%" stopColor="#FA7E1E" />
                        <stop offset="55%" stopColor="#D62976" />
                        <stop offset="78%" stopColor="#962FBF" />
                        <stop offset="100%" stopColor="#4F5BD5" />
                    </radialGradient>
                </defs>
                <rect
                    width="56"
                    height="56"
                    rx="16"
                    fill="url(#instagramGradient)"
                />
                <rect
                    x="15"
                    y="15"
                    width="26"
                    height="26"
                    rx="8"
                    fill="none"
                    stroke="#fff"
                    strokeWidth="4"
                />
                <circle
                    cx="28"
                    cy="28"
                    r="6.5"
                    fill="none"
                    stroke="#fff"
                    strokeWidth="4"
                />
                <circle cx="37" cy="19" r="2.5" fill="#fff" />
            </svg>
        );
    }

    if (brand === 'manychat') {
        return (
            <svg
                viewBox="0 0 56 56"
                aria-label="ManyChat"
                className="brand-logo-svg"
            >
                <rect width="56" height="56" rx="17" fill="#fff" />
                <path
                    d="M16 34c-4.3-1.9-7-5.4-7-9.4C9 17.6 17.5 12 28 12s19 5.6 19 12.6S38.5 37.2 28 37.2c-2.1 0-4.1-.2-6-.7l-7.8 5.1z"
                    fill="#00A7FF"
                />
                <circle cx="21" cy="25" r="2.4" fill="#fff" />
                <circle cx="28" cy="25" r="2.4" fill="#fff" />
                <circle cx="35" cy="25" r="2.4" fill="#fff" />
            </svg>
        );
    }

    if (brand === 'wordpress') {
        return (
            <svg
                viewBox="0 0 56 56"
                aria-label="WordPress"
                className="brand-logo-svg"
            >
                <circle cx="28" cy="28" r="26" fill="#111" />
                <circle
                    cx="28"
                    cy="28"
                    r="21.5"
                    fill="none"
                    stroke="#fff"
                    strokeWidth="2.6"
                />
                <path
                    d="M15.2 21.5h10.2v2.3h-2.1l5.4 16.2 3.4-10.2-2.1-6h-2v-2.3h9.8v2.3h-2.1L41 38.5a19 19 0 0 0 3.5-11.1c0-2.8-.9-4.8-2-6.4-.7-1-1.3-1.9-1.3-3 0-1.3 1-2.5 2.4-2.5h.2A19.5 19.5 0 0 0 10.5 28c0 7.2 3.9 13.5 9.7 16.9l-7.2-21.1h-2z"
                    fill="#fff"
                />
                <path
                    d="m29.4 42.8 5.2-15.1 5.3 14.6A19.3 19.3 0 0 1 28 46.5c-1.7 0-3.3-.2-4.9-.6z"
                    fill="#fff"
                />
            </svg>
        );
    }

    if (brand === 'forms') {
        return (
            <svg
                viewBox="0 0 56 56"
                aria-label="Google Forms"
                className="brand-logo-svg"
            >
                <path
                    d="M14 4h20l12 12v32a4 4 0 0 1-4 4H14a4 4 0 0 1-4-4V8a4 4 0 0 1 4-4z"
                    fill="#673AB7"
                />
                <path d="M34 4v12h12z" fill="#9575CD" />
                <circle cx="20" cy="27" r="2.2" fill="#fff" />
                <path
                    d="M26 27h13M20 36h19"
                    stroke="#fff"
                    strokeWidth="3"
                    strokeLinecap="round"
                />
            </svg>
        );
    }

    if (brand === 'shopify') {
        return (
            <svg
                viewBox="0 0 56 56"
                aria-label="Shopify"
                className="brand-logo-svg"
            >
                <rect width="56" height="56" rx="14" fill="#95BF47" />
                <path
                    d="m38.4 17.8-4.7-1.4c-.1-.5-.3-1.1-.5-1.6-1-2.8-2.9-4.3-5.5-4.3h-.2c-.7-1-1.6-1.5-2.7-1.5-4.3 0-6.4 5.4-7.1 8.1l-4.6 1.4c-1.4.4-1.5.5-1.7 1.9L7.8 44.9 33.8 50l14.1-3.1s-3.1-21.1-3.1-21.3c-.3-1.8-.3-1.8-1.9-2.3l-2.1-.6c-.6-2-1.3-3.6-2.4-4.9z"
                    fill="#fff"
                />
                <path
                    d="M27.7 13.2c1.2 0 2 .8 2.6 2.3l-7.5 2.3c.8-2.5 2.5-4.6 4.9-4.6zm-3-.7c.4 0 .8.2 1.2.5-2.5 1.1-4 4-4.6 5.3l-2.3.7c.7-2.6 2.5-6.5 5.7-6.5zm8.1 5.8c.1.4.2.8.2 1.3l-9.3 2.9c0-.5.1-1 .2-1.5zm-3 15.6c-1.4-.8-2.1-1.5-2.1-2.5 0-1 .9-1.6 2.1-1.6 1.4 0 2.6.7 2.6.7l1-3.1s-.9-.7-3.5-.7c-3.6 0-6.1 2.1-6.1 5 0 1.7 1.2 3 2.9 4 1.4.8 1.9 1.4 1.9 2.4 0 1-.8 1.8-2.3 1.8-1.8 0-3.6-1-3.6-1l-1.1 3.1s1.6 1.1 4.4 1.1c3.7 0 6.4-1.8 6.4-5.2.1-1.9-1.3-3.2-3-4z"
                    fill="#5E8E3E"
                />
            </svg>
        );
    }

    if (brand === 'linkedin') {
        return (
            <svg
                viewBox="0 0 56 56"
                aria-label="LinkedIn"
                className="brand-logo-svg"
            >
                <rect width="56" height="56" rx="10" fill="#0A66C2" />
                <path
                    d="M15 23h7v21h-7zm3.5-10a4 4 0 1 1 0 8 4 4 0 0 1 0-8zm8.5 10h6.7v2.9h.1c.9-1.7 3.2-3.5 6.5-3.5 7 0 8.3 4.6 8.3 10.6v11h-7V34.2c0-2.3 0-5.3-3.2-5.3s-3.7 2.5-3.7 5.1v10h-7z"
                    fill="#fff"
                />
            </svg>
        );
    }

    return null;
}

function WhatsAppMotion() {
    const avatars = [
        ['NK', 'left-[10%] bottom-[5%] bg-[#dff7ff] text-[#05475c]'],
        ['AK', 'left-[31%] bottom-[2%] bg-[#fff1d6] text-[#7c3f00]'],
        ['RS', 'right-[31%] bottom-[2%] bg-[#eef2ff] text-[#283593]'],
        ['VP', 'right-[10%] bottom-[5%] bg-[#dcfce7] text-[#065f46]'],
    ];

    return (
        <div className="absolute inset-0 overflow-hidden rounded-b-[22px] bg-[radial-gradient(circle_at_top,#eff7ff_0%,#ffffff_58%,#f8fbff_100%)]">
            <div className="absolute top-[5%] right-[5%] text-[#0b83ff]">
                <Sparkles className="h-8 w-8 fill-current opacity-90" />
            </div>
            <div className="absolute top-[5%] left-1/2 z-20 w-[82%] -translate-x-1/2 overflow-hidden rounded-[18px] border border-blue-100 bg-white p-1.5 shadow-[0_18px_40px_rgba(15,23,42,0.12)]">
                <img
                    src="/images/website/dhanode-dashboard-trust.png"
                    alt={`${brand.name} dashboard preview`}
                    className="h-[78px] w-full rounded-[13px] object-cover object-top"
                />
            </div>

            <div className="absolute top-[35%] left-1/2 h-[72px] w-[70%] -translate-x-1/2 rounded-t-[70px] border-t-2 border-r-2 border-l-2 border-slate-300/80" />
            <div className="absolute top-[35%] left-1/2 h-[84px] border-l-2 border-dashed border-slate-300/90" />

            <div className="absolute top-[49%] left-[7%] z-30 flex w-[40%] items-center gap-2.5 rounded-[22px] border border-slate-100 bg-white px-3 py-3 text-[13px] font-extrabold text-slate-800 shadow-[0_16px_32px_rgba(15,23,42,0.10)]">
                <ConnectorLogo
                    brand="instagram"
                    className="!static relative scale-[.78]"
                />
                <span className="truncate">Instagram Lead</span>
            </div>

            <div className="absolute top-[49%] right-[7%] z-30 flex w-[40%] items-center gap-2.5 rounded-[22px] border border-slate-100 bg-white px-3 py-3 text-[13px] font-extrabold text-slate-800 shadow-[0_16px_32px_rgba(15,23,42,0.10)]">
                <ConnectorLogo
                    brand="whatsapp"
                    className="!static relative scale-[.78]"
                />
                <span className="truncate">WhatsApp Reply</span>
            </div>

            {avatars.map(([initials, className]) => (
                <div
                    key={initials}
                    className={`absolute z-10 grid h-12 w-12 place-items-center rounded-2xl text-xs font-extrabold shadow-[0_12px_24px_rgba(15,23,42,0.10)] ${className}`}
                >
                    {initials}
                </div>
            ))}
        </div>
    );
}

function ProductModules() {
    return (
        <section className="relative overflow-hidden bg-[#f8fbff] px-5 py-20 text-slate-950">
            <div className="absolute inset-0 bg-[linear-gradient(180deg,#ffffff_0%,#eef8ff_52%,#f8fbff_100%)]" />
            <div className="relative mx-auto max-w-[1240px]">
                <SectionHeader
                    eyebrow="Product modules"
                    title="Everything needed to run customer follow-up from one place."
                    body="Connect WhatsApp, manage records, track revenue, automate follow-ups, and keep your team in control."
                />
                <div className="mt-12 grid gap-8 grid-cols-1 md:grid-cols-3">
                    {modules.map((module) => {
                        const Icon = module.icon;

                        return (
                            <article
                                key={module.title}
                                className="group relative flex flex-col justify-between overflow-hidden rounded-[28px] border border-blue-100 bg-white/90 p-7 shadow-[0_16px_44px_rgba(0,130,251,0.08)] backdrop-blur-xl transition-all duration-300 hover:-translate-y-2 hover:border-blue-300 hover:shadow-[0_24px_60px_rgba(0,130,251,0.16)]"
                            >
                                <div className="absolute -top-14 -right-14 h-40 w-40 rounded-full bg-blue-50 transition-transform duration-500 group-hover:scale-150 group-hover:bg-blue-100/60" />
                                <div className="relative z-10">
                                    <div className="mb-6 grid h-13 w-13 place-items-center rounded-[18px] bg-blue-50 text-[#0082fb] ring-1 ring-blue-100 transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3">
                                        <Icon className="h-6 w-6" />
                                    </div>
                                    <h3 className="text-2xl font-black tracking-[-0.03em] text-slate-950 transition-colors group-hover:text-[#0082fb]">
                                        {module.title}
                                    </h3>
                                    <p className="mt-3 text-sm leading-relaxed text-slate-600">
                                        {module.body}
                                    </p>
                                    <ul className="mt-6 space-y-2.5 border-t border-slate-100 pt-5">
                                        {module.bullets.map((bullet) => (
                                            <li
                                                key={bullet}
                                                className="flex items-center gap-2.5 text-xs font-bold text-slate-700"
                                            >
                                                <div className="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-blue-50 text-[#0082fb] ring-1 ring-blue-100">
                                                    <Check className="h-3 w-3" />
                                                </div>
                                                {bullet}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            </article>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

function LightFeatureBand() {
    return (
        <section className="relative overflow-hidden border-t border-blue-100 bg-[linear-gradient(180deg,#f8fbff_0%,#ffffff_52%,#eef8ff_100%)] px-5 py-20">
            <div className="pointer-events-none absolute inset-0">
                <div className="absolute top-10 right-[8%] h-[420px] w-[420px] rounded-full bg-[#0082fb]/12 blur-[120px]" />
                <div className="absolute bottom-0 left-[4%] h-[360px] w-[360px] rounded-full bg-cyan-300/18 blur-[110px]" />
                <div className="absolute inset-0 bg-[linear-gradient(rgba(0,130,251,0.035)_1px,transparent_1px),linear-gradient(90deg,rgba(0,130,251,0.035)_1px,transparent_1px)] bg-[length:72px_72px]" />
            </div>
            <div className="relative mx-auto max-w-[1240px]">
                <SectionHeader
                    eyebrow="Control + automation"
                    title="Strong automation without losing business context."
                    body="Crystal clear visibility — built to show exactly what happens after the customer sends a message."
                />
                <div className="mt-12 overflow-hidden rounded-[34px] border border-blue-100 bg-white/86 p-5 shadow-[0_24px_70px_rgba(15,71,122,0.10)] backdrop-blur-xl">
                    <div className="grid gap-6 rounded-[28px] border border-blue-100 bg-[linear-gradient(145deg,#ffffff_0%,#eef8ff_100%)] p-5 lg:grid-cols-[0.75fr_1.25fr] lg:items-center">
                        <div>
                            <p className="text-xs font-black tracking-[0.2em] text-[#0082fb] uppercase">
                                {brand.name} live guardrail
                            </p>
                            <h3 className="mt-2 text-3xl font-black tracking-[-0.045em] text-slate-900">
                                AI reply control room
                            </h3>
                            <p className="mt-3 text-base leading-7 text-slate-600">
                                AI replies only after checking your business
                                data. Serious leads are captured, scored, and
                                passed to the right team member.
                            </p>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            {guardrailSteps.map(([title, detail], index) => (
                                <div
                                    key={title}
                                    className="flex items-center gap-3 rounded-2xl border border-blue-100 bg-white p-3 shadow-sm"
                                >
                                    <span className="grid h-9 w-9 place-items-center rounded-full bg-blue-50 text-sm font-black text-[#0082fb]">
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
                <div className="mt-8 grid gap-5 md:grid-cols-2">
                    {darkFeatures.map((feature) => {
                        const Icon = feature.icon;

                        return (
                            <article
                                key={feature.title}
                                className="group relative min-h-[300px] overflow-hidden rounded-[30px] border border-blue-100 bg-white/90 p-6 shadow-[0_18px_48px_rgba(15,71,122,0.07)] backdrop-blur-xl transition-all hover:-translate-y-1 hover:border-[#0082fb]/30 hover:shadow-[0_28px_70px_rgba(0,130,251,0.12)]"
                            >
                                <div
                                    className={`absolute -top-16 -right-14 h-44 w-44 rounded-full bg-gradient-to-br ${feature.tone} opacity-20 blur-3xl transition group-hover:opacity-30`}
                                />
                                <div className="relative flex items-start justify-between gap-4">
                                    <div
                                        className={`grid h-15 w-15 place-items-center rounded-[20px] bg-gradient-to-br ${feature.tone} text-white shadow-[0_16px_34px_rgba(0,130,251,0.18)] transition-transform group-hover:scale-105 group-hover:rotate-2`}
                                    >
                                        <Icon className="h-7 w-7" />
                                    </div>
                                    <div className="rounded-2xl border border-blue-100 bg-blue-50/70 px-3 py-2 text-right">
                                        <p className="text-xl leading-none font-black text-[#0082fb]">
                                            {feature.metric}
                                        </p>
                                        <p className="mt-1 text-[10px] font-black tracking-[0.12em] text-slate-400 uppercase">
                                            {feature.label}
                                        </p>
                                    </div>
                                </div>

                                <h3 className="relative mt-7 text-2xl font-black tracking-[-0.035em] text-slate-900">
                                    {feature.title}
                                </h3>
                                <p className="relative mt-3 text-base leading-7 text-slate-600">
                                    {feature.body}
                                </p>

                                <div className="relative mt-6 flex flex-wrap gap-2">
                                    {feature.bullets.map((bullet) => (
                                        <span
                                            key={bullet}
                                            className="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-white px-3 py-1.5 text-xs font-black text-slate-600 shadow-sm"
                                        >
                                            <span className="h-1.5 w-1.5 rounded-full bg-[#0082fb]" />
                                            {bullet}
                                        </span>
                                    ))}
                                </div>
                            </article>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

function VideoWalkthrough() {
    return (
        <section id="demo" className="bg-white px-5 py-14">
            <div className="mx-auto grid max-w-[1140px] gap-8 lg:grid-cols-[0.85fr_1.15fr] lg:items-center">
                <div>
                    <p className="text-sm font-extrabold tracking-[0.24em] text-[#0082fb] uppercase">
                        Product video
                    </p>
                    <h2 className="mt-4 text-[clamp(32px,4vw,52px)] leading-tight font-extrabold text-[#1d1d1d]">
                        A guided video-style walkthrough built into the page.
                    </h2>
                    <p className="mt-4 text-lg leading-8 text-[#6b7280]">
                        The animation shows the actual flow: import customers,
                        add products and services, connect WhatsApp, track
                        leads, and review AI insights.
                    </p>
                    <Link
                        href="/website/demo"
                        className="mt-7 inline-flex h-11 items-center gap-2 rounded-[10px] bg-[#0082fb] px-6 text-sm font-extrabold text-slate-950 transition hover:bg-[#006fd6]"
                    >
                        Book live demo
                        <ArrowRight className="h-4 w-4" />
                    </Link>
                </div>

                <div className="atb-video-card rounded-[24px] border border-slate-200 bg-white/50 p-4 shadow-sm backdrop-blur-md">
                    <div className="overflow-hidden rounded-[18px] border border-slate-200 bg-white p-5 text-slate-800 shadow-[inset_0_2px_20px_rgba(0,0,0,0.02)]">
                        <div className="mb-4 flex items-center justify-between">
                            <div className="flex gap-2">
                                <span className="h-3 w-3 rounded-full bg-red-400" />
                                <span className="h-3 w-3 rounded-full bg-amber-400" />
                                <span className="h-3 w-3 rounded-full bg-emerald-400" />
                            </div>
                            <span className="text-xs font-bold text-slate-400">
                                00:42 / 01:30
                            </span>
                        </div>
                        <div className="grid gap-4 md:grid-cols-[0.9fr_1.1fr]">
                            <div className="space-y-3">
                                {timeline.slice(0, 4).map(([title], index) => (
                                    <div
                                        key={title}
                                        className="atb-video-step rounded-[14px] border border-slate-100 bg-slate-50 p-4 shadow-sm"
                                        style={{
                                            animationDelay: `${index * 0.8}s`,
                                        }}
                                    >
                                        <p className="text-xs font-bold text-[#0082fb]">
                                            Step {index + 1}
                                        </p>
                                        <p className="mt-1 font-extrabold text-slate-700">
                                            {title}
                                        </p>
                                    </div>
                                ))}
                            </div>
                            <div className="rounded-[16px] border border-slate-100 bg-white p-4 shadow-sm">
                                <div className="mb-4 flex items-center gap-3">
                                    <span className="grid h-10 w-10 place-items-center rounded-full bg-gradient-to-br from-[#0082fb] to-indigo-500 text-white shadow-md">
                                        <Bot className="h-5 w-5" />
                                    </span>
                                    <div>
                                        <p className="font-extrabold text-slate-800">
                                            AI assistant
                                        </p>
                                        <p className="text-xs font-bold text-emerald-500">
                                            Online now
                                        </p>
                                    </div>
                                </div>
                                <div className="space-y-3">
                                    <div className="rounded-2xl rounded-bl-md bg-slate-100 p-3 text-sm font-semibold text-slate-600">
                                        Fees aur demo details bhej sakte ho?
                                    </div>
                                    <div className="atb-video-reply rounded-2xl rounded-br-md bg-gradient-to-r from-[#0082fb] to-indigo-500 p-3 text-sm font-bold text-white shadow-md">
                                        Sure. I can share pricing and book a
                                        counsellor callback.
                                    </div>
                                </div>
                                <div className="mt-4 rounded-[14px] border border-red-100 bg-red-50 p-3">
                                    <p className="flex items-center gap-2 text-sm font-extrabold text-red-600">
                                        <Flame className="h-4 w-4" />
                                        Hot lead detected
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div className="mt-5 h-2 rounded-full bg-slate-100">
                            <div className="atb-video-progress h-full rounded-full bg-gradient-to-r from-[#0082fb] to-indigo-500" />
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}

function SetupTimeline() {
    const icons = [Building2, FileText, Bot, MessageCircle, Flame];
    return (
        <section className="relative overflow-hidden bg-slate-50 px-5 py-24">
            <div className="absolute top-0 right-0 h-[600px] w-[800px] translate-x-1/3 -translate-y-1/2 rounded-full bg-blue-100/40 blur-[100px]" />
            <div className="absolute bottom-0 left-0 h-[600px] w-[800px] -translate-x-1/3 translate-y-1/3 rounded-full bg-purple-100/40 blur-[100px]" />

            <div className="relative mx-auto max-w-[1280px]">
                <SectionHeader
                    eyebrow="Five-minute onboarding"
                    title="Ready before your next customer asks."
                    body="No coding required. Just point, click, and your AI command center is ready to sell."
                />

                <div className="relative mt-20">
                    <div className="absolute top-10 right-[10%] left-[10%] hidden h-px bg-slate-200 md:block">
                        <div className="h-full w-full bg-gradient-to-r from-transparent via-[#0082fb] to-transparent opacity-30" />
                    </div>

                    <div className="grid gap-8 md:grid-cols-5">
                        {timeline.map(([title, body], index) => {
                            const Icon = icons[index];
                            return (
                                <article
                                    key={title}
                                    className="group relative flex flex-col items-center text-center transition-all duration-500"
                                >
                                    <div className="relative z-10 mb-8 grid h-20 w-20 place-items-center rounded-full bg-white shadow-sm ring-1 ring-slate-200 transition-all duration-500 group-hover:-translate-y-2 group-hover:shadow-xl group-hover:shadow-blue-900/5 group-hover:ring-blue-100">
                                        <div className="absolute inset-0 rounded-full bg-gradient-to-br from-blue-50/0 to-blue-50/0 transition-colors duration-500 group-hover:to-blue-50/50" />

                                        <div className="absolute -top-2 -right-2 grid h-7 w-7 place-items-center rounded-full bg-white text-xs font-extrabold text-[#0082fb] shadow-sm ring-1 ring-slate-100">
                                            {index + 1}
                                        </div>

                                        <Icon className="relative z-10 h-7 w-7 text-slate-400 transition-transform duration-500 group-hover:scale-110 group-hover:text-[#0082fb]" />
                                    </div>

                                    <div className="relative w-full px-2">
                                        <h3 className="text-base leading-snug font-extrabold text-slate-800 transition-colors duration-300 group-hover:text-[#0082fb]">
                                            {title}
                                        </h3>
                                        <p className="mt-3 text-[13px] leading-relaxed text-slate-500">
                                            {body}
                                        </p>
                                    </div>
                                </article>
                            );
                        })}
                    </div>
                </div>
            </div>
        </section>
    );
}

function IndustryGrid() {
    return (
        <section id="industries" className="bg-white px-5 py-24">
            <div className="mx-auto max-w-[1280px]">
                <SectionHeader
                    eyebrow="Industries"
                    title="Built for businesses that need speed."
                    body="Each workspace can be configured for a specific business, offer, and follow-up workflow."
                />
                <div className="mt-16 grid gap-8 md:grid-cols-2 lg:grid-cols-4">
                    {industries.map((industry, index) => {
                        const Icon = industry.icon;
                        const theme =
                            industryThemes[index % industryThemes.length];

                        return (
                            <article
                                key={industry.name}
                                className="group relative overflow-hidden rounded-[32px] border border-slate-200 bg-white p-8 shadow-sm transition-all duration-300 hover:-translate-y-2 hover:border-transparent hover:shadow-[0_30px_60px_rgba(0,0,0,0.08)]"
                            >
                                <div
                                    className={`absolute inset-0 opacity-0 transition-opacity duration-500 group-hover:opacity-100 ${theme.glow}`}
                                />

                                {/* Giant background icon watermark */}
                                <Icon className="absolute -right-8 -bottom-8 h-48 w-48 text-slate-900 opacity-[0.02] transition-transform duration-500 group-hover:scale-110 group-hover:opacity-[0.05]" />

                                <div
                                    className={`relative z-10 mb-8 grid h-16 w-16 place-items-center rounded-[20px] bg-white shadow-sm ring-1 transition-transform ring-inset group-hover:scale-110 group-hover:-rotate-3 ${theme.badge}`}
                                >
                                    <Icon className="h-8 w-8" />
                                </div>
                                <h3 className="relative z-10 text-2xl font-extrabold text-slate-800">
                                    {industry.name}
                                </h3>
                                <p className="relative z-10 mt-3 text-base leading-relaxed text-slate-500">
                                    {industry.useCase}
                                </p>

                                <div className="relative z-10 mt-8 space-y-3 rounded-[20px] bg-slate-50/80 p-5 text-sm font-medium text-slate-600 backdrop-blur-sm transition-colors group-hover:bg-white/90 group-hover:shadow-sm">
                                    <p className="flex items-center gap-3">
                                        <span className="h-2 w-2 rounded-full bg-slate-300 transition-colors group-hover:bg-blue-400"></span>{' '}
                                        <span className="text-slate-500">
                                            Lead:
                                        </span>{' '}
                                        <span className="font-bold text-slate-800">
                                            {industry.field}
                                        </span>
                                    </p>
                                    <p className="flex items-center gap-3">
                                        <span className="h-2 w-2 rounded-full bg-slate-300 transition-colors group-hover:bg-emerald-400"></span>{' '}
                                        <span className="text-slate-500">
                                            Benefit:
                                        </span>{' '}
                                        <span className="font-bold text-slate-800">
                                            {industry.benefit}
                                        </span>
                                    </p>
                                </div>
                            </article>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

function MetricsBand() {
    return (
        <section className="bg-slate-50 px-5 pt-10 pb-20">
            <div className="mx-auto grid max-w-[1140px] grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-5">
                {metrics.map(([value, label]) => (
                    <div
                        key={label}
                        className="group relative overflow-hidden rounded-[24px] border border-slate-200 bg-white p-6 text-center shadow-sm transition-all duration-300 hover:-translate-y-2 hover:border-blue-300 hover:shadow-xl hover:shadow-blue-950/10"
                    >
                        <div className="absolute -inset-1 rounded-[30px] bg-gradient-to-br from-blue-50/0 to-blue-50/0 transition-colors group-hover:to-blue-50/50" />
                        <p className="relative z-10 bg-gradient-to-r from-[#0082fb] via-blue-600 to-indigo-600 bg-clip-text text-3xl font-black text-transparent transition-transform duration-300 group-hover:scale-110 sm:text-4xl">
                            {value}
                        </p>
                        <p className="relative z-10 mt-2 text-xs font-extrabold tracking-wider text-slate-500 uppercase sm:text-sm">
                            {label}
                        </p>
                    </div>
                ))}
            </div>
        </section>
    );
}

function Stories() {
    return (
        <section className="relative overflow-hidden bg-white px-5 py-20">
            <div className="absolute top-1/2 right-0 h-[400px] w-[400px] -translate-y-1/2 rounded-full bg-blue-50/50 blur-3xl" />
            <div className="relative mx-auto max-w-[1140px]">
                <SectionHeader
                    eyebrow="Outcome playbooks"
                    title="The product story is simple: reply faster, qualify better, follow up every time."
                    body={`Use these scenarios to show clients how ${brand.name} can fit real sales, support, and operations teams.`}
                />
                <div className="mt-12 grid gap-6 md:grid-cols-3">
                    {stories.map(([company, body, stat, metric]) => (
                        <article
                            key={company}
                            className="group relative overflow-hidden rounded-[24px] border border-slate-200 bg-white p-8 shadow-sm transition-all hover:-translate-y-1 hover:border-blue-100 hover:shadow-xl hover:shadow-blue-900/5"
                        >
                            <div className="absolute -top-8 -right-8 font-serif text-9xl leading-none text-slate-50 transition-transform group-hover:scale-110">
                                "
                            </div>
                            <p className="relative z-10 text-sm font-extrabold tracking-[0.16em] text-[#0082fb] uppercase">
                                {company}
                            </p>
                            <p className="relative z-10 mt-6 min-h-24 text-xl leading-snug font-extrabold text-slate-800">
                                "{body}"
                            </p>
                            <p className="relative z-10 mt-8 bg-gradient-to-r from-[#0082fb] to-indigo-500 bg-clip-text text-4xl font-extrabold text-transparent">
                                {stat}
                            </p>
                            <p className="relative z-10 mt-2 text-sm font-bold text-slate-500">
                                {metric}
                            </p>
                        </article>
                    ))}
                </div>
            </div>
        </section>
    );
}

function RoiCalculator() {
    const [leads, setLeads] = useState(400);
    const [dealValue, setDealValue] = useState(250);

    const hoursSaved = Math.round((leads * 12) / 60);
    const additionalRevenue = Math.round(leads * 0.15 * dealValue);

    return (
        <section className="bg-slate-900 px-5 py-24 text-white">
            <div className="mx-auto max-w-[1140px]">
                <SectionHeader
                    eyebrow="ROI Calculator"
                    title="Calculate your monthly growth & time savings"
                    body="Estimate how much revenue and team capacity Dhanode unlocks by automating WhatsApp lead capture and qualification."
                    dark
                />

                <div className="mt-16 grid gap-10 rounded-[32px] border border-slate-800 bg-slate-950/80 p-8 lg:grid-cols-2 lg:p-12 backdrop-blur-xl">
                    <div className="space-y-8">
                        <div>
                            <div className="flex items-center justify-between text-sm font-bold text-slate-300">
                                <span>Monthly Incoming Leads:</span>
                                <span className="text-xl font-extrabold text-[#0082fb]">{leads} leads</span>
                            </div>
                            <input
                                type="range"
                                min="50"
                                max="2000"
                                step="25"
                                value={leads}
                                onChange={(e) => setLeads(Number(e.target.value))}
                                className="mt-4 h-2 w-full cursor-pointer appearance-none rounded-lg bg-slate-800 accent-[#0082fb]"
                            />
                        </div>

                        <div>
                            <div className="flex items-center justify-between text-sm font-bold text-slate-300">
                                <span>Average Customer Value ($):</span>
                                <span className="text-xl font-extrabold text-emerald-400">${dealValue}</span>
                            </div>
                            <input
                                type="range"
                                min="25"
                                max="1000"
                                step="25"
                                value={dealValue}
                                onChange={(e) => setDealValue(Number(e.target.value))}
                                className="mt-4 h-2 w-full cursor-pointer appearance-none rounded-lg bg-slate-800 accent-emerald-400"
                            />
                        </div>

                        <div className="rounded-2xl border border-slate-800 bg-slate-900/60 p-5 text-xs text-slate-400">
                            *Calculated based on average 15% improvement in response lead conversion and 12 minutes saved per manual lead query.
                        </div>
                    </div>

                    <div className="flex flex-col justify-between gap-6 rounded-2xl border border-blue-500/20 bg-gradient-to-br from-blue-950/40 to-slate-900/80 p-8 backdrop-blur-md">
                        <div>
                            <div className="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-blue-400">
                                <TrendingUp className="h-4 w-4" /> Projected Monthly Gains
                            </div>

                            <div className="mt-6 grid gap-6 sm:grid-cols-2">
                                <div className="rounded-xl border border-slate-800 bg-slate-900/90 p-5">
                                    <p className="text-xs text-slate-400 font-medium">Extra Monthly Revenue</p>
                                    <p className="mt-2 text-3xl font-extrabold text-emerald-400">+${additionalRevenue.toLocaleString()}</p>
                                </div>
                                <div className="rounded-xl border border-slate-800 bg-slate-900/90 p-5">
                                    <p className="text-xs text-slate-400 font-medium">Team Capacity Saved</p>
                                    <p className="mt-2 text-3xl font-extrabold text-[#0082fb]">{hoursSaved} hrs/mo</p>
                                </div>
                            </div>
                        </div>

                        <Link
                            href="/website/demo"
                            className="flex h-12 items-center justify-center gap-2 rounded-full bg-[#0082fb] text-sm font-extrabold text-white shadow-lg transition hover:bg-[#006fd6]"
                        >
                            <Calculator className="h-4 w-4" /> Start Capturing Revenue
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    );
}

function FaqAccordion() {
    const [openIndex, setOpenIndex] = useState<number | null>(0);

    const faqs = [
        {
            q: 'How does Dhanode connect to our WhatsApp account?',
            a: 'Dhanode seamlessly connects via official WhatsApp Business API or QR link, allowing your team to send broadcasts, set up automated replies, and hand over conversations effortlessly.',
        },
        {
            q: 'Can we upload our own business PDFs and files for AI learning?',
            a: 'Yes! You can upload PDFs, Word docs, Excel catalogues, and FAQs. Dhanode grounds its AI responses strictly in your business files without hallucinating.',
        },
        {
            q: 'What happens when a customer needs human assistance?',
            a: 'Dhanode detects high intent or complex questions and instantly notifies the assigned team member with conversation context, allowing seamless human handover.',
        },
        {
            q: 'Is customer data private and secure?',
            a: 'Absolutely. Dhanode enforces strict encryption standards, role-based access control, and workspace data isolation across all business workspaces.',
        },
    ];

    return (
        <section className="bg-white px-5 py-24">
            <div className="mx-auto max-w-[900px]">
                <SectionHeader
                    eyebrow="Frequently Asked Questions"
                    title="Everything you need to know"
                    body="Got questions about setup, AI accuracy, or WhatsApp integration? We've got answers."
                />

                <div className="mt-14 space-y-4">
                    {faqs.map((faq, index) => {
                        const isOpen = openIndex === index;
                        return (
                            <div
                                key={faq.q}
                                className="rounded-2xl border border-slate-200 bg-white transition hover:border-blue-200 shadow-sm"
                            >
                                <button
                                    type="button"
                                    onClick={() => setOpenIndex(isOpen ? null : index)}
                                    className="flex w-full items-center justify-between p-6 text-left text-base font-extrabold text-slate-800"
                                >
                                    <span>{faq.q}</span>
                                    <span className="ml-4 grid h-8 w-8 shrink-0 place-items-center rounded-full bg-blue-50 text-[#0082fb]">
                                        {isOpen ? <ChevronUp className="h-4 w-4" /> : <ChevronDown className="h-4 w-4" />}
                                    </span>
                                </button>
                                {isOpen && (
                                    <div className="px-6 pb-6 text-sm font-medium leading-relaxed text-slate-600 border-t border-slate-100 pt-4">
                                        {faq.a}
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

function PricingPreview() {
    const [isAnnual, setIsAnnual] = useState(true);

    const plans = [
        {
            name: 'Starter',
            monthly: '₹2,499',
            annual: '₹1,999',
            desc: 'For small business starting with WhatsApp CRM & AI support.',
            features: ['1 Workspace', '1,000 AI Replies/mo', 'PDF & Doc Upload', 'Basic Lead Capture'],
            featured: false,
            badge: 'Basic',
        },
        {
            name: 'Growth',
            monthly: '₹6,999',
            annual: '₹5,599',
            desc: 'For active teams that need instant follow-up & team handover.',
            features: ['5 Workflows', '10,000 AI Replies/mo', 'WhatsApp Broadcasts', 'Hot Lead Alerts', 'Human Handover Rules'],
            featured: true,
            badge: 'Most Popular',
        },
        {
            name: 'Agency / Enterprise',
            monthly: 'Custom',
            annual: 'Custom',
            desc: 'For multi-location brands, franchises & high volume agencies.',
            features: ['Multi-business Admin Panel', 'Custom Message Volume', 'Dedicated Account Manager', 'Priority 24/7 SLA Support'],
            featured: false,
            badge: 'Enterprise',
        },
    ];

    return (
        <section className="relative overflow-hidden bg-slate-50 px-5 py-24 text-slate-900">
            <div className="pointer-events-none absolute inset-0">
                <div className="absolute top-10 left-[10%] h-80 w-80 rounded-full bg-blue-100/50 blur-[100px]" />
                <div className="absolute bottom-10 right-[10%] h-96 w-96 rounded-full bg-indigo-100/50 blur-[120px]" />
            </div>

            <div className="relative mx-auto max-w-[1240px]">
                <div className="text-center">
                    <p className="text-xs font-black tracking-[0.24em] text-[#0082fb] uppercase">
                        Transparent Pricing
                    </p>
                    <h2 className="mt-4 text-[clamp(34px,5vw,56px)] font-black tracking-tight text-slate-900 leading-tight">
                        Start lean, scale as your revenue grows.
                    </h2>
                    <p className="mx-auto mt-4 max-w-2xl text-base text-slate-600 sm:text-lg">
                        Pick a plan based on message volume, team workflows, and handover rules.
                    </p>

                    {/* Billing Toggle */}
                    <div className="mx-auto mt-8 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white p-1.5 shadow-sm backdrop-blur-xl">
                        <button
                            type="button"
                            onClick={() => setIsAnnual(false)}
                            className={`rounded-full px-5 py-2 text-xs font-extrabold transition-all ${
                                !isAnnual
                                    ? 'bg-[#0082fb] text-white shadow-md'
                                    : 'text-slate-600 hover:text-slate-900'
                            }`}
                        >
                            Monthly Billing
                        </button>
                        <button
                            type="button"
                            onClick={() => setIsAnnual(true)}
                            className={`rounded-full px-5 py-2 text-xs font-extrabold transition-all ${
                                isAnnual
                                    ? 'bg-[#0082fb] text-white shadow-md'
                                    : 'text-slate-600 hover:text-slate-900'
                            }`}
                        >
                            Annual Billing (Save 20%)
                        </button>
                    </div>
                </div>

                {/* 3 Pricing Cards Grid */}
                <div className="mt-14 grid gap-8 grid-cols-1 md:grid-cols-3 md:items-stretch">
                    {plans.map((plan) => (
                        <article
                            key={plan.name}
                            className={`group relative flex flex-col justify-between rounded-[32px] p-8 transition-all duration-300 ${
                                plan.featured
                                    ? 'border-2 border-[#0082fb] bg-gradient-to-b from-white via-blue-50/30 to-white shadow-[0_24px_70px_rgba(0,130,251,0.18)] md:-translate-y-3'
                                    : 'border border-slate-200 bg-white shadow-sm hover:-translate-y-2 hover:border-blue-200 hover:shadow-xl'
                            }`}
                        >
                            <div>
                                <div className="flex items-center justify-between">
                                    <span className={`inline-flex rounded-full px-3 py-1 text-[11px] font-black uppercase tracking-wider ${
                                        plan.featured
                                            ? 'bg-[#0082fb] text-white shadow-sm'
                                            : 'bg-slate-100 text-slate-600'
                                    }`}>
                                        {plan.badge}
                                    </span>
                                </div>

                                <h3 className="mt-5 text-2xl font-black text-slate-900">
                                    {plan.name}
                                </h3>
                                <p className="mt-2 text-xs leading-relaxed text-slate-500 min-h-[36px]">
                                    {plan.desc}
                                </p>

                                <div className="mt-6 flex items-baseline gap-1 border-b border-slate-100 pb-6">
                                    <span className="text-4xl font-black tracking-tight text-slate-900">
                                        {isAnnual ? plan.annual : plan.monthly}
                                    </span>
                                    {plan.monthly !== 'Custom' && (
                                        <span className="text-xs font-bold text-slate-400">/month</span>
                                    )}
                                </div>

                                <ul className="mt-6 space-y-3">
                                    {plan.features.map((feature) => (
                                        <li key={feature} className="flex items-center gap-3 text-xs font-bold text-slate-700">
                                            <span className="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-blue-50 text-[#0082fb]">
                                                <Check className="h-3 w-3" />
                                            </span>
                                            {feature}
                                        </li>
                                    ))}
                                </ul>
                            </div>

                            <div className="mt-8">
                                <Link
                                    href="/website/pricing"
                                    className={`flex h-12 w-full items-center justify-center gap-2 rounded-2xl text-xs font-extrabold transition-all ${
                                        plan.featured
                                            ? 'bg-[#0082fb] text-white shadow-lg hover:bg-[#006fd6]'
                                            : 'border border-slate-200 bg-slate-50 text-slate-800 hover:border-[#0082fb] hover:bg-white hover:text-[#0082fb]'
                                    }`}
                                >
                                    Get Started with {plan.name}
                                    <ArrowRight className="h-4 w-4" />
                                </Link>
                            </div>
                        </article>
                    ))}
                </div>
            </div>
        </section>
    );
}

function FinalCta() {
    return (
        <section className="bg-white px-5 py-20">
            <div className="mx-auto max-w-[1140px] overflow-hidden rounded-[34px] border border-blue-100 bg-[linear-gradient(135deg,#ffffff_0%,#eef8ff_100%)] p-8 text-center text-slate-950 shadow-[0_28px_80px_rgba(0,130,251,0.12)] md:p-12">
                <p className="mx-auto inline-flex items-center gap-2 rounded-full bg-blue-50 px-4 py-2 text-sm font-extrabold text-[#0082fb] ring-1 ring-blue-100">
                    <Sparkles className="h-4 w-4" />
                    Ready to make follow-up cleaner?
                </p>
                <h2 className="mx-auto mt-6 max-w-3xl text-[clamp(34px,5vw,58px)] leading-tight font-extrabold">
                    Turn every customer conversation into a trackable business
                    workflow.
                </h2>
                <p className="mx-auto mt-5 max-w-2xl text-lg leading-8 text-slate-600">
                    Start with your dashboard, connect customer channels, and
                    let {brand.name} keep leads, tasks, revenue, and replies in
                    one place.
                </p>
                <div className="mt-8 flex flex-wrap justify-center gap-3">
                    <Link
                        href="/website/demo"
                        className="inline-flex h-12 items-center justify-center rounded-full bg-[#0082fb] px-8 text-sm font-extrabold text-white transition hover:bg-[#006fd6]"
                    >
                        Start free
                    </Link>
                    <Link
                        href="/website/demo"
                        className="inline-flex h-12 items-center justify-center rounded-full border border-blue-100 bg-white px-8 text-sm font-extrabold text-slate-900 transition hover:bg-blue-50"
                    >
                        Book demo
                    </Link>
                </div>
            </div>
        </section>
    );
}

function SectionHeader({
    eyebrow,
    title,
    body,
    dark = false,
}: {
    eyebrow: string;
    title: string;
    body: string;
    dark?: boolean;
}) {
    return (
        <div className="mx-auto max-w-3xl text-center">
            <p className="text-sm font-extrabold tracking-[0.24em] text-[#0082fb] uppercase">
                {eyebrow}
            </p>
            <h2
                className={`mt-4 text-[clamp(32px,4vw,54px)] leading-tight font-extrabold ${
                    dark ? 'text-white' : 'text-slate-800'
                }`}
            >
                {title}
            </h2>
            <p
                className={`mt-5 text-lg leading-8 ${
                    dark ? 'text-slate-300' : 'text-slate-500'
                }`}
            >
                {body}
            </p>
        </div>
    );
}
