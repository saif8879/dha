import { Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BookOpen,
    Check,
    ChevronDown,
    CreditCard,
    Facebook,
    Instagram,
    Languages,
    Linkedin,
    LogIn,
    Mail,
    Menu,
    Send,
    Sparkles,
    Twitter,
    X,
    Zap,
} from 'lucide-react';
import type { CSSProperties, ReactNode } from 'react';
import { useEffect, useState } from 'react';

const navItems = [
    { name: 'Features', href: '/website/features', icon: Zap },
    { name: 'Pricing', href: '/website/pricing', icon: CreditCard },
    { name: 'Blogs', href: '/website/blogs', icon: BookOpen },
    { name: 'Our Story', href: '/website/about', icon: Sparkles },
    { name: 'Contact', href: '/website/contact', icon: Mail },
];

const brandName = 'DHANODE TECHNOLOGIES LLP';
const logoPath = '/images/ai_whatsapp.png';

const footerSurfaceStyle: CSSProperties = {
    background: 'linear-gradient(180deg, #ffffff 0%, #f0f7ff 50%, #e0f0ff 100%)',
    borderTop: '1px solid rgba(147, 197, 253, 0.4)',
    boxShadow: '0 -20px 60px rgba(14, 116, 144, 0.07)',
};

const footerBottomStyle: CSSProperties = {
    boxShadow: 'inset 0 1px 0 rgba(2, 132, 199, 0.12)',
};

