import { Head, router, usePage } from '@inertiajs/react';
import {
    Bot,
    CalendarDays,
    Clock3,
    CreditCard,
    KanbanSquare,
    MessageSquare,
    Send,
    Tags,
    UserCircle2,
    Workflow,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { toast } from 'sonner';
import TutorialLink from '@/components/tutorial-link';
import WhatsappAccessDialog, { type WhatsappAccess } from '@/components/whatsapp-access-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { apiFetch } from '@/lib/api';
import {
    cn,
    formatDateTime,
    formatTime,
    kolkataDateTimeToIso,
} from '@/lib/utils';
import type {
    Appointment,
    Auth,
    BroadcastCampaign,
    Conversation,
    ConversationDetail,
    ConversationTask,
    CustomerProfile,
    IntegrationAccount,
    MessageTemplate,
    Paginated,
    PaymentRequest,
    RoutingRule,
    Tag,
    WhatsappInstance,
} from '@/types';

type Props = {
    instances: WhatsappInstance[];
    selectedInstanceId?: number | null;
    conversationId: number;
    tags: Tag[];
    integrationAccounts: IntegrationAccount[];
    routingRules: RoutingRule[];
    messageTemplates: MessageTemplate[];
    broadcastCampaigns: BroadcastCampaign[];
    agents: Array<{ id: number; name: string }>;
    bookableServices: Array<{
        id: number;
        title: string;
        appointment_duration_minutes: number;
        appointment_capacity: number;
    }>;
    whatsappAccess: WhatsappAccess;
};

const stages = [
    { id: 'lead', label: 'Lead' },
    { id: 'qualified', label: 'Qualified' },
    { id: 'meeting_scheduled', label: 'Meeting scheduled' },
    { id: 'proposal_sent', label: 'Proposal sent' },
    { id: 'closed_won', label: 'Closed won' },
    { id: 'closed_lost', label: 'Closed lost' },
] as const;

function buildTagDraft(tags: Tag[]) {
    return tags.map((tag) => tag.name).join(', ');
}

function emptyProfile(): CustomerProfile {
    return {
        id: 0,
        customer_id: 0,
        source: 'whatsapp',
        lifecycle_stage: 'new_lead',
        custom_fields: null,
        notes_summary: '',
        booking_summary: '',
        payment_summary: '',
        purchase_summary: '',
        created_at: '',
        updated_at: '',
    };
}

export default function CustomerShowPage({
    instances,
    selectedInstanceId,
    conversationId,
    tags,
    integrationAccounts,
    routingRules,
    messageTemplates,
    broadcastCampaigns,
    agents,
    bookableServices,
    whatsappAccess,
}: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const [detail, setDetail] = useState<ConversationDetail | null>(null);
    const [isDetailLoading, setIsDetailLoading] = useState(false);
    const [isSendingReply, setIsSendingReply] = useState(false);

    const [replyBody, setReplyBody] = useState('');
    const [noteBody, setNoteBody] = useState('');
    const [taskTitle, setTaskTitle] = useState('');
    const [taskDueAt, setTaskDueAt] = useState('');
    const [tagDraft, setTagDraft] = useState('');
    const [profileDraft, setProfileDraft] =
        useState<CustomerProfile>(emptyProfile());
    const [profileName, setProfileName] = useState('');
    const [appointmentServiceId, setAppointmentServiceId] = useState('');
    const [appointmentDescription, setAppointmentDescription] = useState('');
    const [appointmentStartAt, setAppointmentStartAt] = useState('');
    const [integrationProvider, setIntegrationProvider] = useState<
        'google' | 'outlook' | 'apple'
    >('google');
    const [integrationName, setIntegrationName] = useState('Google Calendar');
    const [paymentProvider, setPaymentProvider] = useState<
        'stripe' | 'razorpay' | 'paypal'
    >('razorpay');
    const [paymentTitle, setPaymentTitle] = useState('');
    const [paymentDescription, setPaymentDescription] = useState('');
    const [paymentAmount, setPaymentAmount] = useState('');
    const [paymentCurrency, setPaymentCurrency] = useState('INR');
    const [selectedTemplateId, setSelectedTemplateId] = useState('');
    const [templateName, setTemplateName] = useState('');
    const [templateBody, setTemplateBody] = useState('');
    const [templateButtons, setTemplateButtons] = useState('');
    const [routingStrategy, setRoutingStrategy] = useState<
        'default_assignee' | 'round_robin' | 'last_interacted'
    >('default_assignee');
    const [routingName, setRoutingName] = useState('Primary inbox routing');
    const [campaignName, setCampaignName] = useState('');
    const [campaignTemplateId, setCampaignTemplateId] = useState('');
    const [campaignTagId, setCampaignTagId] = useState('');
    const [sidebarTab, setSidebarTab] = useState<
        'profile' | 'activity' | 'sales' | 'tools'
    >('profile');

    useEffect(() => {
        setIsDetailLoading(true);
        apiFetch<ConversationDetail>(`/api/conversations/${conversationId}`)
            .then((response) => {
                setDetail(response);
                setTagDraft(buildTagDraft(response.conversation.tags ?? []));
                setProfileDraft(
                    response.conversation.customer.profile ?? emptyProfile(),
                );
                setProfileName(response.conversation.customer.name ?? '');
                setAppointmentDescription('');
                setPaymentTitle(
                    `${response.conversation.customer.name ?? 'Customer'} payment request`,
                );
                setPaymentDescription('');
            })
            .catch(() => toast.error('Failed to load the conversation.'))
            .finally(() => setIsDetailLoading(false));
    }, [conversationId]);

    useEffect(() => {
        let cancelled = false;

        const refreshConversation = async () => {
            if (document.visibilityState !== 'visible') {
                return;
            }

            try {
                const response = await apiFetch<ConversationDetail>(
                    `/api/conversations/${conversationId}`,
                );

                if (!cancelled) {
                    setDetail(response);
                }
            } catch {
                // Keep the current conversation visible during a transient refresh failure.
            }
        };

        const handleVisibilityChange = () => {
            if (document.visibilityState === 'visible') {
                void refreshConversation();
            }
        };

        const interval = window.setInterval(
            () => void refreshConversation(),
            5000,
        );
        document.addEventListener('visibilitychange', handleVisibilityChange);

        return () => {
            cancelled = true;
            window.clearInterval(interval);
            document.removeEventListener(
                'visibilitychange',
                handleVisibilityChange,
            );
        };
    }, [conversationId]);

    const refreshCollections = () => {
        router.reload({
            only: ['tags'],
        });
    };

    const activeConversation = detail?.conversation ?? null;
    const activeTasks = activeConversation?.tasks ?? [];
    const activeMessages = activeConversation?.messages ?? [];
    const activeNotes = activeConversation?.internal_notes ?? [];
    const activeAppointments = activeConversation?.appointments ?? [];
    const activePaymentRequests = activeConversation?.payment_requests ?? [];
    const saveCustomerName = async () => {
        if (!activeConversation) {
            return;
        }

        try {
            await apiFetch(`/api/customers/${activeConversation.customer.id}`, {
                method: 'PUT',
                body: JSON.stringify({ name: profileName || null }),
            });
            toast.success('Customer name updated.');
            refreshCollections();
            setDetail((current) =>
                current
                    ? {
                          ...current,
                          conversation: {
                              ...current.conversation,
                              customer: {
                                  ...current.conversation.customer,
                                  name: profileName || null,
                              },
                          },
                      }
                    : current,
            );
        } catch {
            toast.error('Failed to update customer name.');
        }
    };

    const updateConversation = async (payload: Record<string, unknown>) => {
        if (!activeConversation) {
            return;
        }

        try {
            await apiFetch(`/api/conversations/${activeConversation.id}`, {
                method: 'PUT',
                body: JSON.stringify(payload),
            });
            refreshCollections();

            if (conversationId) {
                const refreshed = await apiFetch<ConversationDetail>(
                    `/api/conversations/${conversationId}`,
                );
                setDetail(refreshed);
            }
        } catch {
            toast.error('Failed to update the conversation.');
        }
    };

    const sendReply = async () => {
        if (!activeConversation || !replyBody.trim() || isSendingReply) {
            return;
        }

        setIsSendingReply(true);

        try {
            await apiFetch(
                `/api/conversations/${activeConversation.id}/reply`,
                {
                    method: 'POST',
                    body: JSON.stringify({ body: replyBody.trim() }),
                },
            );
            toast.success('Reply sent.');
            setReplyBody('');
            refreshCollections();
            const refreshed = await apiFetch<ConversationDetail>(
                `/api/conversations/${activeConversation.id}`,
            );
            setDetail(refreshed);
        } catch {
            toast.error('Failed to send the WhatsApp reply.');
        } finally {
            setIsSendingReply(false);
        }
    };

    const createManualAppointment = async () => {
        if (
            !activeConversation ||
            !appointmentServiceId ||
            !appointmentStartAt
        ) {
            return;
        }

        try {
            await apiFetch(
                `/api/conversations/${activeConversation.id}/appointments`,
                {
                    method: 'POST',
                    body: JSON.stringify({
                        description: appointmentDescription || null,
                        starts_at: kolkataDateTimeToIso(appointmentStartAt),
                        catalog_item_id: Number(appointmentServiceId),
                    }),
                },
            );

            toast.success('Appointment created and confirmation sent.');
            setAppointmentServiceId('');
            setAppointmentDescription('');
            setAppointmentStartAt('');
            const refreshed = await apiFetch<ConversationDetail>(
                `/api/conversations/${activeConversation.id}`,
            );
            setDetail(refreshed);
            refreshCollections();
        } catch {
            toast.error('Failed to create the appointment.');
        }
    };

    const cancelAppointment = async (appointment: Appointment) => {
        try {
            await apiFetch(`/api/appointments/${appointment.id}`, {
                method: 'PUT',
                body: JSON.stringify({
                    action: 'cancel',
                }),
            });

            toast.success('Appointment cancelled.');

            if (conversationId) {
                const refreshed = await apiFetch<ConversationDetail>(
                    `/api/conversations/${conversationId}`,
                );
                setDetail(refreshed);
                refreshCollections();
            }
        } catch {
            toast.error('Failed to cancel the appointment.');
        }
    };

    const createIntegrationAccount = async () => {
        try {
            const account = await apiFetch<IntegrationAccount>(
                '/api/integration-accounts',
                {
                    method: 'POST',
                    body: JSON.stringify({
                        provider: integrationProvider,
                        name: integrationName,
                    }),
                },
            );

            toast.success(`${account.name} added.`);
            router.reload({ only: ['integrationAccounts'] });
        } catch {
            toast.error('Failed to add the calendar account.');
        }
    };

    const saveRoutingRule = async () => {
        try {
            await apiFetch('/api/routing-rules', {
                method: 'POST',
                body: JSON.stringify({
                    name: routingName,
                    strategy: routingStrategy,
                    whatsapp_instance_id: selectedInstanceId,
                    default_assignee_user_id: auth.user.id,
                    pool_user_ids: [auth.user.id],
                    is_active: true,
                }),
            });
            toast.success('Routing rule saved.');
            router.reload({ only: ['routingRules'] });
        } catch {
            toast.error('Failed to save the routing rule.');
        }
    };

    const createPaymentRequest = async () => {
        if (!activeConversation || !paymentTitle.trim() || !paymentAmount) {
            return;
        }

        try {
            await apiFetch(
                `/api/conversations/${activeConversation.id}/payment-requests`,
                {
                    method: 'POST',
                    body: JSON.stringify({
                        provider: paymentProvider,
                        title: paymentTitle.trim(),
                        description: paymentDescription || null,
                        amount: Number(paymentAmount),
                        currency: paymentCurrency,
                    }),
                },
            );
            toast.success('Payment request created.');
            const refreshed = await apiFetch<ConversationDetail>(
                `/api/conversations/${activeConversation.id}`,
            );
            setDetail(refreshed);
        } catch {
            toast.error('Failed to create the payment request.');
        }
    };

    const sendPaymentRequest = async (paymentRequest: PaymentRequest) => {
        try {
            await apiFetch(`/api/payment-requests/${paymentRequest.id}/send`, {
                method: 'POST',
                body: JSON.stringify({}),
            });
            toast.success('Payment link sent in WhatsApp.');

            if (conversationId) {
                const refreshed = await apiFetch<ConversationDetail>(
                    `/api/conversations/${conversationId}`,
                );
                setDetail(refreshed);
            }
        } catch {
            toast.error('Failed to send the payment request.');
        }
    };

    const updatePaymentRequest = async (
        paymentRequest: PaymentRequest,
        action: 'paid' | 'cancelled',
    ) => {
        try {
            await apiFetch(`/api/payment-requests/${paymentRequest.id}`, {
                method: 'PUT',
                body: JSON.stringify({ action }),
            });

            if (conversationId) {
                const refreshed = await apiFetch<ConversationDetail>(
                    `/api/conversations/${conversationId}`,
                );
                setDetail(refreshed);
            }
        } catch {
            toast.error('Failed to update payment status.');
        }
    };

    const saveTemplate = async () => {
        if (!templateName.trim() || !templateBody.trim()) {
            return;
        }

        try {
            await apiFetch('/api/message-templates', {
                method: 'POST',
                body: JSON.stringify({
                    name: templateName.trim(),
                    body: templateBody.trim(),
                    category: 'general',
                    buttons: templateButtons
                        .split(',')
                        .map((text) => text.trim())
                        .filter(Boolean)
                        .map((text) => ({ text })),
                }),
            });
            toast.success('Template saved.');
            router.reload({ only: ['messageTemplates'] });
        } catch {
            toast.error('Failed to save template.');
        }
    };

    const sendTemplate = async () => {
        if (!activeConversation || !selectedTemplateId) {
            return;
        }

        try {
            await apiFetch(
                `/api/conversations/${activeConversation.id}/message-templates/${selectedTemplateId}/send`,
                {
                    method: 'POST',
                    body: JSON.stringify({
                        variables: {
                            customer_name:
                                activeConversation.customer.name ?? '',
                        },
                    }),
                },
            );
            toast.success('Template sent.');
            const refreshed = await apiFetch<ConversationDetail>(
                `/api/conversations/${activeConversation.id}`,
            );
            setDetail(refreshed);
        } catch {
            toast.error('Failed to send template.');
        }
    };

    const createCampaign = async () => {
        if (!campaignName.trim()) {
            return;
        }

        try {
            await apiFetch('/api/broadcast-campaigns', {
                method: 'POST',
                body: JSON.stringify({
                    name: campaignName.trim(),
                    message_template_id: campaignTemplateId
                        ? Number(campaignTemplateId)
                        : null,
                    whatsapp_instance_id: selectedInstanceId,
                    tag_id: campaignTagId ? Number(campaignTagId) : null,
                }),
            });
            toast.success('Broadcast campaign drafted.');
            router.reload({ only: ['broadcastCampaigns'] });
        } catch {
            toast.error('Failed to create the campaign.');
        }
    };

    const queueCampaign = async (campaignId: number) => {
        try {
            await apiFetch(`/api/broadcast-campaigns/${campaignId}/queue`, {
                method: 'POST',
                body: JSON.stringify({}),
            });
            toast.success('Campaign marked for Cloud API track.');
            router.reload({ only: ['broadcastCampaigns'] });
        } catch {
            toast.error('Failed to queue the campaign.');
        }
    };

    const saveTags = async () => {
        if (!activeConversation) {
            return;
        }

        const payload = tagDraft
            .split(',')
            .map((name) => name.trim())
            .filter(Boolean)
            .map((name) => ({ name }));

        try {
            const updatedTags = await apiFetch<Tag[]>(
                `/api/conversations/${activeConversation.id}/tags`,
                {
                    method: 'PUT',
                    body: JSON.stringify({ tags: payload }),
                },
            );
            toast.success('Tags updated.');
            setTagDraft(buildTagDraft(updatedTags));
            refreshCollections();
            setDetail((current) =>
                current
                    ? {
                          ...current,
                          conversation: {
                              ...current.conversation,
                              tags: updatedTags,
                              customer: {
                                  ...current.conversation.customer,
                                  tags: updatedTags,
                              },
                          },
                      }
                    : current,
            );
        } catch {
            toast.error('Failed to update tags.');
        }
    };

    const saveProfile = async () => {
        if (!activeConversation) {
            return;
        }

        try {
            const updatedProfile = await apiFetch<CustomerProfile>(
                `/api/conversations/${activeConversation.id}/profile`,
                {
                    method: 'PUT',
                    body: JSON.stringify(profileDraft),
                },
            );
            toast.success('Profile updated.');
            setProfileDraft(updatedProfile);
            setDetail((current) =>
                current
                    ? {
                          ...current,
                          conversation: {
                              ...current.conversation,
                              customer: {
                                  ...current.conversation.customer,
                                  profile: updatedProfile,
                              },
                          },
                      }
                    : current,
            );
            refreshCollections();
        } catch {
            toast.error('Failed to update profile.');
        }
    };

    const addNote = async () => {
        if (!activeConversation || !noteBody.trim()) {
            return;
        }

        try {
            const note = await apiFetch(
                `/api/conversations/${activeConversation.id}/notes`,
                {
                    method: 'POST',
                    body: JSON.stringify({ body: noteBody.trim() }),
                },
            );
            void note;
            toast.success('Internal note added.');
            setNoteBody('');
            const refreshed = await apiFetch<ConversationDetail>(
                `/api/conversations/${activeConversation.id}`,
            );
            setDetail(refreshed);
        } catch {
            toast.error('Failed to add note.');
        }
    };

    const addTask = async () => {
        if (!activeConversation || !taskTitle.trim()) {
            return;
        }

        try {
            await apiFetch(
                `/api/conversations/${activeConversation.id}/tasks`,
                {
                    method: 'POST',
                    body: JSON.stringify({
                        title: taskTitle.trim(),
                        due_at: taskDueAt
                            ? kolkataDateTimeToIso(taskDueAt)
                            : null,
                        assigned_user_id: auth.user.id,
                    }),
                },
            );
            toast.success('Follow-up task created.');
            setTaskTitle('');
            setTaskDueAt('');
            const refreshed = await apiFetch<ConversationDetail>(
                `/api/conversations/${activeConversation.id}`,
            );
            setDetail(refreshed);
        } catch {
            toast.error('Failed to create task.');
        }
    };

    const updateTaskStatus = async (
        task: ConversationTask,
        nextStatus: ConversationTask['status'],
    ) => {
        try {
            await apiFetch(`/api/conversation-tasks/${task.id}`, {
                method: 'PUT',
                body: JSON.stringify({ status: nextStatus }),
            });
            const refreshed = await apiFetch<ConversationDetail>(
                `/api/conversations/${conversationId}`,
            );
            setDetail(refreshed);
        } catch {
            toast.error('Failed to update the task.');
        }
    };

    const toggleBlock = async () => {
        if (!activeConversation) {
            return;
        }

        try {
            await apiFetch(
                `/api/conversations/${activeConversation.id}/toggle-block`,
                {
                    method: 'POST',
                    body: JSON.stringify({}),
                },
            );
            toast.success(
                activeConversation.customer.is_blocked
                    ? 'Customer unblocked.'
                    : 'Customer blocked.',
            );
            const refreshed = await apiFetch<ConversationDetail>(
                `/api/conversations/${activeConversation.id}`,
            );
            setDetail(refreshed);
            refreshCollections();
        } catch {
            toast.error('Failed to update block status.');
        }
    };

    return (
        <>
            <Head title="Customers" />
            <div className="mb-4">
                <a
                    href="/customers"
                    className="inline-flex items-center text-sm text-muted-foreground transition-colors hover:text-foreground"
                >
                    <svg
                        className="mr-2 h-4 w-4"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                        strokeWidth={2}
                        stroke="currentColor"
                    >
                        <path
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"
                        />
                    </svg>
                    Back to Inbox
                </a>
            </div>
            <div className="flex flex-1 flex-col gap-6 rounded-md p-2 md:p-6 lg:h-[calc(100vh-80px)]">
                <WhatsappAccessDialog access={whatsappAccess} />
                <Card className="flex flex-1 flex-col rounded-md border border-border bg-card shadow-sm lg:overflow-hidden">
                    <CardContent className="flex flex-1 flex-col p-0">
                        {isDetailLoading || !activeConversation ? (
                            <div className="flex h-full flex-col items-center justify-center p-8 text-center text-sm text-muted-foreground">
                                <div className="h-6 w-6 animate-spin rounded-full border-2 border-primary border-t-transparent" />
                                <p className="mt-4">Loading workspace...</p>
                            </div>
                        ) : (
                            <div className="flex flex-col gap-0 lg:grid lg:h-full lg:grid-cols-[minmax(0,1fr)_340px]">
                                <div className="flex min-h-[500px] flex-col border-b border-border lg:min-h-0 lg:border-r lg:border-b-0">
                                    <div className="space-y-4 border-b border-border bg-white p-5">
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div>
                                                <div className="flex flex-wrap items-baseline gap-3">
                                                    <div className="text-xl font-medium text-foreground">
                                                        {activeConversation
                                                            .customer.name ??
                                                            activeConversation
                                                                .customer
                                                                .phone_number}
                                                    </div>
                                                    <TutorialLink />
                                                </div>
                                                <div className="text-sm text-muted-foreground">
                                                    {
                                                        activeConversation
                                                            .customer
                                                            .phone_number
                                                    }
                                                </div>
                                            </div>
                                            <div className="flex flex-wrap gap-2">
                                                <select
                                                    value={
                                                        activeConversation.status
                                                    }
                                                    onChange={(event) =>
                                                        updateConversation({
                                                            status: event.target
                                                                .value,
                                                        })
                                                    }
                                                    className="h-10 rounded-md border border-border bg-white px-3 text-sm"
                                                >
                                                    <option value="unread">
                                                        Unread
                                                    </option>
                                                    <option value="awaiting_reply">
                                                        Awaiting reply
                                                    </option>
                                                    <option value="in_progress">
                                                        In progress
                                                    </option>
                                                    <option value="closed">
                                                        Closed
                                                    </option>
                                                </select>
                                                <select
                                                    value={
                                                        activeConversation.stage
                                                    }
                                                    onChange={(event) =>
                                                        updateConversation({
                                                            stage: event.target
                                                                .value,
                                                        })
                                                    }
                                                    className="h-10 rounded-md border border-border bg-white px-3 text-sm"
                                                >
                                                    {stages.map((stage) => (
                                                        <option
                                                            key={stage.id}
                                                            value={stage.id}
                                                        >
                                                            {stage.label}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                        </div>

                                        <div className="grid gap-3 pt-2 md:grid-cols-3">
                                            <div className="rounded-md border border-border bg-muted/20 p-3">
                                                <div className="text-[10px] font-medium tracking-wider text-muted-foreground uppercase">
                                                    Assignee
                                                </div>
                                                <select
                                                    value={
                                                        activeConversation
                                                            .assigned_user
                                                            ?.id ?? ''
                                                    }
                                                    onChange={(event) =>
                                                        updateConversation({
                                                            assigned_user_id:
                                                                event.target
                                                                    .value
                                                                    ? Number(
                                                                          event
                                                                              .target
                                                                              .value,
                                                                      )
                                                                    : null,
                                                        })
                                                    }
                                                    className="mt-2 h-10 w-full rounded-md border border-border bg-white px-3 text-sm"
                                                >
                                                    <option value="">
                                                        Unassigned
                                                    </option>
                                                    {agents.map((agent) => (
                                                        <option
                                                            key={agent.id}
                                                            value={agent.id}
                                                        >
                                                            {agent.name}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                            <div className="rounded-md border border-border bg-muted/20 p-3">
                                                <div className="text-[10px] font-medium tracking-wider text-muted-foreground uppercase">
                                                    Last inbound
                                                </div>
                                                <div className="mt-2 text-sm font-medium text-foreground">
                                                    {formatDateTime(
                                                        activeConversation.last_inbound_at,
                                                    )}
                                                </div>
                                            </div>
                                            <div className="rounded-md border border-border bg-muted/20 p-3">
                                                <div className="text-[10px] font-medium tracking-wider text-muted-foreground uppercase">
                                                    Last outbound
                                                </div>
                                                <div className="mt-2 text-sm font-medium text-foreground">
                                                    {formatDateTime(
                                                        activeConversation.last_outbound_at,
                                                    )}
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div className="flex-1 space-y-4 overflow-y-auto bg-card p-5">
                                        {activeMessages.length === 0 ? (
                                            <div className="rounded-md border border-dashed border-border p-8 text-center text-sm text-muted-foreground">
                                                No thread history yet.
                                            </div>
                                        ) : (
                                            activeMessages.map((message) => {
                                                const isInbound =
                                                    message.direction ===
                                                    'inbound';
                                                const isAutomated = [
                                                    'ai',
                                                    'catalog',
                                                    'inactivity_follow_up',
                                                ].includes(message.source);
                                                const automatedLabel =
                                                    message.source === 'catalog'
                                                        ? 'Catalog reply'
                                                        : message.source ===
                                                            'inactivity_follow_up'
                                                          ? 'Idle follow-up'
                                                          : 'AI reply';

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
                                                                'max-w-[85%] rounded-md px-4 py-3 text-sm shadow-sm',
                                                                isInbound
                                                                    ? 'border border-border bg-white text-foreground'
                                                                    : 'bg-primary text-primary-foreground',
                                                            )}
                                                        >
                                                            <div className="mb-1 flex items-center gap-2 text-[10px] tracking-[0.16em] uppercase opacity-70">
                                                                {isInbound ? (
                                                                    <span>
                                                                        Customer
                                                                    </span>
                                                                ) : isAutomated ? (
                                                                    <>
                                                                        <Bot className="h-3 w-3" />
                                                                        <span>
                                                                            {
                                                                                automatedLabel
                                                                            }
                                                                        </span>
                                                                    </>
                                                                ) : (
                                                                    <>
                                                                        <UserCircle2 className="h-3 w-3" />
                                                                        <span>
                                                                            {message
                                                                                .sender_user
                                                                                ?.name ??
                                                                                'Agent'}
                                                                        </span>
                                                                    </>
                                                                )}
                                                            </div>
                                                            <p className="break-words whitespace-pre-wrap">
                                                                {message.body}
                                                            </p>
                                                            {message.delivery_status ===
                                                                'failed' && (
                                                                <div className="mt-2 text-[10px] font-medium text-red-200 uppercase">
                                                                    Delivery
                                                                    failed
                                                                </div>
                                                            )}
                                                            <div className="mt-2 text-[10px] opacity-70">
                                                                {formatTime(
                                                                    message.created_at,
                                                                )}
                                                            </div>
                                                        </div>
                                                    </div>
                                                );
                                            })
                                        )}
                                    </div>

                                    <div className="border-t border-border bg-card p-4">
                                        <div className="rounded-md border border-border bg-white p-3 shadow-sm">
                                            <Textarea
                                                value={replyBody}
                                                onChange={(event) =>
                                                    setReplyBody(
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder="Write a WhatsApp reply..."
                                                className="min-h-[96px] border-0 px-0 focus-visible:ring-0"
                                            />
                                            <div className="mt-3 flex items-center justify-between gap-3">
                                                <div className="text-xs text-muted-foreground">
                                                    Manual replies move this
                                                    conversation to awaiting
                                                    reply.
                                                </div>
                                                <Button
                                                    className="bg-primary text-white shadow-md transition-all hover:bg-primary/90 hover:opacity-90 hover:shadow-lg"
                                                    onClick={sendReply}
                                                    disabled={
                                                        isSendingReply ||
                                                        !replyBody.trim()
                                                    }
                                                >
                                                    <Send className="mr-2 h-4 w-4" />
                                                    {isSendingReply
                                                        ? 'Sending…'
                                                        : 'Send reply'}
                                                </Button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div className="flex flex-col bg-card">
                                    <div className="flex items-center gap-1 border-b border-border bg-white px-2 py-2">
                                        <Button
                                            variant={
                                                sidebarTab === 'profile'
                                                    ? 'default'
                                                    : 'ghost'
                                            }
                                            size="sm"
                                            onClick={() =>
                                                setSidebarTab('profile')
                                            }
                                            className={cn(
                                                'flex-1 text-xs transition-colors',
                                                sidebarTab === 'profile'
                                                    ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                                                    : 'text-muted-foreground hover:bg-muted/50 hover:text-foreground',
                                            )}
                                        >
                                            Profile
                                        </Button>
                                        <Button
                                            variant={
                                                sidebarTab === 'activity'
                                                    ? 'default'
                                                    : 'ghost'
                                            }
                                            size="sm"
                                            onClick={() =>
                                                setSidebarTab('activity')
                                            }
                                            className={cn(
                                                'flex-1 text-xs transition-colors',
                                                sidebarTab === 'activity'
                                                    ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                                                    : 'text-muted-foreground hover:bg-muted/50 hover:text-foreground',
                                            )}
                                        >
                                            Activity
                                        </Button>
                                        <Button
                                            variant={
                                                sidebarTab === 'sales'
                                                    ? 'default'
                                                    : 'ghost'
                                            }
                                            size="sm"
                                            onClick={() =>
                                                setSidebarTab('sales')
                                            }
                                            className={cn(
                                                'flex-1 text-xs transition-colors',
                                                sidebarTab === 'sales'
                                                    ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                                                    : 'text-muted-foreground hover:bg-muted/50 hover:text-foreground',
                                            )}
                                        >
                                            Sales
                                        </Button>
                                        <Button
                                            variant={
                                                sidebarTab === 'tools'
                                                    ? 'default'
                                                    : 'ghost'
                                            }
                                            size="sm"
                                            onClick={() =>
                                                setSidebarTab('tools')
                                            }
                                            className={cn(
                                                'flex-1 text-xs transition-colors',
                                                sidebarTab === 'tools'
                                                    ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                                                    : 'text-muted-foreground hover:bg-muted/50 hover:text-foreground',
                                            )}
                                        >
                                            Tools
                                        </Button>
                                    </div>
                                    <div className="flex-1 space-y-4 overflow-y-auto p-4">
                                        {sidebarTab === 'profile' && (
                                            <>
                                                <div className="rounded-md border border-border bg-white p-4 shadow-sm">
                                                    <div className="mb-3 flex items-center gap-2 text-sm font-medium text-foreground">
                                                        <UserCircle2 className="h-4 w-4" />
                                                        Customer profile
                                                    </div>
                                                    <div className="space-y-3">
                                                        <Input
                                                            value={profileName}
                                                            onChange={(event) =>
                                                                setProfileName(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            placeholder="Customer name"
                                                        />
                                                        <Button
                                                            variant="outline"
                                                            className="border-border"
                                                            onClick={
                                                                saveCustomerName
                                                            }
                                                        >
                                                            Save name
                                                        </Button>
                                                        <select
                                                            value={
                                                                profileDraft.lifecycle_stage
                                                            }
                                                            onChange={(event) =>
                                                                setProfileDraft(
                                                                    (
                                                                        current,
                                                                    ) => ({
                                                                        ...current,
                                                                        lifecycle_stage:
                                                                            event
                                                                                .target
                                                                                .value as CustomerProfile['lifecycle_stage'],
                                                                    }),
                                                                )
                                                            }
                                                            className="h-10 w-full rounded-md border border-border bg-white px-3 text-sm"
                                                        >
                                                            <option value="new_lead">
                                                                New lead
                                                            </option>
                                                            <option value="qualified">
                                                                Qualified
                                                            </option>
                                                            <option value="customer">
                                                                Customer
                                                            </option>
                                                            <option value="vip">
                                                                VIP
                                                            </option>
                                                            <option value="supplier">
                                                                Supplier
                                                            </option>
                                                        </select>
                                                        <Input
                                                            value={
                                                                profileDraft.source ??
                                                                ''
                                                            }
                                                            onChange={(event) =>
                                                                setProfileDraft(
                                                                    (
                                                                        current,
                                                                    ) => ({
                                                                        ...current,
                                                                        source: event
                                                                            .target
                                                                            .value,
                                                                    }),
                                                                )
                                                            }
                                                            placeholder="Lead source"
                                                        />
                                                        <Textarea
                                                            value={
                                                                profileDraft.notes_summary ??
                                                                ''
                                                            }
                                                            onChange={(event) =>
                                                                setProfileDraft(
                                                                    (
                                                                        current,
                                                                    ) => ({
                                                                        ...current,
                                                                        notes_summary:
                                                                            event
                                                                                .target
                                                                                .value,
                                                                    }),
                                                                )
                                                            }
                                                            placeholder="Customer summary and context"
                                                            className="min-h-[82px]"
                                                        />
                                                        <Textarea
                                                            value={
                                                                profileDraft.booking_summary ??
                                                                ''
                                                            }
                                                            onChange={(event) =>
                                                                setProfileDraft(
                                                                    (
                                                                        current,
                                                                    ) => ({
                                                                        ...current,
                                                                        booking_summary:
                                                                            event
                                                                                .target
                                                                                .value,
                                                                    }),
                                                                )
                                                            }
                                                            placeholder="Bookings placeholder"
                                                            className="min-h-[82px]"
                                                        />
                                                        <Textarea
                                                            value={
                                                                profileDraft.payment_summary ??
                                                                ''
                                                            }
                                                            onChange={(event) =>
                                                                setProfileDraft(
                                                                    (
                                                                        current,
                                                                    ) => ({
                                                                        ...current,
                                                                        payment_summary:
                                                                            event
                                                                                .target
                                                                                .value,
                                                                    }),
                                                                )
                                                            }
                                                            placeholder="Payments placeholder"
                                                            className="min-h-[82px]"
                                                        />
                                                        <Textarea
                                                            value={
                                                                profileDraft.purchase_summary ??
                                                                ''
                                                            }
                                                            onChange={(event) =>
                                                                setProfileDraft(
                                                                    (
                                                                        current,
                                                                    ) => ({
                                                                        ...current,
                                                                        purchase_summary:
                                                                            event
                                                                                .target
                                                                                .value,
                                                                    }),
                                                                )
                                                            }
                                                            placeholder="Purchases placeholder"
                                                            className="min-h-[82px]"
                                                        />
                                                        <div className="flex gap-2">
                                                            <Button
                                                                className="flex-1 bg-primary text-white shadow-md transition-all hover:bg-primary/90 hover:opacity-90 hover:shadow-lg"
                                                                onClick={
                                                                    saveProfile
                                                                }
                                                            >
                                                                Save profile
                                                            </Button>
                                                            <Button
                                                                variant="outline"
                                                                className={cn(
                                                                    'border-border',
                                                                    activeConversation
                                                                        .customer
                                                                        .is_blocked
                                                                        ? 'text-red-700'
                                                                        : 'text-amber-700',
                                                                )}
                                                                onClick={
                                                                    toggleBlock
                                                                }
                                                            >
                                                                {activeConversation
                                                                    .customer
                                                                    .is_blocked
                                                                    ? 'Unblock'
                                                                    : 'Block'}
                                                            </Button>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div className="rounded-md border border-border bg-white p-4 shadow-sm">
                                                    <div className="mb-3 flex items-center gap-2 text-sm font-medium text-foreground">
                                                        <Tags className="h-4 w-4" />
                                                        Tags
                                                    </div>
                                                    <Input
                                                        value={tagDraft}
                                                        onChange={(event) =>
                                                            setTagDraft(
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        placeholder="New Lead, VIP, Supplier"
                                                    />
                                                    <Button
                                                        className="mt-3 w-full bg-primary text-white shadow-md transition-all hover:bg-primary/90 hover:opacity-90 hover:shadow-lg"
                                                        onClick={saveTags}
                                                    >
                                                        Save tags
                                                    </Button>
                                                    <div className="mt-3 flex flex-wrap gap-2">
                                                        {activeConversation.tags.map(
                                                            (tag) => (
                                                                <span
                                                                    key={tag.id}
                                                                    className="rounded-full px-2.5 py-1 text-xs font-medium"
                                                                    style={{
                                                                        backgroundColor: `${tag.color}1f`,
                                                                        color: tag.color,
                                                                    }}
                                                                >
                                                                    {tag.name}
                                                                </span>
                                                            ),
                                                        )}
                                                    </div>
                                                </div>
                                            </>
                                        )}

                                        {sidebarTab === 'tools' && (
                                            <>
                                                <div className="rounded-md border border-border bg-white p-4 shadow-sm">
                                                    <div className="mb-3 flex items-center gap-2 text-sm font-medium text-foreground">
                                                        <Workflow className="h-4 w-4" />
                                                        Smart routing
                                                    </div>
                                                    <div className="space-y-2">
                                                        <Input
                                                            value={routingName}
                                                            onChange={(event) =>
                                                                setRoutingName(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            placeholder="Rule name"
                                                        />
                                                        <select
                                                            value={
                                                                routingStrategy
                                                            }
                                                            onChange={(event) =>
                                                                setRoutingStrategy(
                                                                    event.target
                                                                        .value as typeof routingStrategy,
                                                                )
                                                            }
                                                            className="h-10 rounded-md border border-border bg-white px-3 text-sm"
                                                        >
                                                            <option value="default_assignee">
                                                                Default assignee
                                                            </option>
                                                            <option value="round_robin">
                                                                Round robin
                                                            </option>
                                                            <option value="last_interacted">
                                                                Last interacted
                                                                agent
                                                            </option>
                                                        </select>
                                                        <Button
                                                            variant="outline"
                                                            className="w-full border-border"
                                                            onClick={
                                                                saveRoutingRule
                                                            }
                                                        >
                                                            Save routing rule
                                                        </Button>
                                                        <div className="space-y-2 pt-2">
                                                            {routingRules.length ===
                                                            0 ? (
                                                                <div className="text-sm text-muted-foreground">
                                                                    No routing
                                                                    rules yet.
                                                                </div>
                                                            ) : (
                                                                routingRules.map(
                                                                    (rule) => (
                                                                        <div
                                                                            key={
                                                                                rule.id
                                                                            }
                                                                            className="rounded-md border border-border bg-card px-3 py-2 text-xs text-muted-foreground"
                                                                        >
                                                                            {
                                                                                rule.name
                                                                            }{' '}
                                                                            •{' '}
                                                                            {rule.strategy.replace(
                                                                                '_',
                                                                                ' ',
                                                                            )}
                                                                        </div>
                                                                    ),
                                                                )
                                                            )}
                                                        </div>
                                                    </div>
                                                </div>

                                                <div className="rounded-md border border-border bg-white p-4 shadow-sm">
                                                    <div className="mb-3 text-sm font-medium text-foreground">
                                                        Message templates
                                                    </div>
                                                    <div className="space-y-2">
                                                        <Input
                                                            value={templateName}
                                                            onChange={(event) =>
                                                                setTemplateName(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            placeholder="Template name"
                                                        />
                                                        <Textarea
                                                            value={templateBody}
                                                            onChange={(event) =>
                                                                setTemplateBody(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            placeholder="Hi {{customer_name}}, here is your next step..."
                                                            className="min-h-[90px]"
                                                        />
                                                        <Input
                                                            value={
                                                                templateButtons
                                                            }
                                                            onChange={(event) =>
                                                                setTemplateButtons(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            placeholder="Buttons comma-separated"
                                                        />
                                                        <Button
                                                            variant="outline"
                                                            className="w-full border-border hover:bg-muted/50"
                                                            onClick={
                                                                saveTemplate
                                                            }
                                                        >
                                                            Save template
                                                        </Button>
                                                        <div className="pt-2">
                                                            <select
                                                                value={
                                                                    selectedTemplateId
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    setSelectedTemplateId(
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                                className="h-10 w-full rounded-md border border-border bg-white px-3 text-sm"
                                                            >
                                                                <option value="">
                                                                    Choose
                                                                    template to
                                                                    send
                                                                </option>
                                                                {messageTemplates.map(
                                                                    (
                                                                        template,
                                                                    ) => (
                                                                        <option
                                                                            key={
                                                                                template.id
                                                                            }
                                                                            value={
                                                                                template.id
                                                                            }
                                                                        >
                                                                            {
                                                                                template.name
                                                                            }
                                                                        </option>
                                                                    ),
                                                                )}
                                                            </select>
                                                        </div>
                                                        <Button
                                                            className="w-full bg-primary text-white shadow-md transition-all hover:bg-primary/90 hover:opacity-90 hover:shadow-lg"
                                                            onClick={
                                                                sendTemplate
                                                            }
                                                            disabled={
                                                                !selectedTemplateId
                                                            }
                                                        >
                                                            Send selected
                                                            template
                                                        </Button>
                                                    </div>
                                                </div>

                                                <div className="rounded-md border border-border bg-white p-4 shadow-sm">
                                                    <div className="mb-3 text-sm font-medium text-foreground">
                                                        Broadcast campaigns
                                                    </div>
                                                    <div className="space-y-2">
                                                        <Input
                                                            value={campaignName}
                                                            onChange={(event) =>
                                                                setCampaignName(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            placeholder="Campaign name"
                                                        />
                                                        <select
                                                            value={
                                                                campaignTemplateId
                                                            }
                                                            onChange={(event) =>
                                                                setCampaignTemplateId(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            className="h-10 w-full rounded-md border border-border bg-white px-3 text-sm"
                                                        >
                                                            <option value="">
                                                                Optional
                                                                template
                                                            </option>
                                                            {messageTemplates.map(
                                                                (template) => (
                                                                    <option
                                                                        key={
                                                                            template.id
                                                                        }
                                                                        value={
                                                                            template.id
                                                                        }
                                                                    >
                                                                        {
                                                                            template.name
                                                                        }
                                                                    </option>
                                                                ),
                                                            )}
                                                        </select>
                                                        <select
                                                            value={
                                                                campaignTagId
                                                            }
                                                            onChange={(event) =>
                                                                setCampaignTagId(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            className="h-10 w-full rounded-md border border-border bg-white px-3 text-sm"
                                                        >
                                                            <option value="">
                                                                All contacts
                                                            </option>
                                                            {tags.map((tag) => (
                                                                <option
                                                                    key={tag.id}
                                                                    value={
                                                                        tag.id
                                                                    }
                                                                >
                                                                    {tag.name}
                                                                </option>
                                                            ))}
                                                        </select>
                                                        <Button
                                                            variant="outline"
                                                            className="w-full border-border hover:bg-muted/50"
                                                            onClick={
                                                                createCampaign
                                                            }
                                                        >
                                                            Draft campaign
                                                        </Button>
                                                        <div className="rounded-md border border-dashed border-border bg-muted/20 p-3 text-xs text-muted-foreground">
                                                            Official
                                                            personalized bulk
                                                            sends remain Cloud
                                                            API-only. Campaigns
                                                            created here are
                                                            tracked and flagged
                                                            for that delivery
                                                            path instead of
                                                            sending through the
                                                            session transport.
                                                        </div>
                                                        <div className="space-y-2 pt-2">
                                                            {broadcastCampaigns.length ===
                                                            0 ? (
                                                                <div className="text-sm text-muted-foreground">
                                                                    No broadcast
                                                                    campaigns
                                                                    yet.
                                                                </div>
                                                            ) : (
                                                                broadcastCampaigns.map(
                                                                    (
                                                                        campaign,
                                                                    ) => (
                                                                        <div
                                                                            key={
                                                                                campaign.id
                                                                            }
                                                                            className="rounded-md border border-border bg-card p-3"
                                                                        >
                                                                            <div className="font-medium text-foreground">
                                                                                {
                                                                                    campaign.name
                                                                                }
                                                                            </div>
                                                                            <div className="mt-1 text-xs text-muted-foreground">
                                                                                Audience{' '}
                                                                                {
                                                                                    campaign.audience_count
                                                                                }{' '}
                                                                                •{' '}
                                                                                {
                                                                                    campaign.status
                                                                                }
                                                                            </div>
                                                                            <Button
                                                                                variant="outline"
                                                                                className="mt-3 w-full border-border bg-white hover:bg-muted/50"
                                                                                onClick={() =>
                                                                                    queueCampaign(
                                                                                        campaign.id,
                                                                                    )
                                                                                }
                                                                            >
                                                                                Mark
                                                                                for
                                                                                Cloud
                                                                                API
                                                                                queue
                                                                            </Button>
                                                                        </div>
                                                                    ),
                                                                )
                                                            )}
                                                        </div>
                                                    </div>
                                                </div>
                                            </>
                                        )}

                                        {sidebarTab === 'sales' && (
                                            <>
                                                <div className="rounded-md border border-border bg-white p-4 shadow-sm">
                                                    <div className="mb-2 flex items-center gap-2 text-sm font-medium text-foreground">
                                                        <CalendarDays className="h-4 w-4" />
                                                        Direct WhatsApp booking
                                                    </div>
                                                    <p className="text-sm text-muted-foreground">
                                                        Customers book by
                                                        choosing a service,
                                                        date, and available time
                                                        directly in WhatsApp.
                                                    </p>
                                                    <Button
                                                        asChild
                                                        variant="outline"
                                                        className="mt-3 w-full"
                                                    >
                                                        <a href="/automation/calendars">
                                                            Manage schedule and
                                                            off days
                                                        </a>
                                                    </Button>
                                                </div>

                                                <div className="rounded-md border border-border bg-white p-4 shadow-sm">
                                                    <div className="mb-3 flex items-center gap-2 text-sm font-medium text-foreground">
                                                        <CalendarDays className="h-4 w-4" />
                                                        Appointments
                                                    </div>
                                                    <div className="space-y-2">
                                                        <select
                                                            value={
                                                                appointmentServiceId
                                                            }
                                                            onChange={(event) =>
                                                                setAppointmentServiceId(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            className="h-10 rounded-md border border-border bg-white px-3 text-sm"
                                                        >
                                                            <option value="">
                                                                Select service
                                                            </option>
                                                            {bookableServices.map(
                                                                (service) => (
                                                                    <option
                                                                        key={
                                                                            service.id
                                                                        }
                                                                        value={
                                                                            service.id
                                                                        }
                                                                    >
                                                                        {
                                                                            service.title
                                                                        }{' '}
                                                                        (
                                                                        {
                                                                            service.appointment_duration_minutes
                                                                        }{' '}
                                                                        min)
                                                                    </option>
                                                                ),
                                                            )}
                                                        </select>
                                                        <Textarea
                                                            value={
                                                                appointmentDescription
                                                            }
                                                            onChange={(event) =>
                                                                setAppointmentDescription(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            placeholder="Optional description"
                                                            className="min-h-[80px]"
                                                        />
                                                        <Input
                                                            type="datetime-local"
                                                            value={
                                                                appointmentStartAt
                                                            }
                                                            onChange={(event) =>
                                                                setAppointmentStartAt(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                        />
                                                        <Button
                                                            className="w-full bg-primary text-white shadow-md transition-all hover:bg-primary/90 hover:opacity-90 hover:shadow-lg"
                                                            onClick={
                                                                createManualAppointment
                                                            }
                                                        >
                                                            Create appointment
                                                        </Button>
                                                    </div>
                                                    <div className="mt-4 space-y-3">
                                                        {activeAppointments.length ===
                                                        0 ? (
                                                            <div className="text-sm text-muted-foreground">
                                                                No appointments
                                                                yet.
                                                            </div>
                                                        ) : (
                                                            activeAppointments.map(
                                                                (
                                                                    appointment,
                                                                ) => (
                                                                    <div
                                                                        key={
                                                                            appointment.id
                                                                        }
                                                                        className="rounded-md border border-border bg-card p-3"
                                                                    >
                                                                        <div className="font-medium text-foreground">
                                                                            {
                                                                                appointment.title
                                                                            }
                                                                        </div>
                                                                        <div className="mt-1 text-xs text-muted-foreground">
                                                                            {formatDateTime(
                                                                                appointment.starts_at,
                                                                            )}{' '}
                                                                            •{' '}
                                                                            {
                                                                                appointment.status
                                                                            }
                                                                        </div>
                                                                        <div className="mt-3">
                                                                            {appointment.status ===
                                                                                'confirmed' && (
                                                                                <Button
                                                                                    variant="outline"
                                                                                    className="w-full border-[#d8b7b7] text-[#9b3333] hover:bg-[#fff3f3]"
                                                                                    onClick={() =>
                                                                                        cancelAppointment(
                                                                                            appointment,
                                                                                        )
                                                                                    }
                                                                                >
                                                                                    Cancel
                                                                                </Button>
                                                                            )}
                                                                        </div>
                                                                    </div>
                                                                ),
                                                            )
                                                        )}
                                                    </div>
                                                </div>

                                                <div className="rounded-md border border-border bg-white p-4 shadow-sm">
                                                    <div className="mb-3 text-sm font-medium text-foreground">
                                                        Calendar integrations
                                                    </div>
                                                    <div className="space-y-2">
                                                        <select
                                                            value={
                                                                integrationProvider
                                                            }
                                                            onChange={(
                                                                event,
                                                            ) => {
                                                                const provider =
                                                                    event.target
                                                                        .value as
                                                                        | 'google'
                                                                        | 'outlook'
                                                                        | 'apple';
                                                                setIntegrationProvider(
                                                                    provider,
                                                                );
                                                                setIntegrationName(
                                                                    provider ===
                                                                        'google'
                                                                        ? 'Google Calendar'
                                                                        : provider ===
                                                                            'outlook'
                                                                          ? 'Outlook Calendar'
                                                                          : 'Apple Calendar',
                                                                );
                                                            }}
                                                            className="h-10 rounded-md border border-border bg-white px-3 text-sm"
                                                        >
                                                            <option value="google">
                                                                Google
                                                            </option>
                                                            <option value="outlook">
                                                                Outlook
                                                            </option>
                                                            <option value="apple">
                                                                Apple
                                                            </option>
                                                        </select>
                                                        <Input
                                                            value={
                                                                integrationName
                                                            }
                                                            onChange={(event) =>
                                                                setIntegrationName(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            placeholder="Connection name"
                                                        />
                                                        <Button
                                                            variant="outline"
                                                            className="w-full border-border"
                                                            onClick={
                                                                createIntegrationAccount
                                                            }
                                                        >
                                                            Add provider
                                                            placeholder
                                                        </Button>
                                                        <div className="space-y-2 pt-2">
                                                            {integrationAccounts.length ===
                                                            0 ? (
                                                                <div className="text-sm text-muted-foreground">
                                                                    No external
                                                                    calendar
                                                                    accounts
                                                                    added yet.
                                                                </div>
                                                            ) : (
                                                                integrationAccounts.map(
                                                                    (
                                                                        account,
                                                                    ) => (
                                                                        <div
                                                                            key={
                                                                                account.id
                                                                            }
                                                                            className="rounded-md border border-border bg-card px-3 py-2 text-xs text-muted-foreground"
                                                                        >
                                                                            {
                                                                                account.name
                                                                            }{' '}
                                                                            •{' '}
                                                                            {
                                                                                account.provider
                                                                            }{' '}
                                                                            •{' '}
                                                                            {
                                                                                account.status
                                                                            }
                                                                        </div>
                                                                    ),
                                                                )
                                                            )}
                                                        </div>
                                                    </div>
                                                </div>
                                            </>
                                        )}

                                        {sidebarTab === 'activity' && (
                                            <>
                                                <div className="rounded-md border border-border bg-white p-4 shadow-sm">
                                                    <div className="mb-3 text-sm font-medium text-foreground">
                                                        Internal notes
                                                    </div>
                                                    <Textarea
                                                        value={noteBody}
                                                        onChange={(event) =>
                                                            setNoteBody(
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        placeholder="Leave a private note. Use @YourName to mention a teammate."
                                                        className="min-h-[90px]"
                                                    />
                                                    <Button
                                                        className="mt-3 w-full bg-primary text-white shadow-md transition-all hover:bg-primary/90 hover:opacity-90 hover:shadow-lg"
                                                        onClick={addNote}
                                                    >
                                                        Add internal note
                                                    </Button>
                                                    <div className="mt-4 space-y-3">
                                                        {activeNotes.length ===
                                                        0 ? (
                                                            <div className="text-sm text-muted-foreground">
                                                                No internal
                                                                notes yet.
                                                            </div>
                                                        ) : (
                                                            activeNotes.map(
                                                                (note) => (
                                                                    <div
                                                                        key={
                                                                            note.id
                                                                        }
                                                                        className="rounded-md border border-border bg-card p-3"
                                                                    >
                                                                        <div className="text-xs font-medium tracking-[0.16em] text-muted-foreground uppercase">
                                                                            {note
                                                                                .user
                                                                                ?.name ??
                                                                                'Teammate'}{' '}
                                                                            •{' '}
                                                                            {formatDateTime(
                                                                                note.created_at,
                                                                            )}
                                                                        </div>
                                                                        <div className="mt-2 text-sm whitespace-pre-wrap text-foreground">
                                                                            {
                                                                                note.body
                                                                            }
                                                                        </div>
                                                                    </div>
                                                                ),
                                                            )
                                                        )}
                                                    </div>
                                                </div>

                                                <div className="rounded-md border border-border bg-white p-4 shadow-sm">
                                                    <div className="mb-3 flex items-center gap-2 text-sm font-medium text-foreground">
                                                        <Clock3 className="h-4 w-4" />
                                                        Follow-up tasks
                                                    </div>
                                                    <div className="space-y-2">
                                                        <Input
                                                            value={taskTitle}
                                                            onChange={(event) =>
                                                                setTaskTitle(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            placeholder="Call client tomorrow at 10 AM"
                                                        />
                                                        <Input
                                                            type="datetime-local"
                                                            value={taskDueAt}
                                                            onChange={(event) =>
                                                                setTaskDueAt(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                        />
                                                        <Button
                                                            className="w-full bg-primary text-white shadow-md transition-all hover:bg-primary/90 hover:opacity-90 hover:shadow-lg"
                                                            onClick={addTask}
                                                        >
                                                            Create task
                                                        </Button>
                                                    </div>
                                                    <div className="mt-4 space-y-3">
                                                        {activeTasks.length ===
                                                        0 ? (
                                                            <div className="text-sm text-muted-foreground">
                                                                No tasks for
                                                                this thread.
                                                            </div>
                                                        ) : (
                                                            activeTasks.map(
                                                                (task) => (
                                                                    <div
                                                                        key={
                                                                            task.id
                                                                        }
                                                                        className="rounded-md border border-border bg-card p-3"
                                                                    >
                                                                        <div className="flex items-start justify-between gap-3">
                                                                            <div>
                                                                                <div className="font-medium text-foreground">
                                                                                    {
                                                                                        task.title
                                                                                    }
                                                                                </div>
                                                                                <div className="mt-1 text-xs text-muted-foreground">
                                                                                    Due{' '}
                                                                                    {formatDateTime(
                                                                                        task.due_at,
                                                                                    )}
                                                                                </div>
                                                                            </div>
                                                                            <select
                                                                                value={
                                                                                    task.status
                                                                                }
                                                                                onChange={(
                                                                                    event,
                                                                                ) =>
                                                                                    updateTaskStatus(
                                                                                        task,
                                                                                        event
                                                                                            .target
                                                                                            .value as ConversationTask['status'],
                                                                                    )
                                                                                }
                                                                                className="h-9 rounded-md border border-border bg-white px-2 text-xs"
                                                                            >
                                                                                <option value="open">
                                                                                    Open
                                                                                </option>
                                                                                <option value="in_progress">
                                                                                    In
                                                                                    progress
                                                                                </option>
                                                                                <option value="completed">
                                                                                    Completed
                                                                                </option>
                                                                            </select>
                                                                        </div>
                                                                    </div>
                                                                ),
                                                            )
                                                        )}
                                                    </div>
                                                </div>

                                                <div className="rounded-md border border-border bg-white p-4 shadow-sm">
                                                    <div className="mb-3 text-sm font-medium text-foreground">
                                                        Activity timeline
                                                    </div>
                                                    <div className="space-y-3">
                                                        {(
                                                            detail?.timeline ??
                                                            []
                                                        ).map((event) => (
                                                            <div
                                                                key={event.id}
                                                                className="rounded-md border border-border bg-card p-3"
                                                            >
                                                                <div className="text-xs font-medium tracking-[0.16em] text-muted-foreground uppercase">
                                                                    {event.type}{' '}
                                                                    |{' '}
                                                                    {formatDateTime(
                                                                        event.created_at,
                                                                    )}
                                                                </div>
                                                                <div className="mt-2 text-sm text-foreground">
                                                                    {event.body}
                                                                </div>
                                                            </div>
                                                        ))}
                                                    </div>
                                                </div>
                                            </>
                                        )}
                                    </div>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
