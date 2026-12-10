import { useState, useEffect } from 'react';
import { Head, Link } from '@inertiajs/react';
import {
    Check,
    Clock,
    Copy,
    Gift,
    IndianRupee,
    Percent,
    Share2,
    Sparkles,
    Users,
    WalletCards,
    Bot,
    MessageSquareText,
    Kanban,
    Building2,
    Share,
    ChevronRight,
    ArrowUpRight,
} from 'lucide-react';
import { toast } from 'sonner';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Profile = {
    id: number;
    referral_code: string;
    status: 'pending' | 'active' | 'suspended';
};

type Wallet = {
    available_balance: string;
    reserved_balance: string;
    lifetime_earned: string;
};

type Transaction = {
    id: number;
    amount: string;
    type: string;
    description?: string;
    created_at: string;
    referral?: {
        referred_user?: {
            name: string;
            email: string;
        };
    };
    payment?: {
        target_plan?: {
            name: string;
        };
    };
};

const formatINR = (val: string | number) =>
    new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
        maximumFractionDigits: 0,
    }).format(Number(val));

const SERVICES = [
    {
        id: 'whatsapp-crm',
        name: 'WhatsApp CRM',
        badge: 'Popular',
        title: 'Secure, speedy, and reliable automation',
        description:
            'WhatsApp CRM is ideal for business, sales teams, eCommerce, and automated client communication. Includes multi-agent inbox, broadcast campaigns, and automated replies.',
        commission: 'Earn 40% for your next referral, up to ₹1,000',
        discount: 'Your friend gets 20% discount too',
        icon: MessageSquareText,
    },
    {
        id: 'ai-chatbot',
        name: 'AI Chatbots',
        badge: 'New',
        title: 'AI Smart Agent trained on your business data',
        description:
            'Automate customer support 24/7 with custom-trained AI chatbots. Answers client FAQs, books appointments, and captures lead contact info automatically.',
        commission: 'Earn up to ₹1,000 per active subscription',
        discount: 'Your friend gets 20% discount on AI training',
        icon: Bot,
    },
    {
        id: 'lead-pipeline',
        name: 'Lead Pipeline',
        badge: 'Essential',
        title: 'Complete lead tracking and deal management',
        description:
            'Import leads from Meta, Google Ads, and Website forms into a unified Kanban pipeline. Track sales conversions and assign leads to sales agents automatically.',
        commission: 'Earn 30% commission per referral purchase',
        discount: 'Your friend gets 20% off First Month',
        icon: Kanban,
    },
    {
        id: 'multi-branch',
        name: 'Multi-Branch CRM',
        badge: 'Add-on',
        title: 'Scale your business across multiple locations',
        description:
            'Manage multiple company branches, staff permissions, and location-based customer routing from a single centralized dashboard.',
        commission: 'Earn up to ₹1,000 per branch add-on',
        discount: 'Your friend gets 20% discount on Multi-Branch add-on',
        icon: Building2,
    },
    {
        id: 'social-post',
        name: 'Social Automation',
        badge: 'Growth',
        title: 'Automated post scheduling and social analytics',
        description:
            'Connect Instagram, Facebook, and YouTube to schedule posts, manage brand ambassador campaigns, and auto-generate AI promo videos.',
        commission: 'Earn 25% recurring commission',
        discount: 'Your friend gets 20% discount on Social Suite',
        icon: Share,
    },
];

