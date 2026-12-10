import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    ExternalLink,
    MessageSquareText,
} from 'lucide-react';
import Heading from '@/components/heading';
import RegistrationDetailsCard from '@/components/registration-details-card';
import type { RegistrationDetails } from '@/components/registration-details-card';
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
import { formatDateTime } from '@/lib/utils';

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type AdminUser = {
    id: number;
    name: string;
    email: string;
    role: string;
    business_name: string | null;
    ai_reply_tone: string | null;
    raw_onboarding_text: string | null;
    onboarding_completed_at: string | null;
    is_blocked: boolean;
    email_verified_at: string | null;
    created_at: string;
    plan: {
        id: number;
        name: string;
        is_active: boolean;
    } | null;
    whatsapp_instances_count: number;
    customers_count: number;
    conversations_count: number;
    routing_rules_count: number;
    message_templates_count: number;
    broadcast_campaigns_count: number;
    integration_accounts_count: number;
    booking_links_count: number;
    appointments_count: number;
    analytics_events_count: number;
};

type Conversation = {
    id: number;
    status: string;
    stage: string;
    unread_count: number;
    last_message_preview: string | null;
    last_activity_at: string | null;
    messages_count: number;
    customer: {
        id: number;
        name: string | null;
        phone_number: string;
    };
    whatsapp_instance: {
        id: number;
        name: string;
        phone_number: string | null;
        status: string;
    } | null;
    assigned_user: {
        id: number;
        name: string;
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
    customer: {
        id: number;
        name: string | null;
        phone_number: string;
    };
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

type Props = {
    user: AdminUser;
    registrationDetails: RegistrationDetails;
    conversations: Paginated<Conversation>;
    appointments: Paginated<Appointment>;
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

export default function AdminUserShow({
    user,
    registrationDetails,
    conversations,
    appointments,
}: Props) {
    const resources = [
        {
            label: 'WhatsApp connections',
            count: user.whatsapp_instances_count,
            href: `/admin/whatsapp?user_id=${user.id}`,
        },
        {
            label: 'Customers',
            count: user.customers_count,
            href: `/admin/customers?user_id=${user.id}`,
        },
        {
            label: 'Chats',
            count: user.conversations_count,
            href: `/admin/chats?user_id=${user.id}`,
        },
        {
            label: 'Appointments',
            count: user.appointments_count,
            href: `/admin/appointments?user_id=${user.id}`,
        },
        {
            label: 'Routing rules',
            count: user.routing_rules_count,
            href: `/admin/routing?user_id=${user.id}`,
        },
        {
            label: 'Templates',
            count: user.message_templates_count,
            href: `/admin/templates?user_id=${user.id}`,
        },
        {
            label: 'Broadcasts',
            count: user.broadcast_campaigns_count,
            href: `/admin/broadcasts?user_id=${user.id}`,
        },
        {
            label: 'Calendars',
            count: user.integration_accounts_count,
            href: `/admin/calendars?user_id=${user.id}`,
        },
        {
            label: 'Booking links',
            count: user.booking_links_count,
            href: null,
        },
        {
            label: 'Analytics events',
            count: user.analytics_events_count,
            href: `/admin/reports?user_id=${user.id}`,
        },
    ];

    return (
        <>
            <Head title={`${user.name} details`} />
            <div className="mx-auto flex min-h-screen w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-8">
                <div>
                    <Button asChild variant="ghost" className="mb-4 -ml-3">
                        <Link href="/admin/users">
                            <ArrowLeft className="h-4 w-4" />
                            Back to users
                        </Link>
                    </Button>
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <Heading
                            title={`${user.name} details`}
                            description="Account overview with related chats, appointments, and business resources."
                        />
                        <Badge
                            variant="outline"
                            className={
                                user.is_blocked
                                    ? 'border-red-200 bg-red-50 text-red-700'
                                    : 'border-emerald-200 bg-emerald-50 text-emerald-700'
                            }
                        >
                            {user.is_blocked ? 'Blocked' : 'Active'}
                        </Badge>
                    </div>
                </div>

                <Card>
                    <CardContent className="grid gap-5 p-5 sm:grid-cols-2 lg:grid-cols-4">
                        <DetailField label="Email" value={user.email} />
                        <DetailField
                            label="Role"
                            value={formatLabel(user.role)}
                        />
                        <DetailField
                            label="Business"
                            value={user.business_name || 'Not set'}
                        />
                        <DetailField
                            label="Plan"
                            value={user.plan?.name || 'No plan'}
                        />
                        <DetailField
                            label="AI reply tone"
                            value={user.ai_reply_tone || 'Not set'}
                        />
                        <DetailField
                            label="Email verification"
                            value={
                                user.email_verified_at
                                    ? `Verified ${formatDate(user.email_verified_at)}`
                                    : 'Not verified'
                            }
                        />
                        <DetailField
                            label="Onboarding"
                            value={
                                registrationDetails?.completed_at
                                    ? `Completed ${formatDate(registrationDetails.completed_at)}`
                                    : registrationDetails ||
                                        user.raw_onboarding_text
                                      ? 'In progress'
                                      : 'Not started'
                            }
                        />
                        <DetailField
                            label="Created"
                            value={formatDate(user.created_at)}
                        />
                    </CardContent>
                </Card>

                <RegistrationDetailsCard
                    details={registrationDetails}
                    title="Registration and onboarding details"
                />

                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    {resources.map((resource) => {
                        const content = (
                            <>
                                <div className="text-2xl font-medium text-foreground">
                                    {resource.count}
                                </div>
                                <div className="mt-1 flex items-center gap-1 text-sm text-muted-foreground">
                                    {resource.label}
                                    {resource.href && (
                                        <ExternalLink className="h-3.5 w-3.5" />
                                    )}
                                </div>
                            </>
                        );

                        return resource.href ? (
                            <Link key={resource.label} href={resource.href}>
                                <Card className="h-full transition-colors hover:border-primary/40 hover:bg-muted/20">
                                    <CardContent className="p-4">
                                        {content}
                                    </CardContent>
                                </Card>
                            </Link>
                        ) : (
                            <Card key={resource.label}>
                                <CardContent className="p-4">
                                    {content}
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>

                <Card>
                    <CardHeader className="flex-row items-center justify-between gap-4">
                        <div>
                            <CardTitle className="flex items-center gap-2">
                                <MessageSquareText className="h-5 w-5 text-primary" />
                                Chats
                            </CardTitle>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {conversations.total} conversation
                                {conversations.total === 1 ? '' : 's'}
                            </p>
                        </div>
                        {conversations.last_page > 1 && (
                            <div className="text-sm text-muted-foreground">
                                Page {conversations.current_page} of{' '}
                                {conversations.last_page}
                            </div>
                        )}
                    </CardHeader>
                    <CardContent>
                        {conversations.data.length === 0 ? (
                            <EmptyState
                                icon={MessageSquareText}
                                title="No chats"
                                description="This user does not have any customer conversations."
                            />
                        ) : (
                            <>
                                <div className="overflow-x-auto">
                                    <Table className="min-w-[980px]">
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>Customer</TableHead>
                                                <TableHead>WhatsApp</TableHead>
                                                <TableHead>Status</TableHead>
                                                <TableHead>Assigned</TableHead>
                                                <TableHead>Messages</TableHead>
                                                <TableHead>
                                                    Latest activity
                                                </TableHead>
                                                <TableHead className="text-right">
                                                    Details
                                                </TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {conversations.data.map(
                                                (conversation) => (
                                                    <TableRow
                                                        key={conversation.id}
                                                    >
                                                        <TableCell>
                                                            <div className="font-medium">
                                                                {conversation
                                                                    .customer
                                                                    .name ||
                                                                    'Unnamed customer'}
                                                            </div>
                                                            <div className="text-xs text-muted-foreground">
                                                                {
                                                                    conversation
                                                                        .customer
                                                                        .phone_number
                                                                }
                                                            </div>
                                                            <div className="mt-1 max-w-64 truncate text-xs text-muted-foreground">
                                                                {conversation.last_message_preview ||
                                                                    'No message preview'}
                                                            </div>
                                                        </TableCell>
                                                        <TableCell>
                                                            {conversation
                                                                .whatsapp_instance
                                                                ?.phone_number ||
                                                                conversation
                                                                    .whatsapp_instance
                                                                    ?.name ||
                                                                'Not assigned'}
                                                        </TableCell>
                                                        <TableCell>
                                                            <div className="flex flex-wrap gap-1">
                                                                <Badge variant="outline">
                                                                    {formatLabel(
                                                                        conversation.status,
                                                                    )}
                                                                </Badge>
                                                                <Badge variant="secondary">
                                                                    {formatLabel(
                                                                        conversation.stage,
                                                                    )}
                                                                </Badge>
                                                            </div>
                                                        </TableCell>
                                                        <TableCell>
                                                            {conversation
                                                                .assigned_user
                                                                ?.name ||
                                                                'Unassigned'}
                                                        </TableCell>
                                                        <TableCell>
                                                            {
                                                                conversation.messages_count
                                                            }
                                                            {conversation.unread_count >
                                                                0 && (
                                                                <div className="text-xs text-primary">
                                                                    {
                                                                        conversation.unread_count
                                                                    }{' '}
                                                                    unread
                                                                </div>
                                                            )}
                                                        </TableCell>
                                                        <TableCell>
                                                            {formatDate(
                                                                conversation.last_activity_at,
                                                            )}
                                                        </TableCell>
                                                        <TableCell className="text-right">
                                                            <Button
                                                                asChild
                                                                variant="outline"
                                                                size="sm"
                                                            >
                                                                <Link
                                                                    href={`/admin/customers/${conversation.customer.id}/appointments`}
                                                                >
                                                                    Open
                                                                    <ExternalLink className="h-3.5 w-3.5" />
                                                                </Link>
                                                            </Button>
                                                        </TableCell>
                                                    </TableRow>
                                                ),
                                            )}
                                        </TableBody>
                                    </Table>
                                </div>
                                <Paginator
                                    paginator={conversations}
                                    label="chats"
                                />
                            </>
                        )}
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
                                {appointments.total === 1 ? '' : 's'}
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
                                description="This user does not have any appointment records."
                            />
                        ) : (
                            <>
                                <div className="overflow-x-auto">
                                    <Table className="min-w-[1050px]">
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>Customer</TableHead>
                                                <TableHead>
                                                    Appointment
                                                </TableHead>
                                                <TableHead>Schedule</TableHead>
                                                <TableHead>Source</TableHead>
                                                <TableHead>Payment</TableHead>
                                                <TableHead>Status</TableHead>
                                                <TableHead className="text-right">
                                                    Customer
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
                                                            <div className="font-medium">
                                                                {appointment
                                                                    .customer
                                                                    .name ||
                                                                    'Unnamed customer'}
                                                            </div>
                                                            <div className="text-xs text-muted-foreground">
                                                                {
                                                                    appointment
                                                                        .customer
                                                                        .phone_number
                                                                }
                                                            </div>
                                                        </TableCell>
                                                        <TableCell>
                                                            <div className="max-w-64">
                                                                <div className="font-medium">
                                                                    {
                                                                        appointment.title
                                                                    }
                                                                </div>
                                                                <div className="truncate text-xs text-muted-foreground">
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
                                                            <div className="text-xs text-muted-foreground">
                                                                Ends{' '}
                                                                {formatDate(
                                                                    appointment.ends_at,
                                                                )}
                                                            </div>
                                                        </TableCell>
                                                        <TableCell>
                                                            <div>
                                                                {appointment
                                                                    .integration_account
                                                                    ?.name ||
                                                                    formatLabel(
                                                                        appointment.provider,
                                                                    )}
                                                            </div>
                                                            <div className="text-xs text-muted-foreground">
                                                                {formatLabel(
                                                                    appointment.booked_via,
                                                                )}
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
                                                                    <div className="text-xs text-muted-foreground">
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
                                                        <TableCell className="text-right">
                                                            <Button
                                                                asChild
                                                                variant="outline"
                                                                size="sm"
                                                            >
                                                                <Link
                                                                    href={`/admin/customers/${appointment.customer.id}/appointments`}
                                                                >
                                                                    Open
                                                                    <ExternalLink className="h-3.5 w-3.5" />
                                                                </Link>
                                                            </Button>
                                                        </TableCell>
                                                    </TableRow>
                                                ),
                                            )}
                                        </TableBody>
                                    </Table>
                                </div>
                                <Paginator
                                    paginator={appointments}
                                    label="appointments"
                                />
                            </>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function DetailField({ label, value }: { label: string; value: string }) {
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

function Paginator<T>({
    paginator,
    label,
}: {
    paginator: Paginated<T>;
    label: string;
}) {
    if (paginator.last_page <= 1) {
        return null;
    }

    return (
        <div className="mt-4 flex items-center justify-between border-t pt-4">
            <PageButton
                href={paginator.prev_page_url}
                label="Previous"
                icon={ChevronLeft}
            />
            <span className="text-sm text-muted-foreground">
                Showing {paginator.from}–{paginator.to} of {paginator.total}{' '}
                {label}
            </span>
            <PageButton
                href={paginator.next_page_url}
                label="Next"
                icon={ChevronRight}
                iconAfter
            />
        </div>
    );
}

function PageButton({
    href,
    label,
    icon: Icon,
    iconAfter = false,
}: {
    href: string | null;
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
