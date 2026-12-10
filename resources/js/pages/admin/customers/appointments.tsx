import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    Bot,
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    MessageSquareText,
    UserCircle2,
} from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { APP_TIME_ZONE, cn, formatDateTime } from '@/lib/utils';

type PaginationLink = string | null;

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: PaginationLink;
    next_page_url: PaginationLink;
};

type Customer = {
    id: number;
    name: string | null;
    phone_number: string;
    user: {
        id: number;
        name: string;
        email: string;
    };
    whatsapp_instance: {
        id: number;
        name: string;
        phone_number: string | null;
        status: string;
    } | null;
    conversation: {
        id: number;
        status: string;
        stage: string;
        last_activity_at: string | null;
    } | null;
};

type Appointment = {
    id: number;
    title: string;
    description: string | null;
    status: string;
    booked_via: string;
    provider: string;
    timezone: string;
    starts_at: string | null;
    ends_at: string | null;
    cancelled_reason: string | null;
    integration_account: {
        id: number;
        name: string;
        provider: string;
        status: string;
    } | null;
    whatsapp_instance: {
        id: number;
        name: string;
        phone_number: string | null;
        status: string;
    } | null;
    payment_request: {
        id: number;
        status: string;
        amount: string;
        currency: string;
    } | null;
};

type Message = {
    id: number;
    direction: 'inbound' | 'outbound';
    source: string;
    body: string;
    delivery_status: string | null;
    delivery_error: string | null;
    created_at: string;
    sender_user: {
        id: number;
        name: string;
    } | null;
};

type Props = {
    customer: Customer;
    appointments: Paginated<Appointment>;
    messages: Paginated<Message>;
};

const appointmentStatusStyles: Record<string, string> = {
    confirmed: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    completed: 'border-blue-200 bg-blue-50 text-blue-700',
    cancelled: 'border-red-200 bg-red-50 text-red-700',
};

