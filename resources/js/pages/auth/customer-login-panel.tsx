import { Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    KeyRound,
    Mail,
    ShieldCheck,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

type LoginContext = 'user' | 'admin';
type OtpChannel = 'email' | 'mobile';

export default function CustomerLoginPanel({
    status,
    googleEnabled,
    googleError,
    loginContext = 'user',
    otpIdentifier,
    otpChannel,
}: {
    status?: string;
    googleEnabled: boolean;
    googleError?: string;
    loginContext?: LoginContext;
    otpIdentifier?: string;
    otpChannel?: OtpChannel;
}) {
    const [codeSent, setCodeSent] = useState(Boolean(otpIdentifier));
    const [countdown, setCountdown] = useState(codeSent ? 60 : 0);
    const request = useForm({
        identifier: otpIdentifier ?? '',
        login_context: loginContext,
    });
    const verify = useForm({
        identifier: otpIdentifier ?? '',
        code: '',
        remember: true,
        login_context: loginContext,
    });

    useEffect(() => {
        if (countdown <= 0) {
            return;
        }

        const timer = window.setInterval(
            () => setCountdown((value) => Math.max(0, value - 1)),
            1000,
        );

        return () => window.clearInterval(timer);
    }, [countdown]);

    const sendCode = () => {
        request.post('/login/otp', {
            preserveScroll: true,
            onSuccess: () => {
                verify.setData('identifier', request.data.identifier.trim());
                setCodeSent(true);
                setCountdown(60);
            },
        });
    };

    const requestCode = (event: FormEvent) => {
        event.preventDefault();
        sendCode();
    };

    const verifyCode = (event: FormEvent) => {
        event.preventDefault();
        verify.post('/login/verify');
    };

    const reset = () => {
        setCodeSent(false);
        setCountdown(0);
        verify.setData('code', '');
        request.clearErrors();
        verify.clearErrors();
    };

    const isAdmin = loginContext === 'admin';
    const destinationLabel =
        otpChannel === 'email'
            ? 'email address'
            : otpChannel === 'mobile'
              ? 'mobile number'
              : 'email or mobile';

    return (
        <div className="relative overflow-hidden rounded-[2rem] border border-white/90 bg-white/88 p-6 shadow-[0_34px_100px_rgba(37,99,235,0.20)] backdrop-blur-2xl sm:p-7">
            <div className="pointer-events-none absolute inset-x-8 top-0 h-px bg-gradient-to-r from-transparent via-blue-500 to-transparent" />
            <div className="relative mb-6">
                <div className="mb-3 flex items-center gap-2 text-xs font-bold tracking-[0.16em] text-blue-600 uppercase">
                    <span className="size-2 rounded-full bg-blue-500" />
                    {isAdmin ? 'Super Admin login' : 'Workspace login'}
                </div>
                <h2 className="text-3xl font-semibold tracking-[-0.04em] text-slate-950">
                    {isAdmin ? 'Secure admin access.' : 'Welcome back.'}
                </h2>
                <p className="mt-2 text-sm leading-6 text-slate-600">
                    {isAdmin
                        ? 'Only approved Super Admin accounts can continue with OTP.'
                        : 'Enter your account email or mobile number to receive a secure OTP.'}
                </p>
                <div className="mt-4 flex items-center gap-2 rounded-2xl border border-blue-100 bg-blue-50/70 px-3 py-2 text-xs font-bold text-blue-700">
                    <ShieldCheck className="size-4" /> Password-free OTP login
                </div>
            </div>

            {(status || googleError) && (
                <div
                    className={`relative mb-5 rounded-2xl border px-4 py-3 text-sm font-semibold ${googleError ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'}`}
                >
                    {googleError ?? status}
                </div>
            )}

            {googleEnabled && !isAdmin && !codeSent && (
                <>
                    <a
                        href="/auth/google/login"
                        className="relative flex h-12 w-full items-center justify-center gap-3 rounded-2xl border border-slate-200 bg-white text-sm font-bold text-slate-700 shadow-sm transition hover:border-blue-200 hover:bg-blue-50/40"
                    >
                        <span className="text-base font-black text-blue-600">
                            G
                        </span>
                        Continue with Google
                    </a>
                    <div className="my-5 flex items-center gap-3 text-xs font-semibold text-slate-400 uppercase">
                        <span className="h-px flex-1 bg-slate-200" /> Or use OTP
                        <span className="h-px flex-1 bg-slate-200" />
                    </div>
                </>
            )}

            {!codeSent ? (
                <form onSubmit={requestCode} className="space-y-4">
                    <div className="space-y-2">
                        <Label htmlFor={`${loginContext}-otp-identifier`}>
                            Email or mobile number
                        </Label>
                        <div className="relative">
                            <Mail className="absolute top-1/2 left-4 size-4 -translate-y-1/2 text-slate-400" />
                            <Input
                                id={`${loginContext}-otp-identifier`}
                                value={request.data.identifier}
                                onChange={(event) =>
                                    request.setData(
                                        'identifier',
                                        event.target.value,
                                    )
                                }
                                required
                                autoFocus
                                autoComplete="username"
                                placeholder="name@example.com or 9876543210"
                                className="h-12 rounded-2xl pl-11"
                            />
                        </div>
                        <InputError message={request.errors.identifier} />
                    </div>
                    <Button
                        type="submit"
                        disabled={request.processing}
                        className="h-12 w-full rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 text-base font-bold"
                    >
                        {request.processing && <Spinner />}
                        Send OTP <ArrowRight className="size-4" />
                    </Button>
                </form>
            ) : (
                <form onSubmit={verifyCode} className="space-y-4">
                    <div className="rounded-2xl border border-emerald-100 bg-emerald-50/75 p-3 text-sm font-semibold text-emerald-800">
                        <CheckCircle2 className="mr-2 inline size-4" /> Code
                        sent to your {destinationLabel}.
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor={`${loginContext}-otp-code`}>
                            Verification code
                        </Label>
                        <div className="relative">
                            <KeyRound className="absolute top-1/2 left-4 size-4 -translate-y-1/2 text-slate-400" />
                            <Input
                                id={`${loginContext}-otp-code`}
                                inputMode="numeric"
                                value={verify.data.code}
                                onChange={(event) =>
                                    verify.setData(
                                        'code',
                                        event.target.value
                                            .replace(/\D/g, '')
                                            .slice(0, 6),
                                    )
                                }
                                required
                                autoFocus
                                autoComplete="one-time-code"
                                placeholder="000000"
                                className="h-14 rounded-2xl pl-11 text-center text-2xl font-black tracking-[0.45em]"
                            />
                        </div>
                        <InputError message={verify.errors.code} />
                        <InputError message={verify.errors.identifier} />
                    </div>
                    <div className="flex items-center gap-2">
                        <Checkbox
                            id={`${loginContext}-otp-remember`}
                            checked={verify.data.remember}
                            onCheckedChange={(checked) =>
                                verify.setData('remember', checked === true)
                            }
                        />
                        <Label htmlFor={`${loginContext}-otp-remember`}>
                            Keep me signed in
                        </Label>
                    </div>
                    <Button
                        type="submit"
                        disabled={
                            verify.processing || verify.data.code.length !== 6
                        }
                        className="h-12 w-full rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 text-base font-bold"
                    >
                        {verify.processing && <Spinner />}
                        Verify and continue <ArrowRight className="size-4" />
                    </Button>
                    <div className="flex items-center justify-between gap-3 text-sm font-bold text-blue-700">
                        <button
                            type="button"
                            onClick={reset}
                            className="flex items-center gap-1"
                        >
                            <ArrowLeft className="size-4" /> Change details
                        </button>
                        <button
                            type="button"
                            disabled={countdown > 0 || request.processing}
                            onClick={sendCode}
                            className="disabled:text-slate-400"
                        >
                            {countdown > 0
                                ? `Resend in ${countdown}s`
                                : 'Resend OTP'}
                        </button>
                    </div>
                </form>
            )}

            {!isAdmin && (
                <p className="mt-6 text-center text-sm text-slate-600">
                    New to Dhanode?{' '}
                    <Link href="/signup" className="font-bold text-blue-700">
                        Create an account
                    </Link>
                </p>
            )}
        </div>
    );
}
