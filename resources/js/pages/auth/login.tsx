import { Form, Head, Link } from '@inertiajs/react';
import {
    Activity,
    BellRing,
    Bot,
    BrainCircuit,
    Building2,
    ChartNoAxesCombined,
    CheckCircle2,
    ChevronRight,
    CircleDot,
    Fingerprint,
    LockKeyhole,
    MessageCircleMore,
    Network,
    Radio,
    ShieldCheck,
    UserRound,
    UsersRound,
} from 'lucide-react';
import type { ComponentType, ReactNode } from 'react';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import CustomerLoginPanel from '@/pages/auth/customer-login-panel';
import { website } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type LoginMode = 'user' | 'admin';

type Props = {
    status?: string;
    canResetPassword: boolean;
    loginMode?: LoginMode;
    googleEnabled?: boolean;
    errors?: { google?: string };
    otpIdentifier?: string;
    otpChannel?: 'email' | 'mobile';
};

type LoginCopy = {
    eyebrow: string;
    title: string;
    description: string;
    button: string;
    passkey: string;
    oppositeHref: string;
    oppositeLabel: string;
    oppositeIcon: ComponentType<{ className?: string }>;
};

const copy: Record<LoginMode, LoginCopy> = {
    user: {
        eyebrow: 'Workspace login',
        title: 'Team workspace',
        description:
            'Sign in to manage customer chats, AI replies, team help, and auto tasks.',
        button: 'Open workspace',
        passkey: 'Sign in with passkey',
        oppositeHref: '/admin/dashboard',
        oppositeLabel: 'Admin access',
        oppositeIcon: ShieldCheck,
    },
    admin: {
        eyebrow: 'Admin login',
        title: 'Admin panel',
        description:
            'Sign in to manage users, credits, plans, reports, access, and settings.',
        button: 'Open admin panel',
        passkey: 'Sign in with passkey',
        oppositeHref: '/login',
        oppositeLabel: 'User login',
        oppositeIcon: UserRound,
    },
};

function BrandMark({ compact = false }: { compact?: boolean }) {
    return (
        <Link
            href={website()}
            className={`flex items-center ${compact ? 'justify-center' : 'gap-3 sm:gap-3.5'}`}
        >
            <span className="relative flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-white/80 bg-white/90 p-1.5 shadow-[0_12px_30px_rgba(37,99,235,0.14)] backdrop-blur-2xl">
                <span className="absolute inset-0 rounded-2xl bg-[linear-gradient(135deg,rgba(79,70,229,0.12),rgba(37,99,235,0.05),rgba(255,255,255,0.55))]" />
                <img
                    src="/images/dhanode_mark.png"
                    alt="Dhanode Logo"
                    className="relative size-full object-contain drop-shadow-sm"
                />
            </span>
            {!compact && (
                <span className="min-w-0 leading-tight">
                    <span className="block text-xl font-bold tracking-[-0.02em] text-slate-950">
                        Dhanode
                    </span>
                    <span className="mt-0.5 block text-[0.65rem] font-bold tracking-[0.2em] text-indigo-600 uppercase">
                        Secure AI Automation
                    </span>
                </span>
            )}
        </Link>
    );
}

function ModeSwitch({ mode }: { mode: LoginCopy }) {
    const OppositeIcon = mode.oppositeIcon;

    return (
        <Link
            href={mode.oppositeHref}
            className="inline-flex h-11 items-center gap-2 rounded-2xl border border-indigo-200/80 bg-white/75 px-4 text-sm font-semibold text-indigo-700 shadow-[0_14px_34px_rgba(37,99,235,0.12)] backdrop-blur-2xl transition hover:border-indigo-300 hover:bg-white/95"
        >
            <OppositeIcon className="size-4" />
            {mode.oppositeLabel}
        </Link>
    );
}

