import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Bot,
    CalendarCheck,
    Check,
    CreditCard,
    FileText,
    Layers3,
    LineChart,
    LockKeyhole,
    Megaphone,
    MessageCircle,
    Play,
    ShieldCheck,
    ShoppingBag,
    Sparkles,
    Users,
    Workflow,
} from 'lucide-react';
import { useEffect  } from 'react';
import type {CSSProperties} from 'react';
import { dashboard, login } from '@/routes';

const productModules = [
    {
        icon: MessageCircle,
        title: 'WhatsApp Inbox',
        body: 'Customer chats, notes, replies, tags, blocked contacts, and follow-ups stay in one workspace.',
        stat: 'Live customer context',
    },
    {
        icon: Bot,
        title: 'AI Training',
        body: 'Train the assistant with services, FAQs, pricing, policies, and product knowledge.',
        stat: 'Answers from your data',
    },
    {
        icon: Workflow,
        title: 'Workflow Automation',
        body: 'Create repeatable flows for lead routing, campaigns, tasks, appointments, and support.',
        stat: 'Less manual follow-up',
    },
    {
        icon: ShoppingBag,
        title: 'Catalog & Orders',
        body: 'Manage products, customer orders, proposals, booking details, and sales intent.',
        stat: 'Sales work connected',
    },
    {
        icon: CreditCard,
        title: 'Payments',
        body: 'Track payment links, invoices, attempts, collections, and revenue from customer activity.',
        stat: 'Revenue visible',
    },
    {
        icon: LineChart,
        title: 'Reports',
        body: 'See message volume, AI credits, campaign performance, payments, and workspace health.',
        stat: 'Decisions on screen',
    },
];

const workflow = [
    {
        title: 'Capture every WhatsApp conversation',
        body: 'Incoming chats land with profile, status, tags, notes, and ownership.',
    },
    {
        title: 'Understand intent with trained AI',
        body: 'The assistant reads your knowledge, policies, services, and pricing before replying.',
    },
    {
        title: 'Trigger the right sales or support workflow',
        body: 'Leads, bookings, campaigns, tasks, and reminders move without scattered handoffs.',
    },
    {
        title: 'Track revenue, work, and performance',
        body: 'Payments, credits, reports, usage limits, and team controls stay measurable.',
    },
];

const businessTools = [
    {
        icon: Users,
        label: 'Customers',
        value: 'Import, segment, tag, and follow up.',
    },
    {
        icon: Megaphone,
        label: 'Campaigns',
        value: 'Templates, broadcasts, and media planning.',
    },
    {
        icon: CalendarCheck,
        label: 'Bookings',
        value: 'Appointments, forms, and booking payments.',
    },
    {
        icon: FileText,
        label: 'Documents',
        value: 'Proposals, invoices, and finance records.',
    },
    {
        icon: LockKeyhole,
        label: 'Security',
        value: '2FA, passkeys, roles, permissions, and audits.',
    },
    {
        icon: ShieldCheck,
        label: 'Controls',
        value: 'Credits, usage limits, plans, and access rules.',
    },
];

const plans = [
    {
        name: 'Starter',
        price: 'INR 999',
        caption:
            'For small teams starting with WhatsApp support and AI replies.',
        features: [
            '1 WhatsApp workspace',
            'AI reply assistant',
            'Customer inbox and tags',
            'Basic templates',
            'Daily usage controls',
        ],
    },
    {
        name: 'Growth',
        price: 'INR 2,499',
        caption:
            'For teams that need sales, campaigns, workflows, and payments.',
        featured: true,
        features: [
            'Everything in Starter',
            'Lead pipeline and orders',
            'Broadcast campaigns',
            'Workflow automation',
            'Payment links and reports',
        ],
    },
    {
        name: 'Scale',
        price: 'Custom',
        caption: 'For agencies and larger teams with advanced operations.',
        features: [
            'Multi-user operations',
            'Advanced AI training',
            'Role based permissions',
            'Credit management',
            'Priority onboarding',
        ],
    },
];

const signals = [
    'New lead captured',
    'AI reply suggested',
    'Payment link ready',
    'Follow-up scheduled',
];

const journeyFrames = [
    {
        eyebrow: '01 / Inbox',
        title: 'A customer message becomes an organized business record.',
        body: 'Chats arrive with customer profile, tags, status, notes, and team ownership, so the first screen already tells the team what matters.',
        metric: '8.4k contacts',
    },
    {
        eyebrow: '02 / Intelligence',
        title: 'The AI assistant answers from your real business knowledge.',
        body: 'Services, FAQs, pricing, booking rules, product details, and policies power reply suggestions instead of generic chatbot responses.',
        metric: '98.4k credits tracked',
    },
    {
        eyebrow: '03 / Motion',
        title: 'The right workflow starts without losing context.',
        body: 'Lead routing, campaigns, follow-ups, appointments, orders, tasks, and payment links stay attached to the conversation.',
        metric: '4 active flows',
    },
    {
        eyebrow: '04 / Control',
        title: 'Revenue, permissions, credits, and reports stay visible.',
        body: 'Owners can see what is moving, what is blocked, who owns it, and how automation is affecting customer operations.',
        metric: '312 active deals',
    },
];

