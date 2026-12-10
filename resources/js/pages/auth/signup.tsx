import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    Mail,
    Phone,
    UserRound,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

type Props = {
    googleEnabled: boolean;
    status?: string;
    errors?: { google?: string };
    otpEmail?: string;
    otpMobile?: string;
    otpName?: string;
    referralCode?: string;
    referralLocked?: boolean;
};

export default function Signup({
    googleEnabled,
    status,
    errors = {},
    otpEmail,
    otpMobile,
    otpName,
    referralCode = '',
    referralLocked = false,
}: Props) {
    const [codeSent, setCodeSent] = useState(Boolean(otpMobile));
    const request = useForm({
        name: otpName ?? '',
        email: otpEmail ?? '',
        mobile: (otpMobile ?? '').replace(/^\+91/, ''),
        referral_code: referralCode,
    });
    const verify = useForm({
        email: otpEmail ?? '',
        mobile: (otpMobile ?? '').replace(/^\+91/, ''),
        mobile_code: '',
    });

    const requestCode = (event: FormEvent) => {
        event.preventDefault();
        request.post('/signup/otp', {
            preserveScroll: true,
            onSuccess: () => {
                verify.setData('email', request.data.email);
                verify.setData('mobile', request.data.mobile);
                setCodeSent(true);
            },
        });
    };

    const verifyCode = (event: FormEvent) => {
        event.preventDefault();
        verify.post('/signup/verify');
    };

    return (
        <>
            <Head title="Create your account" />
            <main className="relative flex min-h-svh items-center justify-center overflow-hidden bg-[radial-gradient(circle_at_top,#ffffff_0,#eef4ff_42%,#dbeafe_100%)] px-4 py-4 sm:px-6 sm:py-6">
                <div className="absolute top-[-18%] left-1/2 h-80 w-[44rem] -translate-x-1/2 rounded-full bg-white/90 blur-3xl" />
                <div className="absolute top-[10%] left-[12%] h-72 w-72 rounded-full bg-indigo-300/35 blur-3xl" />
                <div className="absolute right-[10%] bottom-[8%] h-80 w-80 rounded-full bg-cyan-300/35 blur-3xl" />
                <div className="absolute inset-x-[12%] top-[14%] h-24 rounded-full bg-white/70 blur-2xl" />

                <div className="relative mx-auto flex w-full max-w-2xl items-center justify-center">
                    <section className="relative w-full overflow-hidden rounded-3xl border border-white bg-white/95 shadow-[0_34px_110px_rgba(37,99,235,.28),0_12px_32px_rgba(15,23,42,.12),inset_0_1px_0_rgba(255,255,255,.9)] ring-1 ring-indigo-100/80 backdrop-blur-2xl">
                        <div className="pointer-events-none absolute inset-x-8 top-0 h-px bg-gradient-to-r from-transparent via-white to-transparent" />
                        <div className="pointer-events-none absolute -top-24 left-1/2 h-48 w-[80%] -translate-x-1/2 rounded-full bg-white/70 blur-3xl" />
                        <div className="p-5 sm:p-7">
                            <div className="mb-5 flex items-center justify-between">
                                <Link
                                    href="/"
                                    className="flex items-center gap-2.5 font-bold text-slate-950 lg:hidden"
                                >
                                    <span className="grid size-10 shrink-0 place-items-center rounded-xl border border-slate-100 bg-white p-1 shadow-sm">
                                        <img
                                            src="/images/dhanode_mark.png"
                                            alt=""
                                            className="size-full object-contain"
                                        />
                                    </span>
                                    Dhanode
                                </Link>
                                <Link
                                    href="/login"
                                    className="ml-auto text-xs font-bold text-indigo-600 hover:underline"
                                >
                                    Already registered? Log in
                                </Link>
                            </div>

                            <div className="mb-5">
                                <div className="mb-2 inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-0.5 text-xs font-bold text-indigo-700 ring-1 ring-indigo-100">
                                    Step 1 of 4 • Account Setup
                                </div>
                                <h2 className="text-3xl font-black text-slate-950 sm:text-4xl">
                                    Create your account
                                </h2>
                                <p className="mt-2 text-sm leading-6 font-bold text-black sm:text-base">
                                    Get started free. Verify your mobile to open
                                    your secure workspace.
                                </p>
                            </div>

                            {(status || errors.google) && (
                                <div
                                    className={`mb-5 rounded-2xl border px-4 py-3 text-sm font-semibold ${
                                        errors.google
                                            ? 'border-red-200 bg-red-50 text-red-700'
                                            : 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                    }`}
                                >
                                    {errors.google ?? status}
                                </div>
                            )}

                            {googleEnabled && (
                                <>
                                    <a
                                        href="/auth/google/signup"
                                        className="flex h-12 w-full items-center justify-center gap-3 rounded-2xl border border-slate-200 bg-white text-sm font-bold text-slate-700 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50/40"
                                    >
                                        <span className="text-lg font-black text-blue-600">
                                            G
                                        </span>
                                        Continue with Google
                                    </a>
                                    <div className="my-5 flex items-center gap-3 text-xs font-semibold text-slate-400 uppercase">
                                        <span className="h-px flex-1 bg-slate-200" />
                                        Or
                                        <span className="h-px flex-1 bg-slate-200" />
                                    </div>
                                </>
                            )}

                            {!codeSent ? (
                                <form
                                    onSubmit={requestCode}
                                    className="space-y-4"
                                >
                                    <div className="space-y-2">
                                        <Label
                                            htmlFor="signup-name"
                                            className="font-extrabold text-black"
                                        >
                                            Your name
                                        </Label>
                                        <div className="relative">
                                            <UserRound className="absolute top-1/2 left-4 size-4 -translate-y-1/2 text-slate-400" />
                                            <Input
                                                id="signup-name"
                                                value={request.data.name}
                                                onChange={(event) =>
                                                    request.setData(
                                                        'name',
                                                        event.target.value,
                                                    )
                                                }
                                                required
                                                autoFocus
                                                autoComplete="name"
                                                placeholder="Enter your name"
                                                className="h-12 rounded-2xl pl-11 font-semibold text-black placeholder:text-black/80"
                                            />
                                        </div>
                                        <InputError
                                            message={request.errors.name}
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label
                                            htmlFor="signup-email"
                                            className="font-extrabold text-black"
                                        >
                                            Email address
                                        </Label>
                                        <div className="relative">
                                            <Mail className="absolute top-1/2 left-4 size-4 -translate-y-1/2 text-slate-400" />
                                            <Input
                                                id="signup-email"
                                                type="email"
                                                value={request.data.email}
                                                onChange={(event) =>
                                                    request.setData(
                                                        'email',
                                                        event.target.value,
                                                    )
                                                }
                                                required
                                                autoComplete="email"
                                                placeholder="you@company.com"
                                                className="h-12 rounded-2xl pl-11 font-semibold text-black placeholder:text-black/80"
                                            />
                                        </div>
                                        <InputError
                                            message={request.errors.email}
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label
                                            htmlFor="signup-mobile"
                                            className="font-extrabold text-black"
                                        >
                                            Mobile number
                                        </Label>
                                        <div className="flex h-12 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                                            <span className="flex items-center gap-2 border-r border-slate-200 px-4 text-sm font-extrabold text-black">
                                                <Phone className="size-4" />
                                                +91
                                            </span>
                                            <Input
                                                id="signup-mobile"
                                                inputMode="numeric"
                                                value={request.data.mobile}
                                                onChange={(event) =>
                                                    request.setData(
                                                        'mobile',
                                                        event.target.value
                                                            .replace(/\D/g, '')
                                                            .slice(0, 10),
                                                    )
                                                }
                                                required
                                                autoComplete="tel-national"
                                                placeholder="Enter Mobile Number"
                                                className="h-full rounded-none border-0 font-semibold text-black shadow-none placeholder:text-black/80 focus-visible:ring-0"
                                            />
                                        </div>
                                        <InputError
                                            message={request.errors.mobile}
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label
                                            htmlFor="signup-referral-code"
                                            className="font-extrabold text-black"
                                        >
                                            Referral code{' '}
                                            <span className="font-bold text-black">
                                                (optional)
                                            </span>
                                        </Label>
                                        <Input
                                            id="signup-referral-code"
                                            value={request.data.referral_code}
                                            onChange={(event) =>
                                                request.setData(
                                                    'referral_code',
                                                    event.target.value
                                                        .toUpperCase()
                                                        .replace(/\s/g, ''),
                                                )
                                            }
                                            readOnly={referralLocked}
                                            maxLength={50}
                                            autoComplete="off"
                                            placeholder="Enter referral code"
                                            className="h-12 rounded-2xl font-semibold text-black placeholder:text-black/80 read-only:cursor-not-allowed read-only:bg-slate-100"
                                        />
                                        <p className="text-xs font-semibold text-black">
                                            {referralLocked
                                                ? 'Applied automatically from your referral link.'
                                                : 'Leave blank if you do not have a referral code.'}
                                        </p>
                                        <InputError
                                            message={
                                                request.errors.referral_code
                                            }
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        disabled={request.processing}
                                        className="h-12 w-full rounded-2xl bg-gradient-to-r from-indigo-600 to-blue-600 text-base"
                                    >
                                        {request.processing && <Spinner />}
                                        Send mobile OTP <ArrowRight />
                                    </Button>
                                </form>
                            ) : (
                                <form
                                    onSubmit={verifyCode}
                                    className="space-y-4"
                                >
                                    <div className="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-3 text-sm text-indigo-800">
                                        <CheckCircle2 className="mr-2 inline size-4" />
                                        SMS code sent to +91{' '}
                                        {verify.data.mobile}
                                    </div>
                                    <div className="space-y-2">
                                        <Label
                                            htmlFor="signup-mobile-code"
                                            className="font-extrabold text-black"
                                        >
                                            Mobile verification code
                                        </Label>
                                        <Input
                                            id="signup-mobile-code"
                                            inputMode="numeric"
                                            value={verify.data.mobile_code}
                                            onChange={(event) =>
                                                verify.setData(
                                                    'mobile_code',
                                                    event.target.value
                                                        .replace(/\D/g, '')
                                                        .slice(0, 6),
                                                )
                                            }
                                            required
                                            autoFocus
                                            autoComplete="one-time-code"
                                            placeholder="000000"
                                            className="h-14 rounded-2xl text-center text-2xl font-black tracking-[0.5em] text-black placeholder:text-black/80"
                                        />
                                        <InputError
                                            message={verify.errors.mobile_code}
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        disabled={
                                            verify.processing ||
                                            verify.data.mobile_code.length !== 6
                                        }
                                        className="h-12 w-full rounded-2xl bg-gradient-to-r from-indigo-600 to-blue-600"
                                    >
                                        {verify.processing && <Spinner />}
                                        Verify and continue <ArrowRight />
                                    </Button>
                                    <button
                                        type="button"
                                        onClick={() => setCodeSent(false)}
                                        className="flex w-full items-center justify-center gap-2 text-sm font-bold text-indigo-600"
                                    >
                                        <ArrowLeft className="size-4" />
                                        Change registration details
                                    </button>
                                </form>
                            )}

                            <p className="mt-7 text-center text-xs leading-5 font-semibold text-black">
                                By creating an account, you agree to Dhanode’s{' '}
                                <Link
                                    href="/terms-and-conditions"
                                    className="font-extrabold text-blue-600 underline hover:text-blue-700"
                                >
                                    Terms
                                </Link>{' '}
                                and{' '}
                                <Link
                                    href="/privacy-policy"
                                    className="font-extrabold text-blue-600 underline hover:text-blue-700"
                                >
                                    Privacy Policy
                                </Link>
                                .
                            </p>
                        </div>
                    </section>
                </div>
            </main>
        </>
    );
}
