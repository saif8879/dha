import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InfluencerLayout from '@/layouts/influencer-layout';
type Profile = { status: 'pending' | 'active' | 'suspended' };
type Withdrawal = {
    id: number;
    amount: string;
    status: string;
    payment_method_type: string;
    transfer_reference?: string | null;
    requested_at: string;
};
type Page = {
    data: Withdrawal[];
    prev_page_url: string | null;
    next_page_url: string | null;
};
const money = (v: string | number) =>
    new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
    }).format(Number(v));
export default function Withdrawals({
    profile,
    wallet,
    withdrawals,
    hasPrimaryMethod,
    minimumWithdrawal,
}: {
    profile: Profile;
    wallet: { available_balance: string; reserved_balance: string };
    withdrawals: Page;
    hasPrimaryMethod: boolean;
    minimumWithdrawal: number;
}) {
    const form = useForm({ amount: '' });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/influencer/withdrawals', { onSuccess: () => form.reset() });
    };

    return (
        <InfluencerLayout title="Withdrawals">
            <div className="space-y-6">
                <div>
                    <h1 className="text-3xl font-bold">Withdrawals</h1>
                    <p className="mt-1 text-slate-600">
                        Request a manual payout from your available wallet
                        balance.
                    </p>
                </div>
                <div className="grid gap-5 lg:grid-cols-[360px_1fr]">
                    <Card>
                        <CardHeader>
                            <CardTitle>Request withdrawal</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="mb-5 grid grid-cols-2 gap-3">
                                <div className="rounded-xl bg-emerald-50 p-3">
                                    <div className="text-xs text-emerald-700">
                                        Available
                                    </div>
                                    <div className="text-xl font-bold text-emerald-800">
                                        {money(wallet.available_balance)}
                                    </div>
                                </div>
                                <div className="rounded-xl bg-amber-50 p-3">
                                    <div className="text-xs text-amber-700">
                                        Reserved
                                    </div>
                                    <div className="text-xl font-bold text-amber-800">
                                        {money(wallet.reserved_balance)}
                                    </div>
                                </div>
                            </div>
                            {!hasPrimaryMethod && (
                                <div className="mb-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">
                                    Add a{' '}
                                    <Link
                                        href="/influencer/payment-settings"
                                        className="font-bold underline"
                                    >
                                        primary payment method
                                    </Link>{' '}
                                    first.
                                </div>
                            )}
                            <form onSubmit={submit} className="space-y-4">
                                <div>
                                    <Label>Amount (₹)</Label>
                                    <Input
                                        type="number"
                                        min={minimumWithdrawal}
                                        max={wallet.available_balance}
                                        step="0.01"
                                        value={form.data.amount}
                                        onChange={(e) =>
                                            form.setData(
                                                'amount',
                                                e.target.value,
                                            )
                                        }
                                        disabled={profile.status !== 'active'}
                                    />
                                    <InputError message={form.errors.amount} />
                                    <p className="mt-1 text-xs text-slate-500">
                                        Minimum {money(minimumWithdrawal)}.
                                        Funds are reserved immediately.
                                    </p>
                                </div>
                                <Button
                                    className="w-full"
                                    disabled={
                                        form.processing ||
                                        profile.status !== 'active' ||
                                        !hasPrimaryMethod
                                    }
                                >
                                    Request withdrawal
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Withdrawal requests</CardTitle>
                        </CardHeader>
                        <CardContent className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b text-xs text-slate-500 uppercase">
                                    <tr>
                                        <th className="p-3">Date</th>
                                        <th className="p-3">Amount</th>
                                        <th className="p-3">Method</th>
                                        <th className="p-3">Status</th>
                                        <th className="p-3">Reference</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {withdrawals.data.map((row) => (
                                        <tr key={row.id}>
                                            <td className="p-3 whitespace-nowrap">
                                                {new Date(
                                                    row.requested_at,
                                                ).toLocaleString()}
                                            </td>
                                            <td className="p-3 font-bold">
                                                {money(row.amount)}
                                            </td>
                                            <td className="p-3 capitalize">
                                                {row.payment_method_type}
                                            </td>
                                            <td className="p-3">
                                                <span className="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold uppercase">
                                                    {row.status}
                                                </span>
                                            </td>
                                            <td className="p-3">
                                                {row.transfer_reference ?? '—'}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                            {withdrawals.data.length === 0 && (
                                <p className="py-10 text-center text-slate-500">
                                    No withdrawal requests yet.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </InfluencerLayout>
    );
}
