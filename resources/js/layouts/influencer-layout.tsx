import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    History,
    LayoutDashboard,
    LogOut,
    Settings,
    Users,
    WalletCards,
} from 'lucide-react';
import type { ReactNode } from 'react';
import type { Auth } from '@/types';

const links = [
    ['Dashboard', '/influencer/dashboard', LayoutDashboard],
    ['Referrals', '/influencer/referrals', Users],
    ['History', '/influencer/history', History],
    ['Withdrawals', '/influencer/withdrawals', WalletCards],
    ['Payment settings', '/influencer/payment-settings', Settings],
] as const;

export default function InfluencerLayout({
    children,
    title,
}: {
    children: ReactNode;
    title: string;
}) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const path = window.location.pathname;

    return (
        <div className="min-h-screen bg-slate-50 text-slate-950">
            <Head title={title} />
            <header className="border-b bg-white">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
                    <Link
                        href="/influencer/dashboard"
                        className="flex items-center gap-3 font-bold text-indigo-700"
                    >
                        <img
                            src="/assets/images/logo-mark.png?v=2"
                            alt="Dhanode"
                            className="h-11 w-11 rounded-xl object-contain"
                        />
                        <span>
                            <span className="block text-lg">Dhanode</span>
                            <span className="block text-[10px] tracking-widest text-slate-500 uppercase">
                                Influencer portal
                            </span>
                        </span>
                    </Link>
                    <div className="flex items-center gap-3 text-sm">
                        <span className="hidden text-slate-600 sm:inline">
                            {auth.user.name}
                        </span>
                        <button
                            onClick={() => router.post('/logout')}
                            className="inline-flex items-center gap-2 rounded-lg border px-3 py-2 font-semibold hover:bg-slate-50"
                        >
                            <LogOut className="h-4 w-4" />
                            Logout
                        </button>
                    </div>
                </div>
            </header>
            <div className="mx-auto grid max-w-7xl gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[230px_1fr]">
                <nav className="flex gap-2 overflow-x-auto lg:flex-col">
                    {links.map(([label, href, Icon]) => (
                        <Link
                            key={href}
                            href={href}
                            className={`flex shrink-0 items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold ${path === href ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 hover:bg-white'}`}
                        >
                            <Icon className="h-4 w-4" />
                            {label}
                        </Link>
                    ))}
                </nav>
                <main className="min-w-0">{children}</main>
            </div>
        </div>
    );
}
