import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    Edit3,
    KeyRound,
    ShieldCheck,
    Smartphone,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

export default function LinkMobile({
    status,
    otpMobile,
    defaultMobile,
    resendSeconds = 0,
}: {
    status?: string;
    otpMobile?: string;
    defaultMobile?: string;
    resendSeconds?: number;
}) {
    const [manualStep, setManualStep] = useState<'mobile' | 'otp' | null>(null);
    const [resendCountdown, setResendCountdown] = useState(
        Math.max(0, resendSeconds),
    );
    const form = useForm({
        mobile: (otpMobile ?? defaultMobile ?? '').replace(/^\+91/, ''),
        code: '',
    });
    const skipForm = useForm({});

    useEffect(() => {
        if (resendCountdown <= 0) {
            return;
        }

        const timer = window.setInterval(() => {
            setResendCountdown((seconds) => Math.max(0, seconds - 1));
        }, 1000);

        return () => window.clearInterval(timer);
    }, [resendCountdown]);

    // Determine active step (OTP mode if server provided otpMobile or if user triggered OTP)
    const isOtpStep =
        manualStep === 'otp' || (manualStep !== 'mobile' && Boolean(otpMobile));

    const requestOtp = (event: FormEvent) => {
        event.preventDefault();
        form.post('/link-mobile/otp', {
            preserveScroll: true,
            onSuccess: () => {
                form.clearErrors();
                setManualStep('otp');
                setResendCountdown(60);
            },
        });
    };

    const resendOtp = () => {
        if (resendCountdown > 0 || form.processing) {
            return;
        }

        form.post('/link-mobile/otp', {
            preserveScroll: true,
            onSuccess: () => setResendCountdown(60),
        });
    };

    const verify = (event: FormEvent) => {
        event.preventDefault();
        form.post('/link-mobile/verify', { preserveScroll: true });
    };

    const handleEditNumber = () => {
        setManualStep('mobile');
        setResendCountdown(0);
        form.setData('code', '');
        form.clearErrors();
    };

    return (
        <>
            <Head title="Link Mobile Number • Dhanode" />
            <main className="relative flex min-h-svh items-center justify-center overflow-hidden bg-[radial-gradient(circle_at_top,#ffffff_0,#eef4ff_42%,#dbeafe_100%)] px-4 py-8 sm:px-6 sm:py-12 font-sans antialiased">
                {/* Onboarding Screen Glowing Background Blur Elements */}
                <div className="pointer-events-none absolute top-[-18%] left-1/2 h-80 w-[44rem] -translate-x-1/2 rounded-full bg-white/90 blur-3xl" />
                <div className="pointer-events-none absolute top-[10%] left-[12%] h-72 w-72 rounded-full bg-indigo-300/35 blur-3xl" />
                <div className="pointer-events-none absolute right-[10%] bottom-[8%] h-80 w-80 rounded-full bg-cyan-300/35 blur-3xl" />
                <div className="pointer-events-none absolute inset-x-[12%] top-[14%] h-24 rounded-full bg-white/70 blur-2xl" />

                <div className="relative mx-auto w-full max-w-md sm:max-w-lg">
                    {/* Header Brand */}
                    <div className="mb-6 flex items-center justify-between">
                        <Link
                            href="/"
                            className="group flex items-center gap-3 transition-transform hover:opacity-90"
                        >
                            <span className="relative flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-300 bg-white p-1 shadow-sm">
                                <img
                                    src="/images/dhanode_mark.png"
                                    alt="Dhanode Logo"
                                    className="size-full object-contain"
                                />
                            </span>
                            <span className="text-xl font-black tracking-tight text-slate-950">
                                Dhanode
                            </span>
                        </Link>

                        <Link
                            href="/"
                            className="inline-flex items-center gap-1.5 rounded-full border border-slate-200/80 bg-white/80 px-3.5 py-1.5 text-xs font-bold text-slate-600 shadow-sm backdrop-blur-md transition-colors hover:bg-white hover:text-indigo-600"
                        >
                            <ArrowLeft className="size-3.5" /> Back to home
                        </Link>
                    </div>

                    {/* Main Content Card (Onboarding Screen Style) */}
                    <section className="relative overflow-hidden rounded-3xl border border-white bg-white/95 p-6 shadow-[0_34px_110px_rgba(37,99,235,.28),0_12px_32px_rgba(15,23,42,.12),inset_0_1px_0_rgba(255,255,255,.9)] ring-1 ring-indigo-100/80 backdrop-blur-2xl sm:p-9">
                        {/* Top Shine Accents */}
                        <div className="pointer-events-none absolute inset-x-8 top-0 h-px bg-gradient-to-r from-transparent via-white to-transparent" />
                        <div className="pointer-events-none absolute -top-24 left-1/2 h-48 w-[80%] -translate-x-1/2 rounded-full bg-white/70 blur-3xl" />

                        {/* Status Message */}
                        {status && (
                            <div className="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200/80 bg-emerald-50/90 p-3.5 text-sm font-semibold text-emerald-800 shadow-sm">
                                <CheckCircle2 className="mt-0.5 size-5 shrink-0 text-emerald-600" />
                                <div>{status}</div>
                            </div>
                        )}

                        {/* Step Indicator Badge */}
                        <div className="mb-4 inline-flex items-center gap-2 rounded-full bg-indigo-50 px-3.5 py-1 text-xs font-bold text-indigo-700 ring-1 ring-indigo-100">
                            <span className="relative flex size-2">
                                <span className="absolute inline-flex size-full animate-ping rounded-full bg-indigo-400 opacity-75"></span>
                                <span className="relative inline-flex size-2 rounded-full bg-indigo-600"></span>
                            </span>
                            Step 2 of 3 • Mobile Verification
                        </div>

                        {/* Heading & Subtitle */}
                        {!isOtpStep ? (
                            <>
                                <h1 className="text-2xl font-black text-slate-950 sm:text-3xl">
                                    Link your mobile
                                </h1>
                                <p className="mt-2 text-sm leading-relaxed text-slate-600">
                                    Enter your 10-digit Indian mobile number to
                                    receive a secure SMS verification code.
                                </p>
                            </>
                        ) : (
                            <>
                                <h1 className="text-2xl font-black text-slate-950 sm:text-3xl">
                                    Verify SMS Code
                                </h1>
                                <p className="mt-2 text-sm leading-relaxed text-slate-600">
                                    Enter the 6-digit OTP code sent to your
                                    mobile.
                                </p>
                            </>
                        )}

                        {/* Security Callout Banner */}
                        <div className="mt-4 flex items-center gap-2.5 rounded-2xl border border-blue-100 bg-gradient-to-r from-blue-50/80 to-indigo-50/80 p-3.5 text-xs font-semibold text-blue-900 shadow-sm">
                            <ShieldCheck className="size-4 shrink-0 text-blue-600" />
                            <span>
                                Your phone number is stored securely and never
                                shared with third parties.
                            </span>
                        </div>

                        {/* Form Body */}
                        <form
                            onSubmit={isOtpStep ? verify : requestOtp}
                            className="mt-6 space-y-5"
                        >
                            {/* Mobile Phone Input Block */}
                            {!isOtpStep ? (
                                <div className="space-y-2">
                                    <Label
                                        htmlFor="link-mobile"
                                        className="text-xs font-bold tracking-wider text-slate-700 uppercase"
                                    >
                                        Mobile Number
                                    </Label>
                                    <div className="group flex h-13 overflow-hidden rounded-2xl border border-slate-200 bg-slate-50/50 shadow-sm transition-all focus-within:border-indigo-500 focus-within:bg-white focus-within:ring-4 focus-within:ring-indigo-500/10">
                                        <span className="flex items-center gap-1.5 border-r border-slate-200/80 bg-slate-100/60 px-4 text-sm font-bold text-slate-700">
                                            <span>🇮🇳</span> +91
                                        </span>
                                        <Input
                                            id="link-mobile"
                                            inputMode="numeric"
                                            value={form.data.mobile}
                                            onChange={(event) =>
                                                form.setData(
                                                    'mobile',
                                                    event.target.value
                                                        .replace(/\D/g, '')
                                                        .slice(0, 10),
                                                )
                                            }
                                            required
                                            autoFocus
                                            autoComplete="tel"
                                            placeholder="Enter Mobile Number"
                                            className="h-full rounded-none border-0 bg-transparent text-base font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus-visible:ring-0"
                                        />
                                    </div>
                                    <InputError message={form.errors.mobile} />
                                </div>
                            ) : (
                                /* Sent Mobile Summary Pill */
                                <div className="flex items-center justify-between rounded-2xl border border-slate-200/80 bg-slate-50 p-3.5">
                                    <div className="flex items-center gap-3">
                                        <span className="grid size-9 place-items-center rounded-xl bg-indigo-100 text-indigo-700">
                                            <Smartphone className="size-5" />
                                        </span>
                                        <div>
                                            <div className="text-xs font-medium text-slate-500">
                                                Sending OTP to
                                            </div>
                                            <div className="text-sm font-bold text-slate-950">
                                                +91{' '}
                                                {form.data.mobile.replace(
                                                    /(\d{5})(\d{5})/,
                                                    '$1 $2',
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={handleEditNumber}
                                        className="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-bold text-indigo-600 transition-colors hover:bg-indigo-100/60"
                                    >
                                        <Edit3 className="size-3.5" /> Edit
                                    </button>
                                </div>
                            )}

                            {/* OTP Code Input Block */}
                            {isOtpStep && (
                                <div className="space-y-2">
                                    <div className="flex items-center justify-between">
                                        <Label
                                            htmlFor="link-mobile-code"
                                            className="text-xs font-bold tracking-wider text-slate-700 uppercase"
                                        >
                                            6-Digit Verification Code
                                        </Label>
                                    </div>
                                    <div className="relative">
                                        <KeyRound className="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
                                        <Input
                                            id="link-mobile-code"
                                            inputMode="numeric"
                                            value={form.data.code}
                                            onChange={(event) =>
                                                form.setData(
                                                    'code',
                                                    event.target.value
                                                        .replace(/\D/g, '')
                                                        .slice(0, 6),
                                                )
                                            }
                                            required
                                            autoFocus
                                            autoComplete="one-time-code"
                                            placeholder="0 0 0 0 0 0"
                                            className="h-13 rounded-2xl border-slate-200 bg-slate-50/50 pl-12 text-center text-xl font-bold tracking-[0.45em] text-slate-900 shadow-sm focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                                        />
                                    </div>
                                    <InputError message={form.errors.code} />
                                </div>
                            )}

                            {/* Main Action Submit Button */}
                            <Button
                                type="submit"
                                disabled={
                                    form.processing ||
                                    form.data.mobile.length !== 10 ||
                                    (isOtpStep && form.data.code.length !== 6)
                                }
                                className="h-13 w-full rounded-2xl bg-gradient-to-r from-indigo-600 via-blue-600 to-cyan-600 text-base font-bold text-white shadow-lg shadow-indigo-500/25 transition-all hover:shadow-indigo-500/40 hover:brightness-105 active:scale-[0.99] disabled:opacity-50"
                            >
                                {form.processing ? (
                                    <Spinner className="size-5" />
                                ) : isOtpStep ? (
                                    <>
                                        Verify & Continue{' '}
                                        <ArrowRight className="ml-1 size-5" />
                                    </>
                                ) : (
                                    <>
                                        Send Verification Code{' '}
                                        <ArrowRight className="ml-1 size-5" />
                                    </>
                                )}
                            </Button>

                            {/* Resend OTP Button in OTP Mode */}
                            {isOtpStep && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={
                                        form.processing ||
                                        form.data.mobile.length !== 10 ||
                                        resendCountdown > 0
                                    }
                                    onClick={resendOtp}
                                    className="h-11 w-full rounded-2xl border-slate-200 font-bold text-slate-700 hover:bg-slate-100/70"
                                >
                                    {resendCountdown > 0
                                        ? `Resend code in ${String(Math.floor(resendCountdown / 60)).padStart(2, '0')}:${String(resendCountdown % 60).padStart(2, '0')}`
                                        : 'Resend Verification Code'}
                                </Button>
                            )}
                        </form>

                        {/* Footer Skip Link */}
                        <div className="mt-6 border-t border-slate-100 pt-5 text-center">
                            <button
                                type="button"
                                disabled={skipForm.processing}
                                onClick={() =>
                                    skipForm.post('/link-mobile/skip')
                                }
                                className="text-sm font-bold text-slate-500 transition-colors hover:text-slate-900 hover:underline disabled:opacity-50"
                            >
                                {skipForm.processing
                                    ? 'Continuing…'
                                    : 'Skip for now'}
                            </button>
                            <p className="mt-1.5 text-xs text-slate-500">
                                You can link your mobile number anytime later
                                from account settings.
                            </p>
                        </div>
                    </section>
                </div>
            </main>
        </>
    );
}
