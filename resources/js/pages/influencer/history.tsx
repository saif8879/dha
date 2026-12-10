import { Link } from '@inertiajs/react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import InfluencerLayout from '@/layouts/influencer-layout';

type Row = {
    id: number;
    type: string;
    amount: string;
    available_balance_after: string;
    reserved_balance_after: string;
    description: string;
    created_at: string;
    withdrawal?: { status: string; transfer_reference?: string } | null;
};
type Page = {
    data: Row[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
const money = (value: string | number) =>
    new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
    }).format(Number(value));
export default function History({ transactions }: { transactions: Page }) {
    return (
        <InfluencerLayout title="Wallet history">
            <div className="space-y-6">
                <div>
                    <h1 className="text-3xl font-bold">Wallet history</h1>
                    <p className="mt-1 text-slate-600">
                        An immutable record of commissions, reversals, and
                        withdrawals.
                    </p>
                </div>
                <Card>
                    <CardHeader>
                        <CardTitle>All activity</CardTitle>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b text-xs text-slate-500 uppercase">
                                <tr>
                                    <th className="p-3">Date</th>
                                    <th className="p-3">Activity</th>
                                    <th className="p-3">Amount</th>
                                    <th className="p-3">Available</th>
                                    <th className="p-3">Reserved</th>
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
                                        <td
                                            className={`p-3 font-bold ${Number(row.amount) >= 0 ? 'text-emerald-600' : 'text-rose-600'}`}
                                        >
                                            {Number(row.amount) > 0 ? '+' : ''}
                                            {money(row.amount)}
                                        </td>
                                        <td className="p-3">
                                            {money(row.available_balance_after)}
                                        </td>
                                        <td className="p-3">
                                            {money(row.reserved_balance_after)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {transactions.data.length === 0 && (
                            <p className="py-10 text-center text-slate-500">
                                No wallet activity yet.
                            </p>
                        )}
                        <Pagination page={transactions} />
                    </CardContent>
                </Card>
            </div>
        </InfluencerLayout>
    );
}
function Pagination({ page }: { page: Page }) {
    return page.last_page <= 1 ? null : (
        <div className="mt-4 flex justify-between border-t pt-4 text-sm">
            <span>
                Page {page.current_page} of {page.last_page}
            </span>
            <div className="flex gap-2">
                {page.prev_page_url && (
                    <Link
                        className="rounded-lg border px-3 py-2"
                        href={page.prev_page_url}
                    >
                        Previous
                    </Link>
                )}
                {page.next_page_url && (
                    <Link
                        className="rounded-lg border px-3 py-2"
                        href={page.next_page_url}
                    >
                        Next
                    </Link>
                )}
            </div>
        </div>
    );
}