function LoginForm({
    mode,
    loginMode,
    status,
    canResetPassword,
}: {
    mode: LoginCopy;
    loginMode: LoginMode;
    status?: string;
    canResetPassword: boolean;
}) {
    const isCompact = true;

    return (
        <div className="relative rounded-[1.75rem] border border-white/85 bg-white/82 p-5 shadow-[0_32px_90px_rgba(37,99,235,0.18)] backdrop-blur-2xl sm:p-5 xl:p-6">
            <div className="pointer-events-none absolute inset-x-6 top-0 h-px bg-[linear-gradient(90deg,transparent,rgba(79,70,229,0.65),transparent)]" />
            <div className="mb-5 xl:mb-6">
                <div className="mb-2.5 flex items-center gap-2">
                    <span className="size-2 rounded-full bg-indigo-500 shadow-[0_0_16px_rgba(99,102,241,0.78)]" />
                    <span className="text-xs font-semibold text-indigo-600 uppercase">
                        {mode.eyebrow}
                    </span>
                </div>
                <h2 className="text-2xl font-semibold text-slate-950 xl:text-[1.65rem]">
                    {mode.title}
                </h2>
                <p className="mt-2 text-sm leading-6 text-slate-600 xl:mt-2.5">
                    {mode.description}
                </p>
            </div>

            {status && (
                <div className="mb-6 rounded-md border border-emerald-200 bg-emerald-50/75 px-4 py-3 text-sm font-semibold text-emerald-700 backdrop-blur-xl">
                    {status}
                </div>
            )}

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-3.5 xl:gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <input
                            type="hidden"
                            name="login_context"
                            value={loginMode}
                        />

                        <div className="grid gap-3.5 xl:gap-4">
                            <div className="grid gap-2">
                                <Label
                                    htmlFor="email"
                                    className="text-sm font-semibold text-slate-700"
                                >
                                    Email address
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="email"
                                    placeholder={
                                        loginMode === 'admin'
                                            ? 'admin@company.com'
                                            : 'operator@company.com'
                                    }
                                    className="h-10 rounded-2xl border-slate-200/80 bg-white/85 px-4 text-slate-900 shadow-inner shadow-blue-500/5 backdrop-blur-xl transition placeholder:text-slate-400 focus-visible:border-indigo-500 focus-visible:ring-indigo-500/30 xl:h-11"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center">
                                    <Label
                                        htmlFor="password"
                                        className="text-sm font-semibold text-slate-700"
                                    >
                                        Password
                                    </Label>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="ml-auto text-sm font-semibold text-indigo-600 hover:text-indigo-700"
                                            tabIndex={5}
                                        >
                                            Forgot your password?
                                        </TextLink>
                                    )}
                                </div>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    tabIndex={2}
                                    autoComplete="current-password"
                                    placeholder="Enter your password"
                                    className="h-10 rounded-2xl border-slate-200/80 bg-white/85 px-4 text-slate-900 shadow-inner shadow-blue-500/5 backdrop-blur-xl transition placeholder:text-slate-400 focus-visible:border-indigo-500 focus-visible:ring-indigo-500/30 xl:h-11"
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div className="flex items-center space-x-3">
                                    <Checkbox
                                        id="remember"
                                        name="remember"
                                        tabIndex={3}
                                        className="border-slate-300 bg-white/60 data-[state=checked]:border-indigo-600 data-[state=checked]:bg-indigo-600"
                                    />
                                    <Label
                                        htmlFor="remember"
                                        className="cursor-pointer text-sm font-semibold text-slate-700"
                                    >
                                        Keep me signed in
                                    </Label>
                                </div>
                                <div className="flex items-center gap-1.5">
                                    <ShieldCheck className="size-3.5 text-slate-400" />
                                    <span className="text-xs font-semibold text-slate-400 uppercase">
                                        Encrypted
                                    </span>
                                </div>
                            </div>

                            <Button
                                type="submit"
                                className="group relative mt-1 inline-flex h-10 w-full items-center justify-center overflow-hidden rounded-2xl bg-[linear-gradient(135deg,#4f46e5,#2563eb)] text-white shadow-[0_18px_48px_rgba(37,99,235,0.34)] transition hover:-translate-y-0.5 hover:shadow-[0_22px_62px_rgba(37,99,235,0.42)] xl:h-11"
                                tabIndex={4}
                                disabled={processing}
                                data-test="login-button"
                            >
                                <span className="absolute inset-0 bg-[linear-gradient(110deg,transparent,rgba(255,255,255,0.24),transparent)] opacity-0 transition group-hover:translate-x-8 group-hover:opacity-100" />
                                {processing && <Spinner className="mr-2" />}
                                <span className="relative font-semibold">
                                    {mode.button}
                                </span>
                            </Button>
                        </div>
                    </>
                )}
            </Form>

            {loginMode === 'user' && (
                <div className={isCompact ? 'mt-4' : 'mt-6'}>
                    <PasskeyVerify
                        compact={isCompact}
                        label={mode.passkey}
                        separator="Or sign in with passkey"
                        separatorPosition="top"
                    />
                </div>
            )}

            {loginMode === 'user' && (
                <div className="mt-6 border-t border-slate-200/80 pt-6">
                    <p className="mb-3 text-center text-sm font-semibold text-slate-600">
                        New to Dhanode?
                    </p>
                    <Link
                        href="/signup"
                        tabIndex={5}
                        className="inline-flex h-11 w-full items-center justify-center rounded-2xl border border-indigo-200 bg-indigo-50/80 text-sm font-bold text-indigo-700 transition hover:border-indigo-300 hover:bg-indigo-100"
                    >
                        Create account / Register
                    </Link>
                </div>
            )}
        </div>
    );
}

