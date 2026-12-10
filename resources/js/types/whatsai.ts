export type WhatsappInstance = {
    id: number;
    name: string;
    session_name: string;
    project_id: string;
    phone_number: string | null;
    status: string;
    connected_at: string | null;
    last_seen_at: string | null;
    meta?: Record<string, unknown> | null;
    created_at: string;
    updated_at: string;
};

export type Plan = {
    id: number;
    name: string;
    level: number;
    price: string;
    currency: string;
    monthly_credits: number;
    daily_customer_limit: number;
    daily_ai_message_limit_per_customer: number;
    whatsapp_session_limit: number;
    is_active: boolean;
    features: string[];
    entitlements: {
        auto_reply: boolean;
        ai_text_generation: boolean;
        ai_image_generation: boolean;
        facebook_ad_automation?: boolean;
    };
};

export type PlanUsage = {
    customers_connected: number;
    customers_remaining: number;
    usage_date: string;
};

export type Customer = {
    id: number;
    phone_number: string;
    name: string | null;
    last_message_at: string | null;
    last_incoming_message: string | null;
    is_blocked: boolean;
    profile?: CustomerProfile | null;
    created_at: string;
    updated_at: string;
};

export type CustomerMessage = {
    id: number;
    customer_id: number;
    conversation_id?: number | null;
    role: 'user' | 'assistant';
    direction: 'inbound' | 'outbound';
    source:
        | 'whatsapp'
        | 'ai'
        | 'catalog'
        | 'inactivity_follow_up'
        | 'agent'
        | 'appointment'
        | 'payment'
        | 'template';
    external_message_id?: string | null;
    reply_to_message_id?: number | null;
    sender_user_id?: number | null;
    body: string;
    meta?:
        | (Record<string, unknown> & {
              media?: {
                  type: 'image';
                  mime_type?: string;
                  filename?: string;
                  size_bytes?: number;
              } | null;
          })
        | null;
    delivered_at?: string | null;
    delivery_status?: 'pending' | 'sending' | 'sent' | 'failed' | null;
    delivery_error?: string | null;
    read_at?: string | null;
    sender_user?: {
        id: number;
        name: string;
    } | null;
    created_at: string;
    updated_at: string;
};

export type SimpleUser = {
    id: number;
    name: string;
};

export type Tag = {
    id: number;
    name: string;
    color: string;
};

export type CustomerProfile = {
    id: number;
    customer_id: number;
    source: string | null;
    lifecycle_stage: 'new_lead' | 'qualified' | 'customer' | 'vip' | 'supplier';
    custom_fields: Record<string, string> | null;
    notes_summary: string | null;
    booking_summary: string | null;
    payment_summary: string | null;
    purchase_summary: string | null;
    created_at: string;
    updated_at: string;
};

export type InternalNote = {
    id: number;
    conversation_id: number;
    user_id: number;
    body: string;
    mentions: Array<{ id: number; name: string }> | null;
    user?: SimpleUser | null;
    created_at: string;
    updated_at: string;
};

export type ConversationTask = {
    id: number;
    conversation_id: number;
    user_id: number;
    assigned_user_id: number | null;
    status: 'open' | 'in_progress' | 'completed';
    title: string;
    description: string | null;
    due_at: string | null;
    reminder_at: string | null;
    completed_at: string | null;
    assigned_user?: SimpleUser | null;
    created_at: string;
    updated_at: string;
};

export type Conversation = {
    id: number;
    user_id: number;
    customer_id: number;
    whatsapp_instance_id: number;
    assigned_user_id: number | null;
    status: 'unread' | 'awaiting_reply' | 'in_progress' | 'closed';
    priority: 'low' | 'normal' | 'high' | 'vip';
    stage:
        | 'lead'
        | 'qualified'
        | 'meeting_scheduled'
        | 'proposal_sent'
        | 'closed_won'
        | 'closed_lost';
    last_message_preview: string | null;
    unread_count: number;
    last_inbound_at: string | null;
    last_outbound_at: string | null;
    last_activity_at: string | null;
    closed_at: string | null;
    mode: 'ai_active' | 'human_active' | 'ai_paused' | 'closed';
    human_mode_until: string | null;
    customer: Customer;
    assigned_user?: SimpleUser | null;
    assignedUser?: SimpleUser | null;
    tags: Tag[];
    created_at: string;
    updated_at: string;
};

export type IntegrationAccount = {
    id: number;
    user_id?: number;
    provider: 'internal' | 'google' | 'outlook' | 'apple';
    name: string;
    status: string;
    config?: Record<string, unknown> | null;
    created_at?: string;
    updated_at?: string;
};

export type BookingLink = {
    id: number;
    conversation_id: number;
    customer_id: number;
    integration_account_id: number | null;
    token: string;
    title: string;
    timezone: string;
    duration_minutes: number;
    notice_minutes: number;
    is_active: boolean;
    availability: Array<{
        day: string;
        windows: Array<{ start: string; end: string }>;
    }> | null;
    last_sent_at: string | null;
    integration_account?: IntegrationAccount | null;
    created_at: string;
    updated_at: string;
};

