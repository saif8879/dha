import { Head, Link } from '@inertiajs/react';
import {
    ArrowDownRight,
    ArrowUpRight,
    Bot,
    Coins,
    Image as ImageIcon,
    MessageSquare,
    Sparkles,
} from 'lucide-react';
import Heading from '@/components/heading';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDateTime } from '@/lib/utils';

type Rule = {
    code: string;
    label: string;
    cost: number;
    is_active: boolean;
    description: string | null;
};

type Transaction = {
    id: number;
    type: 'debit' | 'refund' | 'adjustment';
    amount: number;
    balance_after: number;
    reason: string;
    created_at: string;
    rule?: { label: string } | null;
    administrator?: { name: string } | null;
};

type Page<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export default function CreditsPage({
    wallet,
    rules,
    transactions,
}: {
    wallet: { balance: number; allow_negative_balance: boolean };
    rules: Rule[];
    transactions: Page<Transaction>;
}) {
    return (
        <>
            <Head title="Credits" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Credits"
                    description="Review your available balance, message costs, and complete credit activity."
                />

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <Card className="border-indigo-200 bg-gradient-to-br from-indigo-600 to-violet-700 text-white shadow-lg shadow-indigo-500/20">
                        <CardContent className="p-6">
                            <div className="flex items-center justify-between">
                                <div>
                                    <div className="text-sm font-medium text-indigo-100">
                                        Available balance
                                    </div>
                                    <div className="mt-2 text-4xl font-bold tabular-nums">
                                        {wallet.balance.toLocaleString()}
                                    </div>
                                    <div className="mt-2 text-xs text-indigo-100">
                                        {wallet.allow_negative_balance
                                            ? 'Negative balance is allowed'
                                            : 'Sending stops when credits run out'}
                                    </div>
                                </div>
                                <Coins className="h-12 w-12 text-indigo-200" />
                            </div>
                        </CardContent>
                    </Card>

                    {rules.map((rule) => (
                        <Card
                            key={rule.code}
                            className="border-border bg-white shadow-sm"
                        >
                            <CardContent className="flex h-full items-center gap-4 p-6">
                                <div className="rounded-xl bg-indigo-50 p-3 text-indigo-600">
                                    {rule.code === 'manual_message' ? (
                                        <MessageSquare className="h-6 w-6" />
                                    ) : rule.code === 'ai_image_generation' ? (
                                        <ImageIcon className="h-6 w-6" />
                                    ) : rule.code === 'ai_generation' ? (
                                        <Sparkles className="h-6 w-6" />
                                    ) : (
                                        <Bot className="h-6 w-6" />
                                    )}
                                </div>
                                <div>
                                    <div className="text-sm text-muted-foreground">
                                        {rule.label}
                                    </div>
                                    <div className="text-2xl font-bold text-foreground">
                                        {rule.is_active ? rule.cost : 0}{' '}
                                        <span className="text-sm font-medium text-muted-foreground">
                                            {rule.code === 'ai_image_generation'
                                                ? 'credits/image'
                                                : rule.code === 'ai_generation'
                                                  ? 'credits/generation'
                                                  : 'credits/send'}
                                        </span>
                                    </div>
                                    {!rule.is_active && (
                                        <div className="text-xs text-emerald-600">
                                            Currently free
                                        </div>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Card className="border-border bg-white shadow-sm">
                    <CardHeader>
                        <CardTitle>Credit activity</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b text-xs text-muted-foreground uppercase">
                                    <tr>
                                        <th className="px-3 py-3">Date</th>
                                        <th className="px-3 py-3">Activity</th>
                                        <th className="px-3 py-3">Amount</th>
                                        <th className="px-3 py-3">Balance</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {transactions.data.map((transaction) => (
                                        <tr key={transaction.id}>
                                            <td className="px-3 py-4 whitespace-nowrap text-muted-foreground">
                                                {formatDateTime(
                                                    transaction.created_at,
                                                )}
                                            </td>
                                            <td className="px-3 py-4">
                                                <div className="font-medium text-foreground">
                                                    {transaction.rule?.label ??
                                                        transaction.reason}
                                                </div>
                                                {transaction.rule && (
                                                    <div className="text-xs text-muted-foreground">
                                                        {transaction.reason}
                                                    </div>
                                                )}
                                            </td>
                                            <td
                                                className={`px-3 py-4 font-semibold tabular-nums ${transaction.amount >= 0 ? 'text-emerald-600' : 'text-rose-600'}`}
                                            >
                                                <span className="inline-flex items-center gap-1">
                                                    {transaction.amount >= 0 ? (
                                                        <ArrowUpRight className="h-4 w-4" />
                                                    ) : (
                                                        <ArrowDownRight className="h-4 w-4" />
                                                    )}
                                                    {transaction.amount > 0
                                                        ? '+'
                                                        : ''}
                                                    {transaction.amount}
                                                </span>
                                            </td>
                                            <td className="px-3 py-4 font-medium tabular-nums">
                                                {transaction.balance_after}
                                            </td>
                                        </tr>
                                    ))}
                                    {transactions.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={4}
                                                className="px-3 py-10 text-center text-muted-foreground"
                                            >
                                                No credit activity yet.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <Pagination page={transactions} />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function Pagination({ page }: { page: Page<unknown> }) {
    if (page.last_page <= 1) {
        return null;
    }

    return (
        <div className="mt-4 flex items-center justify-between border-t pt-4 text-sm">
            <span className="text-muted-foreground">
                Page {page.current_page} of {page.last_page}
            </span>
            <div className="flex gap-2">
                {page.prev_page_url && (
                    <Link
                        href={page.prev_page_url}
                        preserveScroll
                        className="rounded-md border px-3 py-1.5 hover:bg-muted"
                    >
                        Previous
                    </Link>
                )}
                {page.next_page_url && (
                    <Link
                        href={page.next_page_url}
                        preserveScroll
                        className="rounded-md border px-3 py-1.5 hover:bg-muted"
                    >
                        Next
                    </Link>
                )}
            </div>
        </div>
    );
}
