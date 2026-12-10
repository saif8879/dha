import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Bot,
    Building2,
    CheckCircle2,
    Clock3,
    FileText,
    Flame,
    GraduationCap,
    Home as HomeIcon,
    Mail,
    MessageCircle,
    MessageSquareText,
    Phone,
    Send,
    ShieldCheck,
    Sparkles,
    Stethoscope,
    Store,
    Target,
    UserRound,
    Users,
    UsersRound,
    X,
    Zap,
} from 'lucide-react';
import type { ComponentType, FormEvent } from 'react';
import { useState } from 'react';
import WebsiteLayout from '@/layouts/website-layout';

type DemoPageProps = {
    flash: {
        success?: string;
        calendar_url?: string;
        calendar_outcome?: 'added' | 'declined' | 'failed' | 'invalid';
        calendar_account_email?: string;
        error?: string;
    };
    bookingWindow: {
        min: string;
        max: string;
    };
    availableDates: AvailableDate[];
};

type AvailableDate = {
    date: string;
    label: string;
    slots: { value: string; label: string }[];
};

const inputClass =
    'mt-2 w-full rounded-2xl border border-blue-100 bg-white/95 px-4 py-3.5 text-slate-900 outline-none shadow-sm shadow-blue-950/[0.03] transition placeholder:text-slate-400 focus:border-[#0082fb] focus:bg-white focus:ring-4 focus:ring-[#0082fb]/12 font-medium';

const selectClass =
    inputClass +
    ' appearance-none bg-white text-slate-800 [&_option]:bg-white [&_option]:text-slate-800';

