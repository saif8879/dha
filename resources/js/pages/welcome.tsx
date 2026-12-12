import { Head, Link, usePage } from '@inertiajs/react';
import {
    Activity,
    ArrowRight,
    Globe,
    Lock,
    ShieldCheck,
    Zap,
} from 'lucide-react';
import { todayInKolkata } from '@/lib/utils';
import { dashboard, login } from '@/routes';

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Welcome | Dhanode" />
            <div className="relative min-h-screen overflow-hidden bg-slate-50 font-sans text-slate-900 selection:bg-indigo-500/20">
                {/* Dynamic Background Elements for Glassmorphism (Light Theme) */}
                <div className="pointer-events-none absolute top-[-20%] left-[-10%] h-[60%] w-[60%] rounded-full bg-indigo-300/40 mix-blend-multiply blur-[120px]" />
                <div className="pointer-events-none absolute right-[-10%] bottom-[-20%] h-[50%] w-[50%] rounded-full bg-blue-300/30 mix-blend-multiply blur-[120px]" />
                <div className="pointer-events-none absolute top-[30%] left-[40%] h-[30%] w-[30%] rounded-full bg-purple-300/30 mix-blend-multiply blur-[100px]" />

                {/* Navbar */}
                <header className="relative z-10 mx-auto flex w-full max-w-7xl items-center justify-between px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
                    <div className="flex items-center gap-1 sm:gap-2">
                        <img
                            src="/assets/images/logo-mark.png"
                            alt="Dhanode Logo"
                            className="h-20 w-auto object-contain drop-shadow-sm sm:h-28"
                        />
                        <div className="mt-1 sm:mt-0">
                            <div className="text-lg font-medium tracking-tight text-slate-900 sm:text-xl">
                                Dhanode
                            </div>
                            <div className="mt-0.5 hidden text-[0.60rem] font-medium tracking-[0.2em] text-indigo-600/80 uppercase sm:block sm:text-[0.65rem]">
                                Secure AI Automation
                            </div>
                        </div>
                    </div>
                    <nav className="flex items-center gap-3 text-xs font-medium sm:gap-4 sm:text-sm">
                        {auth.user ? (
                            <Link
                                href={dashboard()}
                                className="group relative inline-flex items-center justify-center overflow-hidden rounded-full bg-indigo-600 px-4 py-2 text-white shadow-[0_4px_15px_rgba(79,70,229,0.3)] transition-all hover:-translate-y-0.5 hover:bg-indigo-500 hover:shadow-[0_4px_25px_rgba(79,70,229,0.4)] sm:px-6 sm:py-2.5"
                            >
                                <span className="relative z-10 flex items-center gap-1.5 sm:gap-2">
                                    Dashboard{' '}
                                    <ArrowRight className="h-3 w-3 transition-transform group-hover:translate-x-1 sm:h-4 sm:w-4" />
                                </span>
                            </Link>
                        ) : (
                            <Link
                                href={login()}
                                className="group relative inline-flex items-center justify-center overflow-hidden rounded-full border border-slate-200/60 bg-white/60 px-4 py-2 text-slate-700 shadow-sm backdrop-blur-md transition-all hover:-translate-y-0.5 hover:border-slate-300 hover:bg-white/90 sm:px-6 sm:py-2.5"
                            >
                                <span className="relative z-10 flex items-center gap-1.5 sm:gap-2">
                                    Log in{' '}
                                    <Lock className="h-3 w-3 text-indigo-500 sm:h-3.5 sm:w-3.5" />
                                </span>
                            </Link>
                        )}
                    </nav>
                </header>

                <main className="relative z-10 mx-auto grid max-w-7xl items-center gap-10 px-4 py-8 sm:gap-16 sm:px-6 sm:py-12 lg:grid-cols-[1.1fr_0.9fr] lg:px-8 lg:py-24">
                    {/* Left Column: Hero Content */}
                    <section className="space-y-8 sm:space-y-10">
                        <div className="space-y-4 sm:space-y-6">
                            <div className="inline-flex items-center gap-2 rounded-full border border-indigo-200 bg-white/60 px-3 py-1 text-[0.65rem] font-medium tracking-wider text-indigo-700 uppercase shadow-[0_2px_10px_rgba(79,70,229,0.08)] backdrop-blur-md transition-all hover:border-indigo-300 hover:bg-white sm:px-4 sm:py-1.5 sm:text-xs">
                                <ShieldCheck className="h-3 w-3 sm:h-3.5 sm:w-3.5" />
                                <span>Enterprise-Grade Trust</span>
                            </div>
                            <h1 className="max-w-3xl text-3xl font-medium tracking-tight text-slate-900 sm:text-4xl lg:text-5xl lg:leading-[1.16]">
                                WhatsApp support powered by{' '}
                                <span className="bg-gradient-to-r from-indigo-600 to-blue-600 bg-clip-text text-transparent">
                                    Background AI
                                </span>
                            </h1>
                            <p className="max-w-2xl text-base leading-relaxed text-slate-600 sm:text-lg">
                                Connect your business sessions securely, train
                                robust business assistants, and queue every
                                incoming message with real-time, encrypted
                                connection management.
                            </p>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2 sm:gap-5">
                            {[
                                {
                                    icon: Zap,
                                    title: 'Asynchronous By Default',
                                    body: 'Webhook responses remain instant while AI generation is offloaded securely to background queues.',
                                },
                                {
                                    icon: Globe,
                                    title: 'Provider Agnostic',
                                    body: 'Switch seamlessly between OpenAI, Gemini, or local Ollama without touching your core application code.',
                                },
                            ].map((item) => (
                                <div
                                    key={item.title}
                                    className="group relative overflow-hidden rounded-2xl border border-white/60 bg-white/50 p-5 backdrop-blur-xl transition-all duration-500 hover:-translate-y-1 hover:border-white hover:bg-white/80 hover:shadow-[0_12px_40px_rgba(0,0,0,0.06)] sm:rounded-3xl sm:p-6"
                                >
                                    <div className="absolute inset-0 bg-gradient-to-br from-indigo-50/50 to-transparent opacity-0 transition-opacity duration-500 group-hover:opacity-100" />
                                    <div className="relative z-10">
                                        <div className="mb-4 flex size-10 items-center justify-center rounded-xl border border-slate-100 bg-white text-indigo-600 shadow-sm transition-transform duration-500 group-hover:scale-110 sm:mb-5 sm:size-12 sm:rounded-2xl">
                                            <item.icon className="h-5 w-5 sm:h-6 sm:w-6" />
                                        </div>
                                        <h2 className="text-base font-medium text-slate-900 sm:text-lg">
                                            {item.title}
                                        </h2>
                                        <p className="mt-2 text-sm leading-relaxed text-slate-600 sm:mt-3">
                                            {item.body}
                                        </p>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>

                    {/* Right Column: Glassmorphic Visual/Workflow */}
                    <section className="relative lg:pl-8">
                        {/* Decorative background glow for the card */}
                        <div className="pointer-events-none absolute inset-0 top-1/2 left-1/2 h-[80%] w-[80%] -translate-x-1/2 -translate-y-1/2 rounded-full bg-indigo-200/50 blur-[100px]" />

                        <div className="relative rounded-[2rem] border border-white/80 bg-white/40 p-5 shadow-[0_24px_60px_rgba(0,0,0,0.08),inset_0_1px_0_rgba(255,255,255,1)] backdrop-blur-3xl transition-transform duration-700 hover:scale-[1.02] sm:rounded-[2.5rem] sm:p-8">
                            <div className="mb-5 flex items-center justify-between border-b border-slate-200/60 pb-5 sm:mb-6 sm:pb-6">
                                <div>
                                    <div className="flex items-center gap-1.5 text-[0.60rem] font-medium tracking-[0.2em] text-indigo-600 uppercase sm:gap-2 sm:text-[0.65rem]">
                                        <div className="size-2 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.5)]" />
                                        Live Workflow
                                    </div>
                                    <div className="mt-1 text-xl font-medium tracking-tight text-slate-900 sm:mt-2 sm:text-2xl">
                                        System Architecture
                                    </div>
                                </div>
                                <div className="hidden rounded-xl border border-white bg-white/60 p-2 shadow-sm sm:block sm:rounded-2xl sm:p-3.5">
                                    <Activity className="h-5 w-5 text-indigo-600 sm:h-7 sm:w-7" />
                                </div>
                            </div>

                            <div className="space-y-2.5 sm:space-y-3">
                                {[
                                    {
                                        text: 'Customer sends a WhatsApp message',
                                        active: true,
                                    },
                                    {
                                        text: 'Node service securely forwards webhook',
                                        active: false,
                                    },
                                    {
                                        text: 'Dhanode queues AI generation instantly',
                                        active: false,
                                    },
                                    {
                                        text: 'Worker generates an intelligent reply',
                                        active: false,
                                    },
                                    {
                                        text: 'System dispatches outbound WhatsApp message',
                                        active: false,
                                    },
                                ].map((step, index) => (
                                    <div
                                        key={step.text}
                                        className="group flex items-center gap-3 rounded-xl border border-white/40 bg-white/50 p-3 shadow-[0_2px_10px_rgba(0,0,0,0.02)] transition-all duration-300 hover:-translate-y-0.5 hover:border-white hover:bg-white sm:gap-4 sm:rounded-2xl sm:p-4"
                                    >
                                        <div
                                            className={`flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-medium shadow-sm transition-colors duration-300 sm:size-8 sm:text-sm ${step.active ? 'bg-indigo-600 text-white shadow-[0_4px_15px_rgba(79,70,229,0.3)]' : 'bg-white text-slate-500 group-hover:bg-indigo-50 group-hover:text-indigo-600'}`}
                                        >
                                            {index + 1}
                                        </div>
                                        <p
                                            className={`text-xs leading-relaxed transition-colors duration-300 sm:text-sm ${step.active ? 'font-medium text-slate-900' : 'text-slate-600 group-hover:text-slate-800'}`}
                                        >
                                            {step.text}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>
                </main>

                <footer className="mt-20 border-t border-slate-200/60 bg-white/50 py-8 backdrop-blur-sm">
                    <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 sm:flex-row sm:px-6 lg:px-8">
                        <p className="text-sm text-slate-500">
                            &copy; {todayInKolkata().slice(0, 4)} Dhanode.
                            All rights reserved.
                        </p>
                        <div className="flex gap-6 text-sm font-medium text-slate-600">
                            <Link
                                href="/terms-and-conditions"
                                className="transition-colors hover:text-indigo-600"
                            >
                                Terms & Conditions
                            </Link>
                            <Link
                                href="/privacy-policy"
                                className="transition-colors hover:text-indigo-600"
                            >
                                Privacy Policy
                            </Link>
                        </div>
                    </div>
                </footer>
            </div>
        </>
    );
}
