import { Head, Link } from '@inertiajs/react';
import { ArrowRight, Check, HelpCircle, Info, Zap } from 'lucide-react';
import { useState } from 'react';
import WebsiteLayout from '@/layouts/website-layout';

const plans = [
    {
        name: 'Starter',
        monthly: '₹2,499',
        annual: '₹1,999',
        body: 'For one small business ready for its first AI-powered WhatsApp.',
        cta: 'Book Starter Demo',
        featured: false,
        features: [
            '1 workspace',
            '1,000 AI replies / month',
            'WhatsApp setup guidance',
            'PDF and DOC knowledge upload',
            'Lead capture basics',
        ],
    },
    {
        name: 'Growth',
        monthly: '₹6,999',
        annual: '₹5,599',
        body: 'For teams where slow follow-up is already costing them real money.',
        cta: 'Book Growth Demo',
        featured: true,
        features: [
            '5 team workflows',
            '10,000 AI replies / month',
            'WhatsApp automation + campaigns',
            'Excel and CSV knowledge',
            'Hot lead notifications',
            'Human handover rules',
        ],
    },
    {
        name: 'Agency',
        monthly: 'Custom',
        annual: 'Custom',
        body: 'For agencies and franchises running many businesses on one panel.',
        cta: 'Contact Sales',
        featured: false,
        features: [
            'Multi-business admin panel',
            'Custom message volume',
            'Dedicated onboarding',
            'Advanced permissions',
            'Priority support',
        ],
    },
];

const faqs = [
    [
        'Can I change my plan later?',
        'Yes. You can upgrade or downgrade as your message volume, contacts, and workflows grow.',
    ],
    [
        'Is there a free trial?',
        'Yes. You can book a free demo and test the product flow before committing to a paid plan.',
    ],
    [
        'Can you set up WhatsApp for me?',
        'Yes. The demo and onboarding flow can guide you through WhatsApp connection and customer follow-up setup.',
    ],
    [
        'Can this work for India, UAE, or US teams?',
        'Yes. Dhanode is designed for WhatsApp-first service, sales, and operations teams that need clean follow-up across markets.',
    ],
];