export default function Demo({ bookingWindow, availableDates }: DemoPageProps) {
    const { flash } = usePage<DemoPageProps>().props;
    const [showThankYou, setShowThankYou] = useState(
        Boolean(flash?.success || flash?.calendar_outcome),
    );

    const form = useForm({
        full_name: '',
        email: '',
        phone: '',
        business_name: '',
        business_type: '',
        team_size: '',
        primary_goal: '',
        preferred_date: availableDates[0]?.date ?? bookingWindow.min,
        preferred_time: availableDates[0]?.slots[0]?.value ?? '',
        message: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/website/demo', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setShowThankYou(true);
            },
        });
    };

    return (
        <WebsiteLayout>
            <Head title="Interactive AI Demo Studio - Dhanode" />

            {/* Unique Interactive Hero Header */}
            <section className="relative overflow-hidden bg-[linear-gradient(180deg,#ffffff_0%,#f0f8ff_60%,#ffffff_100%)] px-5 pt-20 pb-12 text-center">
                <div className="pointer-events-none absolute inset-0">
                    <div className="absolute top-10 left-[10%] h-96 w-96 rounded-full bg-[#0082fb]/12 blur-[120px]" />
                    <div className="absolute top-32 right-[10%] h-[400px] w-[400px] rounded-full bg-cyan-300/18 blur-[130px]" />
                    <div className="absolute inset-0 bg-[linear-gradient(rgba(0,130,251,0.03)_1px,transparent_1px),linear-gradient(90deg,rgba(0,130,251,0.03)_1px,transparent_1px)] bg-[length:64px_64px]" />
                </div>

                <div className="relative mx-auto max-w-[1240px]">
                    <span className="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-white/80 px-4 py-2 text-xs font-black tracking-wider text-[#0082fb] uppercase shadow-[0_10px_30px_rgba(0,130,251,0.08)] backdrop-blur-xl">
                        <Sparkles className="h-4 w-4" />
                        Live AI Playground Studio
                    </span>
                    <h1 className="mx-auto mt-6 max-w-4xl text-[clamp(42px,6vw,78px)] leading-[0.96] font-black tracking-[-0.05em] text-slate-900">
                        Try to Catch Our AI Sounding{' '}
                        <span className="bg-gradient-to-r from-[#0082fb] via-blue-600 to-cyan-500 bg-clip-text text-transparent">
                            Robotic.
                        </span>
                    </h1>
                    <p className="mx-auto mt-6 max-w-2xl text-lg leading-8 text-slate-600">
                        Select your business type in our live sandbox below to
                        see how Dhanode auto-replies, qualifies leads, and
                        triggers hot alerts in under 1 second.
                    </p>
                </div>
            </section>

            {/* UNIQUE: Industry AI Sandbox Playground */}
            <IndustryAiPlayground />

            {/* VIP Demo Walkthrough & Booking Form Section */}
            <section className="relative overflow-hidden bg-[linear-gradient(180deg,#ffffff_0%,#f4f9ff_50%,#ffffff_100%)] px-5 py-24">
                <div className="relative mx-auto max-w-[1240px]">
                    <div className="grid gap-12 lg:grid-cols-[0.9fr_1.1fr]">
                        {/* Left Column: What You Will Experience On The Demo Call */}
                        <DemoExperienceChecklist />

                        {/* Right Column: High-End Demo Booking Form */}
                        <div className="rounded-[36px] border border-blue-100 bg-white/90 p-6 shadow-[0_24px_70px_rgba(15,71,122,0.12)] backdrop-blur-xl md:p-8">
                            <div className="rounded-[28px] border border-blue-100 bg-[linear-gradient(180deg,#ffffff_0%,#f7fbff_100%)] p-6 md:p-8">
                                <div className="flex flex-col justify-between gap-4 border-b border-slate-100 pb-6 md:flex-row md:items-center">
                                    <div>
                                        <span className="text-xs font-black tracking-[0.22em] text-[#0082fb] uppercase">
                                            VIP Walkthrough
                                        </span>
                                        <h2 className="mt-1.5 text-3xl font-black tracking-tight text-slate-900">
                                            Schedule 1-on-1 session.
                                        </h2>
                                    </div>
                                    <span className="inline-flex items-center gap-2 rounded-full border border-cyan-200 bg-cyan-50 px-4 py-2 text-xs font-black text-cyan-700">
                                        <Zap className="h-4 w-4" />
                                        Custom Strategy
                                    </span>
                                </div>

                                <form
                                    onSubmit={submit}
                                    className="mt-8 space-y-5"
                                >
                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <Field
                                            id="full_name"
                                            label="Full Name"
                                            icon={UserRound}
                                            error={form.errors.full_name}
                                        >
                                            <input
                                                id="full_name"
                                                type="text"
                                                required
                                                value={form.data.full_name}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'full_name',
                                                        e.target.value,
                                                    )
                                                }
                                                className={inputClass}
                                                placeholder="Rajesh Sharma"
                                            />
                                        </Field>

                                        <Field
                                            id="phone"
                                            label="Phone Number"
                                            icon={Phone}
                                            error={form.errors.phone}
                                        >
                                            <input
                                                id="phone"
                                                type="tel"
                                                required
                                                value={form.data.phone}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'phone',
                                                        e.target.value,
                                                    )
                                                }
                                                className={inputClass}
                                                placeholder="+91 98765 43210"
                                            />
                                        </Field>
                                    </div>

                                    <Field
                                        id="email"
                                        label="Work Email"
                                        icon={Mail}
                                        error={form.errors.email}
                                    >
                                        <input
                                            id="email"
                                            type="email"
                                            required
                                            value={form.data.email}
                                            onChange={(e) =>
                                                form.setData(
                                                    'email',
                                                    e.target.value,
                                                )
                                            }
                                            className={inputClass}
                                            placeholder="rajesh@company.com"
                                        />
                                    </Field>

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <Field
                                            id="business_name"
                                            label="Business Name"
                                            icon={Building2}
                                            error={form.errors.business_name}
                                        >
                                            <input
                                                id="business_name"
                                                type="text"
                                                value={form.data.business_name}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'business_name',
                                                        e.target.value,
                                                    )
                                                }
                                                className={inputClass}
                                                placeholder="Acme Enterprises"
                                            />
                                        </Field>

                                        <Field
                                            id="business_type"
                                            label="Industry"
                                            icon={Target}
                                            error={form.errors.business_type}
                                        >
                                            <select
                                                id="business_type"
                                                value={form.data.business_type}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'business_type',
                                                        e.target.value,
                                                    )
                                                }
                                                className={selectClass}
                                            >
                                                <option value="">
                                                    Select industry
                                                </option>
                                                <option value="Real estate">
                                                    Real Estate
                                                </option>
                                                <option value="Education">
                                                    Education & Coaching
                                                </option>
                                                <option value="Local service">
                                                    Local Services
                                                </option>
                                                <option value="E-commerce">
                                                    E-Commerce & Retail
                                                </option>
                                                <option value="Clinic / healthcare">
                                                    Healthcare & Clinics
                                                </option>
                                                <option value="Other">
                                                    Other Services
                                                </option>
                                            </select>
                                        </Field>
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <Field
                                            id="team_size"
                                            label="Team Size"
                                            icon={UsersRound}
                                            error={form.errors.team_size}
                                        >
                                            <select
                                                id="team_size"
                                                value={form.data.team_size}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'team_size',
                                                        e.target.value,
                                                    )
                                                }
                                                className={selectClass}
                                            >
                                                <option value="">
                                                    Select size
                                                </option>
                                                <option value="1-5">
                                                    1-5 members
                                                </option>
                                                <option value="6-20">
                                                    6-20 members
                                                </option>
                                                <option value="21-50">
                                                    21-50 members
                                                </option>
                                                <option value="51+">
                                                    51+ members
                                                </option>
                                            </select>
                                        </Field>

                                        <Field
                                            id="primary_goal"
                                            label="Primary Objective"
                                            icon={Sparkles}
                                            error={form.errors.primary_goal}
                                        >
                                            <select
                                                id="primary_goal"
                                                required
                                                value={form.data.primary_goal}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'primary_goal',
                                                        e.target.value,
                                                    )
                                                }
                                                className={selectClass}
                                            >
                                                <option value="">
                                                    Select primary goal
                                                </option>
                                                <option value="WhatsApp CRM and lead follow-up">
                                                    WhatsApp Lead Capture
                                                </option>
                                                <option value="AI voice calling for sales">
                                                    AI Voice Agent
                                                </option>
                                                <option value="Instagram and WhatsApp lead capture">
                                                    Instagram + WhatsApp
                                                </option>
                                                <option value="Customer support automation">
                                                    Support Automation
                                                </option>
                                                <option value="Full business command center">
                                                    Full Command Center
                                                </option>
                                            </select>
                                        </Field>
                                    </div>

                                    <PremiumSlotPicker
                                        availableDates={availableDates}
                                        selectedDate={form.data.preferred_date}
                                        selectedTime={form.data.preferred_time}
                                        onDateChange={(val) => {
                                            const date = availableDates.find(
                                                (available) =>
                                                    available.date === val,
                                            );
                                            form.setData((data) => ({
                                                ...data,
                                                preferred_date: val,
                                                preferred_time:
                                                    date?.slots[0]?.value ?? '',
                                            }));
                                        }}
                                        onTimeChange={(val) =>
                                            form.setData('preferred_time', val)
                                        }
                                    />

                                    <Field
                                        id="message"
                                        label="Specific Questions"
                                        icon={MessageSquareText}
                                        error={form.errors.message}
                                    >
                                        <textarea
                                            id="message"
                                            rows={2}
                                            value={form.data.message}
                                            onChange={(e) =>
                                                form.setData(
                                                    'message',
                                                    e.target.value,
                                                )
                                            }
                                            className={
                                                inputClass + ' resize-none'
                                            }
                                            placeholder="e.g. We want to integrate WhatsApp API with our existing CRM..."
                                        />
                                    </Field>

                                    <button
                                        type="submit"
                                        disabled={
                                            form.processing ||
                                            availableDates.length === 0
                                        }
                                        className="group mt-4 inline-flex h-14 w-full items-center justify-center gap-3 rounded-2xl bg-[#0082fb] px-6 text-base font-black text-white shadow-[0_18px_42px_rgba(0,130,251,0.28)] transition-all duration-300 hover:-translate-y-1 hover:bg-[#006fd6] hover:shadow-[0_24px_50px_rgba(0,130,251,0.35)] disabled:opacity-60"
                                    >
                                        {form.processing
                                            ? 'Scheduling Session...'
                                            : 'Confirm My 1-on-1 Strategy Demo'}
                                        <Send className="h-5 w-5 transition-transform group-hover:translate-x-1" />
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* Proof & Trust Grid */}
            <section className="border-t border-slate-100 bg-slate-50 px-5 py-20">
                <div className="mx-auto grid max-w-[1240px] grid-cols-2 gap-4 sm:grid-cols-4">
                    {(
                        [
                            ['5 Min Setup', 'No coding required', Zap],
                            ['24/7 Coverage', 'Zero missed leads', Clock3],
                            [
                                '100% Privacy',
                                'Enterprise guardrails',
                                ShieldCheck,
                            ],
                            ['Dedicated Lead', 'Onboarding manager', Users],
                        ] as const
                    ).map(([title, desc, IconComponent]) => {
                        const Icon = IconComponent as any;
                        return (
                            <div
                                key={title}
                                className="group relative overflow-hidden rounded-[24px] border border-slate-200 bg-white p-6 text-center shadow-sm transition-all duration-300 hover:-translate-y-1.5 hover:border-blue-300 hover:shadow-xl"
                            >
                                <div className="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-blue-50 text-[#0082fb] transition-transform group-hover:scale-110">
                                    <Icon className="h-6 w-6" />
                                </div>
                                <h3 className="mt-4 text-lg font-black text-slate-900">
                                    {title}
                                </h3>
                                <p className="mt-1 text-xs font-bold text-slate-500">
                                    {desc}
                                </p>
                            </div>
                        );
                    })}
                </div>
            </section>

            {/* Thank You Confirmation Modal */}
            {showThankYou && (
                <div className="fixed inset-0 z-[100] grid place-items-center bg-slate-950/40 px-5 backdrop-blur-md">
                    <div className="relative w-full max-w-[500px] overflow-hidden rounded-[36px] border border-blue-100 bg-white p-8 text-center shadow-[0_40px_120px_rgba(0,130,251,0.22)] md:p-10">
                        <button
                            type="button"
                            onClick={() => setShowThankYou(false)}
                            aria-label="Close popup"
                            className="absolute top-5 right-5 grid h-10 w-10 place-items-center rounded-full bg-blue-50 text-slate-400 transition hover:bg-blue-100 hover:text-[#0082fb]"
                        >
                            <X className="h-5 w-5" />
                        </button>
                        <div className="pointer-events-none absolute -top-24 left-1/2 h-64 w-64 -translate-x-1/2 rounded-full bg-cyan-100/70 blur-3xl" />
                        <div className="relative mx-auto grid h-24 w-24 place-items-center rounded-full bg-blue-50 text-[#0082fb] shadow-md ring-1 ring-blue-100">
                            <CheckCircle2 className="h-12 w-12" />
                        </div>
                        <h2 className="relative mt-6 text-3xl font-black tracking-tight text-slate-900">
                            {flash?.calendar_outcome === 'added'
                                ? 'Added to Google Calendar!'
                                : 'Demo Request Received!'}
                        </h2>
                        <p className="relative mx-auto mt-3 max-w-sm text-base leading-relaxed text-slate-600">
                            {flash?.calendar_outcome === 'added'
                                ? `The tentative event and reminders are set in ${flash.calendar_account_email || 'your selected Google account'}. Our team will confirm the slot shortly.`
                                : flash?.calendar_outcome === 'declined'
                                  ? 'Google permission was cancelled. Your booking is saved and a calendar invitation or fallback link is available.'
                                  : flash?.calendar_outcome === 'failed'
                                    ? 'Your booking is saved. Direct calendar setup failed, so you can use the fallback calendar link below.'
                                    : flash?.calendar_outcome === 'invalid'
                                      ? 'The Google permission session expired or was already used. Please submit the demo form again if you still want direct calendar setup.'
                                      : 'We have sent your tentative calendar invitation. Our team will confirm the requested slot shortly.'}
                        </p>
                        <div className="relative mt-8 grid gap-3 sm:grid-cols-2">
                            {flash?.calendar_url && (
                                <a
                                    href={flash.calendar_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex h-12 items-center justify-center gap-2 rounded-2xl bg-[#0082fb] text-sm font-bold text-white shadow-md hover:bg-[#006fd6] sm:col-span-2"
                                >
                                    Add to Google Calendar
                                    <ArrowRight className="h-4 w-4" />
                                </a>
                            )}
                            <Link
                                href="/"
                                className="inline-flex h-12 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 text-sm font-bold text-slate-700 hover:bg-white"
                            >
                                Home
                            </Link>
                            <button
                                type="button"
                                onClick={() => setShowThankYou(false)}
                                className="inline-flex h-12 items-center justify-center gap-2 rounded-2xl border border-blue-200 bg-blue-50 text-sm font-bold text-[#0082fb] hover:bg-blue-100"
                            >
                                Continue
                                <ArrowRight className="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </WebsiteLayout>
    );
}

{
    /* UNIQUE COMPONENT: Industry AI Sandbox Playground */
}
function IndustryAiPlayground() {
    const [selectedIndustry, setSelectedIndustry] = useState(0);

    const presets = [
        {
            name: 'Real Estate',
            icon: HomeIcon,
            badge: 'High Ticket Leads',
            sampleQuestion:
                'Hii, 3BHK flats in Sec 62 pricing & floor plan share kar do?',
            aiReply:
                'Hello! Our 3BHK luxury apartments start from ₹78 Lakhs with 1450 sq.ft area. Would you prefer a site visit this Saturday or Sunday?',
            tags: ['Budget: ₹78L+', 'Location: Sec 62', 'Intent: Hot Buyer'],
            groundDoc: 'Real_Estate_Brochure_2026.pdf',
            score: '96/100',
        },
        {
            name: 'Education & Coaching',
            icon: GraduationCap,
            badge: 'Admissions & Fees',
            sampleQuestion:
                'Data Science course fees aur upcoming batch timings kya hain?',
            aiReply:
                'Our 6-month Data Science Master Program fee is ₹45,000 (EMI starting at ₹3,750/mo). Next weekend batch starts this Saturday at 10 AM.',
            tags: ['Course: Data Science', 'Fee: ₹45K', 'Batch: Weekend'],
            groundDoc: 'Course_Prospectus_2026.pdf',
            score: '98/100',
        },
        {
            name: 'Healthcare & Clinics',
            icon: Stethoscope,
            badge: 'Appointments',
            sampleQuestion:
                'Dr. Mehta Available today 5 PM consultation ke liye?',
            aiReply:
                'Dr. Mehta is available today at 5:30 PM & 6:15 PM slots. Shall I confirm your 5:30 PM appointment slot now?',
            tags: ['Doctor: Dr. Mehta', 'Time: 5:30 PM', 'Type: Consultation'],
            groundDoc: 'Clinic_Schedule_2026.docx',
            score: '99/100',
        },
        {
            name: 'Services & Retail',
            icon: Store,
            badge: 'Pricing & Quotes',
            sampleQuestion: 'AC service & jet cleaning charges kitne hain?',
            aiReply:
                'Split AC complete jet servicing is ₹599 per unit (includes gas check & anti-bacterial foam cleaning). Free technician visit included!',
            tags: ['Service: AC Jet Clean', 'Price: ₹599', 'Urgency: High'],
            groundDoc: 'Service_Rate_Card.xlsx',
            score: '94/100',
        },
    ];

    const current = presets[selectedIndustry];
    const Icon = current.icon;

    return (
        <section className="relative isolate overflow-hidden border-y border-slate-900 bg-slate-950 py-20 text-white">
            <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_50%_35%,rgba(0,130,251,0.22),transparent_55%)]" />

            <div className="relative mx-auto max-w-[1240px] px-5">
                <div className="text-center">
                    <span className="inline-flex items-center gap-2 rounded-full border border-blue-500/30 bg-blue-500/10 px-4 py-1.5 text-xs font-black tracking-widest text-cyan-400 uppercase">
                        <Bot className="h-3.5 w-3.5" />
                        Live WhatsApp AI Simulator
                    </span>
                    <h2 className="mt-3 text-3xl font-black tracking-tight text-white md:text-5xl">
                        Watch AI Answer Like It Works For You.
                    </h2>
                    <p className="mx-auto mt-3 max-w-xl text-sm text-slate-400">
                        Tap your industry below — watch real customer questions get
                        answered from PDFs and scored hot in seconds.
                    </p>

                    {/* Industry Selector Tabs */}
                    <div className="mx-auto mt-8 flex flex-wrap items-center justify-center gap-3">
                        {presets.map((preset, idx) => {
                            const TabIcon = preset.icon;
                            return (
                                <button
                                    key={preset.name}
                                    type="button"
                                    onClick={() => setSelectedIndustry(idx)}
                                    className={`flex items-center gap-2.5 rounded-full px-5 py-3 text-xs font-black transition-all duration-300 ${
                                        selectedIndustry === idx
                                            ? 'scale-105 bg-[#0082fb] text-white shadow-[0_0_25px_rgba(0,130,251,0.5)]'
                                            : 'border border-slate-800 bg-slate-900/80 text-slate-400 hover:border-slate-700 hover:text-white'
                                    }`}
                                >
                                    <TabIcon className="h-4 w-4" />
                                    {preset.name}
                                </button>
                            );
                        })}
                    </div>
                </div>

                {/* Simulator Card Stage */}
                <div className="mt-12 overflow-hidden rounded-[36px] border border-slate-800 bg-slate-900/90 p-6 shadow-2xl backdrop-blur-2xl md:p-10">
                    <div className="grid gap-8 lg:grid-cols-[1.1fr_0.9fr] lg:items-center">
                        {/* Left: Chat Simulator */}
                        <div className="space-y-4">
                            <div className="flex items-center justify-between border-b border-slate-800 pb-4">
                                <div className="flex items-center gap-3">
                                    <div className="grid h-10 w-10 place-items-center rounded-xl bg-blue-500/20 text-cyan-400 ring-1 ring-blue-500/30">
                                        <Icon className="h-5 w-5" />
                                    </div>
                                    <div>
                                        <p className="text-sm font-black text-white">
                                            {current.name} Agent
                                        </p>
                                        <p className="flex items-center gap-1.5 text-[11px] font-bold text-emerald-400">
                                            <span className="h-2 w-2 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.8)]" />
                                            Active 24/7 AI Engine
                                        </p>
                                    </div>
                                </div>
                                <span className="rounded-full border border-blue-500/30 bg-blue-500/10 px-3 py-1 text-[11px] font-black tracking-wider text-cyan-300 uppercase">
                                    {current.badge}
                                </span>
                            </div>

                            {/* Customer Question Bubble */}
                            <div className="rounded-2xl rounded-tl-sm border border-slate-700/80 bg-slate-800/90 p-4">
                                <p className="text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                    Incoming Customer Message
                                </p>
                                <p className="mt-1 text-sm font-bold text-slate-100">
                                    "{current.sampleQuestion}"
                                </p>
                            </div>

                            {/* AI Grounded Answer Bubble */}
                            <div className="rounded-2xl rounded-tr-sm border border-blue-500/30 bg-gradient-to-r from-blue-950/80 to-slate-900/90 p-5 shadow-lg">
                                <div className="flex items-center justify-between text-[11px] font-black tracking-wider text-cyan-400 uppercase">
                                    <span className="flex items-center gap-1.5">
                                        <Bot className="h-3.5 w-3.5" /> Dhanode
                                        AI Response
                                    </span>
                                    <span className="font-bold text-emerald-400">
                                        Speed: 0.38s
                                    </span>
                                </div>
                                <p className="mt-2 text-sm leading-relaxed font-medium text-slate-100">
                                    "{current.aiReply}"
                                </p>
                            </div>

                            {/* Document Grounding Reference */}
                            <div className="flex items-center gap-2 rounded-xl border border-slate-800 bg-slate-800/60 p-3 text-xs text-slate-400">
                                <FileText className="h-4 w-4 shrink-0 text-cyan-400" />
                                <span>
                                    Source Knowledge:{' '}
                                    <strong className="text-slate-200">
                                        {current.groundDoc}
                                    </strong>
                                </span>
                            </div>
                        </div>

                        {/* Right: AI Intelligence Insights Box */}
                        <div className="space-y-6 rounded-[28px] border border-slate-800 bg-slate-950/80 p-6 md:p-8">
                            <div>
                                <p className="text-xs font-black tracking-widest text-cyan-400 uppercase">
                                    Real-time AI Intelligence
                                </p>
                                <h3 className="mt-1 text-2xl font-black text-white">
                                    Lead Qualification Data
                                </h3>
                            </div>

                            <div className="space-y-3">
                                <p className="text-xs font-bold text-slate-400 uppercase">
                                    Auto-Extracted Lead Tags:
                                </p>
                                <div className="flex flex-wrap gap-2">
                                    {current.tags.map((tag) => (
                                        <span
                                            key={tag}
                                            className="rounded-full border border-blue-500/30 bg-blue-500/10 px-3 py-1.5 text-xs font-bold text-slate-200"
                                        >
                                            {tag}
                                        </span>
                                    ))}
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-4 border-t border-slate-800 pt-6">
                                <div>
                                    <p className="text-[11px] font-bold text-slate-400 uppercase">
                                        Lead Quality Score
                                    </p>
                                    <p className="mt-1 text-3xl font-black text-emerald-400">
                                        {current.score}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[11px] font-bold text-slate-400 uppercase">
                                        Owner Action
                                    </p>
                                    <p className="mt-1 text-sm font-black text-cyan-300">
                                        Hot Lead Alerted
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}

{
    /* What You Will Experience Checklist Component */
}
function DemoExperienceChecklist() {
    const points = [
        {
            title: 'Custom Workflow Mapping',
            body: 'We study how your leads arrive today — WhatsApp, Instagram or calls — and build your blueprint live on the call.',
            icon: Target,
        },
        {
            title: 'Live WhatsApp API Connection Test',
            body: 'Watch Dhanode connect to your official WhatsApp number while your existing chats run untouched.',
            icon: MessageCircle,
        },
        {
            title: 'Test Your Own Knowledge Files',
            body: 'Bring your own rate card, FAQ or brochure — then watch the AI answer from it, live, on the call.',
            icon: FileText,
        },
        {
            title: 'Instant Team Handover Test',
            body: "See a high-value enquiry fire an instant SMS/WhatsApp alert straight to your sales team's phones.",
            icon: Flame,
        },
    ];

    return (
        <div className="relative flex flex-col justify-between overflow-hidden rounded-[36px] border border-blue-100 bg-white/88 p-6 shadow-[0_24px_70px_rgba(15,71,122,0.10)] backdrop-blur-xl md:p-8">
            <div className="absolute -top-20 -right-20 h-60 w-60 rounded-full bg-[#0082fb]/14 blur-3xl" />
            <div className="absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-cyan-300/18 blur-3xl" />

            <div className="relative">
                <span className="text-xs font-black tracking-[0.22em] text-[#0082fb] uppercase">
                    What To Expect
                </span>
                <h2 className="mt-2 text-3xl font-black tracking-tight text-slate-900 md:text-4xl">
                    What happens during your 1-on-1 demo call?
                </h2>
                <p className="mt-3 text-base leading-relaxed text-slate-600">
                    No pitch deck. No script. A live demo built around your exact
                    business model and numbers.
                </p>

                <div className="mt-8 space-y-4">
                    {points.map((pt) => {
                        const Icon = pt.icon;
                        return (
                            <div
                                key={pt.title}
                                className="group flex items-start gap-4 rounded-[24px] border border-blue-50 bg-white/90 p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-blue-200 hover:shadow-md"
                            >
                                <div className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-blue-50 text-[#0082fb] ring-1 ring-blue-100 transition-transform duration-300 group-hover:scale-110 group-hover:bg-[#0082fb] group-hover:text-white">
                                    <Icon className="h-6 w-6" />
                                </div>
                                <div>
                                    <h3 className="text-base font-black text-slate-900 transition-colors group-hover:text-[#0082fb]">
                                        {pt.title}
                                    </h3>
                                    <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                        {pt.body}
                                    </p>
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        </div>
    );
}

{
    /* Premium Form Helper Fields & Date Picker */
}
function Field({
    label,
    id,
    icon: Icon,
    children,
    error,
}: {
    label: string;
    id: string;
    icon: ComponentType<{ className?: string }>;
    children: React.ReactNode;
    error?: string;
}) {
    return (
        <div>
            <label
                htmlFor={id}
                className="flex items-center gap-2 text-xs font-extrabold tracking-wider text-slate-800 uppercase"
            >
                <Icon className="h-4 w-4 text-[#0082fb]" />
                {label}
            </label>
            {children}
            {error && (
                <p className="mt-1 text-xs font-bold text-red-500">{error}</p>
            )}
        </div>
    );
}

type SlotPickerProps = {
    availableDates: AvailableDate[];
    selectedDate: string;
    selectedTime: string;
    onDateChange: (val: string) => void;
    onTimeChange: (val: string) => void;
};

function PremiumSlotPicker({
    availableDates,
    selectedDate,
    selectedTime,
    onDateChange,
    onTimeChange,
}: SlotPickerProps) {
    const timeSlots =
        availableDates.find((available) => available.date === selectedDate)
            ?.slots ?? [];

    return (
        <div className="rounded-2xl border border-blue-100 bg-white/90 p-4 shadow-sm">
            <p className="flex items-center gap-2 text-xs font-black tracking-wider text-slate-800 uppercase">
                <Clock3 className="h-4 w-4 text-[#0082fb]" />
                Preferred Date & Time Slot
            </p>

            <div className="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label className="text-[11px] font-bold text-slate-500 uppercase">
                        Select Date
                    </label>
                    <select
                        value={selectedDate}
                        onChange={(e) => onDateChange(e.target.value)}
                        className={inputClass + ' mt-1 py-2.5 text-xs'}
                        disabled={availableDates.length === 0}
                    >
                        {availableDates.map((available) => (
                            <option key={available.date} value={available.date}>
                                {available.label}
                            </option>
                        ))}
                        {availableDates.length === 0 && (
                            <option value="">No dates available</option>
                        )}
                    </select>
                </div>

                <div>
                    <label className="text-[11px] font-bold text-slate-500 uppercase">
                        Select Time
                    </label>
                    <div className="mt-1 grid grid-cols-2 gap-2">
                        {timeSlots.map((slot) => (
                            <button
                                key={slot.value}
                                type="button"
                                onClick={() => onTimeChange(slot.value)}
                                className={`rounded-xl px-2 py-2 text-xs font-extrabold transition-all ${
                                    selectedTime === slot.value
                                        ? 'bg-[#0082fb] text-white shadow-md'
                                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                }`}
                            >
                                {slot.label}
                            </button>
                        ))}
                        {timeSlots.length === 0 && (
                            <p className="col-span-2 rounded-xl bg-amber-50 px-3 py-2 text-xs font-bold text-amber-700">
                                No slots available for this date.
                            </p>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}
