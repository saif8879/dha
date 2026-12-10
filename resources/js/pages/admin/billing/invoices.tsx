import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type Invoice = {
    id: number;
    number: string;
    customer_name: string;
    customer_email: string;
    plan_name: string;
    type: string;
    status: string;
    total: string;
    currency: string;
    provider: string;
    issued_at: string;
    paid_at: string | null;
};

type Filters = Record<string, string | undefined>;

export default function AdminBillingInvoices({
    invoices,
    filters,
    plans,
}: {
    invoices: { data: Invoice[] };
    filters: Filters;
    plans: Array<{ id: number; name: string }>;
}) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [provider, setProvider] = useState(filters.provider ?? '');
    const [planId, setPlanId] = useState(filters.plan_id ?? '');
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');

    const apply = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            '/admin/billing/invoices',
            { search, status, provider, plan_id: planId, from, to },
            { preserveState: true },
        );
    };

    return (
        <>
            <Head title="Subscription invoices" />
            <div className="space-y-6 p-4 md:p-6">
                <Heading
                    title="Subscription invoices"
                    description="All user plan activations, renewals, upgrades, and payment statuses."
                />
                <Card>
                    <CardHeader>
                        <CardTitle>Filters</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={apply}
                            className="grid gap-3 md:grid-cols-2 xl:grid-cols-[1fr_160px_160px_160px_150px_150px_auto]"
                        >
                            <Input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Invoice, user, or email"
                            />
                            <select
                                className="h-10 rounded-md border bg-background px-3 text-sm"
                                value={status}
                                onChange={(event) =>
                                    setStatus(event.target.value)
                                }
                            >
                                <option value="">All statuses</option>
                                {[
                                    'pending',
                                    'paid',
                                    'failed',
                                    'cancelled',
                                    'refunded',
                                ].map((value) => (
                                    <option key={value} value={value}>
                                        {value}
                                    </option>
                                ))}
                            </select>
                            <select
                                className="h-10 rounded-md border bg-background px-3 text-sm"
                                value={planId}
                                onChange={(event) =>
                                    setPlanId(event.target.value)
                                }
                            >
                                <option value="">All plans</option>
                                {plans.map((plan) => (
                                    <option key={plan.id} value={plan.id}>
                                        {plan.name}
                                    </option>
                                ))}
                            </select>
                            <Input
                                type="date"
                                value={from}
                                onChange={(event) =>
                                    setFrom(event.target.value)
                                }
                                aria-label="Issued from"
                            />
                            <Input
                                type="date"
                                value={to}
                                onChange={(event) => setTo(event.target.value)}
                                aria-label="Issued to"
                            />
                            <select
                                className="h-10 rounded-md border bg-background px-3 text-sm"
                                value={provider}
                                onChange={(event) =>
                                    setProvider(event.target.value)
                                }
                            >
                                <option value="">All gateways</option>
                                {[
                                    'razorpay',
                                    'cashfree',
                                    'stripe',
                                    'paypal',
                                ].map((value) => (
                                    <option key={value} value={value}>
                                        {value}
                                    </option>
                                ))}
                            </select>
                            <Button>Apply</Button>
                        </form>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="overflow-x-auto p-0">
                        <table className="w-full min-w-[1050px] text-left text-sm">
                            <thead className="border-b bg-muted/40">
                                <tr>
                                    {[
                                        'Invoice',
                                        'User',
                                        'Plan',
                                        'Type',
                                        'Amount',
                                        'Provider',
                                        'Status',
                                        'Issued',
                                        'Paid',
                                    ].map((label) => (
                                        <th key={label} className="px-4 py-3">
                                            {label}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {invoices.data.map((invoice) => (
                                    <tr key={invoice.id} className="border-b">
                                        <td className="px-4 py-4 font-medium">
                                            <Link
                                                href={`/admin/billing/invoices/${invoice.id}`}
                                                className="text-indigo-600 hover:underline"
                                            >
                                                {invoice.number}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-4">
                                            <p>{invoice.customer_name}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {invoice.customer_email}
                                            </p>
                                        </td>
                                        <td className="px-4 py-4">
                                            {invoice.plan_name}
                                        </td>
                                        <td className="px-4 py-4 capitalize">
                                            {invoice.type}
                                        </td>
                                        <td className="px-4 py-4">
                                            {invoice.currency} {invoice.total}
                                        </td>
                                        <td className="px-4 py-4 capitalize">
                                            {invoice.provider}
                                        </td>
                                        <td className="px-4 py-4 capitalize">
                                            {invoice.status}
                                        </td>
                                        <td className="px-4 py-4">
                                            {new Date(
                                                invoice.issued_at,
                                            ).toLocaleDateString()}
                                        </td>
                                        <td className="px-4 py-4">
                                            {invoice.paid_at
                                                ? new Date(
                                                      invoice.paid_at,
                                                  ).toLocaleDateString()
                                                : '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
