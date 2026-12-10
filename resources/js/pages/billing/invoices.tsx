import { Head, Link } from '@inertiajs/react';
import TutorialLink from '@/components/tutorial-link';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Invoice = {
    id: number;
    number: string;
    plan_name: string;
    type: string;
    status: string;
    total: string;
    currency: string;
    provider: string;
    issued_at: string;
    paid_at: string | null;
};

export default function BillingInvoices({
    invoices,
}: {
    invoices: { data: Invoice[] };
}) {
    return (
        <>
            <Head title="My invoices" />
            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <div className="flex flex-wrap items-baseline gap-3">
                            <h1 className="text-2xl font-semibold">
                                My invoices
                            </h1>
                            <TutorialLink />
                        </div>
                        <p className="text-sm text-muted-foreground">
                            Your plan activations, renewals, and upgrades.
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href="/billing/plans">Plans & billing</Link>
                    </Button>
                </div>
                <Card>
                    <CardHeader>
                        <CardTitle>Invoice history</CardTitle>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full min-w-[760px] text-left text-sm">
                            <thead className="border-b text-muted-foreground">
                                <tr>
                                    {[
                                        'Invoice',
                                        'Plan',
                                        'Type',
                                        'Amount',
                                        'Provider',
                                        'Status',
                                        'Issued',
                                    ].map((label) => (
                                        <th key={label} className="px-3 py-3">
                                            {label}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {invoices.data.map((invoice) => (
                                    <tr key={invoice.id} className="border-b">
                                        <td className="px-3 py-4 font-medium">
                                            <Link
                                                className="text-indigo-600 hover:underline"
                                                href={`/billing/invoices/${invoice.id}`}
                                            >
                                                {invoice.number}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-4">
                                            {invoice.plan_name}
                                        </td>
                                        <td className="px-3 py-4 capitalize">
                                            {invoice.type}
                                        </td>
                                        <td className="px-3 py-4">
                                            {invoice.currency} {invoice.total}
                                        </td>
                                        <td className="px-3 py-4 capitalize">
                                            {invoice.provider}
                                        </td>
                                        <td className="px-3 py-4">
                                            <Status status={invoice.status} />
                                        </td>
                                        <td className="px-3 py-4">
                                            {new Date(
                                                invoice.issued_at,
                                            ).toLocaleDateString()}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {invoices.data.length === 0 && (
                            <p className="py-10 text-center text-sm text-muted-foreground">
                                No subscription invoices yet.
                            </p>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function Status({ status }: { status: string }) {
    const colors: Record<string, string> = {
        paid: 'bg-emerald-100 text-emerald-700',
        pending: 'bg-amber-100 text-amber-700',
        failed: 'bg-red-100 text-red-700',
        cancelled: 'bg-slate-100 text-slate-700',
        refunded: 'bg-blue-100 text-blue-700',
    };

    return (
        <span
            className={`rounded-full px-2.5 py-1 text-xs font-semibold capitalize ${colors[status] ?? colors.pending}`}
        >
            {status}
        </span>
    );
}
