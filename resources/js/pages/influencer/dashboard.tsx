import { Link } from '@inertiajs/react';
import {
    Check,
    Copy,
    IndianRupee,
    Share2,
    Users,
    WalletCards,
} from 'lucide-react';
import { useState } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import InfluencerLayout from '@/layouts/influencer-layout';

type Profile = {
    referral_code: string;
    status: 'pending' | 'active' | 'suspended';
};
type Transaction = {
    id: number;
    type: string;
    amount: string;
    description: string;
    created_at: string;
};
const money = (value: string | number) =>
    new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
    }).format(Number(value));

export default function Dashboard({
    profile,
    wallet,
    totalReferrals,
    referralLink,
    recentActivity,
    minimumWithdrawal,
}: {
    profile: Profile;
    wallet: {
        available_balance: string;
        reserved_balance: string;
        lifetime_earned: string;
    };
    totalReferrals: number;
    referralLink: string;
    recentActivity: Transaction[];
    minimumWithdrawal: number;
}) {
    const [copied, setCopied] = useState(false);
    const copy = async () => {
        await navigator.clipboard.writeText(referralLink);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 1600);
    };

    return (
        <InfluencerLayout title="Influencer dashboard">
            <div className="space-y-6">
                <div>
                    <h1 className="text-3xl font-bold">Influencer dashboard</h1>
                    <p className="mt-1 text-slate-600">
                        Your referrals, earnings, and payout activity.
                    </p>
                </div>
                {profile.status !== 'active' && (
                    <div
                        className={`rounded-2xl border p-5 ${profile.status === 'pending' ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-rose-200 bg-rose-50 text-rose-900'}`}
                    >
                        <div className="font-bold">
                            Account {profile.status}
                        </div>
                        <p className="mt-1 text-sm">
                            {profile.status === 'pending'
                                ? 'An administrator must approve your account before your referral link and wallet actions become active.'
                                : 'Your referral link and wallet actions are disabled. Contact support for help.'}
                        </p>
                    </div>
                )}
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <Metric
                        icon={IndianRupee}
                        label="Available"
                        value={money(wallet.available_balance)}
                    />
                    <Metric
                        icon={WalletCards}
                        label="Reserved"
                        value={money(wallet.reserved_balance)}
                    />
                    <Metric
                        icon={IndianRupee}
                        label="Lifetime earned"
                        value={money(wallet.lifetime_earned)}
                    />
                    <Metric
                        icon={Users}
                        label="Referred users"
                        value={String(totalReferrals)}
                    />
                </div>
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Share2 className="h-5 w-5" />
                            Referral link
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="flex flex-col gap-3 sm:flex-row">
                            <input
                                readOnly
                                value={
                                    profile.status === 'active'
                                        ? referralLink
                                        : 'Available after approval'
                                }
                                className="min-w-0 flex-1 rounded-xl border bg-slate-50 px-4 py-3 text-sm"
                            />
                            <button
                                onClick={copy}
                                disabled={profile.status !== 'active'}
                                className="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white disabled:opacity-50"
                            >
                                {copied ? (
                                    <Check className="h-4 w-4" />
                                ) : (
                                    <Copy className="h-4 w-4" />
                                )}
                                {copied ? 'Copied' : 'Copy link'}
                            </button>
                        </div>
                        <p className="mt-3 text-xs text-slate-500">
                            Code: {profile.referral_code} · Minimum withdrawal:{' '}
                            {money(minimumWithdrawal)}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader className="flex-row items-center justify-between">
                        <CardTitle>Recent activity</CardTitle>
                        <Link
                            href="/influencer/history"
                            className="text-sm font-semibold text-indigo-600"
                        >
                            View all
                        </Link>
                    </CardHeader>
                    <CardContent>
                        <div className="divide-y">
                            {recentActivity.map((item) => (
                                <div
                                    key={item.id}
                                    className="flex items-center justify-between gap-4 py-3"
                                >
                                    <div>
                                        <div className="font-medium">
                                            {item.description}
                                        </div>
                                        <div className="text-xs text-slate-500">
                                            {new Date(
                                                item.created_at,
                                            ).toLocaleString()}
                                        </div>
                                    </div>
                                    <div
                                        className={`font-bold ${Number(item.amount) >= 0 ? 'text-emerald-600' : 'text-rose-600'}`}
                                    >
                                        {Number(item.amount) > 0 ? '+' : ''}
                                        {money(item.amount)}
                                    </div>
                                </div>
                            ))}
                            {recentActivity.length === 0 && (
                                <p className="py-8 text-center text-sm text-slate-500">
                                    No activity yet.
                                </p>
                            )}
                        </div>
                    </CardContent>
                </Card>
            </div>
        </InfluencerLayout>
    );
}

function Metric({
    icon: Icon,
    label,
    value,
}: {
    icon: typeof IndianRupee;
    label: string;
    value: string;
}) {
    return (
        <Card>
            <CardContent className="flex items-center gap-4 p-5">
                <span className="rounded-xl bg-indigo-50 p-3 text-indigo-600">
                    <Icon className="h-6 w-6" />
                </span>
                <div>
                    <div className="text-sm text-slate-500">{label}</div>
                    <div className="text-2xl font-bold">{value}</div>
                </div>
            </CardContent>
        </Card>
    );
}
