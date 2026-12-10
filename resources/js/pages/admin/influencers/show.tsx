import { Link } from '@inertiajs/react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';

type Transaction = {
    id: number;
    type: string;
    amount: string;
    available_balance_after: string;
    reserved_balance_after: string;
    description: string;
    meta?: { purchased_credits?: number; commission_percent?: number };
    created_at: string;
    referral?: { referred_user?: { name: string; email: string } };
    payment?: { target_plan?: { name: string } };
    withdrawal?: { status: string; transfer_reference?: string | null };
};
type Page = {
    data: Transaction[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
type Influencer = {
    referral_code: string;
    status: string;
    approved_at?: string | null;
    user: { name: string; email: string; created_at: string };
    wallet: {
        available_balance: string;
        reserved_balance: string;
        lifetime_earned: string;
    };
    approver?: { name: string } | null;
};
const money = (value: string | number) =>
    new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
    }).format(Number(value));

export default function InfluencerShow({
    influencer,
    referralLink,
    summary,
    transactions,
}: {
    influencer: Influencer;
    referralLink: string;
    summary: { referrals: number; withdrawals: number; paidOut: number };
    transactions: Page;
}) {
    return (
        <>
            <div className="space-y-6 p-4 md:p-6">
                <div>
                    <Link
                        href="/admin/influencers"
                        className="text-sm font-semibold text-indigo-600"
                    >
                        ← Influencers
                    </Link>
                    <h1 className="mt-2 text-3xl font-bold">
                        {influencer.user.name}
                    </h1>
                    <p className="text-slate-600">
                        {influencer.user.email} ·{' '}
                        {influencer.status.toUpperCase()}
                    </p>
                </div>
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                    {[
                        [
                            'Available',
                            money(influencer.wallet.available_balance),
                        ],
                        ['Reserved', money(influencer.wallet.reserved_balance)],
                        [
                            'Lifetime earned',
                            money(influencer.wallet.lifetime_earned),
                        ],
                        ['Referrals', summary.referrals],
                        ['Paid out', money(summary.paidOut)],
                    ].map(([label, value]) => (
                        <Card key={label}>
                            <CardContent className="p-5">
                                <div className="text-sm text-slate-500">
                                    {label}
                                </div>
                                <div className="mt-1 text-2xl font-bold">
                                    {value}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
                <Card>
                    <CardContent className="p-5 text-sm">
                        <div>
                            <b>Referral code:</b> {influencer.referral_code}
                        </div>
                        <div className="mt-1 break-all">
                            <b>Referral link:</b> {referralLink}
                        </div>
                        <div className="mt-1">
                            <b>Withdrawal requests:</b> {summary.withdrawals}
                        </div>
                        {influencer.approver && (
                            <div className="mt-1">
                                <b>Approved by:</b> {influencer.approver.name}
                            </div>
                        )}
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>Commission and wallet history</CardTitle>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b text-xs text-slate-500 uppercase">
                                <tr>
                                    <th className="p-3">Date</th>
                                    <th className="p-3">Activity</th>
                                    <th className="p-3">Customer / plan</th>
                                    <th className="p-3">Credits / rate</th>
                                    <th className="p-3">Amount</th>
                                    <th className="p-3">Balances</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {transactions.data.map((row) => (
                                    <tr key={row.id}>
                                        <td className="p-3 whitespace-nowrap text-slate-500">
                                            {new Date(
                                                row.created_at,
                                            ).toLocaleString()}
                                        </td>
                                        <td className="p-3">
                                            <div className="font-medium">
                                                {row.description}
                                            </div>
                                            <div className="text-xs text-slate-500 uppercase">
                                                {row.type.replaceAll('_', ' ')}
                                                {row.withdrawal
                                                    ? ` · ${row.withdrawal.status}`
                                                    : ''}
                                            </div>
                                        </td>
                                        <td className="p-3">
                                            <div>
                                                {row.referral?.referred_user
                                                    ?.name ?? '—'}
                                            </div>
                                            <div className="text-xs text-slate-500">
                                                {row.payment?.target_plan
                                                    ?.name ??
                                                    row.referral?.referred_user
                                                        ?.email ??
                                                    ''}
                                            </div>
                                        </td>
                                        <td className="p-3">
                                            {row.meta?.purchased_credits?.toLocaleString() ??
                                                '—'}
                                            {row.meta?.commission_percent !==
                                            undefined
                                                ? ` · ${row.meta.commission_percent}%`
                                                : ''}
                                        </td>
                                        <td
                                            className={`p-3 font-bold ${Number(row.amount) >= 0 ? 'text-emerald-600' : 'text-rose-600'}`}
                                        >
                                            {money(row.amount)}
                                        </td>
                                        <td className="p-3 text-xs">
                                            <div>
                                                {money(
                                                    row.available_balance_after,
                                                )}{' '}
                                                available
                                            </div>
                                            <div>
                                                {money(
                                                    row.reserved_balance_after,
                                                )}{' '}
                                                reserved
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {transactions.data.length === 0 && (
                            <p className="py-10 text-center text-slate-500">
                                No wallet activity.
                            </p>
                        )}
                        <div className="mt-4 flex gap-2">
                            {transactions.prev_page_url && (
                                <Link
                                    href={transactions.prev_page_url}
                                    className="rounded-lg border px-3 py-2 text-sm"
                                >
                                    Previous
                                </Link>
                            )}
                            {transactions.next_page_url && (
                                <Link
                                    href={transactions.next_page_url}
                                    className="rounded-lg border px-3 py-2 text-sm"
                                >
                                    Next
                                </Link>
                            )}
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