export default function Pricing() {
    const [annual, setAnnual] = useState(true);

    return (
        <WebsiteLayout>
            <Head title="Pricing - Dhanode" />

            {/* Hero Section */}
            <section className="relative overflow-hidden bg-[linear-gradient(180deg,#ffffff_0%,#f0f8ff_60%,#ffffff_100%)] px-5 pb-16 pt-24 text-center">
                <div className="pointer-events-none absolute inset-0">
                    <div className="absolute top-10 left-[15%] h-96 w-96 rounded-full bg-[#0082fb]/12 blur-[120px]" />
                    <div className="absolute top-32 right-[10%] h-[400px] w-[400px] rounded-full bg-cyan-300/18 blur-[130px]" />
                    <div className="absolute inset-0 bg-[linear-gradient(rgba(0,130,251,0.03)_1px,transparent_1px),linear-gradient(90deg,rgba(0,130,251,0.03)_1px,transparent_1px)] bg-[length:64px_64px]" />
                </div>

                <div className="relative mx-auto max-w-[1140px]">
                    <span className="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-white/80 px-4 py-2 text-xs font-black tracking-wider text-[#0082fb] shadow-[0_10px_30px_rgba(0,130,251,0.08)] backdrop-blur-xl uppercase">
                        <Zap className="h-4 w-4" />
                        Honest pricing. No hidden surprises.
                    </span>
                    <h1 className="mx-auto mt-6 max-w-4xl text-[clamp(42px,6vw,76px)] leading-[0.96] font-black tracking-[-0.05em] text-slate-900">
                        Start small. Upgrade when the leads flood in.
                    </h1>
                    <p className="mx-auto mt-6 max-w-2xl text-lg leading-8 text-slate-600">
                        Start with one workspace today — add volume, workflows, handover and multi-business control only when you need them.
                    </p>

                    {/* Annual Billing Toggle */}
                    <div className="mx-auto mt-10 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white p-1.5 shadow-sm backdrop-blur-xl">
                        <button
                            type="button"
                            onClick={() => setAnnual(false)}
                            className={`rounded-full px-6 py-2.5 text-xs font-black transition-all ${!annual
                                ? 'bg-[#0082fb] text-white shadow-md'
                                : 'text-slate-600 hover:text-slate-900'
                                }`}
                        >
                            Monthly Billing
                        </button>
                        <button
                            type="button"
                            onClick={() => setAnnual(true)}
                            className={`rounded-full px-6 py-2.5 text-xs font-black transition-all ${annual
                                ? 'bg-[#0082fb] text-white shadow-md'
                                : 'text-slate-600 hover:text-slate-900'
                                }`}
                        >
                            Annual Billing (Save 20%)
                        </button>
                    </div>
                </div>
            </section>

            {/* Pricing Cards */}
            <section className="relative bg-slate-50/70 border-t border-slate-100 px-5 py-20">
                <div className="relative mx-auto grid max-w-[1240px] gap-8 grid-cols-1 md:grid-cols-3 md:items-stretch">
                    {plans.map((plan) => (
                        <article
                            key={plan.name}
                            className={`group relative flex flex-col justify-between rounded-[32px] p-8 transition-all duration-300 ${plan.featured
                                ? 'border-2 border-[#0082fb] bg-gradient-to-b from-white via-blue-50/40 to-white shadow-[0_24px_70px_rgba(0,130,251,0.18)] md:-translate-y-3'
                                : 'border border-slate-200 bg-white shadow-sm hover:-translate-y-2 hover:border-blue-200 hover:shadow-xl'
                                }`}
                        >
                            {plan.featured && (
                                <div className="absolute -top-4 left-1/2 -translate-x-1/2">
                                    <span className="inline-flex rounded-full bg-gradient-to-r from-[#0082fb] to-cyan-500 px-4 py-1.5 text-xs font-black tracking-[0.16em] text-white uppercase shadow-[0_8px_20px_rgba(0,130,251,0.3)]">
                                        Most popular
                                    </span>
                                </div>
                            )}
                            <div>
                                <h2 className="text-3xl font-black text-slate-900 tracking-tight">
                                    {plan.name}
                                </h2>
                                <p className="mt-3 text-sm leading-relaxed text-slate-600 min-h-[44px]">
                                    {plan.body}
                                </p>
                                <div className="mt-8 flex items-baseline gap-2 border-b border-slate-100 pb-8">
                                    <span className="text-[clamp(40px,4vw,56px)] leading-none font-black tracking-tighter text-slate-900">
                                        {annual ? plan.annual : plan.monthly}
                                    </span>
                                    {plan.monthly !== 'Custom' && (
                                        <span className="text-xs font-extrabold text-slate-400">
                                            /month
                                        </span>
                                    )}
                                </div>

                                <div className="mt-8">
                                    <p className="text-xs font-black tracking-[0.18em] text-slate-400 uppercase">
                                        What's included
                                    </p>
                                    <ul className="mt-5 space-y-3.5">
                                        {plan.features.map((feature) => (
                                            <li
                                                key={feature}
                                                className="flex gap-3 text-xs font-bold text-slate-700"
                                            >
                                                <span className="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-blue-50 text-[#0082fb]">
                                                    <Check className="h-3 w-3" />
                                                </span>
                                                {feature}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            </div>

                            <div className="mt-10">
                                <Link
                                    href={
                                        plan.name === 'Agency'
                                            ? '/website/contact'
                                            : '/website/demo'
                                    }
                                    className={`group/btn flex h-14 w-full items-center justify-center gap-2 rounded-2xl text-sm font-black transition-all ${plan.featured
                                        ? 'bg-[#0082fb] text-white shadow-[0_12px_28px_rgba(0,130,251,0.25)] hover:bg-[#006fd6] hover:shadow-[0_16px_36px_rgba(0,130,251,0.35)]'
                                        : 'bg-slate-50 border border-slate-200 text-slate-800 hover:border-[#0082fb] hover:bg-white hover:text-[#0082fb]'
                                        }`}
                                >
                                    {plan.cta}
                                    <ArrowRight className="h-4 w-4 transition-transform group-hover/btn:translate-x-1" />
                                </Link>
                            </div>
                        </article>
                    ))}
                </div>
            </section>

            {/* Compare Table */}
            <section className="bg-white px-5 py-24">
                <div className="mx-auto max-w-[1040px]">
                    <div className="text-center">
                        <p className="text-sm font-black tracking-[0.24em] text-[#0082fb] uppercase">
                            Detailed features
                        </p>
                        <h2 className="mt-4 text-[clamp(34px,4vw,52px)] font-black tracking-tight text-slate-900">
                            Compare core limits
                        </h2>
                    </div>

                    <div className="mt-12 overflow-hidden rounded-[24px] border border-slate-200 bg-white shadow-[0_20px_60px_rgba(15,23,42,0.04)]">
                        <table className="w-full min-w-[760px] text-left text-sm">
                            <thead className="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    {[
                                        'Feature',
                                        'Starter',
                                        'Growth',
                                        'Agency',
                                    ].map((header) => (
                                        <th
                                            key={header}
                                            className="px-6 py-5 font-black text-slate-900 uppercase tracking-wide text-xs"
                                        >
                                            {header}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {[
                                    [
                                        'Workspaces / workflows',
                                        '1',
                                        '5',
                                        'Custom',
                                    ],
                                    [
                                        'Monthly replies',
                                        '1,000',
                                        '10,000',
                                        'Custom',
                                    ],
                                    ['WhatsApp setup', 'Yes', 'Yes', 'Yes'],
                                    [
                                        'Social post workflows',
                                        'Basic',
                                        'Yes',
                                        'Custom',
                                    ],
                                    [
                                        'Human handover',
                                        'Basic',
                                        'Advanced',
                                        'Custom',
                                    ],
                                ].map((row) => (
                                    <tr
                                        key={row[0]}
                                        className="border-b border-slate-100 last:border-0 hover:bg-slate-50/50 transition"
                                    >
                                        {row.map((cell, index) => (
                                            <td
                                                key={cell}
                                                className={`px-6 py-5 ${index === 0
                                                    ? 'font-black text-slate-900'
                                                    : 'font-semibold text-slate-600'
                                                    }`}
                                            >
                                                {index === 0 ? (
                                                    <span className="inline-flex items-center gap-2">
                                                        {cell}
                                                        <Info className="h-4 w-4 text-slate-400" />
                                                    </span>
                                                ) : (
                                                    cell
                                                )}
                                            </td>
                                        ))}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {/* FAQs */}
            <section className="bg-[linear-gradient(180deg,#ffffff_0%,#f5faff_100%)] px-5 py-24">
                <div className="mx-auto max-w-[820px]">
                    <div className="text-center">
                        <span className="grid mx-auto h-16 w-16 place-items-center rounded-2xl bg-blue-50 text-[#0082fb] shadow-sm">
                            <HelpCircle className="h-8 w-8" />
                        </span>
                        <h2 className="mt-6 text-[clamp(32px,4vw,48px)] font-black tracking-tight text-slate-900">
                            Pricing questions
                        </h2>
                    </div>
                    <div className="mt-12 grid gap-5">
                        {faqs.map(([q, a]) => (
                            <article
                                key={q}
                                className="rounded-[24px] border border-white/60 bg-white/80 p-6 shadow-sm backdrop-blur-xl transition hover:-translate-y-0.5 hover:shadow-[0_12px_32px_rgba(0,130,251,0.06)] md:p-8"
                            >
                                <h3 className="text-xl font-black tracking-[-0.02em] text-slate-900">
                                    {q}
                                </h3>
                                <p className="mt-3 leading-7 text-slate-600">
                                    {a}
                                </p>
                            </article>
                        ))}
                    </div>
                    <div className="mt-12 text-center">
                        <Link
                            href="/website/contact"
                            className="group inline-flex h-14 items-center justify-center gap-3 rounded-2xl bg-[#0082fb] px-8 text-base font-black text-white shadow-[0_14px_32px_rgba(0,130,251,0.25)] transition hover:-translate-y-1 hover:bg-[#006fd6]"
                        >
                            Ask sales
                            <ArrowRight className="h-5 w-5 transition group-hover:translate-x-1" />
                        </Link>
                    </div>
                </div>
            </section>
        </WebsiteLayout >
    );
}