const commandStats = [
    ['Reply time', '44 sec', 'AI suggested response'],
    ['Collections', 'INR 1.8L', 'Payment links monitored'],
    ['Campaigns', '12 live', 'Broadcast health tracked'],
];

function useScrollExperience() {
    useEffect(() => {
        const root = document.documentElement;
        const heroStage =
            document.querySelector<HTMLElement>('[data-hero-stage]');
        const updateProgress = () => {
            const maxScroll = root.scrollHeight - window.innerHeight;
            const progress = maxScroll > 0 ? window.scrollY / maxScroll : 0;
            root.style.setProperty('--scroll-progress', String(progress));

            if (heroStage) {
                const stageDistance = Math.max(
                    heroStage.offsetHeight - window.innerHeight,
                    1,
                );
                const heroProgress = Math.min(
                    Math.max(
                        -heroStage.getBoundingClientRect().top / stageDistance,
                        0,
                    ),
                    1,
                );
                const revealStart = window.innerWidth < 640 ? 42 : 32;
                root.style.setProperty('--hero-scene', String(heroProgress));
                root.style.setProperty(
                    '--hero-reveal',
                    `${revealStart + heroProgress * 112}%`,
                );
                root.style.setProperty(
                    '--hero-dashboard-scale',
                    String(1.08 - heroProgress * 0.08),
                );
                root.style.setProperty(
                    '--hero-intro-opacity',
                    String(Math.max(0, 1 - heroProgress * 1.75)),
                );
                root.style.setProperty(
                    '--hero-intro-shift',
                    `${heroProgress * -84}px`,
                );
                root.style.setProperty(
                    '--hero-final-opacity',
                    String(Math.max(0, Math.min(1, heroProgress * 1.8 - 0.72))),
                );
                root.style.setProperty(
                    '--hero-final-shift',
                    `${(1 - heroProgress) * 72}px`,
                );
                root.style.setProperty(
                    '--hero-message-opacity',
                    String(Math.max(0, 1 - heroProgress * 2.2)),
                );
                root.style.setProperty(
                    '--hero-message-left-x',
                    `${heroProgress * -110}px`,
                );
                root.style.setProperty(
                    '--hero-message-right-x',
                    `${heroProgress * 110}px`,
                );
                root.style.setProperty(
                    '--hero-message-y',
                    `${heroProgress * -32}px`,
                );
                root.style.setProperty(
                    '--hero-word-shift',
                    `${heroProgress * 180}px`,
                );
                root.style.setProperty(
                    '--hero-word-left-shift',
                    `${heroProgress * -180}px`,
                );
            }
        };

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.setAttribute('data-inview', 'true');
                    }
                });
            },
            { rootMargin: '0px 0px -12% 0px', threshold: 0.16 },
        );

        const elements = document.querySelectorAll('[data-reveal]');
        elements.forEach((element) => observer.observe(element));
        updateProgress();
        window.addEventListener('scroll', updateProgress, { passive: true });
        window.addEventListener('resize', updateProgress);

        return () => {
            window.removeEventListener('scroll', updateProgress);
            window.removeEventListener('resize', updateProgress);
            observer.disconnect();
        };
    }, []);
}