export type Appointment = {
    id: number;
    conversation_id: number;
    customer_id: number;
    integration_account_id: number | null;
    booking_link_id: number | null;
    catalog_item_id: number | null;
    provider: 'internal' | 'google' | 'outlook' | 'apple';
    status: 'confirmed' | 'cancelled' | 'completed';
    booked_via: 'agent' | 'booking_link' | 'self_service' | 'whatsapp';
    title: string;
    description: string | null;
    timezone: string;
    starts_at: string;
    ends_at: string;
    booking_token: string;
    manage_token: string;
    cancelled_reason: string | null;
    integration_account?: IntegrationAccount | null;
    catalog_item?: { id: number; title: string } | null;
    payment_request?: PaymentRequest | null;
    created_at: string;
    updated_at: string;
};

export type BookingSlot = {
    starts_at: string;
    ends_at: string;
    label: string;
    date_label: string;
};

export type AppointmentSetting = {
    id?: number;
    timezone: string;
    notice_minutes: number;
    booking_payment_provider:
        'razorpay' | 'cashfree' | 'stripe' | 'paypal' | null;
    availability: Array<{
        day: string;
        windows: Array<{ start: string; end: string }>;
    }>;
    off_days: Array<{
        id?: number;
        date: string;
        label: string | null;
    }>;
};

export type PaymentRequest = {
    id: number;
    appointment_id: number | null;
    conversation_id: number;
    customer_id: number;
    provider: 'stripe' | 'razorpay' | 'cashfree' | 'paypal';
    status: 'draft' | 'sent' | 'paid' | 'cancelled';
    title: string;
    description: string | null;
    amount: string;
    currency: string;
    public_token: string;
    manage_token: string;
    payment_url: string | null;
    sent_at: string | null;
    paid_at: string | null;
    cancelled_at: string | null;
    created_at: string;
    updated_at: string;
};

export type RoutingRule = {
    id: number;
    whatsapp_instance_id: number | null;
    default_assignee_user_id: number | null;
    strategy: 'default_assignee' | 'round_robin' | 'last_interacted';
    name: string;
    is_active: boolean;
    next_index: number;
    pool_user_ids: number[] | null;
    created_at: string;
    updated_at: string;
};

export type MessageTemplate = {
    id: number;
    name: string;
    category: string;
    delivery_mode: string;
    body: string;
    buttons: Array<{ text: string; id?: string }> | null;
    is_active: boolean;
    requires_cloud_api: boolean;
    created_at: string;
    updated_at: string;
};

export type BroadcastCampaign = {
    id: number;
    name: string;
    status: 'draft' | 'queued' | 'sending' | 'completed';
    customer_group_id: number;
    group_name_snapshot: string;
    message_template_id: number | null;
    message_body: string | null;
    audience_count: number;
    requires_cloud_api: boolean;
    notes: string | null;
    created_at: string;
    updated_at: string;
};

export type CustomerGroup = {
    id: number;
    name: string;
    description: string | null;
    archived_at: string | null;
    customers_count: number;
    customers: Customer[];
};

export type BroadcastRecipient = {
    id: number;
    customer_name: string | null;
    phone_number: string;
    status: 'queued' | 'sent' | 'delivered' | 'failed' | 'non_delivered';
    attempts: number;
    error_message: string | null;
    sent_at: string | null;
    delivered_at: string | null;
    whatsapp_instance?: { id: number; name: string; status: string } | null;
};

export type TimelineEvent = {
    id: string;
    type: 'message' | 'note' | 'task' | 'appointment' | 'payment';
    created_at: string;
    body: string;
    direction?: 'inbound' | 'outbound';
    source?: string;
    status?: string;
    due_at?: string | null;
    starts_at?: string | null;
    mentions?: Array<{ id: number; name: string }>;
    sender?: SimpleUser | null;
};

export type ConversationDetail = {
    conversation: Conversation & {
        customer: Customer & { tags?: Tag[]; profile?: CustomerProfile | null };
        messages: CustomerMessage[];
        internal_notes: InternalNote[];
        tasks: ConversationTask[];
        participants: SimpleUser[];
        tags: Tag[];
        booking_link?: BookingLink | null;
        appointments: Appointment[];
        payment_requests: PaymentRequest[];
        profile?: CustomerProfile | null;
    };
    timeline: TimelineEvent[];
};

export type BusinessProfile = {
    id: number;
    status: string;
    interview_outline: Array<{ id: string; question: string }> | null;
    interview_answers: Array<{
        id: string;
        question: string;
        answer: string;
    }> | null;
    structured_profile: Record<string, unknown> | null;
    completed_at: string | null;
    created_at: string;
    updated_at: string;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links?: Array<{ active: boolean; label: string; url: string | null }>;
};
