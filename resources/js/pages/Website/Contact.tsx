import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    Clock3,
    Globe2,
    Mail,
    MapPin,
    MessageSquare,
    Phone,
    Send,
    ShieldCheck,
    Sparkles,
    UserRound,
} from 'lucide-react';
import { useEffect, type ComponentType } from 'react';
import Swal from 'sweetalert2';
import WebsiteLayout from '@/layouts/website-layout';

const contactCards = [
    {
        icon: Mail,
        title: 'Email',
        body: 'connect@dhanode.com',
        note: 'For product, pricing and onboarding — fast replies.',
        href: 'mailto:connect@dhanode.com',
    },
    {
        icon: Phone,
        title: 'Call',
        body: '+91 99110 75977',
        note: 'For urgent demo or setup help, talk to a real human.',
        href: 'tel:+919911075977',
    },
    {
        icon: MapPin,
        title: 'Office',
        body: 'Noida, India',
        note: 'Serving India, UAE, and global WhatsApp-first teams.',
    },
];

const trustPoints = [
    { label: 'India, UAE & global-ready', icon: Globe2 },
    { label: 'Reply in business context', icon: MessageSquare },
    { label: 'Privacy-aware setup', icon: ShieldCheck },
    { label: 'Fast demo planning', icon: Clock3 },
];

const inputClass =
    'mt-2 w-full rounded-2xl border border-blue-100 bg-white px-4 py-3.5 text-slate-900 outline-none shadow-sm shadow-blue-950/[0.03] transition placeholder:text-slate-400 focus:border-[#0082fb] focus:ring-4 focus:ring-[#0082fb]/10';