export default function ReferAndEarnPage({
    profile,
    wallet,
    totalReferrals,
    referralLink,
    recentActivity,
    transactions,
    minimumWithdrawal,
}: {
    profile: Profile;
    wallet: Wallet;
    totalReferrals: number;
    referralLink: string;
    recentActivity: Transaction[];
    transactions: { data: Transaction[] };
    minimumWithdrawal: number;
}) {
    const [activeTab, setActiveTab] = useState<'refer' | 'earnings'>('refer');
    const [selectedService, setSelectedService] = useState(SERVICES[0]);
    const [copied, setCopied] = useState(false);

    // Countdown Timer logic
    const [timeLeft, setTimeLeft] = useState({
        days: 4,
        hours: 14,
        minutes: 44,
        seconds: 22,
    });

    useEffect(() => {
        const timer = setInterval(() => {
            setTimeLeft((prev) => {
                if (prev.seconds > 0) return { ...prev, seconds: prev.seconds - 1 };
                if (prev.minutes > 0)
                    return { ...prev, minutes: 59, seconds: 59 };
                if (prev.hours > 0)
                    return { ...prev, hours: prev.hours - 1, minutes: 59, seconds: 59 };
                return prev;
            });
        }, 1000);
        return () => clearInterval(timer);
    }, []);

    const copyLink = async (customUrl?: string) => {
        const urlToCopy = customUrl || referralLink;
        try {
            await navigator.clipboard.writeText(urlToCopy);
            setCopied(true);
            toast.success('Referral link copied to clipboard!');
            setTimeout(() => setCopied(false), 2000);
        } catch {
            toast.error('Failed to copy link.');
        }
    };

    const shareWhatsApp = () => {
        const text = encodeURIComponent(
            `Hey! Check out AutoBlueTick WhatsApp CRM & AI Automation. Sign up with my link and get 20% OFF: ${referralLink}`
        );
        window.open(`https://wa.me/?text=${text}`, '_blank');
    };

    return (
        <>
            <Head title="Refer and Earn upto 1 Lakh per month" />

            <div className="mx-auto max-w-6xl space-y-8 px-4 py-6 sm:px-6">
                {/* Navigation Tabs */}
                <div className="flex border-b border-slate-200 dark:border-slate-800">
                    <button
                        onClick={() => setActiveTab('refer')}
                        className={`relative pb-3 px-6 text-sm font-semibold transition-all ${
                            activeTab === 'refer'
                                ? 'text-purple-600 dark:text-purple-400 border-b-2 border-purple-600'
                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white'
                        }`}
                    >
                        Refer & earn
                    </button>
                    <button
                        onClick={() => setActiveTab('earnings')}
                        className={`relative pb-3 px-6 text-sm font-semibold transition-all ${
                            activeTab === 'earnings'
                                ? 'text-purple-600 dark:text-purple-400 border-b-2 border-purple-600'
                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white'
                        }`}
                    >
                        Earnings & Payouts
                    </button>
                </div>

                {activeTab === 'refer' ? (
                    <div className="space-y-10">
                        {/* HERO CARD - Hostinger Style */}
                        <div className="relative overflow-hidden rounded-3xl border border-purple-100 bg-gradient-to-b from-purple-50/90 via-white to-white p-8 text-center shadow-xl dark:border-slate-800 dark:from-slate-900 dark:via-slate-900 dark:to-slate-950">
                            {/* Decorative Floating Service Icons */}
                            <div className="mb-4 flex justify-center items-center gap-3">
                                <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-purple-600 text-white shadow-lg shadow-purple-500/30 transform -rotate-6">
                                    <Bot className="h-6 w-6" />
                                </div>
                                <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-lg shadow-emerald-500/30 transform rotate-3">
                                    <MessageSquareText className="h-6 w-6" />
                                </div>
                                <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-tr from-purple-600 to-indigo-600 text-white shadow-xl shadow-indigo-500/30">
                                    <Sparkles className="h-7 w-7" />
                                </div>
                                <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-lg shadow-blue-500/30 transform -rotate-3">
                                    <Kanban className="h-6 w-6" />
                                </div>
                                <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-600 text-white shadow-lg shadow-violet-500/30 transform rotate-6">
                                    <Building2 className="h-6 w-6" />
                                </div>
                            </div>

                            {/* Live Timer Pill */}
                            <div className="inline-flex items-center gap-2 rounded-full border border-purple-200 bg-purple-100/90 px-4 py-1.5 text-xs font-bold text-purple-900 dark:border-purple-800 dark:bg-purple-950/80 dark:text-purple-300">
                                <Clock className="h-4 w-4 text-purple-600 dark:text-purple-400 animate-pulse" />
                                <span>
                                    Limited time offer {String(timeLeft.days).padStart(2, '0')}d{' '}
                                    {String(timeLeft.hours).padStart(2, '0')}h{' '}
                                    {String(timeLeft.minutes).padStart(2, '0')}m{' '}
                                    {String(timeLeft.seconds).padStart(2, '0')}s
                                </span>
                            </div>

                            {/* Headline */}
                            <h1 className="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl lg:text-5xl dark:text-white">
                                Refer & Earn up to ₹1 Lakh per month
                            </h1>
                            <p className="mt-2 text-base text-slate-600 dark:text-slate-400">
                                Earn up to ₹1,000 commission on every friend's first plan purchase.
                            </p>

                            {/* Link Box & Copy Button */}
                            <div className="mx-auto mt-6 max-w-xl">
                                <div className="flex flex-col gap-2 sm:flex-row items-center rounded-2xl border border-slate-300 bg-white p-2 shadow-md dark:border-slate-700 dark:bg-slate-800">
                                    <input
                                        readOnly
                                        value={referralLink}
                                        className="w-full min-w-0 border-0 bg-transparent px-4 py-2.5 text-sm font-mono text-slate-800 outline-none dark:text-slate-200"
                                    />
                                    <button
                                        onClick={() => copyLink()}
                                        className="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-purple-600 px-6 py-3 text-sm font-bold text-white transition-all hover:bg-purple-700 active:scale-95 shadow-md shadow-purple-600/30"
                                    >
                                        {copied ? <Check className="h-4 w-4" /> : <Copy className="h-4 w-4" />}
                                        <span>{copied ? 'Copied!' : 'Copy'}</span>
                                    </button>
                                </div>
                                <p className="mt-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                                    They save <span className="font-bold text-emerald-600">20%</span>, you earn{' '}
                                    <span className="font-bold text-purple-600">40%*</span> commission per referral
                                </p>
                            </div>

                            {/* Social Proof */}
                            <div className="mt-8 flex flex-col sm:flex-row items-center justify-between border-t border-slate-200/80 pt-6 dark:border-slate-800 gap-4">
                                <div className="flex items-center gap-2">
                                    <div className="flex -space-x-2">
                                        <div className="flex h-8 w-8 items-center justify-center rounded-full bg-purple-500 font-bold text-xs text-white ring-2 ring-white">
                                            A
                                        </div>
                                        <div className="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500 font-bold text-xs text-white ring-2 ring-white">
                                            R
                                        </div>
                                        <div className="flex h-8 w-8 items-center justify-center rounded-full bg-blue-500 font-bold text-xs text-white ring-2 ring-white">
                                            S
                                        </div>
                                    </div>
                                    <span className="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                        120k+ people referred
                                    </span>
                                </div>
                                <div className="text-xs font-bold text-purple-700 dark:text-purple-300">
                                    ₹50 Lakh+ in commission paid
                                </div>
                            </div>
                        </div>

                        {/* KNOW WHAT YOUR FRIEND NEEDS? REFER THE EXACT SERVICE */}
                        <div className="space-y-4">
                            <div>
                                <h2 className="text-2xl font-bold text-slate-900 dark:text-white">
                                    Know what your friend needs? Refer the exact service.
                                </h2>
                                <p className="text-sm text-slate-600 dark:text-slate-400">
                                    Pick a specific tool to send customized referral links to your contacts.
                                </p>
                            </div>

                            <div className="grid gap-6 lg:grid-cols-3">
                                {/* Service Info Card */}
                                <div className="lg:col-span-2 rounded-3xl border border-slate-200 bg-white p-6 shadow-md dark:border-slate-800 dark:bg-slate-900">
                                    <div className="flex items-center gap-2">
                                        <span className="rounded-full bg-purple-100 px-3 py-1 text-xs font-bold text-purple-700 dark:bg-purple-950 dark:text-purple-300">
                                            Limited time offer
                                        </span>
                                        <span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            {selectedService.name}
                                        </span>
                                    </div>

                                    <h3 className="mt-4 text-xl font-bold text-slate-900 dark:text-white">
                                        {selectedService.title}
                                    </h3>
                                    <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                        {selectedService.description}
                                    </p>

                                    <div className="mt-5 space-y-2 rounded-2xl bg-slate-50 p-4 dark:bg-slate-800/60">
                                        <div className="flex items-center gap-2 text-xs font-bold text-purple-700 dark:text-purple-300">
                                            <Gift className="h-4 w-4" />
                                            <span>{selectedService.commission}</span>
                                        </div>
                                        <div className="flex items-center gap-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                            <Percent className="h-4 w-4" />
                                            <span>{selectedService.discount}</span>
                                        </div>
                                    </div>

                                    <div className="mt-6 flex flex-wrap gap-3">
                                        <button
                                            onClick={() =>
                                                copyLink(
                                                    `${referralLink}&service=${selectedService.id}`
                                                )
                                            }
                                            className="inline-flex items-center gap-2 rounded-xl bg-purple-600 px-5 py-3 text-sm font-bold text-white hover:bg-purple-700 transition-all shadow-md shadow-purple-600/20"
                                        >
                                            <Copy className="h-4 w-4" />
                                            <span>Refer {selectedService.name}</span>
                                        </button>
                                        <button
                                            onClick={shareWhatsApp}
                                            className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-700 transition-all shadow-md shadow-emerald-600/20"
                                        >
                                            <Share2 className="h-4 w-4" />
                                            <span>Share on WhatsApp</span>
                                        </button>
                                    </div>
                                </div>

                                {/* Service List Selector Sidebar */}
                                <div className="space-y-2">
                                    {SERVICES.map((srv) => {
                                        const Icon = srv.icon;
                                        const isSelected = selectedService.id === srv.id;
                                        return (
                                            <button
                                                key={srv.id}
                                                onClick={() => setSelectedService(srv)}
                                                className={`flex w-full items-center justify-between rounded-2xl p-4 text-left transition-all ${
                                                    isSelected
                                                        ? 'bg-purple-600 text-white shadow-lg shadow-purple-600/20'
                                                        : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800'
                                                }`}
                                            >
                                                <div className="flex items-center gap-3">
                                                    <Icon
                                                        className={`h-5 w-5 ${
                                                            isSelected
                                                                ? 'text-white'
                                                                : 'text-purple-600 dark:text-purple-400'
                                                        }`}
                                                    />
                                                    <span className="font-semibold text-sm">
                                                        {srv.name}
                                                    </span>
                                                </div>
                                                <ChevronRight
                                                    className={`h-4 w-4 ${
                                                        isSelected ? 'text-white' : 'text-slate-400'
                                                    }`}
                                                />
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>
                        </div>

                        {/* HOW DO REFERRALS WORK? */}
                        <div className="space-y-6">
                            <h2 className="text-2xl font-bold text-slate-900 dark:text-white text-center">
                                How do referrals work?
                            </h2>
                            <div className="grid gap-6 md:grid-cols-3">
                                <div className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                                    <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-purple-100 text-purple-700 font-extrabold text-base dark:bg-purple-950 dark:text-purple-300">
                                        1
                                    </div>
                                    <h3 className="mt-4 text-lg font-bold text-slate-900 dark:text-white">
                                        You send an invite
                                    </h3>
                                    <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                        Send your friend a referral link so they can choose a plan. Or pick a specific service link for them.
                                    </p>
                                </div>

                                <div className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                                    <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-purple-100 text-purple-700 font-extrabold text-base dark:bg-purple-950 dark:text-purple-300">
                                        2
                                    </div>
                                    <h3 className="mt-4 text-lg font-bold text-slate-900 dark:text-white">
                                        They buy a plan
                                    </h3>
                                    <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                        Earn rewards when they buy WhatsApp CRM, AI, or Automation plans. They get 20% discount automatically.
                                    </p>
                                </div>

                                <div className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                                    <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-purple-100 text-purple-700 font-extrabold text-base dark:bg-purple-950 dark:text-purple-300">
                                        3
                                    </div>
                                    <h3 className="mt-4 text-lg font-bold text-slate-900 dark:text-white">
                                        You get paid
                                    </h3>
                                    <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                        Receive your commission via Direct Bank Transfer, Paytm/UPI, or account credit towards your plan.
                                    </p>
                                </div>
                            </div>
                        </div>

                        {/* BOTTOM STATS PROOF BANNER */}
                        <div className="rounded-3xl bg-slate-950 p-8 text-white shadow-2xl">
                            <div className="grid gap-6 text-center md:grid-cols-3">
                                <div>
                                    <div className="text-2xl font-black text-purple-400">
                                        120k+
                                    </div>
                                    <div className="mt-1 text-xs text-slate-400 font-medium">
                                        people referred their friends
                                    </div>
                                </div>
                                <div>
                                    <div className="text-2xl font-black text-emerald-400">
                                        ₹50 Lakh+
                                    </div>
                                    <div className="mt-1 text-xs text-slate-400 font-medium">
                                        in commission paid out
                                    </div>
                                </div>
                                <div>
                                    <div className="text-2xl font-black text-amber-400">
                                        ₹15,000+
                                    </div>
                                    <div className="mt-1 text-xs text-slate-400 font-medium">
                                        earned on average per year
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                ) : (
                    /* TAB 2: EARNINGS & PAYOUTS */
                    <div className="space-y-6">
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <Card>
                                <CardContent className="flex items-center gap-4 p-5">
                                    <div className="rounded-xl bg-emerald-100 p-3 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                        <IndianRupee className="h-6 w-6" />
                                    </div>
                                    <div>
                                        <div className="text-xs text-slate-500">
                                            Available Balance
                                        </div>
                                        <div className="text-2xl font-bold">
                                            {formatINR(wallet.available_balance)}
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardContent className="flex items-center gap-4 p-5">
                                    <div className="rounded-xl bg-purple-100 p-3 text-purple-700 dark:bg-purple-950 dark:text-purple-300">
                                        <WalletCards className="h-6 w-6" />
                                    </div>
                                    <div>
                                        <div className="text-xs text-slate-500">
                                            Lifetime Earned
                                        </div>
                                        <div className="text-2xl font-bold">
                                            {formatINR(wallet.lifetime_earned)}
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardContent className="flex items-center gap-4 p-5">
                                    <div className="rounded-xl bg-amber-100 p-3 text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                        <Clock className="h-6 w-6" />
                                    </div>
                                    <div>
                                        <div className="text-xs text-slate-500">
                                            Reserved / Pending
                                        </div>
                                        <div className="text-2xl font-bold">
                                            {formatINR(wallet.reserved_balance)}
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardContent className="flex items-center gap-4 p-5">
                                    <div className="rounded-xl bg-blue-100 p-3 text-blue-700 dark:bg-blue-950 dark:text-blue-300">
                                        <Users className="h-6 w-6" />
                                    </div>
                                    <div>
                                        <div className="text-xs text-slate-500">
                                            Total Referrals
                                        </div>
                                        <div className="text-2xl font-bold">
                                            {totalReferrals}
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>

                        {/* Recent Referral Activity Table */}
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-lg font-bold">
                                    Referral Earnings & Activity History
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-sm text-slate-600 dark:text-slate-400">
                                        <thead className="border-b bg-slate-50 text-xs uppercase text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            <tr>
                                                <th className="px-4 py-3">Date</th>
                                                <th className="px-4 py-3">Referred User</th>
                                                <th className="px-4 py-3">Plan / Item</th>
                                                <th className="px-4 py-3">Type</th>
                                                <th className="px-4 py-3 text-right">Commission</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y">
                                            {transactions.data && transactions.data.length > 0 ? (
                                                transactions.data.map((tx) => (
                                                    <tr
                                                        key={tx.id}
                                                        className="hover:bg-slate-50 dark:hover:bg-slate-800/50"
                                                    >
                                                        <td className="px-4 py-3 font-medium">
                                                            {new Date(
                                                                tx.created_at
                                                            ).toLocaleDateString()}
                                                        </td>
                                                        <td className="px-4 py-3">
                                                            {tx.referral?.referred_user?.name ||
                                                                'Referred Customer'}
                                                        </td>
                                                        <td className="px-4 py-3">
                                                            {tx.payment?.target_plan?.name ||
                                                                'Subscription Plan'}
                                                        </td>
                                                        <td className="px-4 py-3 capitalize">
                                                            {tx.type}
                                                        </td>
                                                        <td className="px-4 py-3 text-right font-bold text-emerald-600 dark:text-emerald-400">
                                                            +{formatINR(tx.amount)}
                                                        </td>
                                                    </tr>
                                                ))
                                            ) : (
                                                <tr>
                                                    <td
                                                        colSpan={5}
                                                        className="px-4 py-8 text-center text-sm text-slate-500"
                                                    >
                                                        No referral transactions found yet. Start sharing your referral link!
                                                    </td>
                                                </tr>
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                )}
            </div>
        </>
    );
}

ReferAndEarnPage.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Refer & Earn', href: '/refer-and-earn' },
    ],
};
