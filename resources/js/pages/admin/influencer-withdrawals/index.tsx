import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
type Withdrawal = {
    id: number;
    amount: string;
    status: string;
    payment_method_type: string;
    payout_snapshot: {
        label: string;
        masked_destination: string;
        details: Record<string, string>;
    };
    requested_at: string;
    transfer_reference?: string;
    admin_note?: string;
    influencer: { user: { name: string; email: string } };
    reviewer?: { name: string };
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
export default function AdminWithdrawals({
    withdrawals,
    filters,
    summary,
}: {
    withdrawals: Page;
    filters: { status?: string };
    summary: { pending: number; paid: number };
}) {
    const [notes, setNotes] = useState<Record<number, string>>({});
    const [refs, setRefs] = useState<Record<number, string>>({});
    const update = (row: Withdrawal, status: string) =>
        router.patch(`/admin/influencer-withdrawals/${row.id}`, {
            status,
            admin_note: notes[row.id] ?? '',
            transfer_reference: refs[row.id] ?? '',
        });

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
                        Influencer withdrawals
                    </h1>
                    <p className="text-slate-600">
                        Review payout destinations and record manual transfers.
                    </p>
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Card>
                        <CardContent className="p-5">
                            <div className="text-sm text-slate-500">
                                Pending / approved
                            </div>
                            <div className="text-2xl font-bold">
                                {money(summary.pending)}
                            </div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="p-5">
                            <div className="text-sm text-slate-500">
                                Paid lifetime
                            </div>
                            <div className="text-2xl font-bold">
                                {money(summary.paid)}
                            </div>
                        </CardContent>
                    </Card>
                </div>
                <Card>
                    <CardHeader className="flex-row items-center justify-between">
                        <CardTitle>Requests</CardTitle>
                        <select
                            className="rounded-lg border bg-white px-3 py-2 text-sm"
                            value={filters.status ?? ''}
                            onChange={(e) =>
                                router.get(
                                    '/admin/influencer-withdrawals',
                                    { status: e.target.value },
                                    { preserveState: true },
                                )
                            }
                        >
                            <option value="">All statuses</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="paid">Paid</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {withdrawals.data.map((row) => (
                            <div
                                key={row.id}
                                className="rounded-2xl border p-5"
                            >
                                <div className="flex flex-wrap justify-between gap-3">
                                    <div>
                                        <div className="text-lg font-bold">
                                            {row.influencer.user.name} ·{' '}
                                            {money(row.amount)}
                                        </div>
                                        <div className="text-sm text-slate-500">
                                            {row.influencer.user.email} ·{' '}
                                            {new Date(
                                                row.requested_at,
                                            ).toLocaleString()}
                                        </div>
                                    </div>
                                    <span className="h-fit rounded-full bg-slate-100 px-3 py-1 text-xs font-bold uppercase">
                                        {row.status}
                                    </span>
                                </div>
                                <div className="mt-4 rounded-xl bg-slate-50 p-4 text-sm">
                                    <div className="font-bold">
                                        {row.payout_snapshot.label} —{' '}
                                        {row.payout_snapshot.masked_destination}
                                    </div>
                                    {Object.entries(
                                        row.payout_snapshot.details,
                                    ).map(
                                        ([key, value]) =>
                                            value && (
                                                <div key={key} className="mt-1">
                                                    <span className="text-slate-500">
                                                        {key.replaceAll(
                                                            '_',
                                                            ' ',
                                                        )}
                                                        :
                                                    </span>{' '}
                                                    {value}
                                                </div>
                                            ),
                                    )}
                                </div>
                                {['pending', 'approved'].includes(
                                    row.status,
                                ) && (
                                    <div className="mt-4 grid gap-3 md:grid-cols-2">
                                        <Input
                                            placeholder="Admin note (required for rejection)"
                                            value={notes[row.id] ?? ''}
                                            onChange={(e) =>
                                                setNotes({
                                                    ...notes,
                                                    [row.id]: e.target.value,
                                                })
                                            }
                                        />
                                        <Input
                                            placeholder="Transfer reference (required when paid)"
                                            value={refs[row.id] ?? ''}
                                            onChange={(e) =>
                                                setRefs({
                                                    ...refs,
                                                    [row.id]: e.target.value,
                                                })
                                            }
                                        />
                                        <div className="flex gap-2 md:col-span-2">
                                            {row.status === 'pending' && (
                                                <Button
                                                    onClick={() =>
                                                        update(row, 'approved')
                                                    }
                                                >
                                                    Approve
                                                </Button>
                                            )}
                                            {row.status === 'approved' && (
                                                <Button
                                                    onClick={() =>
                                                        update(row, 'paid')
                                                    }
                                                >
                                                    Mark paid
                                                </Button>
                                            )}
                                            <Button
                                                variant="destructive"
                                                onClick={() =>
                                                    update(row, 'rejected')
                                                }
                                            >
                                                Reject
                                            </Button>
                                        </div>
                                    </div>
                                )}
                                {row.transfer_reference && (
                                    <div className="mt-3 text-sm">
                                        <b>Transfer reference:</b>{' '}
                                        {row.transfer_reference}
                                    </div>
                                )}
                            </div>
                        ))}
                        {withdrawals.data.length === 0 && (
                            <p className="py-10 text-center text-slate-500">
                                No withdrawal requests found.
                            </p>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
