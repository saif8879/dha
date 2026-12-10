import { Head, Link, router, useForm } from '@inertiajs/react';
import { Coins, Search } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTime } from '@/lib/utils';

type Rule = {
    id: number;
    code: string;
    label: string;
    cost: number;
    is_active: boolean;
    description: string | null;
};
type Wallet = {
    id: number;
    balance: number;
    allow_negative_balance: boolean;
    user: { id: number; name: string; email: string };
};
type Transaction = {
    id: number;
    type: string;
    amount: number;
    balance_after: number;
    reason: string;
    created_at: string;
    user: { name: string; email: string };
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

export default function AdminCreditsPage({
    rules,
    wallets,
    transactions,
    filters,
}: {
    rules: Rule[];
    wallets: Page<Wallet>;
    transactions: Page<Transaction>;
    filters: { search: string };
}) {
    const [adjusting, setAdjusting] = useState<Wallet | null>(null);
    const adjustment = useForm({ amount: '', reason: '' });
    const [search, setSearch] = useState(filters.search ?? '');
    const costs = useForm({
        costs: {
            manual_message: String(
                rules.find((rule) => rule.code === 'manual_message')?.cost ?? 0,
            ),
            automated_message: String(
                rules.find((rule) => rule.code === 'automated_message')?.cost ??
                    0,
            ),
            ai_generation: String(
                rules.find((rule) => rule.code === 'ai_generation')?.cost ?? 0,
            ),
            ai_image_generation: String(
                rules.find((rule) => rule.code === 'ai_image_generation')
                    ?.cost ?? 0,
            ),
        },
    });

    const submitSearch = (event: FormEvent) => {
        event.preventDefault();
        router.get('/admin/credits', search ? { search } : {}, {
            preserveState: true,
            replace: true,
        });
    };

    const submitAdjustment = (event: FormEvent) => {
        event.preventDefault();

        if (!adjusting) {
            return;
        }

        adjustment.post(`/admin/credits/users/${adjusting.user.id}/adjust`, {
            preserveScroll: true,
            onSuccess: () => {
                setAdjusting(null);
                adjustment.reset();
            },
        });
    };

    const togglePolicy = (wallet: Wallet) => {
        router.put(
            `/admin/credits/users/${wallet.user.id}/policy`,
            { allow_negative_balance: !wallet.allow_negative_balance },
            { preserveScroll: true },
        );
    };

    const submitCosts = (event: FormEvent) => {
        event.preventDefault();
        costs.put('/admin/credits/rules', { preserveScroll: true });
    };

    const costErrors = costs.errors as Record<string, string>;

    return (
        <>
            <Head title="Credit Management" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Credit management"
                    description="Set message costs, control spending policy, adjust balances, and audit every credit movement."
                />

                <Card className="border-border bg-white shadow-sm">
                    <CardHeader>
                        <CardTitle>Credit costs</CardTitle>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Set how many credits each action spends. Enter 0 to
                            make an action free.
                        </p>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submitCosts}
                            className="mx-auto max-w-3xl space-y-6"
                        >
                            <CreditCostInput
                                id="manual-message-cost"
                                label="Manual message credit spent"
                                value={costs.data.costs.manual_message}
                                error={costErrors['costs.manual_message']}
                                onChange={(value) =>
                                    costs.setData('costs', {
                                        ...costs.data.costs,
                                        manual_message: value,
                                    })
                                }
                            />
                            <CreditCostInput
                                id="automated-message-cost"
                                label="Automated message credit spent"
                                value={costs.data.costs.automated_message}
                                error={costErrors['costs.automated_message']}
                                onChange={(value) =>
                                    costs.setData('costs', {
                                        ...costs.data.costs,
                                        automated_message: value,
                                    })
                                }
                            />
                            <CreditCostInput
                                id="ai-generation-cost"
                                label="AI Generate button credit spent"
                                value={costs.data.costs.ai_generation}
                                error={costErrors['costs.ai_generation']}
                                onChange={(value) =>
                                    costs.setData('costs', {
                                        ...costs.data.costs,
                                        ai_generation: value,
                                    })
                                }
                            />
                            <CreditCostInput
                                id="ai-image-generation-cost"
                                label="AI Generated Image credit spent"
                                value={costs.data.costs.ai_image_generation}
                                error={costErrors['costs.ai_image_generation']}
                                onChange={(value) =>
                                    costs.setData('costs', {
                                        ...costs.data.costs,
                                        ai_image_generation: value,
                                    })
                                }
                            />
                            <div className="flex justify-center pt-2">
                                <Button
                                    type="submit"
                                    disabled={costs.processing}
                                    className="w-full max-w-sm rounded-full"
                                >
                                    <Coins className="mr-2 h-4 w-4" />
                                    {costs.processing
                                        ? 'Saving…'
                                        : 'Save credit costs'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card className="border-border bg-white shadow-sm">
                    <CardHeader className="gap-4 md:flex-row md:items-center md:justify-between">
                        <div>
                            <CardTitle>User balances</CardTitle>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Adjust credits and choose whether each account
                                may spend below zero.
                            </p>
                        </div>
                        <form onSubmit={submitSearch} className="flex gap-2">
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search users…"
                                className="w-56"
                            />
                            <Button type="submit" variant="outline" size="icon">
                                <Search className="h-4 w-4" />
                            </Button>
                        </form>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b text-xs text-muted-foreground uppercase">
                                    <tr>
                                        <th className="px-3 py-3">User</th>
                                        <th className="px-3 py-3">Balance</th>
                                        <th className="px-3 py-3">
                                            Negative spending
                                        </th>
                                        <th className="px-3 py-3 text-right">
                                            Action
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {wallets.data.map((wallet) => (
                                        <tr key={wallet.id}>
                                            <td className="px-3 py-4">
                                                <div className="font-medium">
                                                    {wallet.user.name}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {wallet.user.email}
                                                </div>
                                            </td>
                                            <td
                                                className={`px-3 py-4 text-lg font-bold tabular-nums ${wallet.balance < 0 ? 'text-rose-600' : 'text-foreground'}`}
                                            >
                                                {wallet.balance.toLocaleString()}
                                            </td>
                                            <td className="px-3 py-4">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant={
                                                        wallet.allow_negative_balance
                                                            ? 'default'
                                                            : 'outline'
                                                    }
                                                    onClick={() =>
                                                        togglePolicy(wallet)
                                                    }
                                                >
                                                    {wallet.allow_negative_balance
                                                        ? 'Allowed'
                                                        : 'Blocked'}
                                                </Button>
                                            </td>
                                            <td className="px-3 py-4 text-right">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() => {
                                                        setAdjusting(wallet);
                                                        adjustment.clearErrors();
                                                    }}
                                                >
                                                    Adjust credits
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <Pagination page={wallets} />
                    </CardContent>
                </Card>

                <Card className="border-border bg-white shadow-sm">
                    <CardHeader>
                        <CardTitle>Transaction ledger</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b text-xs text-muted-foreground uppercase">
                                    <tr>
                                        <th className="px-3 py-3">Date</th>
                                        <th className="px-3 py-3">User</th>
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
                                                <div className="font-medium">
                                                    {transaction.user.name}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {transaction.user.email}
                                                </div>
                                            </td>
                                            <td className="px-3 py-4">
                                                <div>
                                                    {transaction.rule?.label ??
                                                        transaction.type}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {transaction.reason}
                                                </div>
                                            </td>
                                            <td
                                                className={`px-3 py-4 font-bold tabular-nums ${transaction.amount >= 0 ? 'text-emerald-600' : 'text-rose-600'}`}
                                            >
                                                {transaction.amount > 0
                                                    ? '+'
                                                    : ''}
                                                {transaction.amount}
                                            </td>
                                            <td className="px-3 py-4 font-medium tabular-nums">
                                                {transaction.balance_after}
                                            </td>
                                        </tr>
                                    ))}
                                    {transactions.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={5}
                                                className="px-3 py-10 text-center text-muted-foreground"
                                            >
                                                No transactions yet.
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

            <Dialog
                open={!!adjusting}
                onOpenChange={(open) => !open && setAdjusting(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            Adjust {adjusting?.user.name}&apos;s credits
                        </DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitAdjustment} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="amount">Amount</Label>
                            <Input
                                id="amount"
                                type="number"
                                value={adjustment.data.amount}
                                onChange={(e) =>
                                    adjustment.setData('amount', e.target.value)
                                }
                                placeholder="Use a negative number to remove credits"
                            />
                            <InputError message={adjustment.errors.amount} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="reason">Reason</Label>
                            <Textarea
                                id="reason"
                                value={adjustment.data.reason}
                                onChange={(e) =>
                                    adjustment.setData('reason', e.target.value)
                                }
                            />
                            <InputError message={adjustment.errors.reason} />
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setAdjusting(null)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={adjustment.processing}
                            >
                                Save adjustment
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

function CreditCostInput({
    id,
    label,
    value,
    error,
    onChange,
}: {
    id: string;
    label: string;
    value: string;
    error?: string;
    onChange: (value: string) => void;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                type="number"
                min="0"
                step="1"
                inputMode="numeric"
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="h-14 text-lg"
            />
            <InputError message={error} />
        </div>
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
