import { Link } from '@inertiajs/react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import InfluencerLayout from '@/layouts/influencer-layout';
type Row = {
    id: number;
    type: string;
    amount: string;
    created_at: string;
    meta: { purchased_credits?: number; commission_percent?: number };
    referral?: { referred_user?: { name: string } };
    payment?: { target_plan?: { name: string }; paid_at?: string };
};
type Page = {
    data: Row[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
const money = (v: string) =>
    new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
    }).format(Number(v));
export default function Referrals({ transactions }: { transactions: Page }) {
    return (
        <InfluencerLayout title="Referrals">
            <div className="space-y-6">
                <div>
                    <h1 className="text-3xl font-bold">Referral earnings</h1>
                    <p className="mt-1 text-slate-600">
                        Only purchase and commission information is shown;
                        customer activity remains private.
                    </p>
                </div>
                <Card>
                    <CardHeader>
                        <CardTitle>Purchases and commissions</CardTitle>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b text-xs text-slate-500 uppercase">
                                <tr>
                                    <th className="p-3">Customer</th>
                                    <th className="p-3">Plan</th>
                                    <th className="p-3">Credits</th>
                                    <th className="p-3">Rate</th>
                                    <th className="p-3">Commission</th>
                                    <th className="p-3">Date</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {transactions.data.map((row) => (
                                    <tr key={row.id}>
                                        <td className="p-3 font-medium">
                                            {row.referral?.referred_user
                                                ?.name ?? 'Referred customer'}
                                        </td>
                                        <td className="p-3">
                                            {row.payment?.target_plan?.name ??
                                                'Plan purchase'}
                                        </td>
                                        <td className="p-3">
                                            {row.meta.purchased_credits?.toLocaleString() ??
                                                '—'}
                                        </td>
                                        <td className="p-3">
                                            {row.meta.commission_percent ?? '—'}
                                            %
                                        </td>
                                        <td
                                            className={`p-3 font-bold ${row.type === 'commission_reversal' ? 'text-rose-600' : 'text-emerald-600'}`}
                                        >
                                            {money(row.amount)}
                                        </td>
                                        <td className="p-3 whitespace-nowrap text-slate-500">
                                            {new Date(
                                                row.created_at,
                                            ).toLocaleString()}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {transactions.data.length === 0 && (
                            <p className="py-10 text-center text-slate-500">
                                No referred purchases yet.
                            </p>
                        )}
                        <div className="mt-4 flex gap-2">
                            {transactions.prev_page_url && (
                                <Link
                                    className="rounded-lg border px-3 py-2"
                                    href={transactions.prev_page_url}
                                >
                                    Previous
                                </Link>
                            )}
                            {transactions.next_page_url && (
                                <Link
                                    className="rounded-lg border px-3 py-2"
                                    href={transactions.next_page_url}
                                >
                                    Next
                                </Link>
                            )}
                        </div>
                    </CardContent>
                </Card>
            </div>
        </InfluencerLayout>
    );
}