function formatLabel(value: string) {
    return value
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

function formatDate(value: string | null) {
    return formatDateTime(value);
}

function PageButton({
    href,
    label,
    icon: Icon,
    iconAfter = false,
}: {
    href: PaginationLink;
    label: string;
    icon: typeof ChevronLeft;
    iconAfter?: boolean;
}) {
    if (!href) {
        return (
            <Button variant="outline" size="sm" disabled>
                {!iconAfter && <Icon className="h-4 w-4" />}
                {label}
                {iconAfter && <Icon className="h-4 w-4" />}
            </Button>
        );
    }

    return (
        <Button asChild variant="outline" size="sm">
            <Link href={href} preserveScroll>
                {!iconAfter && <Icon className="h-4 w-4" />}
                {label}
                {iconAfter && <Icon className="h-4 w-4" />}
            </Link>
        </Button>
    );
}

export default function AdminCustomerAppointments({
    customer,
    appointments,
    messages,
}: Props) {
    const customerName = customer.name || 'Unnamed customer';

    return (
        <>
            <Head title={`${customerName} appointments`} />
            <div className="mx-auto flex min-h-screen w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-8">
                <div>
                    <Button asChild variant="ghost" className="mb-4 -ml-3">
                        <Link href="/admin/customers">
                            <ArrowLeft className="h-4 w-4" />
                            Back to customers
                        </Link>
                    </Button>
                    <Heading
                        title={`${customerName} details`}
                        description="Review this customer's appointments and WhatsApp chat history."
                    />
                </div>

                <Card>
                    <CardContent className="grid gap-5 p-5 sm:grid-cols-2 xl:grid-cols-5">
                        <CustomerField
                            label="Phone"
                            value={customer.phone_number}
                        />
                        <CustomerField
                            label="Account owner"
                            value={`${customer.user.name} · ${customer.user.email}`}
                        />
                        <CustomerField
                            label="WhatsApp"
                            value={
                                customer.whatsapp_instance
                                    ? customer.whatsapp_instance.phone_number ||
                                      customer.whatsapp_instance.name
                                    : 'Not assigned'
                            }
                        />
                        <CustomerField
                            label="Chat status"
                            value={
                                customer.conversation
                                    ? `${formatLabel(customer.conversation.status)} / ${formatLabel(customer.conversation.stage)}`
                                    : 'No chat'
                            }
                        />
                        <CustomerField
                            label="Last activity"
                            value={formatDate(
                                customer.conversation?.last_activity_at ?? null,
                            )}
                        />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex-row items-center justify-between gap-4">
                        <div>
                            <CardTitle className="flex items-center gap-2">
                                <CalendarDays className="h-5 w-5 text-primary" />
                                Appointments
                            </CardTitle>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {appointments.total} appointment
                                {appointments.total === 1 ? '' : 's'} found
                            </p>
                        </div>
                        {appointments.last_page > 1 && (
                            <div className="text-sm text-muted-foreground">
                                Page {appointments.current_page} of{' '}
                                {appointments.last_page}
                            </div>
                        )}
                    </CardHeader>
                    <CardContent>
                        {appointments.data.length === 0 ? (
                            <EmptyState
                                icon={CalendarDays}
                                title="No appointments"
                                description="This customer does not have any appointment records."
                            />
                        ) : (
                            <>
                                <div className="overflow-x-auto">
                                    <Table className="min-w-[1050px]">
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>
                                                    Appointment
                                                </TableHead>
                                                <TableHead>Schedule</TableHead>
                                                <TableHead>
                                                    Calendar / source
                                                </TableHead>
                                                <TableHead>Payment</TableHead>
                                                <TableHead>Status</TableHead>
                                                <TableHead>
                                                    Cancellation
                                                </TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {appointments.data.map(
                                                (appointment) => (
                                                    <TableRow
                                                        key={appointment.id}
                                                    >
                                                        <TableCell>
                                                            <div className="max-w-64">
                                                                <div className="font-medium text-foreground">
                                                                    {
                                                                        appointment.title
                                                                    }
                                                                </div>
                                                                <div className="mt-1 text-xs whitespace-pre-wrap text-muted-foreground">
                                                                    {appointment.description ||
                                                                        'No description'}
                                                                </div>
                                                            </div>
                                                        </TableCell>
                                                        <TableCell>
                                                            <div className="font-medium">
                                                                {formatDate(
                                                                    appointment.starts_at,
                                                                )}
                                                            </div>
                                                            <div className="mt-1 text-xs text-muted-foreground">
                                                                Ends{' '}
                                                                {formatDate(
                                                                    appointment.ends_at,
                                                                )}
                                                                {' · '}
                                                                {APP_TIME_ZONE}
                                                            </div>
                                                        </TableCell>
                                                        <TableCell>
                                                            <div className="font-medium">
                                                                {appointment
                                                                    .integration_account
                                                                    ?.name ||
                                                                    formatLabel(
                                                                        appointment.provider,
                                                                    )}
                                                            </div>
                                                            <div className="mt-1 text-xs text-muted-foreground">
                                                                {formatLabel(
                                                                    appointment.booked_via,
                                                                )}
                                                                {appointment.whatsapp_instance
                                                                    ? ` · ${appointment.whatsapp_instance.name}`
                                                                    : ''}
                                                            </div>
                                                        </TableCell>
                                                        <TableCell>
                                                            {appointment.payment_request ? (
                                                                <>
                                                                    <div className="font-medium">
                                                                        {
                                                                            appointment
                                                                                .payment_request
                                                                                .currency
                                                                        }{' '}
                                                                        {
                                                                            appointment
                                                                                .payment_request
                                                                                .amount
                                                                        }
                                                                    </div>
                                                                    <div className="mt-1 text-xs text-muted-foreground">
                                                                        {formatLabel(
                                                                            appointment
                                                                                .payment_request
                                                                                .status,
                                                                        )}
                                                                    </div>
                                                                </>
                                                            ) : (
                                                                <span className="text-muted-foreground">
                                                                    No payment
                                                                </span>
                                                            )}
                                                        </TableCell>
                                                        <TableCell>
                                                            <Badge
                                                                variant="outline"
                                                                className={
                                                                    appointmentStatusStyles[
                                                                        appointment
                                                                            .status
                                                                    ] ??
                                                                    'border-slate-200 bg-slate-50 text-slate-700'
                                                                }
                                                            >
                                                                {formatLabel(
                                                                    appointment.status,
                                                                )}
                                                            </Badge>
                                                        </TableCell>
                                                        <TableCell>
                                                            <div className="max-w-52 text-sm whitespace-pre-wrap text-muted-foreground">
                                                                {appointment.cancelled_reason ||
                                                                    '—'}
                                                            </div>
                                                        </TableCell>
                                                    </TableRow>
                                                ),
                                            )}
                                        </TableBody>
                                    </Table>
                                </div>
                                {appointments.last_page > 1 && (
                                    <div className="mt-4 flex items-center justify-between border-t pt-4">
                                        <PageButton
                                            href={appointments.prev_page_url}
                                            label="Previous"
                                            icon={ChevronLeft}
                                        />
                                        <span className="text-sm text-muted-foreground">
                                            Showing {appointments.from}–
                                            {appointments.to} of{' '}
                                            {appointments.total}
                                        </span>
                                        <PageButton
                                            href={appointments.next_page_url}
                                            label="Next"
                                            icon={ChevronRight}
                                            iconAfter
                                        />
                                    </div>
                                )}
                            </>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex-row items-center justify-between gap-4">
                        <div>
                            <CardTitle className="flex items-center gap-2">
                                <MessageSquareText className="h-5 w-5 text-primary" />
                                Chat history
                            </CardTitle>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Read-only WhatsApp conversation ·{' '}
                                {messages.total} message
                                {messages.total === 1 ? '' : 's'}
                            </p>
                        </div>
                        {messages.last_page > 1 && (
                            <div className="text-sm text-muted-foreground">
                                History page {messages.current_page} of{' '}
                                {messages.last_page}
                            </div>
                        )}
                    </CardHeader>
                    <CardContent>
                        {messages.data.length === 0 ? (
                            <EmptyState
                                icon={MessageSquareText}
                                title="No chat history"
                                description="No WhatsApp messages have been recorded for this customer."
                            />
                        ) : (
                            <>
                                <div className="space-y-4 rounded-md border bg-muted/20 p-4 md:p-6">
                                    {messages.data.map((message) => {
                                        const isInbound =
                                            message.direction === 'inbound';
                                        const isAutomated = [
                                            'ai',
                                            'catalog',
                                            'inactivity_follow_up',
                                            'appointment',
                                            'payment',
                                            'template',
                                        ].includes(message.source);
                                        const sender = isInbound
                                            ? 'Customer'
                                            : isAutomated
                                              ? formatLabel(message.source)
                                              : message.sender_user?.name ||
                                                'Agent';

                                        return (
                                            <div
                                                key={message.id}
                                                className={cn(
                                                    'flex',
                                                    isInbound
                                                        ? 'justify-start'
                                                        : 'justify-end',
                                                )}
                                            >
                                                <div
                                                    className={cn(
                                                        'max-w-[90%] rounded-md px-4 py-3 text-sm shadow-sm md:max-w-[75%]',
                                                        isInbound
                                                            ? 'border bg-card text-foreground'
                                                            : 'bg-primary text-primary-foreground',
                                                    )}
                                                >
                                                    <div className="mb-1 flex items-center gap-1.5 text-[10px] font-medium tracking-wider uppercase opacity-70">
                                                        {isAutomated &&
                                                        !isInbound ? (
                                                            <Bot className="h-3 w-3" />
                                                        ) : (
                                                            <UserCircle2 className="h-3 w-3" />
                                                        )}
                                                        {sender}
                                                    </div>
                                                    <p className="break-words whitespace-pre-wrap">
                                                        {message.body}
                                                    </p>
                                                    {message.delivery_status ===
                                                        'failed' && (
                                                        <div className="mt-2 text-xs font-medium text-red-200">
                                                            Delivery failed
                                                            {message.delivery_error
                                                                ? `: ${message.delivery_error}`
                                                                : ''}
                                                        </div>
                                                    )}
                                                    <div className="mt-2 text-[10px] opacity-70">
                                                        {formatDate(
                                                            message.created_at,
                                                        )}
                                                    </div>
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                                {messages.last_page > 1 && (
                                    <div className="mt-4 flex items-center justify-between border-t pt-4">
                                        <PageButton
                                            href={messages.next_page_url}
                                            label="Older"
                                            icon={ChevronLeft}
                                        />
                                        <span className="text-sm text-muted-foreground">
                                            Latest messages are shown first
                                        </span>
                                        <PageButton
                                            href={messages.prev_page_url}
                                            label="Newer"
                                            icon={ChevronRight}
                                            iconAfter
                                        />
                                    </div>
                                )}
                            </>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function CustomerField({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <div className="text-[10px] font-medium tracking-wider text-muted-foreground uppercase">
                {label}
            </div>
            <div className="mt-1 text-sm font-medium break-words text-foreground">
                {value}
            </div>
        </div>
    );
}

function EmptyState({
    icon: Icon,
    title,
    description,
}: {
    icon: typeof CalendarDays;
    title: string;
    description: string;
}) {
    return (
        <div className="flex min-h-48 flex-col items-center justify-center rounded-md border border-dashed p-8 text-center">
            <Icon className="mb-3 h-10 w-10 text-muted-foreground/40" />
            <p className="font-medium">{title}</p>
            <p className="mt-1 text-sm text-muted-foreground">{description}</p>
        </div>
    );
}
