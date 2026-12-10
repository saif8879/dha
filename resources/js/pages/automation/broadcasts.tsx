import { Head, router } from '@inertiajs/react';
import {
    Users,
    LayoutList,
    Megaphone,
    History,
    BarChart2,
    Edit2,
    Archive,
    Send,
    RefreshCw,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Pagination,
    PaginationContent,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
} from '@/components/ui/pagination';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import WorkspaceModuleTabs from '@/components/workspace-module-tabs';
import { apiFetch } from '@/lib/api';
import { kolkataDateTimeToIso } from '@/lib/utils';
import type {
    BroadcastCampaign,
    BroadcastRecipient,
    Customer,
    CustomerGroup,
    MessageTemplate,
    WhatsappInstance,
} from '@/types';

type Campaign = BroadcastCampaign & {
    template?: { id: number; name: string } | null;
    recipients_count?: number;
};
type Detail = {
    campaign: Campaign;
    summary: Record<string, number>;
    recipients: { data: BroadcastRecipient[] };
};
type Props = {
    instances: WhatsappInstance[];
    customers: (Customer & {
        whatsapp_instance?: { id: number; name: string; status: string };
    })[];
    customerGroups: CustomerGroup[];
    messageTemplates: MessageTemplate[];
    broadcastCampaigns: Campaign[];
};

const fieldClass =
    'flex h-11 w-full rounded-xl border border-slate-200/60 bg-white/50 px-4 py-2 text-sm text-slate-800 shadow-sm backdrop-blur-md transition-all placeholder:text-slate-400 focus:border-primary/50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20';

