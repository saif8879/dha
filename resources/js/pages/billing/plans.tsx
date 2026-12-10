import { Head, Link } from '@inertiajs/react';
import { BriefcaseBusiness, Building2, Check, Clock3, Coins, LockKeyhole, ReceiptText, Users } from 'lucide-react';
import { useState } from 'react';
import TutorialLink from '@/components/tutorial-link';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { apiFetch } from '@/lib/api';
import type { Plan } from '@/types';

type Subscription = {
    id: number;
    plan_id: number;
    level: number;
    price: string;
    currency: string;
    ends_at: string;
    entitlements: Plan['entitlements'];
    plan: Plan;
};

type Invoice = {
    id: number;
    number: string;
    plan_name: string;
    status: string;
    total: string;
    currency: string;
};

type Props = {
    plans: Plan[];
    currentSubscription: Subscription | null;
    creditBalance: number;
    activeGatewayConfigured: boolean;
    recentInvoices: Invoice[];
};

const entitlementLabels: Array<[keyof Plan['entitlements'], string]> = [
    ['auto_reply', 'Automatic WhatsApp replies'],
    ['ai_text_generation', 'AI text and content generation'],
    ['ai_image_generation', 'AI image generation'],
];

export default function BillingPlans({
    plans,
    currentSubscription,
    creditBalance,
    activeGatewayConfigured,
    recentInvoices,
}: Props) {
    const [busyPlan, setBusyPlan] = useState<number | null>(null);
    const [error, setError] = useState('');

    const checkout = async (plan: Plan) => {
        setBusyPlan(plan.id);
        setError('');

        try {
            const quote = await apiFetch<{
                type: string;
                subtotal: string;
                proration_credit: string;
                amount: string;
                currency: string;
            }>('/billing/quote', {
                method: 'POST',
                body: JSON.stringify({ plan_id: plan.id }),
            });

            const confirmed = window.confirm(
                [
                    `${quote.type === 'upgrade' ? 'Upgrade' : quote.type === 'renewal' ? 'Renew' : 'Activate'} ${plan.name}`,
                    `Plan price: ${quote.currency} ${quote.subtotal}`,
                    Number(quote.proration_credit) > 0
                        ? `Unused plan credit: − ${quote.currency} ${quote.proration_credit}`
                        : null,
                    `Pay now: ${quote.currency} ${quote.amount}`,
                ]
                    .filter(Boolean)
                    .join('\n'),
            );

            if (!confirmed) {
                return;
            }

            const result = await apiFetch<{ checkout_url: string | null }>(
                '/billing/checkout',
                {
                    method: 'POST',
                    headers: { 'Idempotency-Key': crypto.randomUUID() },
                    body: JSON.stringify({ plan_id: plan.id }),
                },
            );

            if (result.checkout_url) {
                window.location.assign(result.checkout_url);
            } else {
                window.location.reload();
            }
        } catch (exception) {
            setError(
                exception instanceof Error
                    ? exception.message
                    : 'Checkout could not be started.',
            );
        } finally {
            setBusyPlan(null);
        }
    };

    return (
        <>
            <Head title="Plans & billing" />
            <div className="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 md:p-6">
                <section className="rounded-3xl bg-gradient-to-br from-indigo-600 to-violet-700 p-6 text-white shadow-xl shadow-indigo-500/20">
                    <div className="flex flex-col justify-between gap-5 md:flex-row md:items-center">
                        <div>
                            <p className="text-sm text-indigo-100">
                                Current subscription
                            </p>
                            <div className="mt-1 flex flex-wrap items-baseline gap-3">
                                <h1 className="text-2xl font-semibold">
                                    {currentSubscription?.plan.name ??
                                        'Choose your plan'}
                                </h1>
                                <TutorialLink className="text-indigo-100 hover:text-white dark:text-indigo-100" />
                            </div>
                            <div className="mt-3 flex flex-wrap gap-4 text-sm text-indigo-100">
                                <span className="flex items-center gap-1.5">
                                    <Coins className="h-4 w-4" />
                                    {creditBalance.toLocaleString()} credits
                                </span>
                                {currentSubscription && (
                                    <span className="flex items-center gap-1.5">
                                        <Clock3 className="h-4 w-4" />
                                        Renews/ends{' '}
                                        {new Date(
                                            currentSubscription.ends_at,
                                        ).toLocaleDateString()}
                                    </span>
                                )}
                            </div>
                        </div>
                        <Button asChild variant="secondary">
                            <Link href="/billing/invoices">
                                <ReceiptText className="mr-2 h-4 w-4" />
                                My invoices
                            </Link>
                        </Button>
                    </div>
                </section>

                {error && (
                    <div className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        {error}
                    </div>
                )}

                <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    {plans.map((plan) => {
                        const current =
                            currentSubscription?.plan_id === plan.id;
                        const includedSeats = Math.max(1, plan.whatsapp_session_limit || plan.level || 1);
                        const extraSeatPrice = Math.max(199, Math.round(Number(plan.price || 0) * 0.12));
                        const includedBranches = Math.max(1, Math.min(plan.level || 1, 5));
                        const extraBranchPrice = Math.max(299, Math.round(Number(plan.price || 0) * 0.18));
                        const includedBusinesses = plan.level >= 3 ? 2 : 1;
                        const extraBusinessPrice = Math.max(499, Math.round(Number(plan.price || 0) * 0.25));
                        const upgrade =
                            !currentSubscription ||
                            plan.level > currentSubscription.level ||
                            current;
                        const available =
                            plan.is_active &&
                            upgrade &&
                            (!currentSubscription ||
                                plan.currency === currentSubscription.currency);

                        return (
                            <Card
                                key={plan.id}
                                className={
                                    current
                                        ? 'border-indigo-400 ring-2 ring-indigo-100'
                                        : ''
                                }
                            >
                                <CardHeader>
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <p className="text-xs font-semibold tracking-wide text-indigo-600 uppercase">
                                                Level {plan.level}
                                            </p>
                                            <CardTitle className="mt-1">
                                                {plan.name}
                                            </CardTitle>
                                        </div>
                                        {!plan.is_active && (
                                            <span className="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                                Coming soon
                                            </span>
                                        )}
                                    </div>
                                </CardHeader>
                                <CardContent className="space-y-5">
                                    <div>
                                        <span className="text-3xl font-semibold">
                                            {plan.currency} {plan.price}
                                        </span>
                                        <span className="text-sm text-muted-foreground">
                                            {' '}
                                            / 30 days
                                        </span>
                                        <p className="mt-2 text-sm font-medium text-indigo-600">
                                            {plan.monthly_credits.toLocaleString()}{' '}
                                            credits per cycle
                                        </p>
                                    </div>
                                    <div className="grid gap-2 rounded-2xl border border-slate-200 bg-slate-50/70 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/40">
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="flex items-center gap-2 font-semibold"><Users className="size-4 text-indigo-600" /> Employee seats</span>
                                            <span>{includedSeats} included · extra ₹{extraSeatPrice}/mo</span>
                                        </div>
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="flex items-center gap-2 font-semibold"><Building2 className="size-4 text-cyan-600" /> Branches</span>
                                            <span>{includedBranches} included · extra ₹{extraBranchPrice}/mo</span>
                                        </div>
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="flex items-center gap-2 font-semibold"><BriefcaseBusiness className="size-4 text-amber-600" /> Businesses</span>
                                            <span>{includedBusinesses} included · extra ₹{extraBusinessPrice}/mo</span>
                                        </div>
                                    </div>
                                    <div className="space-y-2">
                                        {entitlementLabels.map(
                                            ([key, label]) => (
                                                <div
                                                    key={key}
                                                    className="flex items-center gap-2 text-sm"
                                                >
                                                    {plan.entitlements?.[
                                                        key
                                                    ] ? (
                                                        <Check className="h-4 w-4 text-emerald-600" />
                                                    ) : (
                                                        <LockKeyhole className="h-4 w-4 text-slate-400" />
                                                    )}
                                                    {label}
                                                </div>
                                            ),
                                        )}
                                        {(plan.features ?? []).map(
                                            (feature) => (
                                                <div
                                                    key={feature}
                                                    className="flex items-center gap-2 text-sm"
                                                >
                                                    <Check className="h-4 w-4 text-emerald-600" />
                                                    {feature}
                                                </div>
                                            ),
                                        )}
                                    </div>
                                    <Button
                                        className="w-full"
                                        variant={
                                            current ? 'outline' : 'default'
                                        }
                                        disabled={
                                            !available ||
                                            !activeGatewayConfigured ||
                                            busyPlan === plan.id
                                        }
                                        onClick={() => checkout(plan)}
                                    >
                                        {!plan.is_active
                                            ? 'Coming soon'
                                            : current
                                              ? 'Renew plan'
                                              : currentSubscription
                                                ? 'Upgrade plan'
                                                : 'Activate plan'}
                                    </Button>
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>

                {recentInvoices.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Recent invoices</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {recentInvoices.map((invoice) => (
                                <Link
                                    key={invoice.id}
                                    href={`/billing/invoices/${invoice.id}`}
                                    className="flex items-center justify-between rounded-xl border p-3 text-sm hover:bg-muted/40"
                                >
                                    <span>
                                        {invoice.number} · {invoice.plan_name}
                                    </span>
                                    <span className="font-medium capitalize">
                                        {invoice.status} · {invoice.currency}{' '}
                                        {invoice.total}
                                    </span>
                                </Link>
                            ))}
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}
