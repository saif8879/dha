import { Head } from '@inertiajs/react';
import TutorialLink from '@/components/tutorial-link';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type Invoice = {
    number: string;
    customer_name: string;
    customer_email: string;
    plan_name: string;
    type: string;
    status: string;
    period_starts_on: string;
    period_ends_on: string;
    line_items: Array<{ description: string; amount: number }>;
    subtotal: string;
    proration_credit: string;
    total: string;
    currency: string;
    provider: string;
    external_payment_id: string | null;
    issued_at: string;
    paid_at: string | null;
};

export default function SubscriptionInvoiceView({
    invoice,
}: {
    invoice: Invoice;
    adminView?: boolean;
}) {
    return (
        <>
            <Head title={invoice.number} />
            <div className="mx-auto w-full max-w-4xl p-4 md:p-8">
                <div className="mb-4 flex justify-end print:hidden">
                    <Button onClick={() => window.print()}>
                        Print / Save PDF
                    </Button>
                </div>
                <Card className="print:border-0 print:shadow-none">
                    <CardContent className="space-y-8 p-6 md:p-10">
                        <div className="flex flex-col justify-between gap-6 border-b pb-6 sm:flex-row">
                            <div>
                                <p className="text-sm font-semibold tracking-wider text-indigo-600 uppercase">
                                    Subscription invoice
                                </p>
                                <div className="mt-2 flex flex-wrap items-baseline gap-3">
                                    <h1 className="text-2xl font-semibold">
                                        {invoice.number}
                                    </h1>
                                    <TutorialLink />
                                </div>
                                <p className="mt-1 text-sm text-muted-foreground capitalize">
                                    {invoice.status}
                                </p>
                            </div>
                            <div className="text-sm sm:text-right">
                                <p className="font-semibold">
                                    {invoice.customer_name}
                                </p>
                                <p className="text-muted-foreground">
                                    {invoice.customer_email}
                                </p>
                                <p className="mt-2">
                                    Issued{' '}
                                    {new Date(
                                        invoice.issued_at,
                                    ).toLocaleDateString()}
                                </p>
                            </div>
                        </div>
                        <div className="grid gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <p className="text-muted-foreground">Plan</p>
                                <p className="font-semibold">
                                    {invoice.plan_name} ·{' '}
                                    <span className="capitalize">
                                        {invoice.type}
                                    </span>
                                </p>
                            </div>
                            <div className="sm:text-right">
                                <p className="text-muted-foreground">
                                    Billing period
                                </p>
                                <p className="font-semibold">
                                    {invoice.period_starts_on} –{' '}
                                    {invoice.period_ends_on}
                                </p>
                            </div>
                        </div>
                        <div className="overflow-hidden rounded-xl border">
                            {invoice.line_items.map((item) => (
                                <div
                                    key={item.description}
                                    className="flex justify-between border-b px-4 py-3 text-sm last:border-b-0"
                                >
                                    <span>{item.description}</span>
                                    <span className="font-medium">
                                        {invoice.currency}{' '}
                                        {Number(item.amount).toFixed(2)}
                                    </span>
                                </div>
                            ))}
                        </div>
                        <div className="ml-auto max-w-sm space-y-2 text-sm">
                            <div className="flex justify-between">
                                <span>Subtotal</span>
                                <span>
                                    {invoice.currency} {invoice.subtotal}
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span>Proration credit</span>
                                <span>
                                    − {invoice.currency}{' '}
                                    {invoice.proration_credit}
                                </span>
                            </div>
                            <div className="flex justify-between border-t pt-3 text-lg font-semibold">
                                <span>Total</span>
                                <span>
                                    {invoice.currency} {invoice.total}
                                </span>
                            </div>
                        </div>
                        <div className="border-t pt-5 text-xs text-muted-foreground">
                            <p className="capitalize">
                                Gateway: {invoice.provider}
                            </p>
                            {invoice.external_payment_id && (
                                <p>
                                    Payment reference:{' '}
                                    {invoice.external_payment_id}
                                </p>
                            )}
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