export default function BroadcastsPage({
    instances,
    customers,
    customerGroups,
    messageTemplates,
    broadcastCampaigns,
}: Props) {
    const [groupName, setGroupName] = useState('');
    const [groupDescription, setGroupDescription] = useState('');
    const [editingGroupId, setEditingGroupId] = useState<number | null>(null);
    const [selectedCustomers, setSelectedCustomers] = useState<number[]>([]);
    const [manualPhone, setManualPhone] = useState('');
    const [manualName, setManualName] = useState('');
    const [manualInstance, setManualInstance] = useState('');
    const [campaignName, setCampaignName] = useState('');
    const [groupId, setGroupId] = useState('');
    const [templateId, setTemplateId] = useState('');
    const [messageBody, setMessageBody] = useState('');
    const [scheduledAt, setScheduledAt] = useState('');
    const [frequencyCap, setFrequencyCap] = useState('1');
    const [detail, setDetail] = useState<Detail | null>(null);
    const [statusFilter, setStatusFilter] = useState('');
    const [selectedRecipients, setSelectedRecipients] = useState<number[]>([]);
    const [busy, setBusy] = useState(false);
    const [bulkRecipientCount, setBulkRecipientCount] = useState('');
    const [bulkNote, setBulkNote] = useState('');
    const [bulkBusy, setBulkBusy] = useState(false);

    // Pagination
    const [currentPage, setCurrentPage] = useState(1);
    const rowsPerPage = 10;

    const recipientsList = detail?.recipients?.data || [];
    const totalPages = Math.ceil(recipientsList.length / rowsPerPage);
    const currentRecipients = recipientsList.slice(
        (currentPage - 1) * rowsPerPage,
        currentPage * rowsPerPage,
    );

    const reload = () =>
        router.reload({
            only: ['customerGroups', 'customers', 'broadcastCampaigns'],
        });
    const createGroup = async () => {
        if (!groupName.trim()) {
            return;
        }

        setBusy(true);

        try {
            await apiFetch(
                editingGroupId
                    ? `/api/customer-groups/${editingGroupId}`
                    : '/api/customer-groups',
                {
                    method: editingGroupId ? 'PUT' : 'POST',
                    body: JSON.stringify({
                        name: groupName,
                        description: groupDescription,
                        customer_ids: selectedCustomers,
                        manual_members: manualPhone
                            ? [
                                  {
                                      phone_number: manualPhone,
                                      name: manualName || null,
                                      whatsapp_instance_id:
                                          Number(manualInstance),
                                  },
                              ]
                            : [],
                    }),
                },
            );
            toast.success(
                editingGroupId
                    ? 'Customer group updated.'
                    : 'Customer group created.',
            );
            setGroupName('');
            setGroupDescription('');
            setSelectedCustomers([]);
            setManualPhone('');
            setManualName('');
            setEditingGroupId(null);
            reload();
        } catch {
            toast.error(
                'Could not create the customer group. Check the phone number and connection.',
            );
        } finally {
            setBusy(false);
        }
    };
    const editGroup = (group: CustomerGroup) => {
        setEditingGroupId(group.id);
        setGroupName(group.name);
        setGroupDescription(group.description ?? '');
        setSelectedCustomers(group.customers.map((customer) => customer.id));
        setManualPhone('');
        setManualName('');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };
    const toggleArchive = async (group: CustomerGroup) => {
        await apiFetch(
            `/api/customer-groups/${group.id}/${group.archived_at ? 'restore' : 'archive'}`,
            { method: 'POST', body: '{}' },
        );
        toast.success(
            group.archived_at ? 'Group restored.' : 'Group archived.',
        );
        reload();
    };
    const createCampaign = async () => {
        if (!campaignName || !groupId || (!templateId && !messageBody.trim())) {
            return;
        }

        setBusy(true);

        try {
            await apiFetch('/api/broadcast-campaigns', {
                method: 'POST',
                body: JSON.stringify({
                    name: campaignName,
                    customer_group_id: Number(groupId),
                    message_template_id: templateId ? Number(templateId) : null,
                    message_body: messageBody.trim() || null,
                    scheduled_at: scheduledAt
                        ? kolkataDateTimeToIso(scheduledAt)
                        : null,
                    frequency_cap: Number(frequencyCap) || 1,
                }),
            });
            toast.success('Broadcast draft created.');
            setCampaignName('');
            setMessageBody('');
            setScheduledAt('');
            reload();
        } catch {
            toast.error('Could not create the broadcast draft.');
        } finally {
            setBusy(false);
        }
    };
    const queueCampaign = async (id: number) => {
        await apiFetch(`/api/broadcast-campaigns/${id}/queue`, {
            method: 'POST',
            body: '{}',
        });
        toast.success('Recipients queued for delivery.');
        reload();
    };
    const cancelCampaign = async (id: number) => {
        await apiFetch(`/api/broadcast-campaigns/${id}/cancel`, {
            method: 'POST',
            body: '{}',
        });
        toast.success('Campaign cancelled.');
        reload();
    };
    const loadDetail = async (id: number, status = '') => {
        const result = await apiFetch<Detail>(
            `/api/broadcast-campaigns/${id}${status ? `?status=${status}` : ''}`,
        );
        setDetail(result);
        setSelectedRecipients([]);
    };
    const retry = async () => {
        if (!detail || !selectedRecipients.length) {
            return;
        }

        const result = await apiFetch<{ queued: number }>(
            `/api/broadcast-campaigns/${detail.campaign.id}/retry`,
            {
                method: 'POST',
                body: JSON.stringify({ recipient_ids: selectedRecipients }),
            },
        );
        toast.success(`${result.queued} recipient(s) queued again.`);
        loadDetail(detail.campaign.id, statusFilter);
    };

    const submitBulkEnquiry = async () => {
        const count = Number(bulkRecipientCount);

        if (!Number.isInteger(count) || count < 1) {
            toast.error('Enter a valid number of recipients.');

            return;
        }

        setBulkBusy(true);

        try {
            const response = await apiFetch<{ message: string }>(
                '/api/bulk-message-enquiries',
                {
                    method: 'POST',
                    body: JSON.stringify({
                        requested_recipient_count: count,
                        note: bulkNote.trim() || null,
                    }),
                },
            );
            toast.success(response.message);
            setBulkRecipientCount('');
            setBulkNote('');
        } catch (error) {
            toast.error(
                error instanceof Error
                    ? error.message
                    : 'Could not submit your request.',
            );
        } finally {
            setBulkBusy(false);
        }
    };

    return (
        <>
            <Head title="Customer Groups & Broadcasts" />

            <style
                dangerouslySetInnerHTML={{
                    __html: `
                .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
                .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
                .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
                .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
            `,
                }}
            />
            <div className="flex min-h-screen flex-1 flex-col gap-8 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-blue-50 via-slate-50 to-white p-4 md:p-8">
                <Heading
                    title="Customer groups & broadcasts"
                    description="Build reusable audiences, send through each customer's WhatsApp connection, and inspect recipient delivery."
                />

                <WorkspaceModuleTabs />
                <Card className="rounded-2xl border border-blue-200/70 bg-gradient-to-r from-blue-50/90 to-cyan-50/90 shadow-sm">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Megaphone className="h-5 w-5 text-blue-600" />
                            Need a custom bulk WhatsApp campaign?
                        </CardTitle>
                        <CardDescription>
                            Tell us how many recipients you want to reach. Our
                            sales team will contact you with the suitable setup.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-3 md:grid-cols-[220px_1fr_auto]">
                        <Input
                            type="number"
                            min="1"
                            max="10000000"
                            value={bulkRecipientCount}
                            onChange={(event) =>
                                setBulkRecipientCount(event.target.value)
                            }
                            placeholder="Number of users"
                        />
                        <Input
                            value={bulkNote}
                            onChange={(event) => setBulkNote(event.target.value)}
                            placeholder="Optional campaign details"
                        />
                        <Button
                            onClick={submitBulkEnquiry}
                            disabled={bulkBusy}
                            className="rounded-xl"
                        >
                            {bulkBusy ? 'Submitting…' : 'Contact sales'}
                        </Button>
                    </CardContent>
                </Card>
                <div className="grid gap-6 xl:grid-cols-2">
                    <Card className="rounded-2xl border border-white/60 bg-white/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)] backdrop-blur-xl transition-all hover:shadow-[0_8px_30px_rgb(0,0,0,0.08)]">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Users className="h-5 w-5 text-muted-foreground" />
                                Create customer group
                            </CardTitle>
                            <CardDescription>
                                Select stored customers and optionally add a new
                                number.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="space-y-2">
                                <label className="text-sm font-medium text-slate-700">
                                    Group Name
                                </label>
                                <Input
                                    value={groupName}
                                    onChange={(e) =>
                                        setGroupName(e.target.value)
                                    }
                                    placeholder="e.g. VIP customers"
                                    className="flex h-11 w-full rounded-xl border border-slate-200/60 bg-white/50 px-4 py-2 text-sm text-slate-800 shadow-sm backdrop-blur-md transition-all placeholder:text-slate-400 focus:border-primary/50 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:outline-none"
                                />
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium text-slate-700">
                                    Description
                                </label>
                                <Input
                                    value={groupDescription}
                                    onChange={(e) =>
                                        setGroupDescription(e.target.value)
                                    }
                                    placeholder="Optional description"
                                    className="flex h-11 w-full rounded-xl border border-slate-200/60 bg-white/50 px-4 py-2 text-sm text-slate-800 shadow-sm backdrop-blur-md transition-all placeholder:text-slate-400 focus:border-primary/50 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:outline-none"
                                />
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium text-slate-700">
                                    Select Existing Customers
                                </label>
                                <div className="custom-scrollbar max-h-44 space-y-2 overflow-auto rounded-xl border border-slate-200/60 bg-white/50 p-3 shadow-inner">
                                    {customers.map((customer) => (
                                        <label
                                            key={customer.id}
                                            className="flex items-center gap-2 text-sm"
                                        >
                                            <input
                                                type="checkbox"
                                                checked={selectedCustomers.includes(
                                                    customer.id,
                                                )}
                                                onChange={() =>
                                                    setSelectedCustomers(
                                                        (current) =>
                                                            current.includes(
                                                                customer.id,
                                                            )
                                                                ? current.filter(
                                                                      (id) =>
                                                                          id !==
                                                                          customer.id,
                                                                  )
                                                                : [
                                                                      ...current,
                                                                      customer.id,
                                                                  ],
                                                    )
                                                }
                                            />
                                            <span>
                                                {customer.name ||
                                                    customer.phone_number}{' '}
                                                · {customer.phone_number} ·{' '}
                                                {
                                                    customer.whatsapp_instance
                                                        ?.name
                                                }
                                            </span>
                                        </label>
                                    ))}
                                </div>
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium text-slate-700">
                                    Or Add Manual Contact
                                </label>
                                <div className="grid gap-2 md:grid-cols-3">
                                    <Input
                                        value={manualName}
                                        onChange={(e) =>
                                            setManualName(e.target.value)
                                        }
                                        placeholder="Name"
                                        className="flex h-11 w-full rounded-xl border border-slate-200/60 bg-white/50 px-4 py-2 text-sm text-slate-800 shadow-sm backdrop-blur-md transition-all placeholder:text-slate-400 focus:border-primary/50 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:outline-none"
                                    />
                                    <Input
                                        value={manualPhone}
                                        onChange={(e) =>
                                            setManualPhone(e.target.value)
                                        }
                                        placeholder="Phone"
                                        className="flex h-11 w-full rounded-xl border border-slate-200/60 bg-white/50 px-4 py-2 text-sm text-slate-800 shadow-sm backdrop-blur-md transition-all placeholder:text-slate-400 focus:border-primary/50 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:outline-none"
                                    />
                                    <select
                                        className={fieldClass}
                                        value={manualInstance}
                                        onChange={(e) =>
                                            setManualInstance(e.target.value)
                                        }
                                    >
                                        <option value="">Connection</option>
                                        {instances.map((i) => (
                                            <option key={i.id} value={i.id}>
                                                {i.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                            <Button
                                className="mt-2 w-full rounded-xl bg-gradient-to-r from-blue-600 to-blue-500 text-white shadow-md transition-all hover:from-blue-700 hover:to-blue-600 hover:shadow-lg disabled:opacity-50"
                                disabled={
                                    busy || (!!manualPhone && !manualInstance)
                                }
                                onClick={createGroup}
                            >
                                {editingGroupId ? 'Update group' : 'Save group'}
                            </Button>
                        </CardContent>
                    </Card>
                    <Card className="rounded-2xl border border-white/60 bg-white/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)] backdrop-blur-xl transition-all hover:shadow-[0_8px_30px_rgb(0,0,0,0.08)]">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <LayoutList className="h-5 w-5 text-muted-foreground" />
                                Groups
                            </CardTitle>
                            <CardDescription>
                                Archived groups remain attached to historical
                                campaigns.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {customerGroups.length ? (
                                customerGroups.map((group) => (
                                    <div
                                        key={group.id}
                                        className="flex items-center justify-between rounded-xl border border-white/50 bg-white/40 p-4 shadow-sm backdrop-blur-md transition-all hover:border-blue-100 hover:bg-white/60 hover:shadow-md"
                                    >
                                        <div>
                                            <div className="font-medium">
                                                {group.name}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {group.customers_count} members{' '}
                                                {group.archived_at
                                                    ? '· archived'
                                                    : ''}
                                            </div>
                                        </div>
                                        <div className="flex gap-2">
                                            {!group.archived_at && (
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    className="h-8 gap-1.5 rounded-lg border-slate-200 bg-white/50 text-xs hover:bg-slate-100"
                                                    onClick={() =>
                                                        editGroup(group)
                                                    }
                                                >
                                                    <Edit2 className="h-3 w-3" />
                                                    Edit
                                                </Button>
                                            )}
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                className="h-8 gap-1.5 rounded-lg border-slate-200 bg-white/50 text-xs hover:bg-slate-100"
                                                onClick={() =>
                                                    toggleArchive(group)
                                                }
                                            >
                                                <Archive className="h-3 w-3" />
                                                {group.archived_at
                                                    ? 'Restore'
                                                    : 'Archive'}
                                            </Button>
                                        </div>
                                    </div>
                                ))
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    No groups yet.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </div>
                <Card className="rounded-2xl border border-white/60 bg-white/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)] backdrop-blur-xl transition-all hover:shadow-[0_8px_30px_rgb(0,0,0,0.08)]">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Megaphone className="h-5 w-5 text-muted-foreground" />
                            New broadcast
                        </CardTitle>
                        <CardDescription>
                            Choose a saved template or enter one-off text.
                            Custom text takes precedence when supplied.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        <div className="space-y-2">
                            <label className="text-sm font-medium text-slate-700">
                                Campaign Name
                            </label>
                            <Input
                                value={campaignName}
                                onChange={(e) =>
                                    setCampaignName(e.target.value)
                                }
                                placeholder="Name"
                                className="flex h-11 w-full rounded-xl border border-slate-200/60 bg-white/50 px-4 py-2 text-sm text-slate-800 shadow-sm backdrop-blur-md transition-all placeholder:text-slate-400 focus:border-primary/50 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:outline-none"
                            />
                        </div>
                        <div className="space-y-2">
                            <label className="text-sm font-medium text-slate-700">
                                Customer Group
                            </label>
                            <select
                                className={fieldClass}
                                value={groupId}
                                onChange={(e) => setGroupId(e.target.value)}
                            >
                                <option value="">Select group</option>
                                {customerGroups
                                    .filter((g) => !g.archived_at)
                                    .map((g) => (
                                        <option key={g.id} value={g.id}>
                                            {g.name} ({g.customers_count})
                                        </option>
                                    ))}
                            </select>
                        </div>
                        <div className="space-y-2">
                            <label className="text-sm font-medium text-slate-700">
                                Message Template
                            </label>
                            <select
                                className={fieldClass}
                                value={templateId}
                                onChange={(e) => setTemplateId(e.target.value)}
                            >
                                <option value="">Select template</option>
                                {messageTemplates
                                    .filter((t) => t.is_active)
                                    .map((t) => (
                                        <option key={t.id} value={t.id}>
                                            {t.name}
                                        </option>
                                    ))}
                            </select>
                        </div>
                        <div className="space-y-2 md:col-span-2 lg:col-span-3">
                            <label className="text-sm font-medium text-slate-700">
                                Custom Message
                            </label>
                            <Input
                                value={messageBody}
                                onChange={(e) => setMessageBody(e.target.value)}
                                placeholder="Optional"
                                className="flex h-11 w-full rounded-xl border border-slate-200/60 bg-white/50 px-4 py-2 text-sm text-slate-800 shadow-sm backdrop-blur-md transition-all placeholder:text-slate-400 focus:border-primary/50 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:outline-none"
                            />
                        </div>
                        <div className="space-y-2">
                            <label className="text-sm font-medium text-slate-700">
                                Schedule
                            </label>
                            <Input
                                type="datetime-local"
                                value={scheduledAt}
                                onChange={(e) => setScheduledAt(e.target.value)}
                                className="flex h-11 w-full rounded-xl border border-slate-200/60 bg-white/50 px-4 py-2 text-sm text-slate-800 shadow-sm backdrop-blur-md transition-all focus:border-primary/50 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:outline-none"
                            />
                        </div>
                        <div className="space-y-2">
                            <label className="text-sm font-medium text-slate-700">
                                Frequency cap
                            </label>
                            <Input
                                type="number"
                                min="1"
                                max="100"
                                value={frequencyCap}
                                onChange={(e) =>
                                    setFrequencyCap(e.target.value)
                                }
                                className="flex h-11 w-full rounded-xl border border-slate-200/60 bg-white/50 px-4 py-2 text-sm text-slate-800 shadow-sm backdrop-blur-md transition-all focus:border-primary/50 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:outline-none"
                            />
                        </div>
                        <div className="flex flex-col justify-end space-y-2">
                            <Button
                                disabled={busy}
                                onClick={createCampaign}
                                className="mt-auto w-full rounded-xl bg-gradient-to-r from-blue-600 to-blue-500 text-white shadow-md transition-all hover:from-blue-700 hover:to-blue-600 hover:shadow-lg"
                            >
                                Save draft
                            </Button>
                        </div>
                    </CardContent>
                </Card>
                <Card className="rounded-2xl border border-white/60 bg-white/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)] backdrop-blur-xl transition-all hover:shadow-[0_8px_30px_rgb(0,0,0,0.08)]">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <History className="h-5 w-5 text-muted-foreground" />
                            Campaign history
                        </CardTitle>
                        <CardDescription>
                            Delivery totals are based on recipient
                            acknowledgements.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {broadcastCampaigns.map((campaign) => (
                            <div
                                key={campaign.id}
                                className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-white/50 bg-white/40 p-5 shadow-sm backdrop-blur-md transition-all hover:border-blue-100 hover:bg-white/60 hover:shadow-md"
                            >
                                <div>
                                    <div className="font-medium">
                                        {campaign.name}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {campaign.group_name_snapshot} ·
                                        audience {campaign.audience_count} ·{' '}
                                        {campaign.status}
                                    </div>
                                </div>
                                <div className="flex gap-2">
                                    {campaign.status === 'draft' && (
                                        <Button
                                            className="gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-blue-500 text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-600"
                                            onClick={() =>
                                                queueCampaign(campaign.id)
                                            }
                                        >
                                            <Send className="h-4 w-4" />
                                            Send broadcast
                                        </Button>
                                    )}
                                    {['draft', 'queued'].includes(
                                        campaign.status,
                                    ) && (
                                        <Button
                                            variant="outline"
                                            className="gap-2 rounded-xl border-slate-200 bg-white/50 shadow-sm transition-all hover:bg-slate-100"
                                            onClick={() =>
                                                cancelCampaign(campaign.id)
                                            }
                                        >
                                            <XCircle className="h-4 w-4" />
                                            Cancel
                                        </Button>
                                    )}
                                    <Button
                                        variant="outline"
                                        className="gap-2 rounded-xl border-slate-200 bg-white/50 shadow-sm transition-all hover:bg-slate-100"
                                        onClick={() => loadDetail(campaign.id)}
                                    >
                                        <BarChart2 className="h-4 w-4" />
                                        View report
                                    </Button>
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
                {detail && (
                    <Card className="rounded-2xl border border-white/60 bg-white/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)] backdrop-blur-xl transition-all hover:shadow-[0_8px_30px_rgb(0,0,0,0.08)]">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <BarChart2 className="h-5 w-5 text-muted-foreground" />
                                {detail.campaign.name} delivery report
                            </CardTitle>
                            <CardDescription>
                                {[
                                    'queued',
                                    'sent',
                                    'delivered',
                                    'failed',
                                    'non_delivered',
                                ]
                                    .map(
                                        (s) =>
                                            `${s.replace('_', ' ')}: ${detail.summary[s] || 0}`,
                                    )
                                    .join(' · ')}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            <div className="flex gap-2">
                                <select
                                    className={fieldClass}
                                    value={statusFilter}
                                    onChange={(e) => {
                                        setStatusFilter(e.target.value);
                                        setCurrentPage(1);
                                        loadDetail(
                                            detail.campaign.id,
                                            e.target.value,
                                        );
                                    }}
                                >
                                    <option value="">All statuses</option>
                                    {[
                                        'queued',
                                        'sent',
                                        'delivered',
                                        'failed',
                                        'non_delivered',
                                    ].map((s) => (
                                        <option key={s} value={s}>
                                            {s.replace('_', ' ')}
                                        </option>
                                    ))}
                                </select>
                                <Button
                                    onClick={retry}
                                    disabled={!selectedRecipients.length}
                                    className="gap-2 rounded-xl border-slate-200 bg-white/50 shadow-sm transition-all hover:bg-slate-100"
                                >
                                    <RefreshCw className="h-4 w-4" />
                                    Retry selected
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    onClick={() => setDetail(null)}
                                    className="ml-auto rounded-full hover:bg-muted"
                                >
                                    <XCircle className="h-5 w-5 text-muted-foreground" />
                                </Button>
                            </div>
                            <div className="mt-4 overflow-x-auto rounded-xl border border-white/50 bg-white/40 shadow-sm backdrop-blur-md">
                                <Table className="w-full text-left text-sm">
                                    <TableHeader className="border-b border-slate-200/60 bg-slate-50/50 text-[11px] font-medium tracking-wider text-slate-500 uppercase">
                                        <TableRow>
                                            <TableHead className="px-5 py-4 font-medium"></TableHead>
                                            <TableHead className="px-5 py-4 font-medium">
                                                Customer
                                            </TableHead>
                                            <TableHead className="px-5 py-4 font-medium">
                                                Connection
                                            </TableHead>
                                            <TableHead className="px-5 py-4 font-medium">
                                                Status
                                            </TableHead>
                                            <TableHead className="px-5 py-4 font-medium">
                                                Attempts
                                            </TableHead>
                                            <TableHead className="px-5 py-4 font-medium">
                                                Error
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody className="divide-y divide-border">
                                        {currentRecipients.map((r) => (
                                            <TableRow
                                                key={r.id}
                                                className="group transition-colors hover:bg-white/50"
                                            >
                                                <TableCell className="px-5 py-4">
                                                    <input
                                                        type="checkbox"
                                                        disabled={
                                                            ![
                                                                'failed',
                                                                'non_delivered',
                                                            ].includes(r.status)
                                                        }
                                                        checked={selectedRecipients.includes(
                                                            r.id,
                                                        )}
                                                        onChange={() =>
                                                            setSelectedRecipients(
                                                                (current) =>
                                                                    current.includes(
                                                                        r.id,
                                                                    )
                                                                        ? current.filter(
                                                                              (
                                                                                  id,
                                                                              ) =>
                                                                                  id !==
                                                                                  r.id,
                                                                          )
                                                                        : [
                                                                              ...current,
                                                                              r.id,
                                                                          ],
                                                            )
                                                        }
                                                    />
                                                </TableCell>
                                                <TableCell className="px-5 py-4">
                                                    <div className="font-medium text-foreground">
                                                        {r.customer_name ||
                                                            r.phone_number}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {r.phone_number}
                                                    </div>
                                                </TableCell>
                                                <TableCell className="px-5 py-4 font-medium text-muted-foreground">
                                                    {r.whatsapp_instance
                                                        ?.name || 'Unavailable'}
                                                </TableCell>
                                                <TableCell className="px-5 py-4">
                                                    {r.status.replace('_', ' ')}
                                                </TableCell>
                                                <TableCell className="px-5 py-4 font-medium text-muted-foreground">
                                                    {r.attempts}
                                                </TableCell>
                                                <TableCell className="max-w-xs px-5 py-4 text-xs font-medium text-destructive">
                                                    {r.error_message}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            {totalPages > 1 && (
                                <div className="mt-4 border-t border-border py-4">
                                    <Pagination>
                                        <PaginationContent>
                                            <PaginationItem>
                                                <PaginationPrevious
                                                    href="#"
                                                    onClick={(e) => {
                                                        e.preventDefault();
                                                        setCurrentPage((p) =>
                                                            Math.max(1, p - 1),
                                                        );
                                                    }}
                                                    className={
                                                        currentPage === 1
                                                            ? 'pointer-events-none opacity-50'
                                                            : ''
                                                    }
                                                />
                                            </PaginationItem>
                                            {Array.from({
                                                length: totalPages,
                                            }).map((_, i) => (
                                                <PaginationItem key={i}>
                                                    <PaginationLink
                                                        href="#"
                                                        isActive={
                                                            currentPage ===
                                                            i + 1
                                                        }
                                                        onClick={(e) => {
                                                            e.preventDefault();
                                                            setCurrentPage(
                                                                i + 1,
                                                            );
                                                        }}
                                                    >
                                                        {i + 1}
                                                    </PaginationLink>
                                                </PaginationItem>
                                            ))}
                                            <PaginationItem>
                                                <PaginationNext
                                                    href="#"
                                                    onClick={(e) => {
                                                        e.preventDefault();
                                                        setCurrentPage((p) =>
                                                            Math.min(
                                                                totalPages,
                                                                p + 1,
                                                            ),
                                                        );
                                                    }}
                                                    className={
                                                        currentPage ===
                                                        totalPages
                                                            ? 'pointer-events-none opacity-50'
                                                            : ''
                                                    }
                                                />
                                            </PaginationItem>
                                        </PaginationContent>
                                    </Pagination>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}