function OperatorCockpit({
    mode,
    status,
    googleEnabled,
    googleError,
    otpIdentifier,
    otpChannel,
}: {
    mode: LoginCopy;
    status?: string;
    googleEnabled: boolean;
    googleError?: string;
    otpIdentifier?: string;
    otpChannel?: 'email' | 'mobile';
}) {
    const liveRows = [
        {
            name: 'WhatsApp lead',
            detail: 'Interested in AI calling',
            icon: MessageCircleMore,
            tone: 'bg-indigo-500',
        },
        {
            name: 'AI reply drafted',
            detail: 'Follow-up ready in 1.8s',
            icon: Bot,
            tone: 'bg-blue-500',
        },
        {
            name: 'Demo booked',
            detail: 'Sales team notified',
            icon: Activity,
            tone: 'bg-emerald-500',
        },
    ];

    return (
        <main className="relative min-h-screen overflow-x-hidden bg-white font-sans text-slate-900 selection:bg-indigo-500/20">
            <div className="pointer-events-none absolute inset-0 bg-[linear-gradient(125deg,#ffffff_0%,#f8fbff_36%,#edf6ff_72%,#eef2ff_100%)]" />
            <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_1px_1px,rgba(37,99,235,0.11)_1px,transparent_0)] bg-[length:28px_28px] opacity-45" />
            <div className="pointer-events-none absolute top-[-9rem] left-[7%] h-96 w-96 rounded-full bg-blue-200/45 blur-3xl" />
            <div className="pointer-events-none absolute right-[8%] bottom-[-12rem] h-[30rem] w-[30rem] rounded-full bg-indigo-200/38 blur-3xl" />
            <div className="pointer-events-none absolute top-[32%] left-[46%] h-72 w-72 rounded-full bg-cyan-100/70 blur-3xl" />
            <span className="pointer-events-none absolute top-28 left-[52%] size-16 rounded-full border border-white/70 bg-white/45 shadow-[0_18px_60px_rgba(37,99,235,0.16)] backdrop-blur-2xl" />

            <div className="relative mx-auto grid min-h-screen max-w-7xl gap-8 px-4 py-5 sm:px-6 lg:grid-cols-[1fr_0.78fr] lg:items-center lg:px-8 xl:gap-12">
                <section className="flex min-h-0 flex-col">
                    <header className="flex items-center justify-between">
                        <BrandMark />
                        <ModeSwitch mode={mode} />
                    </header>

                    <div className="grid flex-1 content-center gap-4 py-4">
                        <div className="max-w-3xl">
                            <div className="mb-4 inline-flex items-center gap-2 rounded-full border border-blue-100 bg-white/82 px-4 py-2 text-xs font-bold text-blue-700 uppercase shadow-[0_14px_38px_rgba(37,99,235,0.12)] backdrop-blur-2xl">
                                <Radio className="size-4" />
                                Business-first AI workspace
                            </div>
                            <h1 className="max-w-4xl text-4xl leading-[1.08] font-semibold tracking-[-0.04em] text-slate-950 xl:text-[3.25rem]">
                                Turn every chat into a tracked lead, reply, and
                                sale.
                            </h1>
                            <p className="mt-3 max-w-3xl text-base leading-7 text-slate-600">
                                Dhanode brings WhatsApp conversations, AI
                                follow-ups, customers, reminders, and team
                                handover into one clean command center.
                            </p>
                            <div className="mt-4 flex flex-wrap gap-2.5">
                                {[
                                    'OTP secured',
                                    'WhatsApp CRM',
                                    'AI follow-up',
                                ].map((chip) => (
                                    <span
                                        key={chip}
                                        className="rounded-full border border-blue-100 bg-white/80 px-3 py-1.5 text-xs font-bold text-slate-600 shadow-sm backdrop-blur-xl"
                                    >
                                        <ShieldCheck className="mr-1.5 inline size-3.5 text-blue-600" />
                                        {chip}
                                    </span>
                                ))}
                            </div>
                        </div>

                        <div className="grid gap-4 xl:grid-cols-[1.04fr_0.96fr]">
                            <div className="relative overflow-hidden rounded-[1.75rem] border border-white/80 bg-white/72 p-4 shadow-[0_28px_90px_rgba(37,99,235,0.13)] backdrop-blur-2xl">
                                <div className="pointer-events-none absolute -top-20 -right-16 size-52 rounded-full bg-blue-100/80 blur-3xl" />
                                <div className="flex items-center justify-between">
                                    <div>
                                        <p className="text-[0.68rem] font-bold tracking-[0.16em] text-blue-600 uppercase">
                                            Workspace overview
                                        </p>
                                        <h2 className="mt-1.5 text-[1.45rem] font-semibold tracking-[-0.03em] text-slate-950">
                                            WhatsApp + CRM + AI
                                        </h2>
                                    </div>
                                    <span className="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">
                                        <span className="size-2 rounded-full bg-emerald-500" />
                                        Live
                                    </span>
                                </div>

                                <div className="mt-4 grid grid-cols-3 gap-3">
                                    {[
                                        ['6.1K', 'Contacts'],
                                        ['318', 'Leads'],
                                        ['₹98K', 'Revenue'],
                                    ].map(([value, label]) => (
                                        <div
                                            key={label}
                                            className="rounded-2xl border border-blue-100/90 bg-white/82 p-3 text-center shadow-sm shadow-blue-500/5"
                                        >
                                            <div className="text-xl font-semibold text-slate-950">
                                                {value}
                                            </div>
                                            <div className="mt-1 text-[0.68rem] font-bold text-slate-500 uppercase">
                                                {label}
                                            </div>
                                        </div>
                                    ))}
                                </div>

                                <div className="mt-4 grid gap-2.5">
                                    {liveRows.map(
                                        ({
                                            name,
                                            detail,
                                            icon: Icon,
                                            tone,
                                        }) => (
                                            <div
                                                key={name}
                                                className="flex items-center gap-3 rounded-2xl border border-blue-100/90 bg-white/80 p-3 shadow-sm shadow-blue-500/5 backdrop-blur-xl"
                                            >
                                                <span
                                                    className={`size-2 rounded-full ${tone} shadow-[0_0_18px_rgba(79,70,229,0.5)]`}
                                                />
                                                <Icon className="size-4 text-indigo-600" />
                                                <div className="min-w-0 flex-1">
                                                    <p className="truncate text-sm font-semibold text-slate-900">
                                                        {name}
                                                    </p>
                                                    <p className="truncate text-xs text-slate-500">
                                                        {detail}
                                                    </p>
                                                </div>
                                                <ChevronRight className="size-4 text-slate-400" />
                                            </div>
                                        ),
                                    )}
                                </div>
                            </div>

                            <div className="relative overflow-hidden rounded-[1.75rem] border border-white/80 bg-white/72 p-4 shadow-[0_28px_90px_rgba(37,99,235,0.13)] backdrop-blur-2xl">
                                <div className="pointer-events-none absolute -right-20 -bottom-20 size-56 rounded-full bg-indigo-100/80 blur-3xl" />
                                <div className="relative z-10 flex items-start justify-between gap-4">
                                    <div>
                                        <p className="text-[0.68rem] font-bold tracking-[0.16em] text-indigo-600 uppercase">
                                            Live CRM preview
                                        </p>
                                        <h2 className="mt-1.5 text-[1.45rem] font-semibold tracking-[-0.03em] text-slate-950">
                                            Customer journey
                                        </h2>
                                        <p className="mt-1 text-sm leading-5 text-slate-500">
                                            Capture, qualify, assign, and follow
                                            up without losing context.
                                        </p>
                                    </div>
                                    <span className="grid size-12 shrink-0 place-items-center rounded-2xl bg-[linear-gradient(135deg,#60a5fa,#2563eb,#4f46e5)] text-white shadow-[0_18px_45px_rgba(37,99,235,0.30)]">
                                        <BrainCircuit className="size-6" />
                                    </span>
                                </div>

                                <div className="relative z-10 mt-5 grid gap-3">
                                    {[
                                        [
                                            '01',
                                            'Lead captured',
                                            'Website, Instagram, WhatsApp',
                                        ],
                                        [
                                            '02',
                                            'AI qualification',
                                            'Intent and priority detected',
                                        ],
                                        [
                                            '03',
                                            'Sales follow-up',
                                            'Task, reminder, or demo booked',
                                        ],
                                    ].map(([step, title, detail]) => (
                                        <div
                                            key={step}
                                            className="flex items-center gap-3 rounded-2xl border border-blue-100/90 bg-white/82 p-3 shadow-sm shadow-blue-500/5"
                                        >
                                            <span className="grid size-9 shrink-0 place-items-center rounded-xl bg-blue-50 text-xs font-bold text-blue-700 ring-1 ring-blue-100">
                                                {step}
                                            </span>
                                            <div className="min-w-0 flex-1">
                                                <p className="truncate text-sm font-semibold text-slate-950">
                                                    {title}
                                                </p>
                                                <p className="truncate text-xs text-slate-500">
                                                    {detail}
                                                </p>
                                            </div>
                                            <CheckCircle2 className="size-4 text-emerald-500" />
                                        </div>
                                    ))}
                                </div>

                                <div className="relative z-10 mt-4 grid grid-cols-3 gap-2">
                                    {[
                                        ['92%', 'match'],
                                        ['1.8s', 'reply'],
                                        ['24/7', 'active'],
                                    ].map(([value, label]) => (
                                        <div
                                            key={label}
                                            className="rounded-2xl border border-blue-100 bg-white/84 p-2.5 text-center shadow-sm backdrop-blur-xl"
                                        >
                                            <div className="text-base font-semibold text-slate-950">
                                                {value}
                                            </div>
                                            <div className="mt-0.5 text-[0.6rem] font-bold tracking-wide text-slate-500 uppercase">
                                                {label}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>
                    </div>

                    <footer className="hidden pb-1 text-xs font-semibold text-slate-500 lg:block">
                        &copy; 2026 Dhanode. All rights reserved.
                    </footer>
                </section>

                <section className="flex items-center justify-center pb-8 lg:pb-0">
                    <div className="w-full max-w-[440px]">
                        <div className="mb-5 flex items-center justify-between lg:hidden">
                            <BrandMark compact />
                            <ModeSwitch mode={mode} />
                        </div>
                        <CustomerLoginPanel
                            status={status}
                            googleEnabled={googleEnabled}
                            googleError={googleError}
                            otpIdentifier={otpIdentifier}
                            otpChannel={otpChannel}
                        />
                    </div>
                </section>
            </div>
        </main>
    );
}

function AdminCommandConsole({
    mode,
    status,
    canResetPassword,
    otpIdentifier,
    otpChannel,
}: {
    mode: LoginCopy;
    status?: string;
    canResetPassword: boolean;
    otpIdentifier?: string;
    otpChannel?: 'email' | 'mobile';
}) {
    return (
        <main className="relative min-h-screen overflow-x-hidden bg-white font-sans text-slate-950 selection:bg-indigo-500/20 lg:h-screen lg:overflow-hidden">
            <div className="pointer-events-none absolute inset-0 bg-[linear-gradient(125deg,#ffffff,#f8fbff_38%,#eff6ff_72%,#eef2ff)]" />
            <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_1px_1px,rgba(37,99,235,0.11)_1px,transparent_0)] bg-[length:32px_32px] opacity-45" />
            <div className="pointer-events-none absolute top-[-14rem] left-1/2 h-[36rem] w-[36rem] -translate-x-1/2 rounded-full bg-blue-200/42 blur-3xl" />
            <div className="pointer-events-none absolute right-[-8rem] bottom-[-14rem] h-[34rem] w-[34rem] rounded-full bg-indigo-200/36 blur-3xl" />
            <div className="pointer-events-none absolute bottom-[18%] left-[6%] h-72 w-72 rounded-full bg-sky-100/70 blur-3xl" />

            <div className="relative mx-auto grid h-full max-w-7xl gap-6 px-4 py-4 sm:px-6 lg:grid-cols-[0.76fr_1.24fr] lg:px-8">
                <section className="flex items-center justify-center lg:order-first">
                    <div className="w-full max-w-[440px]">
                        <div className="mb-5 flex items-center justify-between">
                            <BrandMark />
                            <ModeSwitch mode={mode} />
                        </div>
                        <CustomerLoginPanel
                            status={status}
                            googleEnabled={false}
                            loginContext="admin"
                            otpIdentifier={otpIdentifier}
                            otpChannel={otpChannel}
                        />
                        <details className="mt-4 rounded-2xl border border-slate-200 bg-white/75 p-3">
                            <summary className="cursor-pointer text-sm font-semibold text-slate-600">
                                Sub-admin password access
                            </summary>
                            <div className="mt-3">
                                <LoginForm
                                    mode={mode}
                                    loginMode="admin"
                                    status={undefined}
                                    canResetPassword={canResetPassword}
                                />
                            </div>
                        </details>
                    </div>
                </section>

                <section className="hidden min-h-0 flex-col lg:flex">
                    <div className="flex flex-1 items-center">
                        <div className="w-full">
                            <div className="mb-4 inline-flex items-center gap-2 rounded-2xl border border-blue-100 bg-white/80 px-4 py-2.5 text-xs font-semibold text-slate-800 uppercase shadow-[0_14px_34px_rgba(37,99,235,0.12)] backdrop-blur-2xl">
                                <Fingerprint className="size-4" />
                                Admin area
                            </div>

                            <div className="grid gap-4">
                                <div className="relative overflow-hidden rounded-[1.75rem] border border-blue-100/90 bg-white/80 p-5 shadow-[0_30px_110px_rgba(37,99,235,0.14)] backdrop-blur-2xl">
                                    <div className="absolute inset-x-0 top-0 h-px bg-[linear-gradient(90deg,transparent,rgba(59,130,246,0.7),transparent)]" />
                                    <div className="pointer-events-none absolute top-[-8rem] right-[-7rem] h-72 w-72 rounded-full bg-blue-100/80 blur-3xl" />
                                    <div className="flex items-start justify-between gap-5">
                                        <div>
                                            <p className="text-sm font-semibold text-blue-600">
                                                Admin panel
                                            </p>
                                            <h1 className="mt-3 max-w-3xl text-4xl leading-tight font-semibold text-slate-950">
                                                Manage your system
                                            </h1>
                                            <p className="mt-3 max-w-2xl text-sm leading-6 text-slate-600">
                                                Manage users, plans, credits,
                                                access, files, and WhatsApp
                                                settings from one place.
                                            </p>
                                        </div>
                                        <div className="relative flex h-32 w-40 shrink-0 items-center justify-center">
                                            <div className="absolute h-24 w-40 rounded-[50%] border border-blue-200/80" />
                                            <div className="absolute h-16 w-32 rounded-[50%] border border-indigo-200/80" />
                                            <div className="absolute bottom-5 h-7 w-24 rounded-[50%] bg-blue-500/12 blur-sm" />
                                            <div className="relative flex size-20 items-center justify-center rounded-[1.75rem] border border-blue-200/90 bg-white/74 shadow-[0_20px_65px_rgba(37,99,235,0.22)] backdrop-blur-xl">
                                                <ShieldCheck className="absolute size-14 text-blue-300/90" />
                                                <LockKeyhole className="relative size-8 text-blue-600" />
                                            </div>
                                        </div>
                                    </div>

                                    <div className="mt-6 grid grid-cols-3 gap-3">
                                        {[
                                            ['Admin', 'Access'],
                                            ['Logs', 'Activity'],
                                            ['Plans', 'Billing'],
                                        ].map(([value, label]) => (
                                            <div
                                                key={label}
                                                className="rounded-2xl border border-blue-100/90 bg-white/80 p-4 shadow-sm shadow-blue-500/5 backdrop-blur-xl"
                                            >
                                                <div className="text-2xl font-semibold text-slate-950">
                                                    {value}
                                                </div>
                                                <div className="mt-1 text-xs font-semibold text-slate-500 uppercase">
                                                    {label}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>

                                <div className="grid grid-cols-[1.1fr_0.9fr] gap-4">
                                    <div className="rounded-[1.75rem] border border-blue-100/90 bg-white/78 p-4 shadow-[0_24px_90px_rgba(37,99,235,0.13)] backdrop-blur-2xl">
                                        <div className="flex items-center justify-between">
                                            <div>
                                                <p className="text-sm font-semibold text-blue-600">
                                                    Access
                                                </p>
                                                <h2 className="mt-1 text-xl font-semibold text-slate-950">
                                                    User access
                                                </h2>
                                            </div>
                                            <Network className="size-6 text-blue-600" />
                                        </div>
                                        <div className="mt-4 grid gap-2.5">
                                            {[
                                                {
                                                    icon: UsersRound,
                                                    title: 'Users',
                                                    detail: 'User access',
                                                },
                                                {
                                                    icon: Building2,
                                                    title: 'Workspaces',
                                                    detail: 'Workspace view',
                                                },
                                                {
                                                    icon: ChartNoAxesCombined,
                                                    title: 'Credits',
                                                    detail: 'Credit usage',
                                                },
                                            ].map(
                                                ({
                                                    icon: Icon,
                                                    title,
                                                    detail,
                                                }) => (
                                                    <div
                                                        key={title}
                                                        className="flex items-center gap-3 rounded-2xl border border-blue-100/90 bg-white/74 p-3 shadow-sm shadow-blue-500/5"
                                                    >
                                                        <Icon className="size-5 text-blue-600" />
                                                        <div className="min-w-0 flex-1">
                                                            <p className="truncate text-sm font-semibold text-slate-950">
                                                                {title}
                                                            </p>
                                                            <p className="truncate text-xs text-slate-500">
                                                                {detail}
                                                            </p>
                                                        </div>
                                                        <CircleDot className="size-3 text-blue-500" />
                                                    </div>
                                                ),
                                            )}
                                        </div>
                                    </div>

                                    <div className="relative overflow-hidden rounded-[1.75rem] border border-blue-100/90 bg-white/78 p-4 shadow-[0_24px_90px_rgba(37,99,235,0.13)] backdrop-blur-2xl">
                                        <div className="absolute -top-16 -right-16 size-44 rounded-full border border-blue-200/70" />
                                        <div className="absolute top-10 -right-8 size-28 rounded-full border border-indigo-200/70" />
                                        <div className="relative z-10">
                                            <div className="flex items-center justify-between">
                                                <p className="text-sm font-semibold text-blue-600">
                                                    System status
                                                </p>
                                                <span className="flex size-11 items-center justify-center rounded-2xl border border-blue-100 bg-white/85 text-blue-600 shadow-sm">
                                                    <BellRing className="size-5" />
                                                </span>
                                            </div>
                                            <div className="mt-6 flex items-end gap-2">
                                                {[58, 84, 68, 92, 76, 96].map(
                                                    (height, index) => (
                                                        <span
                                                            key={index}
                                                            className="w-full rounded-md bg-[linear-gradient(180deg,#bfdbfe,#2563eb)] shadow-sm shadow-blue-500/20"
                                                            style={{
                                                                height,
                                                            }}
                                                        />
                                                    ),
                                                )}
                                            </div>
                                            <div className="mt-5 rounded-2xl border border-blue-100/90 bg-white/74 p-3">
                                                <div className="flex items-center gap-2 text-sm font-semibold text-slate-900">
                                                    <Activity className="size-4 text-blue-600" />
                                                    System ready
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <footer className="pt-3 pb-1 text-xs font-semibold text-slate-500">
                        &copy; 2026 Dhanode. Admin access is tracked.
                    </footer>
                </section>
            </div>
        </main>
    );
}

export default function Login({
    status,
    canResetPassword,
    loginMode = 'user',
    googleEnabled = false,
    errors = {},
    otpIdentifier,
    otpChannel,
}: Props) {
    const mode = copy[loginMode] ?? copy.user;

    return (
        <>
            <Head title={loginMode === 'admin' ? 'Admin login' : 'Log in'} />
            {loginMode === 'admin' ? (
                <AdminCommandConsole
                    mode={mode}
                    status={status}
                    canResetPassword={canResetPassword}
                    otpIdentifier={otpIdentifier}
                    otpChannel={otpChannel}
                />
            ) : (
                <OperatorCockpit
                    mode={mode}
                    status={status}
                    googleEnabled={googleEnabled}
                    googleError={errors.google}
                    otpIdentifier={otpIdentifier}
                    otpChannel={otpChannel}
                />
            )}
        </>
    );
}

Login.layout = (page: ReactNode) => page;
