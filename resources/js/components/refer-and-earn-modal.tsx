import { Link, usePage } from '@inertiajs/react';
import {
    Check,
    Clock,
    Copy,
    Gift,
    Percent,
    Share2,
    Sparkles,
    X,
    MessageCircle,
} from 'lucide-react';
import { useState, useEffect } from 'react';
import { toast } from 'sonner';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import type { Auth } from '@/types';

export function ReferAndEarnModal({
    customTrigger,
    open: externalOpen,
    onOpenChange: setExternalOpen,
}: {
    customTrigger?: React.ReactNode;
    open?: boolean;
    onOpenChange?: (open: boolean) => void;
}) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const [internalOpen, setInternalOpen] = useState(false);
    const [copied, setCopied] = useState(false);

    const isOpen = externalOpen !== undefined ? externalOpen : internalOpen;
    const setIsOpen = setExternalOpen || setInternalOpen;

    // Build referral code for user
    const referralCode =
        auth.user?.referral_code ||
        auth.user?.name?.slice(0, 4).toUpperCase() + (auth.user?.id || '101');
    const referralLink = `${window.location.origin}/signup?ref=${referralCode}`;

    const copyLink = async () => {
        try {
            await navigator.clipboard.writeText(referralLink);
            setCopied(true);
            toast.success('Referral link copied to clipboard!');
            setTimeout(() => setCopied(false), 2000);
        } catch {
            toast.error('Failed to copy link.');
        }
    };

    const shareWhatsApp = () => {
        const text = encodeURIComponent(
            `Hey! Use my referral code ${referralCode} to get 20% off on AutoBlueTick WhatsApp CRM & AI Automation: ${referralLink}`
        );
        window.open(`https://wa.me/?text=${text}`, '_blank');
    };

    return (
        <Dialog open={isOpen} onOpenChange={setIsOpen}>
            <DialogTrigger asChild>
                {customTrigger ? (
                    customTrigger
                ) : (
                    <button
                        type="button"
                        className="group inline-flex items-center gap-1.5 rounded-full bg-purple-100/80 px-3 py-1 text-xs font-semibold text-purple-700 transition-all hover:bg-purple-200 dark:bg-purple-950/60 dark:text-purple-300 dark:hover:bg-purple-900/80"
                    >
                        <Sparkles className="h-3.5 w-3.5 text-purple-600 group-hover:scale-110 dark:text-purple-400" />
                        <span>Refer & earn up to ₹1 Lakh/mo</span>
                    </button>
                )}
            </DialogTrigger>

            <DialogContent className="max-w-md overflow-hidden rounded-2xl border border-purple-100 p-0 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                <div className="relative bg-gradient-to-br from-purple-50/80 via-white to-indigo-50/50 p-6 dark:from-slate-900 dark:via-slate-900 dark:to-purple-950/30">
                    <DialogHeader className="text-left">
                        <DialogTitle className="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                            Refer friends. Earn rewards.
                        </DialogTitle>
                        <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                            Share your link and earn commission on each friend's first purchase.
                        </p>
                    </DialogHeader>

                    <div className="mt-5 space-y-3">
                        {/* You Earn Card */}
                        <div className="relative overflow-hidden rounded-xl border border-purple-200/80 bg-purple-50/70 p-4 transition-all hover:border-purple-300 dark:border-purple-800/60 dark:bg-purple-950/40">
                            <div className="flex items-start gap-3">
                                <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-purple-600 text-white shadow-md shadow-purple-500/20">
                                    <Gift className="h-5 w-5" />
                                </div>
                                <div className="min-w-0 flex-1">
                                    <div className="text-xs font-semibold text-purple-700 dark:text-purple-300">
                                        You earn
                                    </div>
                                    <div className="text-lg font-bold text-slate-900 dark:text-white">
                                        Up to ₹1 Lakh per month
                                    </div>
                                    <div className="text-xs text-slate-500 dark:text-slate-400">
                                        (Up to ₹1,000 commission per referral)
                                    </div>
                                </div>
                            </div>
                            {/* Limited Time Badge */}
                            <div className="mt-3 flex items-center gap-1.5 rounded-lg border border-amber-200/80 bg-amber-100/70 px-3 py-1.5 text-xs font-semibold text-amber-900 dark:border-amber-700/50 dark:bg-amber-950/60 dark:text-amber-300">
                                <Clock className="h-3.5 w-3.5 text-amber-600 dark:text-amber-400" />
                                <span>Limited time offer: 24d 14h 48m</span>
                            </div>
                        </div>

                        {/* Friend Gets Card */}
                        <div className="flex items-center gap-3 rounded-xl border border-emerald-200/80 bg-emerald-50/70 p-4 transition-all hover:border-emerald-300 dark:border-emerald-800/60 dark:bg-emerald-950/40">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-md shadow-emerald-500/20">
                                <Percent className="h-5 w-5" />
                            </div>
                            <div>
                                <div className="text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                    Your friend gets
                                </div>
                                <div className="text-base font-bold text-slate-900 dark:text-white">
                                    20% off their first plan
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Referral Link Box */}
                    <div className="mt-5 space-y-2">
                        <label className="text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Your referral link
                        </label>
                        <div className="flex items-center gap-2 rounded-xl border border-slate-200 bg-white p-1.5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                            <input
                                readOnly
                                value={referralLink}
                                className="min-w-0 flex-1 border-0 bg-transparent px-3 py-1.5 text-xs font-mono text-slate-700 outline-none dark:text-slate-300"
                            />
                            <button
                                type="button"
                                onClick={copyLink}
                                className="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-purple-600 px-3 py-2 text-xs font-semibold text-white transition-all hover:bg-purple-700 active:scale-95 shadow-sm shadow-purple-600/30"
                            >
                                {copied ? (
                                    <Check className="h-3.5 w-3.5" />
                                ) : (
                                    <Copy className="h-3.5 w-3.5" />
                                )}
                                <span>{copied ? 'Copied!' : 'Copy'}</span>
                            </button>
                        </div>
                    </div>

                    {/* Quick Share Actions */}
                    <div className="mt-4 flex items-center justify-between border-t border-slate-200/80 pt-4 dark:border-slate-800">
                        <button
                            type="button"
                            onClick={shareWhatsApp}
                            className="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-600 hover:text-emerald-700 dark:text-emerald-400"
                        >
                            <MessageCircle className="h-4 w-4" />
                            <span>Share on WhatsApp</span>
                        </button>
                        <Link
                            href="/refer-and-earn"
                            onClick={() => setIsOpen(false)}
                            className="inline-flex items-center gap-1 text-xs font-semibold text-purple-600 hover:text-purple-700 dark:text-purple-400"
                        >
                            <span>Track your referrals →</span>
                        </Link>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
