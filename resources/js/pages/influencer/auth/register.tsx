import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function InfluencerRegister({
    status,
    otpEmail,
}: {
    status?: string;
    otpEmail?: string;
}) {
    const registration = useForm({
        name: '',
        email: '',
    });
    const verification = useForm({ email: otpEmail ?? '', code: '' });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        registration.post('/influencer/register');
    };
    const verify = (event: FormEvent) => {
        event.preventDefault();
        verification.post('/influencer/register/verify');
    };

    return (
        <div className="min-h-screen bg-gradient-to-br from-indigo-50 via-white to-blue-50 px-4 py-12">
            <Head title="Influencer registration" />
            <div className="mx-auto max-w-md rounded-3xl border bg-white p-7 shadow-xl">
                <div className="text-center">
                    <img
                        src="/assets/images/logo-mark.png"
                        className="mx-auto h-20 w-20 object-contain"
                    />
                    <h1 className="text-2xl font-bold">Become an influencer</h1>
                    <p className="mt-2 text-sm text-slate-600">
                        Create your account. An administrator will approve it
                        before referrals become active.
                    </p>
                </div>
                {status && (
                    <div className="mt-5 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">
                        {status}
                    </div>
                )}
                {otpEmail ? (
                    <form onSubmit={verify} className="mt-6 space-y-4">
                        <div>
                            <Label>Email</Label>
                            <Input value={verification.data.email} disabled />
                        </div>
                        <div>
                            <Label>Six-digit verification code</Label>
                            <Input
                                value={verification.data.code}
                                onChange={(e) =>
                                    verification.setData('code', e.target.value)
                                }
                                inputMode="numeric"
                                maxLength={6}
                                required
                            />
                            <InputError message={verification.errors.code} />
                        </div>
                        <Button
                            disabled={verification.processing}
                            className="w-full"
                        >
                            Verify email
                        </Button>
                    </form>
                ) : (
                    <form onSubmit={submit} className="mt-6 space-y-4">
                        <div>
                            <Label>Full name</Label>
                            <Input
                                value={registration.data.name}
                                onChange={(e) =>
                                    registration.setData('name', e.target.value)
                                }
                                required
                            />
                            <InputError message={registration.errors.name} />
                        </div>
                        <div>
                            <Label>Email</Label>
                            <Input
                                type="email"
                                value={registration.data.email}
                                onChange={(e) =>
                                    registration.setData(
                                        'email',
                                        e.target.value,
                                    )
                                }
                                required
                            />
                            <InputError message={registration.errors.email} />
                        </div>
                        <Button
                            disabled={registration.processing}
                            className="w-full"
                        >
                            Create influencer account
                        </Button>
                    </form>
                )}
                <p className="mt-6 text-center text-sm text-slate-600">
                    Already registered?{' '}
                    <Link
                        href="/influencer/login"
                        className="font-semibold text-indigo-600"
                    >
                        Sign in
                    </Link>
                </p>
            </div>
        </div>
    );
}
