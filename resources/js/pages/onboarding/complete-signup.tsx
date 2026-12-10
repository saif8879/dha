import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Building2,
    Check,
    CheckCircle2,
    Phone,
    Rocket,
    Sparkles,
    User,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

type Onboarding = {
    organization: string | null;
    phone: string | null;
    lead_sources: string[] | null;
    products: string[] | null;
    current_role: string | null;
    team_size: string | null;
    discovery_source: string | null;
};

type Options = {
    leadSources: string[];
    products: string[];
    roles: string[];
    teamSizes: string[];
    discoverySources: string[];
};

const labels: Record<string, string> = {
    facebook_lead_ads: 'Facebook Lead Ads',
    online_ads: 'Online Ads',
    website_form: 'Website / Form',
    offline_sources: 'Offline Sources',
    spreadsheets: 'Spreadsheets',
    email: 'Email',
    other: 'Other',
    lead_management_crm: 'Lead Management CRM',
    whatsapp_automation: 'WhatsApp Automation',
    ai_customer_support_agent: 'AI Customer Support Agent',
    business_owner: 'Business Owner',
    sales_manager: 'Sales Manager',
    sales_team_member: 'Sales Team Member',
    marketing_manager: 'Marketing Manager',
    sales_coach_trainer: 'Sales Coach / Trainer',
    marketing_agency: 'Marketing Agency',
    just_me: 'Just me',
    '2_5': '2–5 people',
    '6_10': '6–10 people',
    '11_25': '11–25 people',
    '26_50': '26–50 people',
    '51_plus': '51+ people',
    website: 'Website',
    google_ads: 'Google Ads',
    facebook_ads: 'Facebook Ads',
    instagram_reels: 'Instagram Reels',
    referral: 'Referral',
    youtube: 'YouTube',
    friends_family: 'Friends & Family',
};

const descriptions: Record<string, string> = {
    facebook_lead_ads: 'Lead forms and campaigns on Meta',
    online_ads: 'Google, LinkedIn, TikTok, and more',
    website_form: 'WordPress, Shopify, landing pages, forms',
    offline_sources: 'In-person events, calls, and walk-ins',
    spreadsheets: 'Excel, CSV, or Google Sheets',
    email: 'Lead alerts and direct enquiries',
    lead_management_crm: 'Capture, qualify, and manage every lead',
    whatsapp_automation: 'Automate conversations and follow-ups',
    ai_customer_support_agent: 'Resolve customer questions around the clock',
};

const backendStepToScreen = (backendStep: number) =>
    backendStep === 2
        ? 1
        : backendStep === 3 || backendStep === 4
            ? 2
            : backendStep === 5 || backendStep === 6 || backendStep === 7
                ? 3
                : 4;

const firstBackendStepForScreen = (screen: number) =>
    screen === 1 ? 2 : screen === 2 ? 3 : 5;

