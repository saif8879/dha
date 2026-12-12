import { Head, Link, useForm } from '@inertiajs/react';
import { Mail } from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function InfluencerLogin({
    status,
    otpEmail,
}: {
    status?: string;
    otpEmail?: string;
}) {
    const otp = useForm({ email: otpEmail ?? '', code: '', remember: false });
    const sendOtp = (event: FormEvent) => {
        event.preventDefault();
        otp.post('/influencer/login/otp', { preserveScroll: true });
    };
    const verifyOtp = (event: FormEvent) => {
        event.preventDefault();
        otp.post('/influencer/login/verify');
    };

    return (
        <div className="min-h-screen bg-gradient-to-br from-indigo-50 via-white to-blue-50 px-4 py-12">
            <Head title="Influencer login" />
            <div className="mx-auto max-w-md">
                <div className="mb-6 text-center">
                    <img
                        src="/assets/images/logo-mark.png"
                        className="mx-auto h-20 w-20 object-contain"
                    />
                    <h1 className="text-3xl font-bold">Influencer portal</h1>
                    <p className="mt-2 text-slate-600">
                        Track referrals, earnings, and withdrawals.
                    </p>
                </div>
                {status && (
                    <div className="mb-4 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">
                        {status}
                    </div>
                )}
                <div>
                    <div className="rounded-2xl border bg-white p-5 shadow-sm">
                        <div className="mb-4 flex items-center gap-2 font-bold">
                            <Mail className="h-5 w-5 text-indigo-600" />
                            Email OTP
                        </div>
                        <form
                            onSubmit={otpEmail ? verifyOtp : sendOtp}
                            className="space-y-4"
                        >
                            <div>
                                <Label>Email</Label>
                                <Input
                                    type="email"
                                    value={otp.data.email}
                                    onChange={(e) =>
                                        otp.setData('email', e.target.value)
                                    }
                                    required
                                    disabled={Boolean(otpEmail)}
                                />
                                <InputError message={otp.errors.email} />
                            </div>
                            {otpEmail && (
                                <div>
                                    <Label>Six-digit code</Label>
                                    <Input
                                        value={otp.data.code}
                                        onChange={(e) =>
                                            otp.setData('code', e.target.value)
                                        }
                                        inputMode="numeric"
                                        maxLength={6}
                                        required
                                    />
                                    <InputError message={otp.errors.code} />
                                </div>
                            )}
                            <Button
                                disabled={otp.processing}
                                variant="outline"
                                className="w-full"
                            >
                                {otpEmail
                                    ? 'Verify and sign in'
                                    : 'Send login code'}
                            </Button>
                        </form>
                    </div>
                </div>
                <p className="mt-6 text-center text-sm text-slate-600">
                    Want to join?{' '}
                    <Link
                        href="/influencer/register"
                        className="font-semibold text-indigo-600"
                    >
                        Register as an influencer
                    </Link>
                </p>
            </div>
        </div>
    );
}
