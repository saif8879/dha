import type { Plan, PlanUsage } from './whatsai';

export type User = {
    id: number;
    name: string;
    email: string;
    mobile?: string | null;
    mobile_verified_at?: string | null;
    mobile_verification_skipped_at?: string | null;
    role:
        'super_admin' | 'sub_super_admin' | 'user' | 'employee' | 'influencer';
    influencer_status?: 'pending' | 'active' | 'suspended' | null;
    is_owner?: boolean;
    plan_id?: number | null;
    ai_reply_tone?: string | null;
    preferred_locale?: 'en-IN' | 'hi-Latn-IN';
    business_name?: string | null;
    is_blocked: boolean;
    raw_onboarding_text?: string | null;
    onboarding_completed_at?: string | null;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    plan?: Plan | null;
    plan_usage?: PlanUsage | null;
    credit_balance?: number | null;
    allow_negative_credit_balance?: boolean | null;
    subscription?: {
        id: number;
        status: string;
        starts_at: string;
        ends_at: string;
        days_remaining: number;
    } | null;
    created_at: string;
    updated_at: string;
    permissions: string[];
    admin_permissions?: string[];
    admin_access_mode?: 'selected' | 'all' | null;
    hidden_navigation_items?: string[];
    workspace?: {
        id: number;
        name: string;
        slug: string;
        role: string;
    } | null;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

/* @chisel-passkeys */
export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};
/* @end-chisel-passkeys */

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