export default function CompleteSignup({
    step,
    furthestStep,
    onboarding,
    profile,
    options,
}: {
    step: number;
    furthestStep: number;
    onboarding: Onboarding;
    profile: { name: string; email: string; mobile?: string };
    options: Options;
}) {
    const form = useForm({
        name: profile.name,
        organization: onboarding.organization ?? '',
        phone: onboarding.phone || profile.mobile || '',

        lead_sources: onboarding.lead_sources ?? ([] as string[]),
        products: onboarding.products ?? ([] as string[]),
        current_role: onboarding.current_role ?? '',
        team_size: onboarding.team_size ?? '',
        discovery_source: onboarding.discovery_source ?? '',
    });

    const uiScreen = backendStepToScreen(step);
    const furthestUiScreen = backendStepToScreen(furthestStep);
    const [activeScreen, setActiveScreen] = useState(uiScreen);

    const progressPercentage = `${activeScreen * 25}%`;

    const handleNext = (e: FormEvent) => {
        e.preventDefault();

        if (activeScreen <= 3) {
            form.put(`/onboarding/steps/${firstBackendStepForScreen(activeScreen)}`, {
                preserveScroll: true,
                onSuccess: () => setActiveScreen((screen) => Math.min(4, screen + 1)),
            });
        }
    };

    const handleFinish = (action: 'callback' | 'later') => {
        router.post(
            '/onboarding/complete',
            { action, phone: form.data.phone },
            { preserveScroll: true },
        );
    };

    const handleBack = () => {
        setActiveScreen((screen) => Math.max(1, screen - 1));
    };

    const toggleMulti = (
        field: 'lead_sources' | 'products',
        value: string,
    ) => {
        const current = form.data[field];
        form.setData(
            field,
            current.includes(value)
                ? current.filter((item) => item !== value)
                : [...current, value],
        );
    };

    const setSingle = (
        field: 'current_role' | 'team_size' | 'discovery_source',
        value: string,
    ) => form.setData(field, value);

    return (
        <>
            <Head title={`Onboarding - Screen ${activeScreen} of 4`} />
            <main className="relative flex min-h-svh items-center justify-center overflow-hidden bg-[radial-gradient(circle_at_top,#ffffff_0,#eef4ff_42%,#dbeafe_100%)] px-4 py-6 sm:px-6 sm:py-8">
                <div className="absolute top-[-18%] left-1/2 h-80 w-[44rem] -translate-x-1/2 rounded-full bg-white/90 blur-3xl" />
                <div className="absolute top-[10%] left-[12%] h-72 w-72 rounded-full bg-indigo-300/35 blur-3xl" />
                <div className="absolute right-[10%] bottom-[8%] h-80 w-80 rounded-full bg-cyan-300/35 blur-3xl" />
                <div className="absolute inset-x-[12%] top-[14%] h-24 rounded-full bg-white/70 blur-2xl" />
                <div className="relative mx-auto w-full max-w-2xl">
                    <div className="mb-5 flex items-center justify-between">
                        <Link
                            href="/"
                            className="flex items-center gap-2.5 text-xl font-black tracking-tight text-black transition hover:opacity-90"
                        >
                            <span className="relative flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-300 bg-white p-1 shadow-sm">
                                <img
                                    src="/images/dhanode_mark.png"
                                    alt="Dhanode"
                                    className="size-full object-contain"
                                />
                            </span>
                            Dhanode
                        </Link>
                    </div>

                    {/* Step Progress Bar Header */}
                    <div className="mb-5 rounded-2xl border border-white bg-white/95 p-3.5 shadow-[0_18px_50px_rgba(37,99,235,.18),0_8px_24px_rgba(15,23,42,.10)] ring-1 ring-indigo-100/80 backdrop-blur-2xl">
                        <div className="grid grid-cols-4 gap-2 text-center text-xs font-bold">
                            {[
                                { num: 1, name: 'Account' },
                                { num: 2, name: 'Lead Tools' },
                                { num: 3, name: 'Role & Info' },
                                { num: 4, name: 'Launch' },
                            ].map(({ num, name }) => {
                                const available = num <= furthestUiScreen;
                                const active = furthestUiScreen >= num;
                                const isCurrent = activeScreen === num;

                                return (
                                    <button
                                        key={num}
                                        type="button"
                                        role="tab"
                                        aria-selected={isCurrent}
                                        disabled={!available}
                                        onClick={() => {
                                            if (available) {
                                                setActiveScreen(num);
                                                form.clearErrors();
                                            }
                                        }}
                                        className={`flex flex-col items-center gap-1 rounded-xl px-2 py-1.5 transition disabled:cursor-not-allowed disabled:opacity-60 ${isCurrent
                                            ? 'bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100 font-extrabold'
                                            : active
                                                ? 'text-black'
                                                : 'text-slate-700'
                                            }`}
                                    >
                                        <div className="flex items-center gap-1.5">
                                            <span
                                                className={`grid size-5 place-items-center rounded-full text-[11px] font-bold ${active
                                                    ? 'bg-indigo-600 text-white shadow-sm'
                                                    : 'bg-slate-300 text-black'
                                                    }`}
                                            >
                                                {furthestUiScreen > num ? (
                                                    <Check className="size-3" />
                                                ) : (
                                                    num
                                                )}
                                            </span>
                                            <span className="hidden sm:inline text-black font-bold">{name}</span>
                                        </div>
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    <section className="animate-in fade-in zoom-in-95 relative overflow-hidden rounded-3xl border border-white bg-white/95 shadow-[0_34px_110px_rgba(37,99,235,.28),0_12px_32px_rgba(15,23,42,.12),inset_0_1px_0_rgba(255,255,255,.9)] ring-1 ring-indigo-100/80 backdrop-blur-2xl duration-300">
                        <div className="pointer-events-none absolute inset-x-8 top-0 h-px bg-gradient-to-r from-transparent via-white to-transparent" />
                        <div className="pointer-events-none absolute -top-24 left-1/2 h-48 w-[80%] -translate-x-1/2 rounded-full bg-white/70 blur-3xl" />
                        <div className="h-1.5 bg-slate-200">
                            <div
                                className="h-full rounded-r-full bg-indigo-600 transition-all duration-500"
                                style={{ width: progressPercentage }}
                            />
                        </div>

                        <div className="p-6 sm:p-8">
                            {/* Screen 1: Account & Business Setup */}
                            {activeScreen === 1 && (
                                <form onSubmit={handleNext} className="space-y-6">
                                    <div className="text-center">
                                        <div className="inline-flex items-center gap-1.5 rounded-full bg-indigo-600 px-4 py-1.5 text-xs font-extrabold text-white shadow-md ring-1 ring-indigo-200">
                                            Screen 1 of 4 • Account & Workspace
                                        </div>
                                        <h1 className="mt-4 text-3xl font-black text-slate-950 drop-shadow-sm sm:text-4xl">
                                            Set up your Dhanode Workspace
                                        </h1>
                                        <p className="mx-auto mt-2 max-w-xl text-sm leading-6 font-bold text-slate-950 sm:text-base">
                                            Enter your name, organization, and team details to personalize your account.
                                        </p>
                                    </div>

                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <Field label="Your name" error={form.errors.name}>
                                            <div className="relative">
                                                <User className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-500" />
                                                <Input
                                                    value={form.data.name}
                                                    onChange={(e) => form.setData('name', e.target.value)}
                                                    placeholder="Enter your full name"
                                                    className="h-11 rounded-xl pl-9 pr-3 text-black font-semibold"
                                                />
                                            </div>
                                        </Field>
                                        <Field label="Your Organization" error={form.errors.organization}>
                                            <div className="relative">
                                                <Building2 className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-500" />
                                                <Input
                                                    value={form.data.organization}
                                                    onChange={(e) => form.setData('organization', e.target.value)}
                                                    placeholder="Enter your organization name"
                                                    className="h-11 rounded-xl pl-9 pr-3 text-black font-semibold"
                                                />
                                            </div>
                                        </Field>
                                        <Field label="Phone number" error={form.errors.phone}>
                                            <div className="relative">
                                                <Phone className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-500" />
                                                <Input
                                                    value={form.data.phone}
                                                    onChange={(e) => form.setData('phone', e.target.value)}
                                                    placeholder="+91 98765 43210"
                                                    className="h-11 rounded-xl pl-9 pr-3 text-black font-semibold"
                                                />
                                            </div>
                                        </Field>

                                    </div>

                                    <div className="space-y-2">
                                        <Label className="text-xs font-extrabold text-black">How large is your team?</Label>
                                        <div className="grid grid-cols-3 gap-2 sm:grid-cols-6">
                                            {options.teamSizes.map((size) => {
                                                const active = form.data.team_size === size;

                                                return (
                                                    <button
                                                        key={size}
                                                        type="button"
                                                        onClick={() => setSingle('team_size', size)}
                                                        className={`flex flex-col items-center justify-center rounded-xl border py-2.5 px-2 text-center text-xs font-bold transition-all duration-200 hover:scale-[1.03] active:scale-[0.98] ${active
                                                            ? 'border-indigo-600 bg-indigo-600 text-white shadow-md'
                                                            : 'border-slate-300 bg-white text-black hover:border-indigo-400 hover:bg-indigo-50/50'
                                                            }`}
                                                    >
                                                        {labels[size] ?? size}
                                                    </button>
                                                );
                                            })}
                                        </div>
                                        <InputError message={form.errors.team_size} />
                                    </div>

                                    <div className="mt-6 flex justify-end border-t border-slate-200 pt-5">
                                        <Button
                                            type="submit"
                                            disabled={form.processing}
                                            className="h-11 rounded-xl bg-indigo-600 px-7 text-xs font-bold text-white shadow-md hover:bg-indigo-700 active:scale-[0.98]"
                                        >
                                            {form.processing && <Spinner />}
                                            Next: Lead Tools & Goals <ArrowRight className="ml-1.5 size-4" />
                                        </Button>
                                    </div>
                                </form>
                            )}

                            {/* Screen 2: Lead Sources & Automation Tools */}
                            {activeScreen === 2 && (
                                <form onSubmit={handleNext} className="space-y-6">
                                    <div className="text-center">
                                        <div className="inline-flex items-center gap-1.5 rounded-full bg-indigo-600 px-4 py-1.5 text-xs font-extrabold text-white shadow-md ring-1 ring-indigo-200">
                                            Screen 2 of 4 • Lead Sources & AI Tools
                                        </div>
                                        <h1 className="mt-4 text-3xl font-black text-slate-950 drop-shadow-sm sm:text-4xl">
                                            Select your channels & AI tools
                                        </h1>
                                        <p className="mx-auto mt-2 max-w-xl text-sm leading-6 font-bold text-slate-950 sm:text-base">
                                            Tell us where customer enquiries come from and which AI tools you want active.
                                        </p>
                                    </div>

                                    <div className="space-y-3">
                                        <Label className="text-xs font-extrabold text-black">
                                            Where do your customer leads come from? (Select all that apply)
                                        </Label>
                                        <div className="grid gap-2.5 sm:grid-cols-2">
                                            {options.leadSources.map((source) => {
                                                const active = form.data.lead_sources.includes(source);

                                                return (
                                                    <button
                                                        key={source}
                                                        type="button"
                                                        onClick={() => toggleMulti('lead_sources', source)}
                                                        className={`flex items-center justify-between rounded-xl border p-3 text-left transition-all duration-200 hover:scale-[1.01] ${active
                                                            ? 'border-indigo-600 bg-indigo-50 text-black font-bold shadow-sm'
                                                            : 'border-slate-300 bg-white text-black hover:border-indigo-400'
                                                            }`}
                                                    >
                                                        <div>
                                                            <p className="text-xs font-extrabold text-black">{labels[source] ?? source}</p>
                                                            <p className="text-[11px] font-semibold text-slate-800">{descriptions[source]}</p>
                                                        </div>
                                                        <span className={`grid size-5 shrink-0 place-items-center rounded-full border ${active ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-400 bg-white'}`}>
                                                            {active && <Check className="size-3" />}
                                                        </span>
                                                    </button>
                                                );
                                            })}
                                        </div>
                                        <InputError message={form.errors.lead_sources} />
                                    </div>

                                    <div className="space-y-3 border-t border-slate-200 pt-4">
                                        <Label className="text-xs font-extrabold text-black">
                                            Which Dhanode AI tools do you want to activate?
                                        </Label>
                                        <div className="grid gap-2.5 sm:grid-cols-3">
                                            {options.products.map((product) => {
                                                const active = form.data.products.includes(product);

                                                return (
                                                    <button
                                                        key={product}
                                                        type="button"
                                                        onClick={() => toggleMulti('products', product)}
                                                        className={`flex flex-col justify-between rounded-xl border p-3.5 text-left transition-all duration-200 hover:scale-[1.02] ${active
                                                            ? 'border-indigo-600 bg-indigo-600 text-white shadow-md'
                                                            : 'border-slate-300 bg-white text-black hover:border-indigo-400'
                                                            }`}
                                                    >
                                                        <div className="flex items-center justify-between">
                                                            <Sparkles className={`size-4 ${active ? 'text-cyan-300' : 'text-indigo-600'}`} />
                                                            {active && <Check className="size-4 text-white" />}
                                                        </div>
                                                        <p className={`mt-3 text-xs font-extrabold ${active ? 'text-white' : 'text-black'}`}>
                                                            {labels[product] ?? product}
                                                        </p>
                                                    </button>
                                                );
                                            })}
                                        </div>
                                        <InputError message={form.errors.products} />
                                    </div>

                                    <div className="mt-6 flex items-center justify-between border-t border-slate-200 pt-5">
                                        <button
                                            type="button"
                                            onClick={handleBack}
                                            className="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl px-4 text-xs font-bold text-black hover:bg-slate-200"
                                        >
                                            <ArrowLeft className="size-4" /> Back
                                        </button>
                                        <Button
                                            type="submit"
                                            disabled={form.processing}
                                            className="h-11 rounded-xl bg-indigo-600 px-7 text-xs font-bold text-white shadow-md hover:bg-indigo-700 active:scale-[0.98]"
                                        >
                                            {form.processing && <Spinner />}
                                            Next: Role & Info <ArrowRight className="ml-1.5 size-4" />
                                        </Button>
                                    </div>
                                </form>
                            )}

                            {/* Screen 3: Your Role & Discovery Source */}
                            {activeScreen === 3 && (
                                <form onSubmit={handleNext} className="space-y-6">
                                    <div className="text-center">
                                        <div className="inline-flex items-center gap-1.5 rounded-full bg-indigo-600 px-4 py-1.5 text-xs font-extrabold text-white shadow-md ring-1 ring-indigo-200">
                                            Screen 3 of 4 • Role & Discovery
                                        </div>
                                        <h1 className="mt-4 text-3xl font-black text-slate-950 drop-shadow-sm sm:text-4xl">
                                            What is your role & team focus?
                                        </h1>
                                        <p className="mx-auto mt-2 max-w-xl text-sm leading-6 font-bold text-slate-950 sm:text-base">
                                            Help us tailor the experience for your specific responsibilities.
                                        </p>
                                    </div>

                                    <div className="space-y-3">
                                        <Label className="text-xs font-extrabold text-black">What is your current role?</Label>
                                        <div className="grid gap-2 sm:grid-cols-2">
                                            {options.roles.map((role) => {
                                                const active = form.data.current_role === role;

                                                return (
                                                    <button
                                                        key={role}
                                                        type="button"
                                                        onClick={() => setSingle('current_role', role)}
                                                        className={`flex items-center justify-between rounded-xl border p-3 text-left transition-all duration-200 hover:scale-[1.01] ${active
                                                            ? 'border-indigo-600 bg-indigo-600 text-white font-bold shadow-md'
                                                            : 'border-slate-300 bg-white text-black hover:border-indigo-400'
                                                            }`}
                                                    >
                                                        <span className="text-xs font-extrabold">{labels[role] ?? role}</span>
                                                        {active && <Check className="size-4 text-white" />}
                                                    </button>
                                                );
                                            })}
                                        </div>
                                        <InputError message={form.errors.current_role} />
                                    </div>

                                    <div className="space-y-3 border-t border-slate-200 pt-4">
                                        <Label className="text-xs font-extrabold text-black">How did you hear about Dhanode?</Label>
                                        <div className="flex flex-wrap gap-2">
                                            {options.discoverySources.map((discovery) => {
                                                const active = form.data.discovery_source === discovery;

                                                return (
                                                    <button
                                                        key={discovery}
                                                        type="button"
                                                        onClick={() => setSingle('discovery_source', discovery)}
                                                        className={`rounded-xl border px-3.5 py-2 text-xs font-bold transition-all duration-200 hover:scale-[1.03] ${active
                                                            ? 'border-indigo-600 bg-indigo-600 text-white shadow-sm'
                                                            : 'border-slate-300 bg-white text-black hover:border-indigo-400 hover:bg-indigo-50/50'
                                                            }`}
                                                    >
                                                        {labels[discovery] ?? discovery}
                                                    </button>
                                                );
                                            })}
                                        </div>
                                        <InputError message={form.errors.discovery_source} />
                                    </div>

                                    <div className="mt-6 flex items-center justify-between border-t border-slate-200 pt-5">
                                        <button
                                            type="button"
                                            onClick={handleBack}
                                            className="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl px-4 text-xs font-bold text-black hover:bg-slate-200"
                                        >
                                            <ArrowLeft className="size-4" /> Back
                                        </button>
                                        <Button
                                            type="submit"
                                            disabled={form.processing}
                                            className="h-11 rounded-xl bg-indigo-600 px-7 text-xs font-bold text-white shadow-md hover:bg-indigo-700 active:scale-[0.98]"
                                        >
                                            {form.processing && <Spinner />}
                                            Next: Ready to Launch <ArrowRight className="ml-1.5 size-4" />
                                        </Button>
                                    </div>
                                </form>
                            )}

                            {/* Screen 4: Expert Call & Workspace Launch */}
                            {activeScreen === 4 && (
                                <div className="space-y-6 text-center">
                                    <div className="inline-flex items-center gap-1.5 rounded-full bg-emerald-600 px-4 py-1.5 text-xs font-extrabold text-white shadow-md ring-1 ring-emerald-200">
                                        <CheckCircle2 className="size-3.5 text-white" />
                                        Screen 4 of 4 • Workspace Ready
                                    </div>

                                    <div>
                                        <h1 className="text-3xl font-black text-slate-950 drop-shadow-sm sm:text-4xl">
                                            Your Dhanode workspace is configured!
                                        </h1>
                                        <p className="mx-auto mt-3 max-w-xl text-sm leading-6 font-bold text-slate-950 sm:text-base">
                                            Would you like a free 1-on-1 walkthrough call with a Dhanode automation expert to integrate your channels?
                                        </p>
                                    </div>

                                    <div className="rounded-2xl border border-slate-300 bg-slate-50 p-5 text-left space-y-3">
                                        <div className="flex items-center gap-2 font-extrabold text-black text-sm">
                                            <Phone className="size-4 text-indigo-600" />
                                            <span>Request free 1-to-1 onboarding call</span>
                                        </div>
                                        <p className="text-xs font-medium text-black">
                                            Our specialist will call you at your preferred phone number to assist with WhatsApp API connection and CRM workflow configuration.
                                        </p>
                                        <div className="relative">
                                            <Phone className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-500" />
                                            <Input
                                                value={form.data.phone}
                                                onChange={(e) => form.setData('phone', e.target.value)}
                                                placeholder="+91 98765 43210"
                                                className="h-11 rounded-xl bg-white pl-9 pr-3 text-black font-semibold"
                                            />
                                        </div>
                                    </div>

                                    <div className="grid gap-3 sm:grid-cols-2 pt-2">
                                        <Button
                                            type="button"
                                            onClick={() => handleFinish('callback')}
                                            disabled={form.processing}
                                            className="h-12 rounded-2xl bg-indigo-600 text-xs font-bold text-white shadow-md hover:bg-indigo-700"
                                        >
                                            <Phone className="mr-1.5 size-4" /> Book Call & Launch
                                        </Button>
                                        <Button
                                            type="button"
                                            onClick={() => handleFinish('later')}
                                            disabled={form.processing}
                                            className="h-12 rounded-2xl bg-slate-900 text-xs font-bold text-white shadow-md hover:bg-black"
                                        >
                                            <Rocket className="mr-1.5 size-4" /> Login to Dashboard
                                        </Button>
                                    </div>
                                </div>
                            )}
                        </div>
                    </section>
                </div>
            </main>
        </>
    );
}

function Field({
    label,
    error,
    children,
}: {
    label: string;
    error?: string;
    children: React.ReactNode;
}) {
    return (
        <div className="space-y-1.5">
            <Label className="text-xs font-extrabold text-black">{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}
