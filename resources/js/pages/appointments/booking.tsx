import { Head } from '@inertiajs/react';
import { CalendarCheck, CheckCircle2 } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { apiFetch } from '@/lib/api';
import {
    APP_TIME_ZONE,
    formatDate,
    formatTime,
    kolkataDateTimeToIso,
    todayInKolkata,
} from '@/lib/utils';
import type { BookingLink, BookingSlot, Customer } from '@/types';

type Props = {
    bookingLink: BookingLink & { customer: Customer };
    bookingUrl: string;
    slots: BookingSlot[];
};

export default function BookingPage({ bookingLink }: Props) {
    const [selectedDate, setSelectedDate] = useState('');
    const [selectedTime, setSelectedTime] = useState('');
    const [name, setName] = useState(bookingLink.customer?.name ?? '');
    const [status, setStatus] = useState<'idle' | 'saving' | 'booked'>('idle');
    const [manageUrl, setManageUrl] = useState<string | null>(null);

    const book = async () => {
        if (!selectedDate || !selectedTime) {
            return;
        }

        setStatus('saving');

        const startsAt = new Date(
            kolkataDateTimeToIso(`${selectedDate}T${selectedTime}`),
        );
        const endsAt = new Date(
            startsAt.getTime() + bookingLink.duration_minutes * 60000,
        );

        try {
            const response = await apiFetch<{ manage_url: string }>(
                `/api/booking-links/${bookingLink.token}/appointments`,
                {
                    method: 'POST',
                    body: JSON.stringify({
                        booked_name: name || null,
                        title: bookingLink.title,
                        starts_at: startsAt.toISOString(),
                        ends_at: endsAt.toISOString(),
                    }),
                },
            );

            setManageUrl(response.manage_url);
            setStatus('booked');
        } catch {
            setStatus('idle');
        }
    };

    return (
        <>
            <Head title="Book Appointment" />
            <div className="relative flex min-h-screen flex-col overflow-hidden bg-slate-50 font-sans text-slate-900 selection:bg-indigo-500/20">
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
                            {/* <div className="text-[0.60rem] sm:text-[0.65rem] font-medium text-indigo-600/80 uppercase tracking-[0.2em] hidden sm:block mt-0.5">Secure AI Automation</div> */}
                        </div>
                    </div>
                </header>

                {/* Main Content */}
                <main className="relative z-10 flex flex-1 flex-col items-center justify-center p-4">
                    <div className="flex h-fit w-full max-w-[480px] flex-col overflow-hidden rounded-2xl border border-[#e1e6f5] bg-white shadow-[0_12px_40px_rgb(0,0,0,0.06)]">
                        {/* Custom Color Header */}
                        <div className="relative overflow-hidden bg-[#0baaf1] px-6 py-7 text-white">
                            <div className="absolute -top-12 -right-12 h-32 w-32 rounded-full bg-white opacity-10 blur-2xl"></div>
                            <div className="absolute -bottom-10 -left-10 h-28 w-28 rounded-full bg-white opacity-20 blur-xl"></div>

                            <div className="relative z-10 flex items-center gap-4">
                                <div className="flex h-14 w-14 shrink-0 items-center justify-center rounded-full border border-white/20 bg-white/10 text-2xl font-medium text-white shadow-sm backdrop-blur-sm">
                                    {bookingLink.title.charAt(0).toUpperCase()}
                                </div>
                                <div>
                                    <h3 className="text-[20px] leading-tight font-medium tracking-tight">
                                        {bookingLink.title}
                                    </h3>
                                    <p className="mt-1 text-[13.5px] font-medium text-[#a4b1f5]">
                                        {bookingLink.duration_minutes} mins •{' '}
                                        {APP_TIME_ZONE}
                                    </p>
                                </div>
                            </div>
                        </div>

                        {/* Date and Time Selection Form */}
                        <div className="flex-1 border-b border-[#e1e6f5] bg-white px-6 py-8">
                            <div className="space-y-6">
                                <div>
                                    <label className="mb-2 block text-sm font-medium text-gray-700">
                                        Select Date
                                    </label>
                                    <input
                                        type="date"
                                        value={selectedDate}
                                        onChange={(e) =>
                                            setSelectedDate(e.target.value)
                                        }
                                        min={todayInKolkata()}
                                        className="h-12 w-full cursor-pointer rounded-lg border border-gray-200 bg-white px-4 text-[15px] shadow-sm transition-colors outline-none focus:border-[#0baaf1] focus-visible:ring-[#0baaf1]"
                                    />
                                </div>
                                <div>
                                    <label className="mb-2 block text-sm font-medium text-gray-700">
                                        Select Time
                                    </label>
                                    <input
                                        type="time"
                                        value={selectedTime}
                                        onChange={(e) =>
                                            setSelectedTime(e.target.value)
                                        }
                                        className="h-12 w-full cursor-pointer rounded-lg border border-gray-200 bg-white px-4 text-[15px] shadow-sm transition-colors outline-none focus:border-[#0baaf1] focus-visible:ring-[#0baaf1]"
                                    />
                                </div>
                            </div>
                        </div>

                        {/* Footer Action Area */}
                        <div className="mt-auto bg-[#fcfcfd] p-6">
                            {selectedDate && selectedTime && (
                                <div className="mb-4 flex items-center gap-2 rounded-lg border border-[#bbf3d6] bg-[#e5fbf0] p-3 text-[13px] font-medium text-[#00a500]">
                                    <CalendarCheck className="h-4 w-4 shrink-0" />
                                    <span>
                                        {formatDate(
                                            `${selectedDate}T${selectedTime}:00+05:30`,
                                            '',
                                            {
                                                weekday: 'long',
                                                year: 'numeric',
                                                month: 'long',
                                                day: 'numeric',
                                            },
                                        )}{' '}
                                        at{' '}
                                        {formatTime(
                                            `${selectedDate}T${selectedTime}:00+05:30`,
                                        )}
                                    </span>
                                </div>
                            )}

                            <div className="flex flex-col gap-3">
                                {status === 'booked' && manageUrl ? (
                                    <div className="flex w-full flex-col gap-3">
                                        <div className="mb-1 flex items-center gap-2 text-[14px] font-medium text-[#00a500]">
                                            <CheckCircle2 className="h-5 w-5 shrink-0" />
                                            Appointment Confirmed!
                                        </div>
                                        <Button
                                            asChild
                                            className="h-11 w-full rounded-lg bg-[#0baaf1] font-medium text-white shadow-md shadow-[#0baaf1]/20 transition-all hover:bg-[#0baaf1]/90"
                                        >
                                            <a href={manageUrl}>
                                                Manage Appointment
                                            </a>
                                        </Button>
                                    </div>
                                ) : (
                                    <div className="flex w-full flex-col gap-3">
                                        <Input
                                            value={name}
                                            onChange={(e) =>
                                                setName(e.target.value)
                                            }
                                            placeholder="Your Name"
                                            className="h-11 w-full rounded-lg border-gray-200 bg-white text-[14px] shadow-sm transition-colors focus:border-[#0baaf1] focus-visible:ring-[#0baaf1]"
                                        />
                                        <Button
                                            onClick={book}
                                            disabled={
                                                !selectedDate ||
                                                !selectedTime ||
                                                status === 'saving' ||
                                                !name.trim()
                                            }
                                            className="h-11 w-full rounded-lg bg-[#0baaf1] text-[14px] font-medium text-white shadow-md shadow-[#0baaf1]/20 transition-all hover:bg-[#0baaf1]/90 disabled:bg-[#e5e7eb] disabled:text-[#9ca3af] disabled:opacity-100 disabled:shadow-none"
                                        >
                                            {status === 'saving'
                                                ? 'Booking...'
                                                : 'Book Appointment'}
                                        </Button>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        </>
    );
}
