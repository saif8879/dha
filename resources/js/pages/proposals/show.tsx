import { Head, router } from '@inertiajs/react';
import { CheckCircle2, FileText, XCircle } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Props = {
    proposal: {
        public_token: string;
        number: string;
        status: string;
        expires_on?: string;
        subtotal: string;
        discount: string;
        tax: string;
        total: string;
        currency: string;
        terms?: string;
        customer: { name?: string; email?: string; company?: string };
        items: Array<{
            id: number;
            description: string;
            quantity: string;
            unit_price: string;
            tax_rate: string;
            total: string;
        }>;
    };
};

export default function ProposalShow({ proposal }: Props) {
    const respond = (decision: 'accept' | 'reject') =>
        router.post(`/proposals/${proposal.public_token}/respond`, {
            decision,
        });

    return (
        <div className="min-h-screen bg-slate-50 p-4 md:p-8">
            <Head title={proposal.number} />
            <Card className="mx-auto max-w-4xl">
                <CardHeader>
                    <div className="flex items-start justify-between gap-4">
                        <div>
                            <CardTitle className="flex items-center gap-2">
                                <FileText className="h-5 w-5" />
                                Proposal {proposal.number}
                            </CardTitle>
                            <div className="mt-2 text-sm text-muted-foreground">
                                Prepared for{' '}
                                {proposal.customer.company ||
                                    proposal.customer.name ||
                                    proposal.customer.email}
                            </div>
                        </div>
                        <div className="rounded-full bg-slate-100 px-3 py-1 text-sm capitalize">
                            {proposal.status}
                        </div>
                    </div>
                </CardHeader>
                <CardContent className="space-y-6">
                    <div className="overflow-hidden rounded-lg border">
                        <table className="w-full text-sm">
                            <thead className="bg-slate-50">
                                <tr>
                                    <th className="p-3 text-left">
                                        Description
                                    </th>
                                    <th>Qty</th>
                                    <th>Rate</th>
                                    <th>Tax</th>
                                    <th className="p-3 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                {proposal.items.map((item) => (
                                    <tr key={item.id} className="border-t">
                                        <td className="p-3">
                                            {item.description}
                                        </td>
                                        <td className="text-center">
                                            {item.quantity}
                                        </td>
                                        <td className="text-center">
                                            {proposal.currency}{' '}
                                            {item.unit_price}
                                        </td>
                                        <td className="text-center">
                                            {item.tax_rate}%
                                        </td>
                                        <td className="p-3 text-right">
                                            {proposal.currency} {item.total}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="ml-auto max-w-sm space-y-2 text-sm">
                        <div className="flex justify-between">
                            <span>Subtotal</span>
                            <strong>
                                {proposal.currency} {proposal.subtotal}
                            </strong>
                        </div>
                        <div className="flex justify-between">
                            <span>Tax</span>
                            <strong>
                                {proposal.currency} {proposal.tax}
                            </strong>
                        </div>
                        <div className="flex justify-between">
                            <span>Discount</span>
                            <strong>
                                - {proposal.currency} {proposal.discount}
                            </strong>
                        </div>
                        <div className="flex justify-between border-t pt-2 text-lg">
                            <span>Total</span>
                            <strong>
                                {proposal.currency} {proposal.total}
                            </strong>
                        </div>
                    </div>
                    {proposal.terms && (
                        <div className="rounded-lg bg-slate-50 p-4 text-sm whitespace-pre-wrap">
                            {proposal.terms}
                        </div>
                    )}
                    {['sent', 'viewed'].includes(proposal.status) && (
                        <div className="flex justify-end gap-3">
                            <Button
                                variant="outline"
                                onClick={() => respond('reject')}
                            >
                                <XCircle className="mr-2 h-4 w-4" />
                                Reject
                            </Button>
                            <Button onClick={() => respond('accept')}>
                                <CheckCircle2 className="mr-2 h-4 w-4" />
                                Accept proposal
                            </Button>
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