export default function WebsiteLayout({ children }: { children: ReactNode }) {
    const [isScrolled, setIsScrolled] = useState(false);
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const [emailSubscribed, setEmailSubscribed] = useState(false);
    const [subscribedEmail, setSubscribedEmail] = useState('');
    const { url } = usePage();

    useEffect(() => {
        const handleScroll = () => setIsScrolled(window.scrollY > 10);
        handleScroll();
        window.addEventListener('scroll', handleScroll);
        return () => window.removeEventListener('scroll', handleScroll);
    }, []);

    useEffect(() => {
        document.body.style.overflow = mobileMenuOpen ? 'hidden' : '';
        return () => {
            document.body.style.overflow = '';
        };
    }, [mobileMenuOpen]);

    const handleNewsletterSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (subscribedEmail) {
            setEmailSubscribed(true);
            setTimeout(() => setEmailSubscribed(false), 4000);
            setSubscribedEmail('');
        }
    };

    return (
        <div className="min-h-screen min-w-0 overflow-x-hidden bg-white font-sans text-slate-900 selection:bg-[#0082fb] selection:text-white">
            <header className="fixed inset-x-0 top-4 z-50 flex justify-center px-4">
                <nav
                    className={`mx-auto flex h-[72px] w-full max-w-[1140px] items-center justify-between gap-6 rounded-full border px-6 transition-all duration-300 ${isScrolled
                        ? 'border-white/40 bg-white/85 shadow-[0_16px_40px_rgba(0,130,251,0.12)] backdrop-blur-xl'
                        : 'border-white/20 bg-white/60 shadow-sm backdrop-blur-md'
                        }`}
                >
                    <Link href="/" className="flex shrink-0 items-center transition hover:opacity-90">
                        <img
                            src={logoPath}
                            alt={brandName}
                            className="h-12 w-32 object-contain"
                        />
                    </Link>

                    <div className="hidden items-center justify-center gap-2 text-[15px] font-semibold text-slate-700 lg:flex">
                        {navItems.map((item) => {
                            const isActive = url === item.href;
                            return (
                                <Link
                                    key={item.name}
                                    href={item.href}
                                    className={`relative rounded-full px-4 py-2 text-sm font-bold transition-all ${isActive
                                        ? 'bg-blue-50 text-[#0082fb]'
                                        : 'text-slate-700 hover:bg-slate-100/70 hover:text-[#0082fb]'
                                        }`}
                                >
                                    {item.name}
                                </Link>
                            );
                        })}
                    </div>

                    <div className="hidden items-center gap-3 lg:flex">
                        <Link
                            href="/login"
                            className="group relative inline-flex h-10 overflow-hidden rounded-full p-[2px] shadow-sm transition-all hover:scale-[1.03]"
                        >
                            <span className="absolute inset-[-1000%] animate-[spin_3s_linear_infinite] bg-[conic-gradient(from_90deg_at_50%_50%,#0082fb_0%,#a855f7_50%,#0082fb_100%)]"></span>
                            <span className="relative inline-flex h-full w-full items-center justify-center gap-2 rounded-full bg-white px-5 text-sm font-bold text-slate-800 backdrop-blur-3xl transition group-hover:bg-slate-50">
                                <LogIn className="h-4 w-4 text-[#0082fb] transition-transform group-hover:-translate-x-0.5" />
                                Log In
                            </span>
                        </Link>
                        <Link
                            href="/website/demo"
                            className="inline-flex h-10 items-center justify-center gap-2 rounded-full bg-gradient-to-r from-[#0082fb] to-[#0066d6] px-6 text-sm font-bold text-white shadow-[0_8px_20px_rgba(0,130,251,0.3)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_28px_rgba(0,130,251,0.4)]"
                        >
                            <Sparkles className="h-4 w-4" />
                            Start Free
                        </Link>
                    </div>

                    <button
                        type="button"
                        aria-label="Open menu"
                        onClick={() => setMobileMenuOpen((open) => !open)}
                        className="grid h-11 w-11 place-items-center rounded-2xl border border-slate-200 bg-white text-slate-800 shadow-sm lg:hidden hover:bg-slate-50"
                    >
                        <Menu className="h-5 w-5" />
                    </button>
                </nav>
            </header>

            {mobileMenuOpen && (
                <div className="fixed inset-0 z-[70] lg:hidden">
                    <button
                        type="button"
                        aria-label="Close menu backdrop"
                        onClick={() => setMobileMenuOpen(false)}
                        className="absolute inset-0 bg-slate-950/45 backdrop-blur-sm"
                    />

                    <aside className="absolute top-3 right-3 bottom-3 flex w-[min(360px,calc(100vw-24px))] flex-col overflow-hidden rounded-[32px] border border-white/70 bg-white/95 shadow-[0_30px_90px_rgba(15,23,42,0.28)] backdrop-blur-2xl">
                        <div className="relative overflow-hidden border-b border-blue-100 bg-[linear-gradient(135deg,#ffffff_0%,#eaf5ff_100%)] p-5">
                            <div className="pointer-events-none absolute -top-16 -right-16 h-36 w-36 rounded-full bg-[#0082fb]/18 blur-3xl" />
                            <div className="relative flex items-center justify-between gap-4">
                                <Link
                                    href="/"
                                    onClick={() => setMobileMenuOpen(false)}
                                    className="flex items-center gap-3"
                                >
                                    <span className="grid h-12 w-28 place-items-center rounded-xl border border-blue-100 bg-white shadow-sm">
                                        <img
                                            src={logoPath}
                                            alt={brandName}
                                            className="h-10 w-24 object-contain"
                                        />
                                    </span>
                                </Link>

                                <button
                                    type="button"
                                    aria-label="Close menu"
                                    onClick={() => setMobileMenuOpen(false)}
                                    className="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-blue-50 hover:text-[#0082fb]"
                                >
                                    <X className="h-5 w-5" />
                                </button>
                            </div>
                        </div>

                        <div className="flex-1 overflow-y-auto p-5">
                            <p className="mb-3 text-xs font-extrabold tracking-[0.2em] text-slate-400 uppercase">
                                Navigation
                            </p>
                            <div className="grid gap-2">
                                {navItems.map(({ name, href, icon: Icon }) => (
                                    <Link
                                        key={name}
                                        href={href}
                                        onClick={() => setMobileMenuOpen(false)}
                                        className={`group flex items-center justify-between rounded-2xl border px-4 py-3.5 text-base font-extrabold shadow-sm transition hover:-translate-y-0.5 ${url === href
                                            ? 'border-blue-200 bg-blue-50 text-[#0082fb]'
                                            : 'border-slate-100 bg-white text-slate-700 hover:border-blue-100 hover:bg-blue-50/60 hover:text-[#0082fb]'
                                            }`}
                                    >
                                        <span className="flex items-center gap-3">
                                            <span className="grid h-10 w-10 place-items-center rounded-xl bg-blue-50 text-[#0082fb] transition group-hover:bg-white">
                                                <Icon className="h-4 w-4" />
                                            </span>
                                            {name}
                                        </span>
                                        <ArrowRight className="h-4 w-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-[#0082fb]" />
                                    </Link>
                                ))}
                            </div>
                        </div>

                        <div className="border-t border-blue-100 bg-blue-50/50 p-5">
                            <Link
                                href="/website/demo"
                                onClick={() => setMobileMenuOpen(false)}
                                className="flex h-12 items-center justify-center gap-2 rounded-2xl bg-[#0082fb] px-5 text-base font-extrabold text-white shadow-[0_12px_28px_rgba(0,130,251,0.3)] transition hover:bg-[#006fd6]"
                            >
                                <Sparkles className="h-4 w-4" />
                                Start Free Trial
                            </Link>
                            <Link
                                href="/login"
                                onClick={() => setMobileMenuOpen(false)}
                                className="mt-3 flex h-11 items-center justify-center gap-2 rounded-2xl border border-blue-100 bg-white px-5 text-sm font-extrabold text-slate-700 transition hover:text-[#0082fb]"
                            >
                                <LogIn className="h-4 w-4" />
                                Log In to Dashboard
                            </Link>
                        </div>
                    </aside>
                </div>
            )}

            <main className="min-h-screen min-w-0 overflow-x-hidden pt-[96px]">
                {children}
            </main>

            <footer className="relative z-40 bg-white pt-10">
                <div style={footerSurfaceStyle} className="overflow-hidden text-slate-800">
                    <div className="mx-auto max-w-[1280px] px-6 pt-12 pb-0 lg:px-8">
                        <div className="grid gap-10 border-b border-blue-100/80 pb-12 lg:grid-cols-12 lg:gap-12">
                            <div className="lg:col-span-4">
                                <Link href="/" className="inline-flex items-center">
                                    <div className="flex h-12 w-auto shrink-0 items-center justify-center rounded-2xl border border-blue-100 bg-white px-4 py-1.5 shadow-sm">
                                        <img src={logoPath} alt={brandName} className="h-9 w-auto max-w-full object-contain" />
                                    </div>
                                </Link>
                                <p className="mt-4 max-w-sm text-sm font-medium leading-relaxed text-slate-600">
                                    Dhanode is the modern AI CRM and WhatsApp automation platform designed to turn leads into loyal customers instantly.
                                </p>
                                <div className="mt-6 flex items-center gap-3 text-slate-500">
                                    <a href="#" className="grid h-9 w-9 place-items-center rounded-full border border-blue-100 bg-white transition hover:border-[#0082fb] hover:bg-blue-50 hover:text-[#0082fb]">
                                        <Twitter className="h-4 w-4" />
                                    </a>
                                    <a href="#" className="grid h-9 w-9 place-items-center rounded-full border border-blue-100 bg-white transition hover:border-[#0082fb] hover:bg-blue-50 hover:text-[#0082fb]">
                                        <Linkedin className="h-4 w-4" />
                                    </a>
                                    <a href="#" className="grid h-9 w-9 place-items-center rounded-full border border-blue-100 bg-white transition hover:border-[#0082fb] hover:bg-blue-50 hover:text-[#0082fb]">
                                        <Facebook className="h-4 w-4" />
                                    </a>
                                    <a href="#" className="grid h-9 w-9 place-items-center rounded-full border border-blue-100 bg-white transition hover:border-[#0082fb] hover:bg-blue-50 hover:text-[#0082fb]">
                                        <Instagram className="h-4 w-4" />
                                    </a>
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-5">
                                <FooterColumn
                                    title="Product"
                                    items={[
                                        ['Home', '/'],
                                        ['Features', '/website/features'],
                                        ['Pricing', '/website/pricing'],
                                        ['Blogs', '/website/blogs'],
                                    ]}
                                />
                                <FooterColumn
                                    title="Company"
                                    items={[
                                        ['Our Story', '/website/about'],
                                        ['Contact Us', '/website/contact'],
                                        ['Book a Demo', '/website/demo'],
                                    ]}
                                />
                                <FooterColumn
                                    title="Legal & Safety"
                                    items={[
                                        ['Terms & Conditions', '/terms-and-conditions'],
                                        ['Privacy Policy', '/privacy-policy'],
                                        ['Account Deletion', '/account-deletion-request'],
                                    ]}
                                />
                            </div>

                            <div className="lg:col-span-3">
                                <h3 className="text-sm font-bold tracking-wider text-slate-900 uppercase">
                                    Subscribe to Insights
                                </h3>
                                <p className="mt-2 text-xs text-slate-600">
                                    Get the latest growth tactics, AI automation guides, and feature releases.
                                </p>
                                {emailSubscribed ? (
                                    <div className="mt-4 flex items-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-bold text-emerald-800">
                                        <Check className="h-4 w-4 text-emerald-600" />
                                        Thank you for subscribing!
                                    </div>
                                ) : (
                                    <form onSubmit={handleNewsletterSubmit} className="mt-4 flex flex-col gap-2">
                                        <div className="relative flex items-center">
                                            <Mail className="absolute left-3.5 h-4 w-4 text-slate-400" />
                                            <input
                                                type="email"
                                                required
                                                value={subscribedEmail}
                                                onChange={(e) => setSubscribedEmail(e.target.value)}
                                                placeholder="Enter your email"
                                                className="w-full rounded-2xl border border-blue-100 bg-white py-2.5 pr-4 pl-10 text-xs font-medium text-slate-800 placeholder-slate-400 shadow-sm focus:border-[#0082fb] focus:ring-2 focus:ring-[#0082fb]/20 focus:outline-none"
                                            />
                                        </div>
                                        <button
                                            type="submit"
                                            className="flex h-9 items-center justify-center gap-2 rounded-2xl bg-[#0082fb] text-xs font-bold text-white shadow-sm transition hover:bg-[#0066d6]"
                                        >
                                            <Send className="h-3.5 w-3.5" />
                                            Subscribe Free
                                        </button>
                                    </form>
                                )}
                            </div>
                        </div>

                        <div
                            className="relative flex flex-col items-center justify-between gap-4 border-t border-blue-100/60 py-6 sm:flex-row"
                            style={footerBottomStyle}
                        >
                            <p className="text-center text-xs font-medium text-slate-500 sm:text-left">
                                &copy; {new Date().getFullYear()} {brandName} Inc. All rights reserved. Made for growth teams worldwide.
                            </p>

                            <div className="flex items-center gap-6 text-xs font-semibold text-slate-600">
                                <Link href="/terms-and-conditions" className="transition hover:text-[#0082fb]">Terms</Link>
                                <Link href="/privacy-policy" className="transition hover:text-[#0082fb]">Privacy</Link>
                                <Link href="/website/contact" className="transition hover:text-[#0082fb]">Support</Link>
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    );
}

type FooterColumnItem = [string, string, boolean?];

function FooterColumn({
    title,
    items,
}: {
    title: string;
    items: FooterColumnItem[];
}) {
    return (
        <div>
            <h3 className="mb-4 text-xs font-bold tracking-wider text-slate-900 uppercase">
                {title}
            </h3>
            <ul className="space-y-2.5 text-xs font-medium">
                {items.map(([name, href, external]) => (
                    <li key={name}>
                        <Link
                            href={href}
                            className="inline-flex items-center gap-1.5 text-slate-600 transition hover:text-[#0082fb]"
                        >
                            {name}
                            {external && (
                                <ArrowRight className="h-3.5 w-3.5 -rotate-45" />
                            )}
                        </Link>
                    </li>
                ))}
            </ul>
        </div>
    );
}
