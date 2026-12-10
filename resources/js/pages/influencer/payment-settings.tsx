import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InfluencerLayout from '@/layouts/influencer-layout';
type Profile = { status: 'pending' | 'active' | 'suspended' };
type Method = {
    id: number;
    type: 'bank' | 'paytm';
    label: string;
    masked_destination: string;
    is_primary: boolean;
};
export default function PaymentSettings({
    profile,
    methods,
}: {
    profile: Profile;
    methods: Method[];
}) {
    const form = useForm({
        type: 'bank',
        label: '',
        account_holder_name: '',
        bank_name: '',
        account_number: '',
        ifsc: '',
        branch: '',
        paytm_id: '',
        is_primary: methods.length === 0,
    });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/influencer/payment-settings', {
            onSuccess: () =>
                form.reset(
                    'label',
                    'account_holder_name',
                    'bank_name',
                    'account_number',
                    'ifsc',
                    'branch',
                    'paytm_id',
                ),
        });
    };

    return (
        <InfluencerLayout title="Payment settings">
            <div className="space-y-6">
                <div>
                    <h1 className="text-3xl font-bold">Payment settings</h1>
                    <p className="mt-1 text-slate-600">
                        Bank and Paytm details are encrypted. Only masked
                        destinations appear in your portal.
                    </p>
                </div>
                <div className="grid gap-5 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Add payment method</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="space-y-4">
                                <div>
                                    <Label>Method</Label>
                                    <select
                                        className="mt-1 h-10 w-full rounded-md border bg-white px-3"
                                        value={form.data.type}
                                        onChange={(e) =>
                                            form.setData('type', e.target.value)
                                        }
                                        disabled={profile.status !== 'active'}
                                    >
                                        <option value="bank">
                                            Bank account
                                        </option>
                                        <option value="paytm">Paytm</option>
                                    </select>
                                </div>
                                <div>
                                    <Label>Label</Label>
                                    <Input
                                        value={form.data.label}
                                        onChange={(e) =>
                                            form.setData(
                                                'label',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Primary account"
                                        required
                                    />
                                    <InputError message={form.errors.label} />
                                </div>
                                {form.data.type === 'bank' ? (
                                    <>
                                        <Field
                                            label="Account holder"
                                            value={
                                                form.data.account_holder_name
                                            }
                                            set={(v) =>
                                                form.setData(
                                                    'account_holder_name',
                                                    v,
                                                )
                                            }
                                            error={
                                                form.errors.account_holder_name
                                            }
                                        />
                                        <Field
                                            label="Bank name"
                                            value={form.data.bank_name}
                                            set={(v) =>
                                                form.setData('bank_name', v)
                                            }
                                            error={form.errors.bank_name}
                                        />
                                        <Field
                                            label="Account number"
                                            value={form.data.account_number}
                                            set={(v) =>
                                                form.setData(
                                                    'account_number',
                                                    v,
                                                )
                                            }
                                            error={form.errors.account_number}
                                        />
                                        <Field
                                            label="IFSC"
                                            value={form.data.ifsc}
                                            set={(v) =>
                                                form.setData(
                                                    'ifsc',
                                                    v.toUpperCase(),
                                                )
                                            }
                                            error={form.errors.ifsc}
                                        />
                                        <Field
                                            label="Branch (optional)"
                                            value={form.data.branch}
                                            set={(v) =>
                                                form.setData('branch', v)
                                            }
                                        />
                                    </>
                                ) : (
                                    <Field
                                        label="Paytm mobile number or ID"
                                        value={form.data.paytm_id}
                                        set={(v) => form.setData('paytm_id', v)}
                                        error={form.errors.paytm_id}
                                    />
                                )}
                                <label className="flex items-center gap-2 text-sm">
                                    <Checkbox
                                        checked={form.data.is_primary}
                                        onCheckedChange={(v) =>
                                            form.setData(
                                                'is_primary',
                                                Boolean(v),
                                            )
                                        }
                                    />
                                    Make this my primary method
                                </label>
                                <Button
                                    className="w-full"
                                    disabled={
                                        form.processing ||
                                        profile.status !== 'active'
                                    }
                                >
                                    Save payment method
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Saved methods</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {methods.map((method) => (
                                <div
                                    key={method.id}
                                    className="flex items-center justify-between gap-3 rounded-xl border p-4"
                                >
                                    <div>
                                        <div className="flex items-center gap-2 font-bold">
                                            {method.label}
                                            {method.is_primary && (
                                                <span className="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] text-emerald-700 uppercase">
                                                    Primary
                                                </span>
                                            )}
                                        </div>
                                        <div className="mt-1 text-sm text-slate-500">
                                            {method.masked_destination}
                                        </div>
                                    </div>
                                    <div className="flex gap-2">
                                        {!method.is_primary && (
                                            <button
                                                onClick={() =>
                                                    router.patch(
                                                        `/influencer/payment-settings/${method.id}/primary`,
                                                    )
                                                }
                                                className="rounded-lg border px-3 py-2 text-xs font-semibold"
                                            >
                                                Make primary
                                            </button>
                                        )}
                                        <button
                                            onClick={() =>
                                                router.delete(
                                                    `/influencer/payment-settings/${method.id}`,
                                                )
                                            }
                                            className="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-600"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </div>
                            ))}
                            {methods.length === 0 && (
                                <p className="py-8 text-center text-sm text-slate-500">
                                    No payment methods saved.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </InfluencerLayout>
    );
}
function Field({
    label,
    value,
    set,
    error,
}: {
    label: string;
    value: string;
    set: (value: string) => void;
    error?: string;
}) {
    return (
        <div>
            <Label>{label}</Label>
            <Input
                value={value}
                onChange={(e) => set(e.target.value)}
                required={!label.includes('optional')}
            />
            <InputError message={error} />
        </div>
    );
}
