import { Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
type Influencer = {
    id: number;
    referral_code: string;
    status: string;
    referrals_count: number;
    withdrawals_count: number;
    user: { name: string; email: string; created_at: string };
    wallet: {
        available_balance: string;
        reserved_balance: string;
        lifetime_earned: string;
    };
};
type Page = {
    data: Influencer[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
const money = (v: string | number) =>
    new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
    }).format(Number(v));
export default function AdminInfluencers({
    influencers,
    filters,
    summary,
}: {
    influencers: Page;
    filters: { search?: string; status?: string };
    summary: {
        total: number;
        pending: number;
        active: number;
        walletLiability: number;
    };
}) {
    const create = useForm({ name: '', email: '' });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        create.post('/admin/influencers', { onSuccess: () => create.reset() });
    };
    const filter = useForm({
        search: filters.search ?? '',
        status: filters.status ?? '',
    });

    return (
        <>
            <div className="space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-3xl font-bold">Influencers</h1>
                        <p className="text-slate-600">
                            Approve accounts, review referral performance, and
                            control access.
                        </p>
                    </div>
                    <Link
                        href="/admin/influencer-withdrawals"
                        className="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white"
                    >
                        Manage withdrawals
                    </Link>
                </div>
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {[
                        ['Total', summary.total],
                        ['Pending', summary.pending],
                        ['Active', summary.active],
                        ['Available liability', money(summary.walletLiability)],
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
                <div className="grid gap-5 xl:grid-cols-[330px_1fr]">
                    <Card>
                        <CardHeader>
                            <CardTitle>Create influencer</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="space-y-4">
                                <div>
                                    <Label>Name</Label>
                                    <Input
                                        value={create.data.name}
                                        onChange={(e) =>
                                            create.setData(
                                                'name',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <InputError message={create.errors.name} />
                                </div>
                                <div>
                                    <Label>Email</Label>
                                    <Input
                                        type="email"
                                        value={create.data.email}
                                        onChange={(e) =>
                                            create.setData(
                                                'email',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <InputError message={create.errors.email} />
                                </div>
                                <p className="text-xs text-slate-500">
                                    The account is activated immediately and can
                                    sign in using an email OTP.
                                </p>
                                <Button
                                    disabled={create.processing}
                                    className="w-full"
                                >
                                    Create influencer
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Influencer accounts</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    router.get(
                                        '/admin/influencers',
                                        filter.data,
                                        { preserveState: true },
                                    );
                                }}
                                className="mb-4 flex flex-wrap gap-2"
                            >
                                <Input
                                    className="max-w-xs"
                                    placeholder="Search name or email"
                                    value={filter.data.search}
                                    onChange={(e) =>
                                        filter.setData('search', e.target.value)
                                    }
                                />
                                <select
                                    className="rounded-md border bg-white px-3"
                                    value={filter.data.status}
                                    onChange={(e) =>
                                        filter.setData('status', e.target.value)
                                    }
                                >
                                    <option value="">All statuses</option>
                                    <option value="pending">Pending</option>
                                    <option value="active">Active</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                                <Button variant="outline">Filter</Button>
                            </form>
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b text-xs text-slate-500 uppercase">
                                        <tr>
                                            <th className="p-3">Influencer</th>
                                            <th className="p-3">Status</th>
                                            <th className="p-3">Referrals</th>
                                            <th className="p-3">Wallet</th>
                                            <th className="p-3">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {influencers.data.map((row) => (
                                            <tr key={row.id}>
                                                <td className="p-3">
                                                    <div className="font-bold">
                                                        {row.user.name}
                                                    </div>
                                                    <div className="text-xs text-slate-500">
                                                        {row.user.email} ·{' '}
                                                        {row.referral_code}
                                                    </div>
                                                </td>
                                                <td className="p-3 uppercase">
                                                    {row.status}
                                                </td>
                                                <td className="p-3">
                                                    {row.referrals_count}
                                                </td>
                                                <td className="p-3">
                                                    <div>
                                                        {money(
                                                            row.wallet
                                                                .available_balance,
                                                        )}{' '}
                                                        available
                                                    </div>
                                                    <div className="text-xs text-slate-500">
                                                        {money(
                                                            row.wallet
                                                                .lifetime_earned,
                                                        )}{' '}
                                                        lifetime
                                                    </div>
                                                </td>
                                                <td className="p-3">
                                                    <div className="flex gap-2">
                                                        <Link
                                                            href={`/admin/influencers/${row.id}`}
                                                            className="rounded-lg border px-3 py-2 text-xs font-bold"
                                                        >
                                                            View
                                                        </Link>
                                                        {row.status !==
                                                        'active' ? (
                                                            <button
                                                                onClick={() =>
                                                                    router.patch(
                                                                        `/admin/influencers/${row.id}/status`,
                                                                        {
                                                                            status: 'active',
                                                                        },
                                                                    )
                                                                }
                                                                className="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white"
                                                            >
                                                                Activate
                                                            </button>
                                                        ) : (
                                                            <button
                                                                onClick={() =>
                                                                    router.patch(
                                                                        `/admin/influencers/${row.id}/status`,
                                                                        {
                                                                            status: 'suspended',
                                                                        },
                                                                    )
                                                                }
                                                                className="rounded-lg bg-rose-600 px-3 py-2 text-xs font-bold text-white"
                                                            >
                                                                Suspend
                                                            </button>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            {influencers.data.length === 0 && (
                                <p className="py-8 text-center text-slate-500">
                                    No influencers found.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
