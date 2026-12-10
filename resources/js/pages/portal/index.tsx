import { Head, router } from '@inertiajs/react';
import {
    CalendarDays,
    FileText,
    FolderKanban,
    LogOut,
    ShoppingCart,
    TicketCheck,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDateTime } from '@/lib/utils';

type Props = {
    workspace: { name: string; slug: string };
    portalUser: { name: string };
    orders: Array<{
        id: number;
        order_number: string;
        status: string;
        total_amount: string;
        currency: string;
    }>;
    projects: Array<{
        id: number;
        name: string;
        status: string;
        progress: number;
    }>;
    documents: Array<{
        id: number;
        number: string;
        type: string;
        status: string;
        total: string;
        currency: string;
    }>;
    proposals: Array<{
        id: number;
        number: string;
        status: string;
        total: string;
        currency: string;
        public_token: string;
    }>;
    tickets: Array<{
        id: number;
        number: string;
        subject: string;
        status: string;
    }>;
    appointments: Array<{
        id: number;
        title: string;
        status: string;
        starts_at: string;
    }>;
};

export default function PortalDashboard(props: Props) {
    const sections = [
        [
            'Orders',
            ShoppingCart,
            props.orders.map(
                (x) =>
                    `${x.order_number} · ${x.status} · ${x.currency} ${x.total_amount}`,
            ),
        ],
        [
            'Projects',
            FolderKanban,
            props.projects.map(
                (x) => `${x.name} · ${x.status} · ${x.progress}%`,
            ),
        ],
        [
            'Documents',
            FileText,
            props.documents.map(
                (x) => `${x.number} · ${x.type} · ${x.currency} ${x.total}`,
            ),
        ],
        [
            'Proposals',
            FileText,
            props.proposals.map(
                (x) => `${x.number} - ${x.status} - ${x.currency} ${x.total}`,
            ),
        ],
        [
            'Tickets',
            TicketCheck,
            props.tickets.map(
                (x) => `${x.number} · ${x.subject} · ${x.status}`,
            ),
        ],
        [
            'Appointments',
            CalendarDays,
            props.appointments.map(
                (x) =>
                    `${x.title} · ${x.status} · ${formatDateTime(x.starts_at)}`,
            ),
        ],
    ] as const;

    return (
        <div className="min-h-screen bg-slate-50 p-4 md:p-8">
            <Head title={`${props.workspace.name} Portal`} />
            <div className="mx-auto max-w-6xl space-y-6">
                <div className="flex items-center justify-between">
                    <div>
                        <div className="text-2xl font-medium">
                            {props.workspace.name}
                        </div>
                        <div className="text-muted-foreground">
                            Welcome, {props.portalUser.name}
                        </div>
                    </div>
                    <Button
                        variant="outline"
                        onClick={() =>
                            router.post(
                                `/portal/${props.workspace.slug}/logout`,
                            )
                        }
                    >
                        <LogOut className="mr-2 h-4 w-4" />
                        Sign out
                    </Button>
                </div>
                <div className="grid gap-4 md:grid-cols-2">
                    {sections.map(([title, Icon, rows]) => (
                        <Card key={title}>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <Icon className="h-5 w-5" />
                                    {title}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {rows.length ? (
                                    rows.map((row, index) => (
                                        <div
                                            key={index}
                                            className="rounded-lg border p-3 text-sm"
                                        >
                                            {row}
                                        </div>
                                    ))
                                ) : (
                                    <div className="text-sm text-muted-foreground">
                                        Nothing to show yet.
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </div>
    );
}
