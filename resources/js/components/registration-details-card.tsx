import { ExternalLink } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDateTime } from '@/lib/utils';

export type RegistrationDetails = {
    current_step: number;
    furthest_step: number;
    organization: string | null;
    phone: string | null;
    timezone: string | null;
    language: string | null;
    currency: string | null;
    website_url: string | null;
    website_logo_url: string | null;
    website_title: string | null;
    website_description: string | null;
    lead_sources: string[] | null;
    products: string[] | null;
    current_role: string | null;
    team_size: string | null;
    discovery_source: string | null;
    completed_at: string | null;
    callback_requested: boolean;
    callback_status: string | null;
    legacy_notes: string | null;
};

const labels: Record<string, string> = {
    facebook_lead_ads: 'Facebook Lead Ads',
    online_ads: 'Online Ads',
    website_form: 'Website / Form',
    offline_sources: 'Offline Sources',
    spreadsheets: 'Spreadsheets',
    email: 'Email',
    other: 'Other',
    lead_management_crm: 'Lead Management CRM',
    whatsapp_automation: 'WhatsApp Automation',
    ai_customer_support_agent: 'AI Customer Support Agent',
    business_owner: 'Business Owner',
    sales_manager: 'Sales Manager',
    sales_team_member: 'Sales Team Member',
    marketing_manager: 'Marketing Manager',
    sales_coach_trainer: 'Sales Coach / Trainer',
    marketing_agency: 'Marketing Agency',
    just_me: 'Just Me',
    '2_5': '2–5',
    '6_10': '6–10',
    '11_25': '11–25',
    '26_50': '26–50',
    '51_plus': '51+',
    website: 'Website',
    google_ads: 'Google Ads',
    facebook_ads: 'Facebook Ads',
    instagram_reels: 'Instagram Reels',
    referral: 'Referral',
    youtube: 'YouTube',
    friends_family: 'Friends / Family',
};

function displayLabel(value: string) {
    return (
        labels[value] ??
        value
            .replaceAll('_', ' ')
            .replace(/\b\w/g, (letter) => letter.toUpperCase())
    );
}

function valueOrFallback(value: string | null | undefined) {
    return value?.trim() || 'Not provided';
}

function Detail({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div className="min-w-0 rounded-lg border bg-muted/20 p-3">
            <div className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {label}
            </div>
            <div className="mt-1 text-sm font-medium break-words">{value}</div>
        </div>
    );
}

export default function RegistrationDetailsCard({
    details,
    title = 'Registration details',
}: {
    details: RegistrationDetails;
    title?: string;
}) {
    const hasDetails = Boolean(
        details.organization ||
        details.phone ||
        details.current_role ||
        details.lead_sources?.length ||
        details.products?.length ||
        details.discovery_source ||
        details.website_url ||
        details.legacy_notes,
    );
    const list = (values: string[] | null) =>
        values?.length ? values.map(displayLabel).join(', ') : 'Not provided';

    return (
        <Card>
            <CardHeader className="flex-row items-start justify-between gap-4">
                <div>
                    <CardTitle>{title}</CardTitle>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Information captured while creating the workspace.
                    </p>
                </div>
                <Badge variant={details.completed_at ? 'default' : 'secondary'}>
                    {details.completed_at
                        ? 'Completed'
                        : hasDetails
                          ? `Step ${Math.min(details.current_step, 8)} of 8`
                          : 'Not started'}
                </Badge>
            </CardHeader>
            <CardContent className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <Detail
                    label="Onboarding progress"
                    value={`${Math.min(details.furthest_step, 8)} of 8 steps submitted`}
                />
                <Detail
                    label="Organization"
                    value={valueOrFallback(details.organization)}
                />
                <Detail label="Phone" value={valueOrFallback(details.phone)} />
                <Detail
                    label="Current role"
                    value={
                        details.current_role
                            ? displayLabel(details.current_role)
                            : 'Not provided'
                    }
                />
                <Detail
                    label="Team size"
                    value={
                        details.team_size
                            ? displayLabel(details.team_size)
                            : 'Not provided'
                    }
                />
                <Detail
                    label="Timezone"
                    value={valueOrFallback(details.timezone)}
                />
                <Detail
                    label="Preferred language"
                    value={valueOrFallback(details.language)}
                />
                <Detail
                    label="Preferred currency"
                    value={valueOrFallback(details.currency)}
                />
                <Detail
                    label="Lead sources"
                    value={list(details.lead_sources)}
                />
                <Detail
                    label="Selected products"
                    value={list(details.products)}
                />
                <Detail
                    label="How they found us"
                    value={
                        details.discovery_source
                            ? displayLabel(details.discovery_source)
                            : 'Not provided'
                    }
                />
                <Detail
                    label="Callback requested"
                    value={
                        details.callback_requested
                            ? `Yes${details.callback_status ? ` · ${displayLabel(details.callback_status)}` : ''}`
                            : 'No'
                    }
                />
                <Detail
                    label="Registration completed"
                    value={
                        details.completed_at
                            ? formatDateTime(details.completed_at)
                            : 'Not completed'
                    }
                />
                <Detail
                    label="Website"
                    value={
                        details.website_url ? (
                            <a
                                href={details.website_url}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center gap-1 text-primary hover:underline"
                            >
                                {details.website_url}
                                <ExternalLink className="size-3.5 shrink-0" />
                            </a>
                        ) : (
                            'Not provided'
                        )
                    }
                />
                <Detail
                    label="Website title"
                    value={valueOrFallback(details.website_title)}
                />
                <Detail
                    label="Website logo"
                    value={
                        details.website_logo_url ? (
                            <a
                                href={details.website_logo_url}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center gap-1 text-primary hover:underline"
                            >
                                View logo
                                <ExternalLink className="size-3.5" />
                            </a>
                        ) : (
                            'Not provided'
                        )
                    }
                />
                <div className="sm:col-span-2 lg:col-span-3">
                    <Detail
                        label="Website description"
                        value={valueOrFallback(details.website_description)}
                    />
                </div>
                {details.legacy_notes && (
                    <div className="sm:col-span-2 lg:col-span-3">
                        <Detail
                            label="Additional registration information"
                            value={details.legacy_notes}
                        />
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
