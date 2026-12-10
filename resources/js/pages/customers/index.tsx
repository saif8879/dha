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
import { useEffect, useMemo, useRef, useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import WorkspaceModuleTabs from '@/components/workspace-module-tabs';
import WhatsappAccessDialog, {
    type WhatsappAccess,
} from '@/components/whatsapp-access-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { apiFetch } from '@/lib/api';
import { cn, formatDateTime, kolkataDateTimeToIso } from '@/lib/utils';
import type {
    Appointment,
    Auth,
    BroadcastCampaign,
    Conversation,
    ConversationDetail,
    ConversationTask,
    CustomerMessage,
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
    selectedInstanceId: number | null;
    conversations: Paginated<Conversation>;
    selectedConversationId: number | null;
    filters?: {
        search?: string;
        status?: string;
        stage?: string;
        assignee?: string;
        tag_id?: number | null;
    };
    board: Record<string, Conversation[]>;
    tags: Tag[];
    integrationAccounts: IntegrationAccount[];
    routingRules: RoutingRule[];
    messageTemplates: MessageTemplate[];
    broadcastCampaigns: BroadcastCampaign[];
    agents: Array<{ id: number; name: string }>;
    statusCounts: Record<string, number>;
    whatsappAccess: WhatsappAccess;
};

const statusTabs = [
    { id: 'all', label: 'All inbox' },
    { id: 'unread', label: 'Unread' },
    { id: 'awaiting_reply', label: 'Awaiting reply' },
    { id: 'in_progress', label: 'In progress' },
    { id: 'closed', label: 'Closed' },
] as const;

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

function MessageImage({
    conversationId,
    message,
}: {
    conversationId: number;
    message: CustomerMessage;
}) {
    const media = message.meta?.media;
    const isImage = media?.type === 'image';
    const mediaMimeType = media?.mime_type;
    const mediaFilename = media?.filename;
    const [imageUrl, setImageUrl] = useState<string | null>(null);
    const [failed, setFailed] = useState(false);
    const mediaEndpoint = isImage
        ? '/api/conversations/' +
          conversationId +
          '/messages/' +
          message.id +
          '/media'
        : '';

    useEffect(() => {
        if (!isImage) {
            return;
        }

        const controller = new AbortController();
        let objectUrl: string | null = null;

        setImageUrl(null);
        setFailed(false);
        fetch(mediaEndpoint, {
            credentials: 'same-origin',
            headers: {
                Accept: mediaMimeType || 'image/*',
                'X-Requested-With': 'XMLHttpRequest',
            },
            signal: controller.signal,
        })
            .then((response) => {
                if (!response.ok) {
                    throw new Error(`Image request failed (${response.status})`);
                }

                return response.blob();
            })
            .then((blob) => {
                if (!blob.type.startsWith('image/')) {
                    throw new Error('The message attachment is not an image.');
                }

                objectUrl = URL.createObjectURL(blob);
                setImageUrl(objectUrl);
            })
            .catch((error: unknown) => {
                if ((error as { name?: string }).name !== 'AbortError') {
                    setFailed(true);
                }
            });

        return () => {
            controller.abort();
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
            }
        };
    }, [isImage, mediaMimeType, mediaEndpoint]);

    if (!isImage) {
        return null;
    }

    if (failed) {
        return (
            <div className="mb-2 rounded-lg border border-dashed border-current/30 px-3 py-4 text-center text-xs opacity-75">
                Image could not be loaded.
            </div>
        );
    }

    if (!imageUrl) {
        return (
            <div className="mb-2 h-36 w-56 animate-pulse rounded-xl bg-black/10" />
        );
    }

    return (
        <a
            href={imageUrl}
            target="_blank"
            rel="noreferrer"
            className="mb-2 block overflow-hidden rounded-xl bg-black/5"
        >
            <img
                src={imageUrl}
                alt={mediaFilename || 'WhatsApp image'}
                className="max-h-[28rem] min-h-40 w-auto max-w-full rounded-xl object-contain"
            />
        </a>
    );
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

export default function CustomersPage({
    instances,
    selectedInstanceId,
    conversations,
    selectedConversationId,
    filters,
    board,
    tags,
    integrationAccounts,
    routingRules,
    messageTemplates,
    broadcastCampaigns,
    agents,
    statusCounts,
    whatsappAccess,
}: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const [view, setView] = useState<'inbox' | 'pipeline'>('inbox');
    const [activeConversationId, setActiveConversationId] = useState<
        number | null
    >(selectedConversationId ?? conversations.data[0]?.id ?? null);
    const [detail, setDetail] = useState<ConversationDetail | null>(null);
    const [isDetailLoading, setIsDetailLoading] = useState(false);
    const [isSendingReply, setIsSendingReply] = useState(false);
    const messagesEndRef = useRef<HTMLDivElement | null>(null);

    const [search, setSearch] = useState(filters?.search ?? '');
    const [status, setStatus] = useState(filters?.status ?? 'all');
    const [assignee, setAssignee] = useState(filters?.assignee ?? '');
    const [tagId, setTagId] = useState(
        filters?.tag_id ? String(filters.tag_id) : '',
    );

    const [replyBody, setReplyBody] = useState('');
    const [noteBody, setNoteBody] = useState('');
    const [taskTitle, setTaskTitle] = useState('');
    const [taskDueAt, setTaskDueAt] = useState('');
    const [tagDraft, setTagDraft] = useState('');
    const [profileDraft, setProfileDraft] =
        useState<CustomerProfile>(emptyProfile());
    const [profileName, setProfileName] = useState('');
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
        setSearch(filters?.search ?? '');
        setStatus(filters?.status ?? 'all');
        setAssignee(filters?.assignee ?? '');
        setTagId(filters?.tag_id ? String(filters.tag_id) : '');
    }, [filters?.assignee, filters?.search, filters?.status, filters?.tag_id]);

    useEffect(() => {
        const activeStillVisible = conversations.data.some(
            (conversation) => conversation.id === activeConversationId,
        );

        if (!activeStillVisible) {
            setActiveConversationId(conversations.data[0]?.id ?? null);
        }
    }, [activeConversationId, conversations.data, selectedInstanceId]);

    useEffect(() => {
        const timeout = setTimeout(() => {
            const nextParams = {
                instance: selectedInstanceId ?? undefined,
                search: search || undefined,
                status: status !== 'all' ? status : undefined,
                assignee: assignee || undefined,
                tag_id: tagId ? Number(tagId) : undefined,
            };

            const prevTag = filters?.tag_id ? String(filters.tag_id) : '';
            const changed =
                search !== (filters?.search ?? '') ||
                status !== (filters?.status ?? 'all') ||
                assignee !== (filters?.assignee ?? '') ||
                tagId !== prevTag;

            if (changed) {
                router.get('/customers', nextParams, {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                });
            }
        }, 300);

        return () => clearTimeout(timeout);
    }, [
        assignee,
        filters?.assignee,
        filters?.search,
        filters?.status,
        filters?.tag_id,
        search,
        selectedInstanceId,
        status,
        tagId,
    ]);

    useEffect(() => {
        if (!activeConversationId) {
            setDetail(null);

            return;
        }

        setIsDetailLoading(true);
        apiFetch<ConversationDetail>(
            `/api/conversations/${activeConversationId}`,
        )
            .then((response) => {
                setDetail(response);
                setTagDraft(buildTagDraft(response.conversation.tags ?? []));
                setProfileDraft(
                    response.conversation.customer.profile ?? emptyProfile(),
                );
                setProfileName(response.conversation.customer.name ?? '');
                setPaymentTitle(
                    `${response.conversation.customer.name ?? 'Customer'} payment request`,
                );
                setPaymentDescription('');
            })
            .catch(() => toast.error('Failed to load the conversation.'))
            .finally(() => setIsDetailLoading(false));
    }, [activeConversationId]);
    useEffect(() => {
        if (!activeConversationId) {
            return;
        }

        const refreshLiveConversation = async () => {
            if (document.visibilityState !== 'visible') {
                return;
            }

            try {
                const refreshed = await apiFetch<ConversationDetail>(
                    `/api/conversations/${activeConversationId}`,
                );
                setDetail(refreshed);
                router.reload({
                    only: ['conversations', 'board', 'statusCounts'],
                    showProgress: false,
                });
            } catch {
                // Temporary refresh failures must not interrupt manual typing.
            }
        };

        const interval = window.setInterval(refreshLiveConversation, 5000);

        return () => window.clearInterval(interval);
    }, [activeConversationId]);

    const refreshCollections = () => {
        router.reload({
            only: ['conversations', 'board', 'statusCounts', 'tags'],
        });
    };

    const activeConversation = detail?.conversation ?? null;
    const activeTasks = activeConversation?.tasks ?? [];
    const activeMessages = activeConversation?.messages ?? [];

    useEffect(() => {
        messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
    }, [activeMessages.length, activeConversationId]);
    const activeNotes = activeConversation?.internal_notes ?? [];
    const activeAppointments = activeConversation?.appointments ?? [];
    const activePaymentRequests = activeConversation?.payment_requests ?? [];

    const stageColumns = useMemo(
        () =>
            stages.map((stage) => ({
                ...stage,
                conversations: board[stage.id] ?? [],
            })),
        [board],
    );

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

            if (activeConversationId) {
                const refreshed = await apiFetch<ConversationDetail>(
                    `/api/conversations/${activeConversationId}`,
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
            toast.success(
                'Reply sent. Manual takeover is active for this chat.',
            );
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

    const setResponseMode = async (mode: 'ai_active' | 'human_active') => {
        if (!activeConversation) {
            return;
        }

        try {
            await apiFetch(`/api/conversations/${activeConversation.id}`, {
                method: 'PUT',
                body: JSON.stringify({ mode }),
            });
            const refreshed = await apiFetch<ConversationDetail>(
                `/api/conversations/${activeConversation.id}`,
            );
            setDetail(refreshed);
            refreshCollections();
            toast.success(
                mode === 'ai_active'
                    ? 'AI auto-response enabled for this chat.'
                    : 'Manual takeover enabled. AI replies are paused.',
            );
        } catch {
            toast.error('Failed to change the response mode.');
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

            if (activeConversationId) {
                const refreshed = await apiFetch<ConversationDetail>(
                    `/api/conversations/${activeConversationId}`,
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

            if (activeConversationId) {
                const refreshed = await apiFetch<ConversationDetail>(
                    `/api/conversations/${activeConversationId}`,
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

            if (activeConversationId) {
                const refreshed = await apiFetch<ConversationDetail>(
                    `/api/conversations/${activeConversationId}`,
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
                `/api/conversations/${activeConversationId}`,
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
            <div className="flex flex-1 flex-col gap-6 rounded-md p-4 md:p-6">
                <Heading
                    title="Team Inbox"
                    description="Manage WhatsApp conversations, notes, tasks, tags, and pipeline progress from one shared workspace."
                />

                <WorkspaceModuleTabs />
                <WhatsappAccessDialog access={whatsappAccess} />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex flex-wrap gap-2">
                        {instances.length === 0 && (
                            <span className="rounded-full border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-medium text-amber-800">
                                No connected WhatsApp number
                            </span>
                        )}
                        {instances.map((instance) => (
                            <a
                                key={instance.id}
                                href={`/customers?instance=${instance.id}`}
                                className={cn(
                                    'rounded-full px-4 py-2 text-sm font-medium transition-all duration-300',
                                    selectedInstanceId === instance.id
                                        ? 'bg-primary text-primary-foreground shadow-sm'
                                        : 'border border-border bg-white text-slate-700 hover:border-primary/40 hover:text-primary dark:bg-card dark:text-slate-200 dark:hover:bg-accent',
                                )}
                            >
                                {instance.name}
                            </a>
                        ))}
                    </div>

                    <div className="flex gap-2">
                        <Button
                            variant={view === 'inbox' ? 'default' : 'outline'}
                            className={cn(
                                view === 'inbox'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'border-border',
                            )}
                            onClick={() => setView('inbox')}
                        >
                            <MessageSquare className="mr-2 h-4 w-4" />
                            Inbox
                        </Button>
                        <Button
                            variant={
                                view === 'pipeline' ? 'default' : 'outline'
                            }
                            className={cn(
                                view === 'pipeline'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'border-border',
                            )}
                            onClick={() => setView('pipeline')}
                        >
                            <KanbanSquare className="mr-2 h-4 w-4" />
                            Pipeline
                        </Button>
                    </div>
                </div>

                {view === 'pipeline' ? (
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                        {stageColumns.map((stage) => (
                            <Card
                                key={stage.id}
                                className="rounded-md border-border bg-card shadow-sm transition-all hover:shadow-md"
                            >
                                <CardContent className="space-y-3 p-4">
                                    <div className="flex items-center justify-between">
                                        <div className="text-sm font-medium text-foreground">
                                            {stage.label}
                                        </div>
                                        <div className="rounded-full bg-white px-2.5 py-1 text-xs font-medium text-slate-700 dark:bg-accent dark:text-slate-200">
                                            {stage.conversations.length}
                                        </div>
                                    </div>
                                    <div className="space-y-3">
                                        {stage.conversations.length === 0 ? (
                                            <div className="rounded-md border border-dashed border-border p-4 text-xs font-medium text-slate-600 dark:text-slate-300">
                                                No conversations in this stage.
                                            </div>
                                        ) : (
                                            stage.conversations.map(
                                                (conversation) => (
                                                    <button
                                                        key={conversation.id}
                                                        type="button"
                                                        onClick={() => {
                                                            router.get(
                                                                '/customers/' +
                                                                    conversation.id,
                                                            );
                                                        }}
                                                        className="w-full rounded-md border border-border bg-white p-3 text-left shadow-sm transition hover:border-primary/40 hover:bg-slate-50 dark:bg-card dark:hover:bg-accent"
                                                    >
                                                        <div className="font-medium text-foreground">
                                                            {conversation
                                                                .customer
                                                                .name ??
                                                                conversation
                                                                    .customer
                                                                    .phone_number}
                                                        </div>
                                                        <div className="mt-1 text-xs font-medium text-slate-600 dark:text-slate-300">
                                                            {conversation.last_message_preview ??
                                                                'No preview yet'}
                                                        </div>
                                                        <div className="mt-3 flex items-center justify-between text-[11px] font-medium text-slate-500 dark:text-slate-300">
                                                            <span>
                                                                {conversation
                                                                    .assigned_user
                                                                    ?.name ??
                                                                    'Unassigned'}
                                                            </span>
                                                            <span>
                                                                {
                                                                    conversation.unread_count
                                                                }{' '}
                                                                unread
                                                            </span>
                                                        </div>
                                                    </button>
                                                ),
                                            )
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                ) : (
                    <div className="grid min-h-[700px] flex-1 grid-cols-1 gap-4 md:grid-cols-[220px_minmax(0,1fr)] xl:h-[calc(100vh-140px)] xl:grid-cols-[220px_320px_minmax(0,1fr)]">
                        <Card className="hidden h-[350px] flex-col rounded-md border border-border bg-card shadow-sm md:flex xl:h-full">
                            <CardContent className="flex flex-1 flex-col space-y-4 overflow-y-auto p-4">
                                <div className="space-y-1">
                                    {statusTabs.map((tab) => (
                                        <button
                                            key={tab.id}
                                            type="button"
                                            onClick={() => setStatus(tab.id)}
                                            className={cn(
                                                'flex w-full items-center justify-between rounded-md px-3 py-2.5 text-left text-sm font-medium transition',
                                                status === tab.id
                                                    ? 'bg-primary text-primary-foreground'
                                                    : 'bg-slate-50 text-slate-700 hover:bg-white hover:text-primary dark:bg-accent dark:text-slate-200',
                                            )}
                                        >
                                            <span>{tab.label}</span>
                                            <span className="text-xs">
                                                {statusCounts[tab.id] ?? 0}
                                            </span>
                                        </button>
                                    ))}
                                </div>

                                <div className="space-y-3 rounded-md border border-border bg-white p-3 dark:bg-card">
                                    <Input
                                        value={search}
                                        onChange={(event) =>
                                            setSearch(event.target.value)
                                        }
                                        placeholder="Search name, phone, message..."
                                        className="border-border bg-white text-slate-900 placeholder:text-slate-500 dark:bg-background dark:text-slate-100 dark:placeholder:text-slate-400"
                                    />
                                    <select
                                        value={assignee}
                                        onChange={(event) =>
                                            setAssignee(event.target.value)
                                        }
                                        className="h-10 rounded-md border border-border bg-white px-3 text-sm font-medium text-slate-900 dark:bg-background dark:text-slate-100"
                                    >
                                        <option value="">All assignees</option>
                                        <option value="me">
                                            Assigned to me
                                        </option>
                                        <option value="unassigned">
                                            Unassigned
                                        </option>
                                    </select>
                                    <select
                                        value={tagId}
                                        onChange={(event) =>
                                            setTagId(event.target.value)
                                        }
                                        className="h-10 rounded-md border border-border bg-white px-3 text-sm font-medium text-slate-900 dark:bg-background dark:text-slate-100"
                                    >
                                        <option value="">All tags</option>
                                        {tags.map((tag) => (
                                            <option key={tag.id} value={tag.id}>
                                                {tag.name}
                                            </option>
                                        ))}
                                    </select>
                                    <Button
                                        variant="ghost"
                                        className="justify-start px-0 font-medium text-slate-600 hover:text-primary dark:text-slate-300"
                                        onClick={() => {
                                            setSearch('');
                                            setStatus('all');
                                            setAssignee('');
                                            setTagId('');
                                        }}
                                    >
                                        Clear filters
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>

                        <Card className="flex h-[400px] flex-col rounded-md border border-border bg-card shadow-sm md:h-full">
                            <CardContent className="flex-1 space-y-3 overflow-y-auto p-4">
                                {conversations.data.length === 0 ? (
                                    <div className="flex h-40 flex-col items-center justify-center rounded-md border border-dashed border-border p-8 text-center text-sm font-medium text-slate-600 dark:text-slate-300">
                                        <MessageSquare className="mb-2 h-6 w-6 opacity-50" />
                                        No conversations match the current
                                        filters.
                                    </div>
                                ) : (
                                    conversations.data.map((conversation) => (
                                        <button
                                            key={conversation.id}
                                            type="button"
                                            onClick={() => {
                                                setActiveConversationId(
                                                    conversation.id,
                                                );
                                                router.get(
                                                    '/customers',
                                                    {
                                                        instance:
                                                            selectedInstanceId ??
                                                            undefined,
                                                        conversation:
                                                            conversation.id,
                                                    },
                                                    {
                                                        preserveState: true,
                                                        preserveScroll: true,
                                                        replace: true,
                                                    },
                                                );
                                            }}
                                            className={cn(
                                                'w-full rounded-md border p-4 text-left transition',
                                                activeConversationId ===
                                                    conversation.id
                                                    ? 'border-primary/50 bg-white shadow-md dark:bg-card'
                                                    : 'border-border bg-white hover:border-primary/30 hover:bg-slate-50 dark:bg-card dark:hover:bg-accent',
                                            )}
                                        >
                                            <div className="flex items-start justify-between gap-3">
                                                <div>
                                                    <div className="font-medium text-foreground">
                                                        {conversation.customer
                                                            .name ??
                                                            conversation
                                                                .customer
                                                                .phone_number}
                                                    </div>
                                                    <div className="text-xs font-medium text-slate-600 dark:text-slate-300">
                                                        {
                                                            conversation
                                                                .customer
                                                                .phone_number
                                                        }
                                                    </div>
                                                </div>
                                                {conversation.unread_count >
                                                    0 && (
                                                    <div className="rounded-full bg-primary/15 px-2.5 py-1 text-xs font-medium text-primary ring-1 ring-primary/15">
                                                        {
                                                            conversation.unread_count
                                                        }{' '}
                                                        unread
                                                    </div>
                                                )}
                                            </div>
                                            <div className="mt-3 text-sm font-medium text-slate-600 dark:text-slate-300">
                                                {conversation.last_message_preview ??
                                                    'No messages yet'}
                                            </div>
                                            <div className="mt-3 flex flex-wrap items-center gap-2 text-[11px] font-medium text-slate-500 dark:text-slate-300">
                                                <span className="rounded-full bg-primary/10 px-2.5 py-1 text-primary ring-1 ring-primary/10">
                                                    {conversation.status.replace(
                                                        '_',
                                                        ' ',
                                                    )}
                                                </span>
                                                <span className="rounded-full bg-primary/10 px-2.5 py-1 text-primary ring-1 ring-primary/10">
                                                    {conversation.stage.replace(
                                                        '_',
                                                        ' ',
                                                    )}
                                                </span>
                                                <span className="text-slate-600 dark:text-slate-300">
                                                    {conversation.assigned_user
                                                        ?.name ?? 'Unassigned'}
                                                </span>
                                                <span className="text-slate-500 dark:text-slate-400">
                                                    {formatDateTime(
                                                        conversation.last_activity_at,
                                                    )}
                                                </span>
                                            </div>
                                            <div className="mt-3 flex flex-wrap gap-2">
                                                {conversation.tags.map(
                                                    (tag) => (
                                                        <span
                                                            key={tag.id}
                                                            className="rounded-full px-2.5 py-1 text-[11px] font-medium"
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
                                        </button>
                                    ))
                                )}
                            </CardContent>
                            {conversations.last_page > 1 &&
                                conversations.links && (
                                    <div className="flex flex-wrap items-center justify-center gap-1 border-t border-border p-3">
                                        {conversations.links.map(
                                            (link, index) => (
                                                <Button
                                                    key={`${link.label}-${index}`}
                                                    asChild={Boolean(link.url)}
                                                    size="sm"
                                                    variant={
                                                        link.active
                                                            ? 'default'
                                                            : 'outline'
                                                    }
                                                    disabled={!link.url}
                                                >
                                                    {link.url ? (
                                                        <a
                                                            href={link.url}
                                                            dangerouslySetInnerHTML={{
                                                                __html: link.label,
                                                            }}
                                                        />
                                                    ) : (
                                                        <span
                                                            dangerouslySetInnerHTML={{
                                                                __html: link.label,
                                                            }}
                                                        />
                                                    )}
                                                </Button>
                                            ),
                                        )}
                                    </div>
                                )}
                        </Card>

                        <Card className="flex min-h-[620px] flex-col rounded-md border border-border bg-card shadow-sm md:col-span-2 xl:col-span-1 xl:h-full xl:min-h-0">
                            {activeConversation ? (
                                <>
                                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-4 py-3">
                                        <div>
                                            <div className="font-semibold text-foreground">
                                                {activeConversation.customer
                                                    .name ??
                                                    activeConversation.customer
                                                        .phone_number}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {
                                                    activeConversation.customer
                                                        .phone_number
                                                }
                                            </div>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Button
                                                size="sm"
                                                variant={
                                                    activeConversation.mode ===
                                                    'ai_active'
                                                        ? 'default'
                                                        : 'outline'
                                                }
                                                onClick={() =>
                                                    setResponseMode('ai_active')
                                                }
                                            >
                                                <Bot className="mr-1.5 h-4 w-4" />
                                                Auto AI
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant={
                                                    activeConversation.mode ===
                                                    'human_active'
                                                        ? 'default'
                                                        : 'outline'
                                                }
                                                onClick={() =>
                                                    setResponseMode(
                                                        'human_active',
                                                    )
                                                }
                                            >
                                                <UserCircle2 className="mr-1.5 h-4 w-4" />
                                                Manual
                                            </Button>
                                        </div>
                                    </div>

                                    <div className="border-b border-border bg-muted/35 px-4 py-2 text-xs text-muted-foreground">
                                        {activeConversation.mode === 'ai_active'
                                            ? 'AI auto-response is active for new incoming messages.'
                                            : 'Manual takeover is active. AI will not reply until Auto AI is enabled.'}
                                    </div>

                                    <CardContent className="flex flex-1 flex-col overflow-hidden p-0">
                                        <div className="flex-1 space-y-3 overflow-y-auto bg-slate-50/70 p-4 dark:bg-background/40">
                                            {isDetailLoading ? (
                                                <div className="py-12 text-center text-sm text-muted-foreground">
                                                    Loading conversation…
                                                </div>
                                            ) : activeMessages.length === 0 ? (
                                                <div className="py-12 text-center text-sm text-muted-foreground">
                                                    No messages in this WhatsApp
                                                    chat yet.
                                                </div>
                                            ) : (
                                                activeMessages.map(
                                                    (message) => (
                                                        <div
                                                            key={message.id}
                                                            className={cn(
                                                                'flex',
                                                                message.direction ===
                                                                    'outbound'
                                                                    ? 'justify-end'
                                                                    : 'justify-start',
                                                            )}
                                                        >
                                                            <div
                                                                className={cn(
                                                                    'max-w-[82%] rounded-2xl px-4 py-2.5 shadow-sm',
                                                                    message.direction ===
                                                                        'outbound'
                                                                        ? 'rounded-br-md bg-primary text-primary-foreground'
                                                                        : 'rounded-bl-md border border-border bg-white text-foreground dark:bg-card',
                                                                )}
                                                            >
                                                                <MessageImage
                                                                    conversationId={
                                                                        activeConversation.id
                                                                    }
                                                                    message={
                                                                        message
                                                                    }
                                                                />
                                                                {!(
                                                                    message.meta
                                                                        ?.media
                                                                        ?.type ===
                                                                        'image' &&
                                                                    message.body ===
                                                                        '[Image]'
                                                                ) ? (
                                                                    <div className="text-sm whitespace-pre-wrap">
                                                                        {
                                                                            message.body
                                                                        }
                                                                    </div>
                                                                ) : null}
                                                                <div
                                                                    className={cn(
                                                                        'mt-1 flex items-center justify-end gap-2 text-[10px]',
                                                                        message.direction ===
                                                                            'outbound'
                                                                            ? 'text-primary-foreground/70'
                                                                            : 'text-muted-foreground',
                                                                    )}
                                                                >
                                                                    <span>
                                                                        {message.source ===
                                                                        'ai'
                                                                            ? 'AI'
                                                                            : message.source ===
                                                                                'agent'
                                                                              ? 'Manual'
                                                                              : 'WhatsApp'}
                                                                    </span>
                                                                    <span>
                                                                        {formatDateTime(
                                                                            message.delivered_at ??
                                                                                message.created_at,
                                                                        )}
                                                                    </span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    ),
                                                )
                                            )}
                                            <div ref={messagesEndRef} />
                                        </div>

                                        <div className="border-t border-border bg-card p-3">
                                            <Textarea
                                                value={replyBody}
                                                onChange={(event) =>
                                                    setReplyBody(
                                                        event.target.value,
                                                    )
                                                }
                                                onKeyDown={(event) => {
                                                    if (
                                                        event.key === 'Enter' &&
                                                        !event.shiftKey
                                                    ) {
                                                        event.preventDefault();
                                                        void sendReply();
                                                    }
                                                }}
                                                placeholder="Type a manual WhatsApp reply…"
                                                className="min-h-20 resize-none"
                                            />
                                            <div className="mt-2 flex items-center justify-between gap-3">
                                                <span className="text-xs text-muted-foreground">
                                                    Enter to send · Shift+Enter
                                                    for new line
                                                </span>
                                                <Button
                                                    onClick={sendReply}
                                                    disabled={
                                                        !replyBody.trim() ||
                                                        isSendingReply
                                                    }
                                                >
                                                    <Send className="mr-2 h-4 w-4" />
                                                    {isSendingReply
                                                        ? 'Sending…'
                                                        : 'Send'}
                                                </Button>
                                            </div>
                                        </div>
                                    </CardContent>
                                </>
                            ) : (
                                <CardContent className="flex flex-1 items-center justify-center p-8 text-center text-sm text-muted-foreground">
                                    Select a WhatsApp conversation to view
                                    messages.
                                </CardContent>
                            )}
                        </Card>
                    </div>
                )}
            </div>
        </>
    );
}