export default function Contact() {
    const { flash } = usePage<{ flash?: { success?: string } }>().props;
    const form = useForm({
        full_name: '',
        phone: '',
        email: '',
        business_name: '',
        message: '',
    });

    useEffect(() => {
        if (flash?.success) {
            Swal.fire({
                title: 'Message Sent!',
                text: flash.success,
                icon: 'success',
                confirmButtonText: 'OK',
                confirmButtonColor: '#0082fb',
                customClass: {
                    popup: 'rounded-3xl p-6 font-sans',
                    confirmButton: 'rounded-2xl px-6 py-3 font-extrabold text-white',
                },
            });
        }
    }, [flash?.success]);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/website/contact', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                Swal.fire({
                    title: 'Message Sent!',
                    text: 'Thank you! Your message has been sent to connect@dhanode.com. Our team will contact you shortly.',
                    icon: 'success',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#0082fb',
                    customClass: {
                        popup: 'rounded-3xl p-6 font-sans',
                        confirmButton: 'rounded-2xl px-6 py-3 font-extrabold text-white',
                    },
                });
            },
        });
    };

    return (
        <WebsiteLayout>
            <Head title="Contact - Dhanode" />

            <section className="relative overflow-hidden bg-[linear-gradient(180deg,#ffffff_0%,#f0f8ff_100%)] px-5 pb-20 pt-20">
                <div className="pointer-events-none absolute inset-0">
                    <div className="absolute top-10 left-[8%] h-80 w-80 rounded-full bg-[#0082fb]/12 blur-[100px]" />
                    <div className="absolute right-[6%] bottom-24 h-96 w-96 rounded-full bg-cyan-300/15 blur-[120px]" />
                    <div className="absolute inset-0 bg-[linear-gradient(rgba(0,130,251,0.035)_1px,transparent_1px),linear-gradient(90deg,rgba(0,130,251,0.035)_1px,transparent_1px)] bg-[length:72px_72px]" />
                </div>

                <div className="relative mx-auto max-w-[1240px]">
                    <div className="mx-auto max-w-3xl text-center">
                        <span className="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-white/80 px-4 py-2 text-sm font-extrabold text-[#0082fb] shadow-[0_10px_30px_rgba(0,130,251,0.08)] backdrop-blur-xl">
                            <Sparkles className="h-4 w-4" />
                            Talk to Dhanode
                        </span>
                        <h1 className="mt-6 text-[clamp(40px,6vw,76px)] leading-[0.98] font-black tracking-[-0.05em] text-slate-900">
                            Let’s find where your{' '}
                            <span className="bg-gradient-to-r from-[#0082fb] via-[#2563eb] to-cyan-500 bg-clip-text text-transparent">
                                leads leak.
                            </span>
                        </h1>
                        <p className="mx-auto mt-6 max-w-2xl text-lg leading-8 text-slate-600">
                            Tell us how your team handles enquiries, follow-ups
                            and handovers today — we'll map the exact Dhanode
                            setup you need.
                        </p>
                    </div>

                    <div className="mt-12 grid gap-6 lg:grid-cols-3">
                        {contactCards.map((card) => (
                            <ContactCard key={card.title} {...card} />
                        ))}
                    </div>

                    <div className="mt-8 grid gap-8 lg:grid-cols-[0.86fr_1.14fr] lg:items-stretch">
                        <div className="relative overflow-hidden rounded-[34px] border border-blue-100 bg-white/88 p-6 shadow-[0_24px_70px_rgba(15,71,122,0.10)] backdrop-blur-xl md:p-8">
                            <div className="absolute -top-20 -right-20 h-60 w-60 rounded-full bg-[#0082fb]/14 blur-3xl" />
                            <div className="absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-cyan-300/16 blur-3xl" />

                            <div className="relative">
                                <p className="text-sm font-extrabold tracking-[0.22em] text-[#0082fb] uppercase">
                                    What happens next
                                </p>
                                <h2 className="mt-3 text-[clamp(30px,4vw,46px)] leading-tight font-black tracking-[-0.04em] text-slate-900">
                                    You bring the problem. We build the
                                    workflow.
                                </h2>
                                <p className="mt-4 text-base leading-7 text-slate-600">
                                    No copy-paste demos here. We prepare around
                                    your business type, lead sources, WhatsApp
                                    flow and handover style.
                                </p>

                                <div className="mt-8 grid gap-3">
                                    {[
                                        [
                                            '1',
                                            'Share your customer flow',
                                            'Tell us where leads come from and what gets missed.',
                                        ],
                                        [
                                            '2',
                                            'See Dhanode mapped to it',
                                            'We show CRM, AI replies, routing, and follow-up.',
                                        ],
                                        [
                                            '3',
                                            'Choose the setup path',
                                            'Start simple or plan a full team workflow.',
                                        ],
                                    ].map(([step, title, body]) => (
                                        <div
                                            key={step}
                                            className="rounded-[22px] border border-blue-100 bg-white/85 p-4 shadow-sm"
                                        >
                                            <div className="flex gap-4">
                                                <span className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-[#0082fb] text-sm font-black text-white shadow-[0_10px_24px_rgba(0,130,251,0.22)]">
                                                    {step}
                                                </span>
                                                <span>
                                                    <span className="block font-extrabold text-slate-900">
                                                        {title}
                                                    </span>
                                                    <span className="mt-1 block text-sm leading-6 text-slate-500">
                                                        {body}
                                                    </span>
                                                </span>
                                            </div>
                                        </div>
                                    ))}
                                </div>

                                <div className="mt-8 grid grid-cols-2 gap-3">
                                    {trustPoints.map(
                                        ({ label, icon: Icon }) => (
                                            <div
                                                key={label}
                                                className="rounded-2xl border border-blue-100 bg-blue-50/65 p-4"
                                            >
                                                <Icon className="h-5 w-5 text-[#0082fb]" />
                                                <p className="mt-3 text-sm font-extrabold text-slate-700">
                                                    {label}
                                                </p>
                                            </div>
                                        ),
                                    )}
                                </div>
                            </div>
                        </div>

                        <div className="rounded-[34px] border border-blue-100 bg-white/90 p-5 shadow-[0_24px_70px_rgba(15,71,122,0.10)] backdrop-blur-xl md:p-8">
                            <div className="rounded-[28px] border border-blue-100 bg-[linear-gradient(180deg,#ffffff_0%,#f7fbff_100%)] p-6 md:p-8">
                                <div className="flex flex-col justify-between gap-4 md:flex-row md:items-start">
                                    <div>
                                        <p className="text-sm font-extrabold tracking-[0.22em] text-[#0082fb] uppercase">
                                            Send your details
                                        </p>
                                        <h2 className="mt-2 text-3xl font-black tracking-[-0.04em] text-slate-900 md:text-4xl">
                                             Two minutes. Start here.
                                         </h2>
                                     </div>
                                     <span className="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-extrabold text-emerald-700">
                                         <Clock3 className="h-4 w-4" />
                                         Fast reply
                                     </span>
                                 </div>

                                 <form
                                     onSubmit={handleSubmit}
                                     className="mt-6 space-y-5"
                                 >
                                     <div className="grid gap-5 md:grid-cols-2">
                                         <Field
                                             label="Full name"
                                             id="full_name"
                                             icon={UserRound}
                                             placeholder="Your name"
                                             value={form.data.full_name}
                                             onChange={(e) => form.setData('full_name', e.target.value)}
                                             error={form.errors.full_name}
                                         />
                                         <Field
                                             label="Phone"
                                             id="phone"
                                             type="tel"
                                             icon={Phone}
                                             placeholder="+91 99110 75977"
                                             value={form.data.phone}
                                             onChange={(e) => form.setData('phone', e.target.value)}
                                             error={form.errors.phone}
                                         />
                                     </div>

                                     <div className="grid gap-5 md:grid-cols-2">
                                         <Field
                                             label="Work email"
                                             id="email"
                                             type="email"
                                             icon={Mail}
                                             placeholder="you@company.com"
                                             value={form.data.email}
                                             onChange={(e) => form.setData('email', e.target.value)}
                                             error={form.errors.email}
                                         />
                                         <Field
                                             label="Business name"
                                             id="business_name"
                                             icon={Building2}
                                             placeholder="Company name"
                                             value={form.data.business_name}
                                             onChange={(e) => form.setData('business_name', e.target.value)}
                                             error={form.errors.business_name}
                                         />
                                     </div>

                                     <div>
                                         <label
                                             htmlFor="message"
                                             className="flex items-center gap-2 text-sm font-extrabold text-slate-800"
                                         >
                                             <MessageSquare className="h-4 w-4 text-[#0082fb]" />
                                             How can we help?
                                         </label>
                                         <textarea
                                             id="message"
                                             name="message"
                                             rows={5}
                                             value={form.data.message}
                                             onChange={(e) => form.setData('message', e.target.value)}
                                             className={`${inputClass} resize-none`}
                                             placeholder="Example: I want to automate WhatsApp enquiries for my sales team..."
                                         />
                                         {form.errors.message && (
                                             <p className="mt-1 text-xs font-bold text-red-600">{form.errors.message}</p>
                                         )}
                                     </div>

                                     <button
                                         type="submit"
                                         disabled={form.processing}
                                         className="group inline-flex h-14 w-full items-center justify-center gap-3 rounded-2xl bg-gradient-to-r from-[#0082fb] via-[#0578e6] to-cyan-500 px-6 text-base font-black text-white shadow-[0_18px_42px_rgba(0,130,251,0.28)] transition hover:-translate-y-1 hover:shadow-[0_22px_50px_rgba(0,130,251,0.34)] disabled:opacity-50"
                                     >
                                         {form.processing ? 'Sending Email...' : 'Send Message'}
                                         <Send className="h-5 w-5 transition group-hover:translate-x-1" />
                                     </button>
                                 </form>
                             </div>

                             <div className="mt-5 rounded-[24px] border border-blue-100 bg-blue-50/70 p-5">
                                 <div className="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                                     <div>
                                         <h3 className="text-xl font-black text-slate-900">
                                             Rather see it live first?
                                         </h3>
                                         <p className="mt-1 text-sm leading-6 text-slate-600">
                                             Skip the form — book a live
                                             walkthrough with the team.
                                         </p>
                                    </div>
                                    <Link
                                        href="/website/demo"
                                        className="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-2xl bg-white px-5 text-sm font-extrabold text-[#0082fb] shadow-sm transition hover:-translate-y-0.5"
                                    >
                                        Book demo
                                        <ArrowRight className="h-4 w-4" />
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </WebsiteLayout>
    );
}

