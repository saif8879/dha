import { Head } from '@inertiajs/react';
import { Card, CardContent } from '@/components/ui/card';
import type { Customer, PaymentRequest } from '@/types';

type Props = {
    paymentRequest: PaymentRequest & { customer: Customer };
    paymentUrl: string;
    manageUrl: string;
};

export default function PaymentShowPage({ paymentRequest, manageUrl }: Props) {
    return (
        <>
            <Head title="Payment Request" />
            <div className="min-h-screen bg-[linear-gradient(135deg,#eef4e7_0%,#d8e4cb_100%)] px-4 py-10 text-foreground">
                <div className="mx-auto max-w-3xl">
                    <Card className="border-border bg-white/85 shadow-sm">
                        <CardContent className="space-y-5 p-6">
                            <div className="text-xs font-medium tracking-[0.22em] text-[#6c7c34] uppercase">
                                Payment Request
                            </div>
                            <h1 className="text-3xl font-medium">
                                {paymentRequest.title}
                            </h1>
                            <p className="text-sm text-muted-foreground/75">
                                {paymentRequest.description ??
                                    'Complete your payment securely from this page.'}
                            </p>
                            <div className="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-5 dark:border-indigo-500/20 dark:bg-indigo-500/10">
                                <div className="text-sm text-muted-foreground">
                                    Amount due
                                </div>
                                <div className="mt-2 text-4xl font-medium">
                                    {paymentRequest.currency}{' '}
                                    {paymentRequest.amount}
                                </div>
                                <div className="mt-3 text-sm text-muted-foreground">
                                    Provider: {paymentRequest.provider} ·
                                    Status: {paymentRequest.status}
                                </div>
                            </div>
                            {paymentRequest.status === 'paid' ? (
                                <div className="rounded-md border border-[#9ac05a]/40 bg-[#edf7df] p-4 text-sm text-[#37541d]">
                                    Payment received successfully.
                                </div>
                            ) : paymentRequest.payment_url ? (
                                <a
                                    href={paymentRequest.payment_url}
                                    className="block w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-center text-sm font-medium text-white shadow-lg shadow-indigo-500/20 transition hover:bg-indigo-700"
                                >
                                    Pay securely with{' '}
                                    {paymentRequest.provider
                                        .charAt(0)
                                        .toUpperCase() +
                                        paymentRequest.provider.slice(1)}
                                </a>
                            ) : (
                                <div className="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                                    The payment link is not available yet.
                                    Please contact the business.
                                </div>
                            )}
                            <a
                                href={manageUrl}
                                className="block text-sm text-[#486127] underline"
                            >
                                Open manage page
                            </a>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
