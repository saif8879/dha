import { Head } from '@inertiajs/react';
import { Card, CardContent } from '@/components/ui/card';
import type { Customer, PaymentRequest } from '@/types';

type Props = {
    paymentRequest: PaymentRequest & { customer: Customer };
    paymentUrl: string;
    manageUrl: string;
};

export default function PaymentManagePage({
    paymentRequest,
    paymentUrl,
}: Props) {
    return (
        <>
            <Head title="Manage Payment Request" />
            <div className="min-h-screen bg-[linear-gradient(135deg,#eef4e7_0%,#d8e4cb_100%)] px-4 py-10 text-foreground">
                <div className="mx-auto max-w-3xl">
                    <Card className="border-border bg-white/85 shadow-sm">
                        <CardContent className="space-y-4 p-6">
                            <div className="text-xs font-medium tracking-[0.22em] text-[#6c7c34] uppercase">
                                Manage Payment Request
                            </div>
                            <h1 className="text-3xl font-medium">
                                {paymentRequest.title}
                            </h1>
                            <div className="text-sm text-muted-foreground/75">
                                Status: {paymentRequest.status} • Amount:{' '}
                                {paymentRequest.currency}{' '}
                                {paymentRequest.amount}
                            </div>
                            <div className="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-4 text-sm font-medium text-slate-600 dark:border-indigo-500/20 dark:bg-indigo-500/10 dark:text-slate-300">
                                Public payment link:
                                <div className="mt-2 break-all text-[#486127] underline">
                                    {paymentUrl}
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