function Field({
    label,
    id,
    type = 'text',
    icon: Icon,
    placeholder,
    value,
    onChange,
    error,
}: {
    label: string;
    id: string;
    type?: string;
    icon: ComponentType<{ className?: string }>;
    placeholder?: string;
    value: string;
    onChange: (e: React.ChangeEvent<HTMLInputElement>) => void;
    error?: string;
}) {
    return (
        <div>
            <label
                htmlFor={id}
                className="flex items-center gap-2 text-sm font-extrabold text-slate-800"
            >
                <Icon className="h-4 w-4 text-[#0082fb]" />
                {label}
            </label>
            <input
                id={id}
                name={id}
                type={type}
                value={value}
                onChange={onChange}
                className={inputClass}
                placeholder={placeholder}
            />
            {error && <p className="mt-1 text-xs font-bold text-red-600">{error}</p>}
        </div>
    );
}

function ContactCard({
    icon: Icon,
    title,
    body,
    note,
    href,
}: {
    icon: ComponentType<{ className?: string }>;
    title: string;
    body: string;
    note: string;
    href?: string;
}) {
    const content = (
        <div className="relative z-10 flex h-full items-start gap-4">
            <span className="grid h-13 w-13 shrink-0 place-items-center rounded-2xl bg-blue-50 text-[#0082fb] ring-1 ring-blue-100 transition-transform duration-300 group-hover:scale-110 group-hover:bg-[#0082fb] group-hover:text-white">
                <Icon className="h-6 w-6" />
            </span>
            <span>
                <span className="block text-xs font-black tracking-[0.18em] text-[#0082fb] uppercase">
                    {title}
                </span>
                <span className="mt-1 block text-lg font-black text-slate-900 transition-colors group-hover:text-[#0082fb]">
                    {body}
                </span>
                <span className="mt-2 block text-xs leading-relaxed text-slate-500">
                    {note}
                </span>
            </span>
        </div>
    );

    const className =
        'group relative overflow-hidden flex h-full gap-4 rounded-[28px] border border-blue-100 bg-white/90 p-6 shadow-sm backdrop-blur-xl transition-all duration-300 hover:-translate-y-2 hover:border-blue-300 hover:shadow-[0_24px_60px_rgba(0,130,251,0.14)]';

    if (href) {
        return (
            <a href={href} className={className}>
                <div className="absolute -top-12 -right-12 h-32 w-32 rounded-full bg-blue-50/60 blur-xl transition-transform duration-500 group-hover:scale-150" />
                {content}
            </a>
        );
    }

    return (
        <div className={className}>
            <div className="absolute -top-12 -right-12 h-32 w-32 rounded-full bg-blue-50/60 blur-xl transition-transform duration-500 group-hover:scale-150" />
            {content}
        </div>
    );
}
