import { Head, useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, Send, ShieldAlert, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import WebsiteLayout from '@/layouts/website-layout';

type PageProps = {
    flash: {
        success?: string;
    };
};

export default function AccountDeletionRequestPage() {
    const { flash } = usePage<PageProps>().props;
    const form = useForm({
        name: '',
        email: '',
        phone: '',
        reason: '',
        acknowledgement: false,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/account-deletion-request', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <WebsiteLayout>
            <Head title="Account Deletion Request" />
            <section className="relative overflow-hidden bg-[linear-gradient(180deg,#fff_0%,#f3f9ff_55%,#fff_100%)] px-5 py-20">
                <div className="pointer-events-none absolute top-10 left-[8%] size-80 rounded-full bg-[#0082fb]/15 blur-[100px]" />
                <div className="relative mx-auto grid max-w-6xl gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:items-start">
                    <div className="pt-4">
                        <span className="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-white px-4 py-2 text-sm font-extrabold text-[#0082fb] shadow-sm">
                            <Trash2 className="size-4" />
                            Privacy request
                        </span>
                        <h1 className="mt-6 text-4xl leading-tight font-black tracking-tight text-slate-950 sm:text-5xl">
                            Request account deletion
                        </h1>
                        <p className="mt-5 text-lg leading-8 text-slate-600">
                            Submit the details associated with your Dhanode
                            account. Our team will verify the request before
                            processing any deletion.
                        </p>
                        <div className="mt-8 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm leading-6 text-amber-900">
                            <div className="flex items-start gap-3">
                                <ShieldAlert className="mt-0.5 size-5 shrink-0" />
                                <p>
                                    This form does not immediately delete your
                                    account. We may contact you to confirm
                                    ownership and explain any data that must be
                                    retained for legal or security reasons.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div className="rounded-3xl border border-blue-100 bg-white p-6 shadow-[0_24px_80px_rgba(15,23,42,0.09)] sm:p-9">
                        {flash.success && (
                            <div className="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                                <CheckCircle2 className="mt-0.5 size-5 shrink-0" />
                                <p>{flash.success}</p>
                            </div>
                        )}

                        <form onSubmit={submit} className="space-y-5">
                            <Field label="Full name" error={form.errors.name}>
                                <Input
                                    value={form.data.name}
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
                                    }
                                    autoComplete="name"
                                    placeholder="Name on the account"
                                />
                            </Field>
                            <Field
                                label="Account email"
                                error={form.errors.email}
                            >
                                <Input
                                    type="email"
                                    value={form.data.email}
                                    onChange={(event) =>
                                        form.setData(
                                            'email',
                                            event.target.value,
                                        )
                                    }
                                    autoComplete="email"
                                    placeholder="you@example.com"
                                />
                            </Field>
                            <Field
                                label="Phone number"
                                error={form.errors.phone}
                            >
                                <Input
                                    value={form.data.phone}
                                    onChange={(event) =>
                                        form.setData(
                                            'phone',
                                            event.target.value,
                                        )
                                    }
                                    autoComplete="tel"
                                    placeholder="+91 98765 43210"
                                />
                            </Field>
                            <Field
                                label="Reason (optional)"
                                error={form.errors.reason}
                            >
                                <Textarea
                                    value={form.data.reason}
                                    onChange={(event) =>
                                        form.setData(
                                            'reason',
                                            event.target.value,
                                        )
                                    }
                                    rows={4}
                                    maxLength={1000}
                                    placeholder="Tell us anything that may help us review the request."
                                />
                            </Field>

                            <div>
                                <label className="flex cursor-pointer items-start gap-3 rounded-2xl border border-slate-200 p-4 text-sm leading-6 text-slate-600">
                                    <Checkbox
                                        checked={form.data.acknowledgement}
                                        onCheckedChange={(checked) =>
                                            form.setData(
                                                'acknowledgement',
                                                checked === true,
                                            )
                                        }
                                        className="mt-1"
                                    />
                                    <span>
                                        I understand this request may result in
                                        permanent deletion of my account and
                                        associated data after verification.
                                    </span>
                                </label>
                                <InputError
                                    message={form.errors.acknowledgement}
                                    className="mt-2"
                                />
                            </div>

                            <Button
                                type="submit"
                                disabled={form.processing}
                                className="h-12 w-full bg-[#0082fb] text-white hover:bg-blue-600"
                            >
                                <Send className="size-4" />
                                {form.processing
                                    ? 'Submitting…'
                                    : 'Submit deletion request'}
                            </Button>
                        </form>
                    </div>
                </div>
            </section>
        </WebsiteLayout>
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
        <div>
            <Label className="mb-2 block font-bold text-slate-700">
                {label}
            </Label>
            {children}
            <InputError message={error} className="mt-2" />
        </div>
    );
}