export default function Webiste() {
    useScrollExperience();

    const { auth } = usePage().props;
    const signedIn = Boolean(auth.user);
    const actionHref = signedIn ? dashboard().url : login().url;

    return (
        <>
            <Head title="Dhanode AI Automation Website" />
            <main className="min-h-screen overflow-hidden bg-[#f7fbff] text-slate-950 selection:bg-cyan-300/35">
                <style>{`
                    :root {
                        --scroll-progress: 0;
                        --hero-scene: 0;
                        --hero-reveal: 32%;
                        --hero-dashboard-scale: 1.08;
                        --hero-intro-opacity: 1;
                        --hero-intro-shift: 0px;
                        --hero-final-opacity: 0;
                        --hero-final-shift: 72px;
                        --hero-message-opacity: 1;
                        --hero-message-left-x: 0px;
                        --hero-message-right-x: 0px;
                        --hero-message-y: 0px;
                        --hero-word-shift: 0px;
                        --hero-word-left-shift: 0px;
                    }
                    html { scroll-behavior: smooth; }
                    [data-reveal] {
                        opacity: 0;
                        transform: translateY(34px) scale(0.98);
                        transition:
                            opacity 760ms cubic-bezier(.2,.8,.2,1),
                            transform 760ms cubic-bezier(.2,.8,.2,1),
                            border-color 240ms ease,
                            background 240ms ease;
                        transition-delay: var(--delay, 0ms);
                    }
                    [data-reveal][data-inview="true"] {
                        opacity: 1;
                        transform: translateY(0) scale(1);
                    }
                    .scroll-progress {
                        transform: scaleX(var(--scroll-progress));
                        transform-origin: left;
                    }
                    .hero-paper {
                        isolation: isolate;
                        background-color: #f2f0e8;
                    }
                    .hero-paper::before {
                        content: '';
                        position: absolute;
                        inset: 0;
                        z-index: 0;
                        pointer-events: none;
                        opacity: .24;
                        background-image:
                            linear-gradient(rgba(15, 23, 42, .1) 1px, transparent 1px),
                            linear-gradient(90deg, rgba(15, 23, 42, .1) 1px, transparent 1px);
                        background-size: 48px 48px;
                    }
                    .hero-lens {
                        clip-path: circle(var(--hero-reveal) at 50% 49%);
                        will-change: clip-path;
                    }
                    .hero-dashboard {
                        transform: scale(var(--hero-dashboard-scale));
                        will-change: transform;
                    }
                    .hero-intro {
                        opacity: var(--hero-intro-opacity);
                        transform: translateY(var(--hero-intro-shift));
                        will-change: opacity, transform;
                    }
                    .hero-final {
                        opacity: var(--hero-final-opacity);
                        transform: translateY(var(--hero-final-shift));
                        will-change: opacity, transform;
                    }
                    .hero-message {
                        opacity: var(--hero-message-opacity);
                        box-shadow: 0 20px 55px rgba(15, 23, 42, .14);
                        will-change: opacity, transform;
                    }
                    .hero-message-left {
                        transform: translate3d(
                            var(--hero-message-left-x),
                            var(--hero-message-y),
                            0
                        ) rotate(-4deg);
                    }
                    .hero-message-right {
                        transform: translate3d(
                            var(--hero-message-right-x),
                            var(--hero-message-y),
                            0
                        ) rotate(4deg);
                    }
                    .hero-word-left {
                        transform: translateX(var(--hero-word-left-shift));
                    }
                    .hero-word-right {
                        transform: translateX(var(--hero-word-shift));
                    }
                    .hero-marquee {
                        animation: hero-marquee 22s linear infinite;
                    }
                    .dark-grid {
                        background-image:
                            linear-gradient(rgba(255, 255, 255, .06) 1px, transparent 1px),
                            linear-gradient(90deg, rgba(255, 255, 255, .06) 1px, transparent 1px),
                            linear-gradient(135deg, rgba(34, 211, 238, .16), transparent 36%),
                            linear-gradient(315deg, rgba(74, 222, 128, .10), transparent 42%);
                        background-size: 42px 42px, 42px 42px, 100% 100%, 100% 100%;
                    }
                    .scanline {
                        background: linear-gradient(180deg, transparent, rgba(34, 211, 238, .26), transparent);
                        animation: scanline 4.8s ease-in-out infinite;
                    }
                    .float-slow { animation: float-slow 7s ease-in-out infinite; }
                    .float-delay { animation: float-slow 7s ease-in-out infinite 1.4s; }
                    .pulse-ring { animation: pulse-ring 2.4s ease-out infinite; }
                    .ticker-track { animation: ticker 18s linear infinite; }
                    @keyframes float-slow {
                        0%, 100% { transform: translate3d(0, 0, 0); }
                        50% { transform: translate3d(0, -12px, 0); }
                    }
                    @keyframes pulse-ring {
                        0% { transform: scale(.82); opacity: .65; }
                        100% { transform: scale(1.65); opacity: 0; }
                    }
                    @keyframes ticker {
                        from { transform: translateX(0); }
                        to { transform: translateX(-50%); }
                    }
                    @keyframes hero-marquee {
                        from { transform: translateX(0); }
                        to { transform: translateX(-50%); }
                    }
                    @keyframes scanline {
                        0%, 100% { transform: translateY(-80%); opacity: 0; }
                        15%, 75% { opacity: 1; }
                        50% { transform: translateY(80%); }
                    }
                    @media (prefers-reduced-motion: reduce) {
                        html { scroll-behavior: auto; }
                        [data-reveal] {
                            opacity: 1;
                            transform: none;
                            transition: none;
                        }
                        .float-slow, .float-delay, .pulse-ring, .ticker-track, .hero-marquee, .scanline {
                            animation: none;
                        }
                        .hero-intro, .hero-final, .hero-message, .hero-word-left, .hero-word-right {
                            transform: none;
                        }
                    }
                `}</style>

                <div className="fixed inset-x-0 top-0 z-50 h-1 bg-slate-200/70">
                    <div className="scroll-progress h-full bg-gradient-to-r from-cyan-400 via-blue-600 to-emerald-400" />
                </div>

                <header className="absolute inset-x-0 top-0 z-50 border-b border-black/10 bg-[#f2f0e8]/82 text-slate-950 backdrop-blur-xl">
                    <div className="mx-auto flex h-20 max-w-7xl items-center justify-between px-5 sm:px-8">
                        <Link
                            href="/"
                            className="flex min-w-0 items-center gap-3"
                        >
                            <img
                                src="/assets/images/logo-mark.png"
                                alt="Dhanode"
                                className="h-11 w-auto shrink-0 object-contain"
                            />
                            <div className="min-w-0">
                                <p className="text-sm font-semibold text-slate-950 sm:text-base">
                                    Dhanode
                                </p>
                                <p className="text-[10px] font-medium text-emerald-700 uppercase sm:text-xs">
                                    AI automation
                                </p>
                            </div>
                        </Link>
                        <nav className="hidden items-center gap-7 text-sm font-medium text-slate-600 md:flex">
                            <a
                                href="#product"
                                className="transition hover:text-slate-950"
                            >
                                Product
                            </a>
                            <a
                                href="#workflow"
                                className="transition hover:text-slate-950"
                            >
                                Workflow
                            </a>
                            <a
                                href="#tools"
                                className="transition hover:text-slate-950"
                            >
                                Tools
                            </a>
                            <a
                                href="#plans"
                                className="transition hover:text-slate-950"
                            >
                                Plans
                            </a>
                        </nav>
                        <Link
                            href={actionHref}
                            className="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-slate-950 px-4 text-sm font-semibold text-white transition hover:bg-[#ff6645]"
                        >
                            {signedIn ? 'Dashboard' : 'Sign in'}
                            <ArrowRight className="h-4 w-4" />
                        </Link>
                    </div>
                </header>

                <section
                    data-hero-stage
                    className="hero-paper relative h-[165svh] border-b border-black/10 md:h-[185svh]"
                >
                    <div className="sticky top-0 h-[100svh] min-h-[640px] overflow-hidden">
                        <div className="hero-word-left absolute top-24 -left-6 z-[1] text-8xl leading-none font-semibold text-[#ff6645] sm:text-[10rem] lg:text-[13rem]">
                            REPLY
                        </div>
                        <div className="hero-word-right absolute -right-14 bottom-16 z-[1] text-7xl leading-none font-semibold text-[#2855ff] sm:text-[9rem] lg:text-[11rem]">
                            CONVERT
                        </div>

                        <div className="hero-lens absolute inset-0 z-10 overflow-hidden bg-slate-950">
                            <img
                                src="/images/click-codes-app-dashboard-dark.png"
                                alt="Dhanode live business dashboard"
                                className="hero-dashboard h-full w-full object-cover object-top"
                            />
                            <div className="absolute inset-0 bg-slate-950/48" />
                            <div className="hero-final absolute inset-0 flex items-center justify-center px-5 text-center text-white sm:px-8">
                                <div className="max-w-4xl">
                                    <p className="text-xs font-semibold text-emerald-300 uppercase sm:text-sm">
                                        Live customer operations
                                    </p>
                                    <h2 className="mt-5 text-4xl leading-[1.02] font-semibold sm:text-6xl lg:text-8xl">
                                        From first hello to paid.
                                    </h2>
                                    <p className="mx-auto mt-6 max-w-2xl text-base leading-8 text-white/70 sm:text-lg">
                                        Every reply, lead, task, booking, and
                                        payment stays attached to one customer
                                        conversation.
                                    </p>
                                    <div className="mx-auto mt-8 grid max-w-xl grid-cols-3 border-y border-white/20 py-5">
                                        {[
                                            ['44 sec', 'Reply time'],
                                            ['312', 'Live deals'],
                                            ['INR 1.8L', 'Collected'],
                                        ].map(([value, label]) => (
                                            <div
                                                key={label}
                                                className="border-r border-white/20 px-2 last:border-r-0"
                                            >
                                                <p className="text-lg font-semibold sm:text-2xl">
                                                    {value}
                                                </p>
                                                <p className="mt-1 text-[10px] text-white/50 uppercase sm:text-xs">
                                                    {label}
                                                </p>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="hero-intro absolute inset-0 z-20 flex items-center justify-center px-5 pt-24 pb-28 text-center sm:px-8">
                            <div className="max-w-6xl">
                                <div className="inline-flex items-center gap-2 rounded-full border border-black/15 bg-[#f2f0e8]/90 px-4 py-2 text-xs font-semibold text-slate-950 uppercase backdrop-blur">
                                    <span className="h-2.5 w-2.5 rounded-full bg-emerald-500" />
                                    Dhanode / WhatsApp AI business OS
                                </div>
                                <h1 className="mt-7 text-5xl leading-[.96] font-semibold tracking-normal text-white mix-blend-difference sm:text-7xl lg:text-9xl">
                                    WhatsApp AI that moves business forward.
                                </h1>
                                <p className="mx-auto mt-6 max-w-2xl text-base leading-8 font-medium text-white mix-blend-difference sm:text-lg">
                                    Messages become answers, leads, workflows,
                                    bookings, and payments without losing
                                    context.
                                </p>
                                <div className="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                                    <Link
                                        href={actionHref}
                                        className="inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-slate-950 px-6 text-sm font-semibold text-white transition hover:bg-[#ff6645] sm:w-auto"
                                    >
                                        Open Dhanode
                                        <ArrowRight className="h-4 w-4" />
                                    </Link>
                                    <a
                                        href="#product"
                                        className="inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg border border-black/20 bg-[#f2f0e8]/85 px-6 text-sm font-semibold text-slate-950 backdrop-blur transition hover:bg-white sm:w-auto"
                                    >
                                        See every layer
                                        <Play className="h-4 w-4 fill-current" />
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div className="hero-message hero-message-left absolute top-[34%] left-[4%] z-30 hidden w-56 rounded-lg border border-black/10 bg-[#ffe45c] p-4 text-slate-950 md:block">
                            <p className="text-[10px] font-semibold uppercase opacity-55">
                                Customer / 10:42
                            </p>
                            <p className="mt-2 text-sm font-semibold">
                                Need pricing for a 12-person sales team.
                            </p>
                        </div>

                        <div className="hero-message hero-message-right absolute top-[39%] right-[4%] z-30 hidden w-56 rounded-lg border border-black/10 bg-[#6ee7b7] p-4 text-slate-950 md:block">
                            <p className="text-[10px] font-semibold uppercase opacity-55">
                                Dhanode AI
                            </p>
                            <p className="mt-2 text-sm font-semibold">
                                Growth plan matched. Follow-up is ready.
                            </p>
                        </div>

                        <div className="absolute inset-x-0 bottom-0 z-40 overflow-hidden border-t border-white/10 bg-slate-950 py-3 text-white">
                            <div className="hero-marquee flex w-max items-center">
                                {[0, 1].map((copy) => (
                                    <div
                                        key={copy}
                                        className="flex items-center gap-8 pr-8 text-xs font-semibold uppercase sm:text-sm"
                                    >
                                        {[
                                            'AI replies',
                                            'Lead routing',
                                            'Bookings',
                                            'Campaigns',
                                            'Payment links',
                                            'Live reports',
                                        ].map((item, index) => (
                                            <span
                                                key={`${copy}-${item}`}
                                                className="flex items-center gap-8"
                                            >
                                                {item}
                                                <span
                                                    className={`h-2.5 w-2.5 ${
                                                        index % 3 === 0
                                                            ? 'bg-[#ff6645]'
                                                            : index % 3 === 1
                                                              ? 'bg-emerald-300'
                                                              : 'bg-[#ffe45c]'
                                                    }`}
                                                />
                                            </span>
                                        ))}
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                </section>

                <section className="dark-grid border-b border-slate-800 bg-slate-950 px-5 py-16 text-white sm:px-8 lg:py-0">
                    <div className="mx-auto grid max-w-7xl gap-12 lg:grid-cols-[0.98fr_1.02fr]">
                        <div className="lg:sticky lg:top-20 lg:flex lg:min-h-screen lg:items-center">
                            <div data-reveal className="w-full">
                                <p className="text-sm font-semibold text-cyan-300 uppercase">
                                    Product theatre
                                </p>
                                <h2 className="mt-4 max-w-xl text-3xl leading-tight font-semibold sm:text-5xl">
                                    One scroll, four scenes, zero guessing.
                                </h2>
                                <p className="mt-5 max-w-xl text-base leading-8 text-slate-300">
                                    The site now works like a premium
                                    walkthrough: the dashboard stays in view
                                    while each business layer comes forward with
                                    its own proof.
                                </p>

                                <div className="mt-6 rounded-lg border border-white/10 bg-white/[0.05] p-2">
                                    <div className="grid gap-3 sm:grid-cols-3">
                                        {commandStats.map(
                                            ([label, value, caption]) => (
                                                <div
                                                    key={label}
                                                    className="rounded-lg border border-white/10 bg-slate-900/70 p-3"
                                                >
                                                    <p className="text-xs font-semibold text-cyan-200 uppercase">
                                                        {label}
                                                    </p>
                                                    <p className="mt-3 text-2xl font-semibold text-white">
                                                        {value}
                                                    </p>
                                                    <p className="mt-2 text-xs leading-5 text-slate-400">
                                                        {caption}
                                                    </p>
                                                </div>
                                            ),
                                        )}
                                    </div>
                                </div>

                                <div className="relative mt-6 overflow-hidden rounded-lg border border-white/10 bg-[#07101f]">
                                    <div className="scanline absolute inset-x-0 top-0 z-10 h-24" />
                                    <img
                                        src="/images/click-codes-app-dashboard-dark.png"
                                        alt="Dhanode dashboard overview"
                                        className="h-[260px] w-full object-cover object-top opacity-90 xl:h-[320px]"
                                    />
                                </div>
                            </div>
                        </div>

                        <div className="grid gap-8 py-0 lg:py-28">
                            {journeyFrames.map((frame, index) => (
                                <article
                                    key={frame.eyebrow}
                                    data-reveal
                                    style={
                                        {
                                            '--delay': `${index * 85}ms`,
                                        } as CSSProperties
                                    }
                                    className="min-h-[70vh] rounded-lg border border-white/10 bg-white/[0.06] p-7 shadow-[0_24px_70px_rgba(0,0,0,0.2)] backdrop-blur sm:p-10 lg:flex lg:flex-col lg:justify-center"
                                >
                                    <p className="text-sm font-semibold text-cyan-300 uppercase">
                                        {frame.eyebrow}
                                    </p>
                                    <h3 className="mt-5 text-3xl leading-tight font-semibold text-white sm:text-5xl">
                                        {frame.title}
                                    </h3>
                                    <p className="mt-5 max-w-xl text-base leading-8 text-slate-300">
                                        {frame.body}
                                    </p>
                                    <div className="mt-9 flex flex-col gap-4 border-t border-white/10 pt-6 sm:flex-row sm:items-center sm:justify-between">
                                        <p className="text-2xl font-semibold text-white">
                                            {frame.metric}
                                        </p>
                                        <span className="inline-flex w-fit items-center gap-2 rounded-md bg-emerald-300 px-3 py-2 text-xs font-semibold text-slate-950 uppercase">
                                            <Sparkles className="h-4 w-4" />
                                            Revealed on scroll
                                        </span>
                                    </div>
                                </article>
                            ))}
                        </div>
                    </div>
                </section>

                <section id="product" className="px-5 py-20 sm:px-8 lg:py-28">
                    <div className="mx-auto max-w-7xl">
                        <div className="grid gap-8 lg:grid-cols-[0.72fr_1fr] lg:items-end">
                            <div data-reveal>
                                <p className="text-sm font-semibold text-blue-600 uppercase">
                                    Product
                                </p>
                                <h2 className="mt-3 text-3xl leading-tight font-semibold text-slate-950 sm:text-5xl">
                                    Six operating layers, designed to feel
                                    alive.
                                </h2>
                            </div>
                            <p
                                data-reveal
                                className="text-base leading-8 text-slate-600"
                            >
                                Instead of a flat feature list, every module
                                reveals with rhythm, state, and a clear
                                operational reason to care.
                            </p>
                        </div>

                        <div className="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {productModules.map((item, index) => {
                                const Icon = item.icon;

                                return (
                                    <article
                                        key={item.title}
                                        data-reveal
                                        style={
                                            {
                                                '--delay': `${index * 70}ms`,
                                            } as CSSProperties
                                        }
                                        className="group rounded-lg border border-slate-200 bg-white p-6 shadow-[0_14px_35px_rgba(15,23,42,0.05)] transition hover:-translate-y-1 hover:border-cyan-300 hover:shadow-[0_20px_46px_rgba(8,145,178,0.12)]"
                                    >
                                        <div className="flex items-start justify-between gap-4">
                                            <div className="flex h-11 w-11 items-center justify-center rounded-lg bg-blue-50 text-blue-600 transition group-hover:bg-cyan-50 group-hover:text-cyan-700">
                                                <Icon className="h-5 w-5" />
                                            </div>
                                            <span className="rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-600">
                                                {String(index + 1).padStart(
                                                    2,
                                                    '0',
                                                )}
                                            </span>
                                        </div>
                                        <h3 className="mt-5 text-lg font-semibold text-slate-950">
                                            {item.title}
                                        </h3>
                                        <p className="mt-3 text-sm leading-7 text-slate-600">
                                            {item.body}
                                        </p>
                                        <p className="mt-5 inline-flex items-center gap-2 text-xs font-semibold text-emerald-700 uppercase">
                                            <Sparkles className="h-3.5 w-3.5" />
                                            {item.stat}
                                        </p>
                                    </article>
                                );
                            })}
                        </div>
                    </div>
                </section>

                <section
                    id="workflow"
                    className="border-y border-slate-200 bg-slate-950 px-5 py-20 text-white sm:px-8 lg:py-28"
                >
                    <div className="mx-auto grid max-w-7xl gap-12 lg:grid-cols-[0.78fr_1fr]">
                        <div
                            data-reveal
                            className="min-w-0 lg:sticky lg:top-28 lg:self-start"
                        >
                            <p className="text-sm font-semibold text-cyan-300 uppercase">
                                Scroll workflow
                            </p>
                            <h2 className="mt-3 text-3xl leading-tight font-semibold sm:text-5xl">
                                Message to money, shown step by step.
                            </h2>
                            <p className="mt-5 text-base leading-8 text-slate-300">
                                Each block reveals the next operational layer,
                                so the visitor understands the product without
                                clicking around.
                            </p>
                            <div className="mt-8 max-w-full overflow-hidden rounded-lg border border-white/10 bg-white/[0.04] py-3">
                                <div className="ticker-track flex w-max gap-3 px-3">
                                    {[...signals, ...signals].map(
                                        (signal, index) => (
                                            <span
                                                key={`${signal}-${index}`}
                                                className="inline-flex items-center gap-2 rounded-md bg-white/10 px-3 py-2 text-xs font-medium text-slate-200"
                                            >
                                                <span className="h-2 w-2 rounded-full bg-emerald-300" />
                                                {signal}
                                            </span>
                                        ),
                                    )}
                                </div>
                            </div>
                        </div>

                        <div className="relative grid gap-5">
                            <div className="absolute top-0 left-6 hidden h-full w-px bg-gradient-to-b from-cyan-300 via-blue-500 to-emerald-300 sm:block" />
                            {workflow.map((step, index) => (
                                <article
                                    key={step.title}
                                    data-reveal
                                    style={
                                        {
                                            '--delay': `${index * 90}ms`,
                                        } as CSSProperties
                                    }
                                    className="relative rounded-lg border border-white/10 bg-white/[0.05] p-6 backdrop-blur"
                                >
                                    <div className="grid gap-5 sm:grid-cols-[72px_1fr]">
                                        <span className="relative z-10 flex h-12 w-12 items-center justify-center rounded-lg bg-cyan-300 text-sm font-semibold text-slate-950">
                                            {String(index + 1).padStart(2, '0')}
                                        </span>
                                        <div>
                                            <h3 className="text-xl font-semibold text-white">
                                                {step.title}
                                            </h3>
                                            <p className="mt-3 text-sm leading-7 text-slate-300">
                                                {step.body}
                                            </p>
                                        </div>
                                    </div>
                                </article>
                            ))}
                        </div>
                    </div>
                </section>

                <section id="tools" className="px-5 py-20 sm:px-8 lg:py-28">
                    <div className="mx-auto max-w-7xl">
                        <div data-reveal className="max-w-3xl">
                            <p className="text-sm font-semibold text-blue-600 uppercase">
                                Useful checks
                            </p>
                            <h2 className="mt-3 text-3xl leading-tight font-semibold text-slate-950 sm:text-5xl">
                                As they scroll, every serious business control
                                becomes visible.
                            </h2>
                        </div>
                        <div className="mt-12 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                            {businessTools.map((item, index) => {
                                const Icon = item.icon;

                                return (
                                    <div
                                        key={item.label}
                                        data-reveal
                                        style={
                                            {
                                                '--delay': `${index * 65}ms`,
                                            } as CSSProperties
                                        }
                                        className="flex min-h-36 gap-4 rounded-lg border border-slate-200 bg-white p-5 shadow-[0_14px_35px_rgba(15,23,42,0.05)]"
                                    >
                                        <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                                            <Icon className="h-5 w-5" />
                                        </div>
                                        <div>
                                            <p className="text-lg font-semibold text-slate-950">
                                                {item.label}
                                            </p>
                                            <p className="mt-2 text-sm leading-7 text-slate-600">
                                                {item.value}
                                            </p>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                </section>

                <section
                    id="plans"
                    className="border-y border-slate-200 bg-white px-5 py-20 sm:px-8 lg:py-28"
                >
                    <div className="mx-auto max-w-7xl">
                        <div
                            data-reveal
                            className="mx-auto max-w-3xl text-center"
                        >
                            <p className="text-sm font-semibold text-blue-600 uppercase">
                                Plans
                            </p>
                            <h2 className="mt-3 text-3xl leading-tight font-semibold text-slate-950 sm:text-5xl">
                                Start small, then scale into full automation.
                            </h2>
                            <p className="mt-5 text-base leading-8 text-slate-600">
                                Multiple plans cover small teams, growing
                                businesses, agencies, and larger operations.
                            </p>
                        </div>

                        <div className="mt-12 grid gap-5 lg:grid-cols-3">
                            {plans.map((plan, index) => (
                                <article
                                    key={plan.name}
                                    data-reveal
                                    style={
                                        {
                                            '--delay': `${index * 110}ms`,
                                        } as CSSProperties
                                    }
                                    className={`rounded-lg border p-7 shadow-[0_14px_35px_rgba(15,23,42,0.05)] ${
                                        plan.featured
                                            ? 'border-blue-600 bg-slate-950 text-white'
                                            : 'border-slate-200 bg-slate-50 text-slate-950'
                                    }`}
                                >
                                    <div className="flex items-start justify-between gap-4">
                                        <div>
                                            <h3 className="text-2xl font-semibold">
                                                {plan.name}
                                            </h3>
                                            <p
                                                className={`mt-3 text-sm leading-7 ${
                                                    plan.featured
                                                        ? 'text-slate-300'
                                                        : 'text-slate-600'
                                                }`}
                                            >
                                                {plan.caption}
                                            </p>
                                        </div>
                                        {plan.featured ? (
                                            <span className="rounded-md bg-cyan-300 px-2 py-1 text-xs font-semibold text-slate-950">
                                                Popular
                                            </span>
                                        ) : null}
                                    </div>
                                    <p className="mt-7 text-3xl font-semibold">
                                        {plan.price}
                                    </p>
                                    {plan.price !== 'Custom' ? (
                                        <p
                                            className={`mt-1 text-sm ${
                                                plan.featured
                                                    ? 'text-slate-400'
                                                    : 'text-slate-500'
                                            }`}
                                        >
                                            per month
                                        </p>
                                    ) : null}
                                    <ul className="mt-7 space-y-3">
                                        {plan.features.map((feature) => (
                                            <li
                                                key={feature}
                                                className="flex items-start gap-3 text-sm leading-6"
                                            >
                                                <Check
                                                    className={`mt-0.5 h-4 w-4 shrink-0 ${
                                                        plan.featured
                                                            ? 'text-cyan-300'
                                                            : 'text-emerald-600'
                                                    }`}
                                                />
                                                <span
                                                    className={
                                                        plan.featured
                                                            ? 'text-slate-200'
                                                            : 'text-slate-700'
                                                    }
                                                >
                                                    {feature}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                    <Link
                                        href={actionHref}
                                        className={`mt-8 inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg px-5 text-sm font-semibold transition ${
                                            plan.featured
                                                ? 'bg-blue-600 text-white hover:bg-blue-500'
                                                : 'bg-white text-slate-950 ring-1 ring-slate-200 hover:bg-blue-50'
                                        }`}
                                    >
                                        Choose {plan.name}
                                        <ArrowRight className="h-4 w-4" />
                                    </Link>
                                </article>
                            ))}
                        </div>
                    </div>
                </section>

                <section className="bg-[#eef7f3] px-5 py-20 sm:px-8 lg:py-28">
                    <div className="mx-auto grid max-w-7xl gap-10 lg:grid-cols-[1fr_380px] lg:items-center">
                        <div data-reveal>
                            <div className="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-950 text-cyan-300">
                                <Layers3 className="h-6 w-6" />
                            </div>
                            <h2 className="mt-6 text-3xl leading-tight font-semibold text-slate-950 sm:text-5xl">
                                Make customer operations faster, cleaner, and
                                easier to control.
                            </h2>
                            <p className="mt-5 max-w-2xl text-base leading-8 text-slate-600">
                                Use Dhanode to reduce manual replies,
                                organize customer data, automate routine work,
                                and track every important business action.
                            </p>
                        </div>
                        <div
                            data-reveal
                            style={{ '--delay': '140ms' } as CSSProperties}
                            className="grid gap-3"
                        >
                            <Link
                                href={actionHref}
                                className="inline-flex h-12 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white transition hover:bg-blue-500"
                            >
                                Open Dhanode
                                <ArrowRight className="h-4 w-4" />
                            </Link>
                            <a
                                href="#product"
                                className="inline-flex h-12 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-900 transition hover:border-blue-300 hover:text-blue-700"
                            >
                                Replay walkthrough
                                <Play className="h-4 w-4" />
                            </a>
                        </div>
                    </div>
                </section>

                <footer className="border-t border-slate-200 bg-white px-5 py-8 sm:px-8">
                    <div className="mx-auto flex max-w-7xl flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-center gap-3">
                            <img
                                src="/assets/images/logo-mark.png"
                                alt="Dhanode"
                                className="h-11 w-auto object-contain"
                            />
                            <div>
                                <p className="font-semibold text-slate-950">
                                    Dhanode
                                </p>
                                <p className="text-sm text-slate-500">
                                    Secure AI automation for growing businesses.
                                </p>
                            </div>
                        </div>
                        <div className="flex gap-5 text-sm text-slate-500">
                            <Link
                                href="/terms-and-conditions"
                                className="transition hover:text-blue-600"
                            >
                                Terms
                            </Link>
                            <Link
                                href="/privacy-policy"
                                className="transition hover:text-blue-600"
                            >
                                Privacy
                            </Link>
                        </div>
                    </div>
                </footer>
            </main>
        </>
    );
}
