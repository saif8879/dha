import { Head, router, useForm } from '@inertiajs/react';
import {
    CalendarCheck2,
    CalendarOff,
    Clock3,
    Plus,
    Trash2,
} from 'lucide-react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Slot = {
    id: number;
    date: string;
    dateLabel: string;
    time: string;
    timeLabel: string;
    booked: boolean;
};

type BlockedDate = {
    id: number;
    date: string;
    dateLabel: string;
    reason: string | null;
};

export default function DemoAvailability({
    slots,
    blockedDates,
    minDate,
}: {
    slots: Slot[];
    blockedDates: BlockedDate[];
    minDate: string;
}) {
    const slotForm = useForm({
        available_date: minDate,
        available_time: '10:00',
    });
    const holidayForm = useForm({ blocked_date: minDate, reason: '' });
    const groupedSlots = slots.reduce<Record<string, Slot[]>>(
        (groups, slot) => {
            (groups[slot.date] ??= []).push(slot);

            return groups;
        },
        {},
    );

    const addSlot = (event: FormEvent) => {
        event.preventDefault();
        slotForm.post('/admin/demo-availability/slots', {
            preserveScroll: true,
        });
    };

    const blockDate = (event: FormEvent) => {
        event.preventDefault();
        holidayForm.post('/admin/demo-availability/blocked-dates', {
            preserveScroll: true,
            onSuccess: () => holidayForm.reset('reason'),
        });
    };

    return (
        <>
            <Head title="Demo Availability" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Demo Availability"
                    description="Choose exactly which dates and times visitors can book. Block holidays or unavailable days completely."
                />

                <div className="grid gap-6 xl:grid-cols-2">
                    <Card className="border-blue-200 shadow-sm">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <CalendarCheck2 className="size-5 text-blue-600" />
                                Add available slot
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={addSlot} className="space-y-4">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="space-y-2">
                                        <Label htmlFor="available-date">
                                            Date
                                        </Label>
                                        <Input
                                            id="available-date"
                                            type="date"
                                            min={minDate}
                                            value={slotForm.data.available_date}
                                            onChange={(event) =>
                                                slotForm.setData(
                                                    'available_date',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={
                                                slotForm.errors.available_date
                                            }
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="available-time">
                                            Time
                                        </Label>
                                        <Input
                                            id="available-time"
                                            type="time"
                                            value={slotForm.data.available_time}
                                            onChange={(event) =>
                                                slotForm.setData(
                                                    'available_time',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={
                                                slotForm.errors.available_time
                                            }
                                        />
                                    </div>
                                </div>
                                <Button disabled={slotForm.processing}>
                                    <Plus className="size-4" /> Add slot
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <Card className="border-rose-200 shadow-sm">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <CalendarOff className="size-5 text-rose-600" />
                                Block holiday / full day
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={blockDate} className="space-y-4">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="space-y-2">
                                        <Label htmlFor="blocked-date">
                                            Date
                                        </Label>
                                        <Input
                                            id="blocked-date"
                                            type="date"
                                            min={minDate}
                                            value={
                                                holidayForm.data.blocked_date
                                            }
                                            onChange={(event) =>
                                                holidayForm.setData(
                                                    'blocked_date',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={
                                                holidayForm.errors.blocked_date
                                            }
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="blocked-reason">
                                            Reason (optional)
                                        </Label>
                                        <Input
                                            id="blocked-reason"
                                            value={holidayForm.data.reason}
                                            onChange={(event) =>
                                                holidayForm.setData(
                                                    'reason',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Holiday, team offsite..."
                                        />
                                        <InputError
                                            message={holidayForm.errors.reason}
                                        />
                                    </div>
                                </div>
                                <Button
                                    variant="destructive"
                                    disabled={holidayForm.processing}
                                >
                                    <CalendarOff className="size-4" /> Block
                                    full day
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-6 xl:grid-cols-[1.4fr_0.6fr]">
                    <Card className="shadow-sm">
                        <CardHeader>
                            <CardTitle>Upcoming configured slots</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {Object.entries(groupedSlots).map(
                                ([date, dateSlots]) => (
                                    <section
                                        key={date}
                                        className="rounded-2xl border border-slate-200 p-4"
                                    >
                                        <h3 className="font-bold text-slate-900">
                                            {dateSlots[0].dateLabel}
                                        </h3>
                                        <div className="mt-3 flex flex-wrap gap-2">
                                            {dateSlots.map((slot) => (
                                                <div
                                                    key={slot.id}
                                                    className={`flex items-center gap-2 rounded-xl border px-3 py-2 text-sm font-semibold ${
                                                        slot.booked
                                                            ? 'border-amber-200 bg-amber-50 text-amber-800'
                                                            : 'border-blue-200 bg-blue-50 text-blue-800'
                                                    }`}
                                                >
                                                    <Clock3 className="size-4" />
                                                    {slot.timeLabel}
                                                    {slot.booked && (
                                                        <span className="text-xs">
                                                            Booked
                                                        </span>
                                                    )}
                                                    <button
                                                        type="button"
                                                        className="ml-1 text-slate-500 hover:text-rose-600"
                                                        aria-label={`Remove ${slot.timeLabel}`}
                                                        onClick={() => {
                                                            if (
                                                                window.confirm(
                                                                    'Remove this available slot? Existing bookings will remain saved.',
                                                                )
                                                            ) {
                                                                router.delete(
                                                                    `/admin/demo-availability/slots/${slot.id}`,
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                );
                                                            }
                                                        }}
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </button>
                                                </div>
                                            ))}
                                        </div>
                                    </section>
                                ),
                            )}
                            {slots.length === 0 && (
                                <p className="rounded-2xl bg-slate-50 p-6 text-center text-sm text-slate-600">
                                    No upcoming slots configured. Add a date and
                                    time above.
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    <Card className="shadow-sm">
                        <CardHeader>
                            <CardTitle>Blocked dates</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {blockedDates.map((blocked) => (
                                <div
                                    key={blocked.id}
                                    className="flex items-start justify-between gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4"
                                >
                                    <div>
                                        <p className="font-bold text-rose-900">
                                            {blocked.dateLabel}
                                        </p>
                                        <p className="mt-1 text-xs text-rose-700">
                                            {blocked.reason || 'Unavailable'}
                                        </p>
                                    </div>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            router.delete(
                                                `/admin/demo-availability/blocked-dates/${blocked.id}`,
                                                {
                                                    preserveScroll: true,
                                                },
                                            )
                                        }
                                    >
                                        Unblock
                                    </Button>
                                </div>
                            ))}
                            {blockedDates.length === 0 && (
                                <p className="text-sm text-slate-500">
                                    No upcoming dates are blocked.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
