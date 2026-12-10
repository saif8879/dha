import { Head, router, useForm } from '@inertiajs/react';
import {
    Bot,
    Building2,
    GitBranch,
    Plus,
    Save,
    ShieldCheck,
    Sparkles,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { apiFetch } from '@/lib/api';
import { formatDateTime, todayInKolkata } from '@/lib/utils';

type Member = {
    id: number;
    name: string;
    email: string;
    pivot: { role: string };
};
type Team = {
    id: number;
    name: string;
    department?: string;
    members: Member[];
};
type Workspace = {
    id: number;
    name: string;
    timezone: string;
    currency: string;
    settings?: {
        crm_profile?: Record<string, string>;
    };
    members: Member[];
    teams: Team[];
    entitlements: Array<{ feature: string; enabled: boolean; limit?: number }>;
};
type Agent = {
    id: number;
    name: string;
    type: string;
    provider: string;
    status: string;
    version: number;
};
type KnowledgeSource = {
    id: number;
    name: string;
    type: string;
    status: string;
    chunk_count: number;
    error?: string;
    config?: { approval_status?: string };
};
type Stage = {
    id?: number;
    name: string;
    probability: number;
    is_won?: boolean;
    is_lost?: boolean;
};
type Pipeline = {
    id: number;
    name: string;
    is_default: boolean;
    stages: Stage[];
};
type Opportunity = {
    id: number;
    name: string;
    value: string;
    probability: number;
    customer?: { name?: string };
    stage?: Stage;
};
type Workflow = {
    id: number;
    name: string;
    status: string;
    published_version?: number;
    versions: Array<{ version: number; validation_errors?: string[] }>;
};
type Project = {
    id: number;
    name: string;
    status: string;
    progress: number;
    milestones: Array<{ name: string; status: string }>;
};
type Ticket = {
    id: number;
    number: string;
    subject: string;
    priority: string;
    status: string;
    messages_count: number;
};
type Document = {
    id: number;
    number: string;
    type: string;
    status: string;
    total: string;
    currency: string;
};
type Proposal = {
    id: number;
    number: string;
    status: string;
    total: string;
    currency: string;
    public_token: string;
};
type Campaign = {
    id: number;
    name: string;
    status: string;
    scheduled_at?: string;
    audience_count: number;
};
type SubscriptionPlan = {
    id: number;
    name: string;
    monthly_price: string;
    annual_price: string;
    currency: string;
};
type Customer = {
    id: number;
    name?: string;
    phone_number: string;
    email?: string;
};
type Capabilities = {
    payments: Array<{
        key: string;
        configured: boolean;
        capabilities: Record<string, boolean>;
    }>;
    aiProviders: Array<{ key: string; configured: boolean }>;
    workflowNodes: string[];
    knowledgeStorage: 'mysql';
};
type Props = {
    section:
        | 'workspace'
        | 'pipeline'
        | 'proposals'
        | 'workflows'
        | 'projects'
        | 'support'
        | 'finance'
        | 'plan';
    workspace: Workspace;
    workspaceRole: string;
    agents: Agent[];
    knowledgeSources: KnowledgeSource[];
    pipelines: Pipeline[];
    opportunities: Opportunity[];
    workflows: Workflow[];
    projects: Project[];
    tickets: Ticket[];
    documents: Document[];
    proposals: Proposal[];
    campaigns: Campaign[];
    customerGroups: Array<{ id: number; name: string }>;
    messageTemplates: Array<{ id: number; name: string; body: string }>;
    subscriptionPlans: SubscriptionPlan[];
    subscription?: {
        status: string;
        billing_cycle: string;
        plan: SubscriptionPlan;
    } | null;
    usage: Record<string, number>;
    customers: Customer[];
    capabilities: Capabilities;
};

function MetricCard({
    label,
    value,
    detail,
}: {
    label: string;
    value: number;
    detail: string;
}) {
    return (
        <Card>
            <CardContent className="p-5">
                <div className="text-sm text-muted-foreground">{label}</div>
                <div className="mt-1 text-3xl font-medium">{value}</div>
                <div className="mt-1 text-xs text-muted-foreground">
                    {detail}
                </div>
            </CardContent>
        </Card>
    );
}

function message(error: unknown) {
    if (!(error instanceof Error)) {
        return 'The request could not be completed.';
    }

    try {
        const data = JSON.parse(error.message) as {
            message?: string;
            errors?: Record<string, string[]>;
        };

        return (
            Object.values(data.errors ?? {})[0]?.[0] ??
            data.message ??
            'The request could not be completed.'
        );
    } catch {
        return error.message;
    }
}

export default function BusinessOsPage(props: Props) {
    const refresh = () => router.reload();
    const save = async (path: string, payload: unknown, success: string) => {
        try {
            await apiFetch(`/api/v1/business-os/${path}`, {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            toast.success(success);
            refresh();
        } catch (error) {
            toast.error(message(error));
        }
    };

    const headings = {
        workspace: [
            'Business settings',
            'Workspace identity and account configuration.',
        ],
        pipeline: [
            'Sales pipeline',
            'Configure stages and manage qualified opportunities.',
        ],
        proposals: [
            'Sales proposals',
            'Create and track customer-approvable proposals.',
        ],
        workflows: [
            'Automation workflows',
            'Build, validate, and publish business workflows.',
        ],
        projects: ['Projects', 'Plan and track customer delivery.'],
        support: [
            'Customer support',
            'Manage customer-linked support requests.',
        ],
        finance: [
            'Finance documents',
            'Create quotations, invoices, GST invoices, and credit notes.',
        ],
        plan: [
            'Plan & usage',
            'Review subscription entitlements and metered workspace usage.',
        ],
    } as const;
    const [title, description] = headings[props.section];

    return (
        <>
            <Head title="Business OS" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading title={title} description={description} />
                    <div className="flex items-center gap-2">
                        <Badge variant="outline">{props.workspaceRole}</Badge>
                    </div>
                </div>

                {props.section === 'workspace' && (
                    <WorkspacePanel {...props} save={save} />
                )}
                {props.section === 'pipeline' && (
                    <SalesPanel {...props} save={save} />
                )}
                {props.section === 'proposals' && (
                    <ProposalsPanel {...props} save={save} />
                )}
                {props.section === 'workflows' && (
                    <AutomationPanel {...props} save={save} />
                )}
                {props.section === 'projects' && (
                    <ProjectsPanel {...props} save={save} />
                )}
                {props.section === 'support' && (
                    <SupportPanel {...props} save={save} />
                )}
                {props.section === 'finance' && (
                    <FinancePanel {...props} save={save} />
                )}
                {props.section === 'plan' && (
                    <UsagePanel {...props} save={save} />
                )}
            </div>
        </>
    );
}

function WorkspacePanel({
    workspace,
    capabilities,
    save,
}: Props & {
    save: (path: string, payload: unknown, success: string) => Promise<void>;
}) {
    const [email, setEmail] = useState('');
    const [role, setRole] = useState('sales');
    const [teamName, setTeamName] = useState('');
    const [department, setDepartment] = useState('');
    const profile = workspace.settings?.crm_profile ?? {};
    const business = useForm({ name: '', industry: 'Real estate', timezone: workspace.timezone });
    const branch = useForm({ name: '', industry: 'Real estate', department: 'Local Branch', address: '' });
    const website = useForm({ website_url: profile.website_url ?? '' });
    const crmProfile = useForm({
        business_name: workspace.name,
        website_url: profile.website_url ?? '',
        logo_url: profile.logo_url ?? '',
        gst_number: profile.gst_number ?? '',
        tax_label: profile.tax_label ?? 'GST',
        currency: workspace.currency,
        timezone: workspace.timezone,
        invoice_prefix: profile.invoice_prefix ?? '',
        support_phone: profile.support_phone ?? '',
        support_email: profile.support_email ?? '',
        business_type: profile.business_type ?? '',
        brand_summary: profile.brand_summary ?? '',
    });

    return (
        <div className="grid gap-6 xl:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <Building2 className="h-5 w-5" />
                        {workspace.name}
                    </CardTitle>
                    <CardDescription>
                        {workspace.timezone} · {workspace.currency} ·{' '}
                        {workspace.members.length} members
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-4">
                    <div className="grid gap-3 md:grid-cols-2">
                        <div className="rounded-2xl border bg-slate-50/70 p-4 dark:bg-slate-900/40">
                            <div className="text-sm font-semibold">Business switch</div>
                            <p className="mt-1 text-xs text-muted-foreground">Run separate business accounts from one login.</p>
                            <select
                                className="mt-3 h-10 w-full rounded-xl border bg-white px-3 text-sm dark:bg-slate-950"
                                defaultValue="current"
                                onChange={(event) => {
                                    window.location.href = `/workspace?business=${event.target.value}`;
                                }}
                            >
                                <option value="current">{workspace.name}</option>
                                <option value="add-new-business">+ Add / switch business</option>
                            </select>
                        </div>
                        <div className="rounded-2xl border bg-slate-50/70 p-4 dark:bg-slate-900/40">
                            <div className="text-sm font-semibold">Branch switch</div>
                            <p className="mt-1 text-xs text-muted-foreground">Keep branch data separate but switch quickly.</p>
                            <select
                                className="mt-3 h-10 w-full rounded-xl border bg-white px-3 text-sm dark:bg-slate-950"
                                defaultValue="main"
                                onChange={(event) => {
                                    window.location.href = `/workspace?branch=${event.target.value}`;
                                }}
                            >
                                <option value="main">Main branch</option>
                                <option value="add-new-branch">+ Add / switch branch</option>
                            </select>
                        </div>
                    </div>

                    <div className="grid gap-4 lg:grid-cols-2">
                        <Card>
                            <CardHeader className="pb-3">
                                <CardTitle className="text-base">Add new business</CardTitle>
                                <CardDescription>Separate customers, leads, staff and settings.</CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-3">
                                <Input placeholder="Business name" value={business.data.name} onChange={(e) => business.setData('name', e.target.value)} />
                                <select className="h-10 rounded-xl border bg-white px-3 text-sm dark:bg-slate-950" value={business.data.industry} onChange={(e) => business.setData('industry', e.target.value)}>
                                    <option>Real estate</option>
                                    <option>Spa</option>
                                    <option>Clinic</option>
                                    <option>Education</option>
                                    <option>Retail</option>
                                    <option>Other</option>
                                </select>
                                <Button onClick={() => business.post('/businesses', { preserveScroll: true })} disabled={business.processing}>Add business</Button>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader className="pb-3">
                                <CardTitle className="text-base">Add branch</CardTitle>
                                <CardDescription>Head office, regional office or local branch.</CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-3">
                                <Input placeholder="Branch name" value={branch.data.name} onChange={(e) => branch.setData('name', e.target.value)} />
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <select className="h-10 rounded-xl border bg-white px-3 text-sm dark:bg-slate-950" value={branch.data.department} onChange={(e) => branch.setData('department', e.target.value)}>
                                        <option>Head Office</option>
                                        <option>Regional Office</option>
                                        <option>Local Branch</option>
                                        <option>Franchise</option>
                                    </select>
                                    <select className="h-10 rounded-xl border bg-white px-3 text-sm dark:bg-slate-950" value={branch.data.industry} onChange={(e) => branch.setData('industry', e.target.value)}>
                                        <option>Real estate</option>
                                        <option>Spa</option>
                                        <option>Clinic</option>
                                        <option>Education</option>
                                        <option>Retail</option>
                                        <option>Other</option>
                                    </select>
                                </div>
                                <Input placeholder="Address / area / pincode" value={branch.data.address} onChange={(e) => branch.setData('address', e.target.value)} />
                                <Button onClick={() => branch.post('/branches', { preserveScroll: true })} disabled={branch.processing}>Add branch</Button>
                            </CardContent>
                        </Card>
                    </div>

                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="text-base">Website setup & business profile</CardTitle>
                            <CardDescription>Website se logo/title/description pull karo, phir manually update bhi kar sakte ho.</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid gap-3 md:grid-cols-[1fr_auto]">
                                <Input placeholder="https://yourbusiness.com" value={website.data.website_url} onChange={(e) => website.setData('website_url', e.target.value)} />
                                <Button variant="outline" onClick={() => website.post('/crm-expansion/scan-website', { preserveScroll: true })} disabled={website.processing}>Fetch from website</Button>
                            </div>
                            <div className="grid gap-3 md:grid-cols-2">
                                <Input placeholder="Business name" value={crmProfile.data.business_name} onChange={(e) => crmProfile.setData('business_name', e.target.value)} />
                                <Input placeholder="Logo URL" value={crmProfile.data.logo_url} onChange={(e) => crmProfile.setData('logo_url', e.target.value)} />
                                <Input placeholder="GST / Tax number" value={crmProfile.data.gst_number} onChange={(e) => crmProfile.setData('gst_number', e.target.value)} />
                                <Input placeholder="Invoice prefix e.g. DEL/2026" value={crmProfile.data.invoice_prefix} onChange={(e) => crmProfile.setData('invoice_prefix', e.target.value)} />
                                <Input placeholder="Currency" value={crmProfile.data.currency} onChange={(e) => crmProfile.setData('currency', e.target.value)} />
                                <Input placeholder="Timezone" value={crmProfile.data.timezone} onChange={(e) => crmProfile.setData('timezone', e.target.value)} />
                                <Input placeholder="Support phone" value={crmProfile.data.support_phone} onChange={(e) => crmProfile.setData('support_phone', e.target.value)} />
                                <Input placeholder="Support email" value={crmProfile.data.support_email} onChange={(e) => crmProfile.setData('support_email', e.target.value)} />
                            </div>
                            <Textarea placeholder="Brand summary pulled from website / editable" value={crmProfile.data.brand_summary} onChange={(e) => crmProfile.setData('brand_summary', e.target.value)} />
                            <Button onClick={() => crmProfile.post('/crm-expansion/profile', { preserveScroll: true })} disabled={crmProfile.processing}>Update business profile</Button>
                        </CardContent>
                    </Card>
                    <div className="hidden">
                        <Input
                            value={email}
                            onChange={(e) => setEmail(e.target.value)}
                            placeholder="Member email"
                        />
                        <select
                            className="h-10 rounded-md border bg-white px-3 text-sm"
                            value={role}
                            onChange={(e) => setRole(e.target.value)}
                        >
                            {[
                                'admin',
                                'manager',
                                'sales',
                                'support',
                                'finance',
                                'viewer',
                            ].map((item) => (
                                <option key={item}>{item}</option>
                            ))}
                        </select>
                        <Button
                            onClick={() =>
                                save(
                                    'members',
                                    { email, role },
                                    'Member saved or invited.',
                                )
                            }
                        >
                            <Plus className="mr-2 h-4 w-4" />
                            Add
                        </Button>
                    </div>
                    <div className="divide-y rounded-lg border">
                        {workspace.members.map((member) => (
                            <div
                                key={member.id}
                                className="flex items-center justify-between p-3"
                            >
                                <div>
                                    <div className="font-medium">
                                        {member.name}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {member.email}
                                    </div>
                                </div>
                                <Badge variant="outline">
                                    {member.pivot.role}
                                </Badge>
                            </div>
                        ))}
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader>
                    <CardTitle>Teams and departments</CardTitle>
                    <CardDescription>
                        Route inbox, sales, projects, and tickets to accountable
                        teams.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-4">
                    <div className="hidden">
                        <Input
                            value={teamName}
                            onChange={(e) => setTeamName(e.target.value)}
                            placeholder="Team name"
                        />
                        <Input
                            value={department}
                            onChange={(e) => setDepartment(e.target.value)}
                            placeholder="Department"
                        />
                        <Button
                            onClick={() =>
                                save(
                                    'teams',
                                    { name: teamName, department },
                                    'Team created.',
                                )
                            }
                        >
                            <Save className="mr-2 h-4 w-4" />
                            Save
                        </Button>
                    </div>
                    {workspace.teams.map((team) => (
                        <div key={team.id} className="rounded-lg border p-4">
                            <div className="font-medium">{team.name}</div>
                            <div className="text-sm text-muted-foreground">
                                {team.department || 'No department'} ·{' '}
                                {team.members.length} members
                            </div>
                        </div>
                    ))}
                    <div className="grid gap-2 sm:grid-cols-2">
                        {workspace.entitlements.map((item) => (
                            <div
                                key={item.feature}
                                className="rounded-lg bg-muted p-3 text-sm"
                            >
                                <span className="font-medium">
                                    {item.feature.replaceAll('_', ' ')}
                                </span>
                                <span className="float-right">
                                    {item.enabled
                                        ? (item.limit ?? 'Enabled')
                                        : 'Disabled'}
                                </span>
                            </div>
                        ))}
                    </div>
                    <div className="hidden">
                        <div className="mb-2 font-medium">
                            Payment gateway readiness
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {capabilities.payments.map((gateway) => (
                                <Badge
                                    key={gateway.key}
                                    className={
                                        gateway.configured
                                            ? 'bg-emerald-100 text-emerald-700'
                                            : 'bg-slate-100 text-slate-600'
                                    }
                                >
                                    {gateway.key}:{' '}
                                    {gateway.configured
                                        ? 'ready'
                                        : 'credentials required'}
                                </Badge>
                            ))}
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}

export function AiPanel({
    agents,
    knowledgeSources,
    capabilities,
    refresh,
    save,
}: Props & {
    refresh: () => void;
    save: (path: string, payload: unknown, success: string) => Promise<void>;
}) {
    const [name, setName] = useState('');
    const [type, setType] = useState('support');
    const [provider, setProvider] = useState('openai');
    const [instructions, setInstructions] = useState('');
    const [sourceName, setSourceName] = useState('');
    const [sourceType, setSourceType] = useState('text');
    const [sourceText, setSourceText] = useState('');
    const [uploading, setUploading] = useState(false);
    const createSource = async () => {
        const body = new FormData();
        body.set('name', sourceName);
        body.set('type', sourceType);

        if (sourceType === 'url') {
            body.set('source_url', sourceText);
        } else {
            body.set('text', sourceText);
        }

        setUploading(true);

        try {
            await apiFetch('/api/v1/business-os/knowledge-sources', {
                method: 'POST',
                body,
            });
            toast.success('Knowledge source processed.');
            refresh();
        } catch (error) {
            toast.error(message(error));
        } finally {
            setUploading(false);
        }
    };

    const approveSource = async (source: KnowledgeSource) => {
        try {
            await apiFetch(`/api/v1/business-os/knowledge-sources/${source.id}/approve`, { method: 'POST' });
            toast.success('Knowledge approved for customer replies.');
            refresh();
        } catch (error) {
            toast.error(message(error));
        }
    };

    return (
        <div className="grid gap-6 xl:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <Bot className="h-5 w-5" />
                        AI employees
                    </CardTitle>
                    <CardDescription>
                        Publish governed sales, support, follow-up, and
                        collection agents.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-3">
                    <div className="grid gap-2 sm:grid-cols-3">
                        <Input
                            value={name}
                            onChange={(e) => setName(e.target.value)}
                            placeholder="Agent name"
                        />
                        <select
                            className="h-10 rounded-md border px-3"
                            value={type}
                            onChange={(e) => setType(e.target.value)}
                        >
                            {[
                                'sales',
                                'support',
                                'follow_up',
                                'collection',
                            ].map((item) => (
                                <option key={item}>{item}</option>
                            ))}
                        </select>
                        <select
                            className="h-10 rounded-md border px-3"
                            value={provider}
                            onChange={(e) => setProvider(e.target.value)}
                        >
                            {capabilities.aiProviders.map((item) => (
                                <option key={item.key}>{item.key}</option>
                            ))}
                        </select>
                    </div>
                    <Textarea
                        value={instructions}
                        onChange={(e) => setInstructions(e.target.value)}
                        placeholder="Agent instructions, boundaries, escalation rules…"
                    />
                    <Button
                        onClick={() =>
                            save(
                                'ai/agents',
                                {
                                    name,
                                    type,
                                    provider,
                                    instructions,
                                    status: 'draft',
                                    languages: ['en'],
                                    tools: [
                                        'customer_lookup',
                                        'human_escalation',
                                    ],
                                },
                                'AI agent saved.',
                            )
                        }
                    >
                        <Sparkles className="mr-2 h-4 w-4" />
                        Create agent
                    </Button>
                    {agents.map((agent) => (
                        <div
                            key={agent.id}
                            className="flex items-center justify-between rounded-lg border p-4"
                        >
                            <div>
                                <div className="font-medium">{agent.name}</div>
                                <div className="text-sm text-muted-foreground">
                                    {agent.type} · {agent.provider} · version{' '}
                                    {agent.version}
                                </div>
                            </div>
                            <Badge>{agent.status}</Badge>
                        </div>
                    ))}
                </CardContent>
            </Card>
            <Card>
                <CardHeader>
                    <CardTitle>Knowledge base</CardTitle>
                    <CardDescription>
                        MySQL-backed workspace knowledge with ingestion state
                        and source isolation.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-3">
                    <div className="grid gap-2 sm:grid-cols-[1fr_120px]">
                        <Input
                            value={sourceName}
                            onChange={(e) => setSourceName(e.target.value)}
                            placeholder="Source name"
                        />
                        <select
                            className="h-10 rounded-md border px-3"
                            value={sourceType}
                            onChange={(e) => setSourceType(e.target.value)}
                        >
                            <option value="text">Text</option>
                            <option value="faq">FAQ</option>
                            <option value="url">Website URL</option>
                        </select>
                    </div>
                    <Textarea
                        value={sourceText}
                        onChange={(e) => setSourceText(e.target.value)}
                        placeholder={
                            sourceType === 'url'
                                ? 'https://example.com/help'
                                : 'Paste business knowledge or FAQs…'
                        }
                    />
                    <Button disabled={uploading} onClick={createSource}>
                        {uploading ? 'Processing…' : 'Index source'}
                    </Button>
                    {knowledgeSources.map((source) => (
                        <div key={source.id} className="rounded-lg border p-4">
                            <div className="flex justify-between">
                                <div className="font-medium">{source.name}</div>
                                <div className="flex gap-2">
                                    <Badge variant="outline">{source.status}</Badge>
                                    <Badge>{source.config?.approval_status ?? 'pending'}</Badge>
                                </div>
                            </div>
                            <div className="mt-1 text-xs text-muted-foreground">
                                {source.type} · {source.chunk_count} chunks
                            </div>
                            {source.status === 'ready' && source.config?.approval_status !== 'approved' && (
                                <Button className="mt-3" size="sm" variant="outline" onClick={() => approveSource(source)}>
                                    Approve for customer replies
                                </Button>
                            )}
                            {source.error && (
                                <div className="mt-2 text-xs text-red-600">
                                    {source.error}
                                </div>
                            )}
                        </div>
                    ))}
                </CardContent>
            </Card>
        </div>
    );
}

function SalesPanel({
    pipelines,
    opportunities,
    customers,
    workspace,
    save,
}: Props & {
    save: (path: string, payload: unknown, success: string) => Promise<void>;
}) {
    const [pipelineName, setPipelineName] = useState('');
    const [stageText, setStageText] = useState(
        'Lead, Qualified, Meeting, Proposal, Negotiation, Won, Lost',
    );
    const [opportunityName, setOpportunityName] = useState('');
    const [customerId, setCustomerId] = useState('');
    const [pipelineId, setPipelineId] = useState('');
    const [stageId, setStageId] = useState('');
    const [value, setValue] = useState('');
    const activePipeline = pipelines.find(
        (item) => String(item.id) === pipelineId,
    );
    const stages = stageText.split(',').map((name, index, all) => ({
        name: name.trim(),
        probability: index === all.length - 2 ? 100 : Math.min(index * 20, 80),
        is_won: index === all.length - 2,
        is_lost: index === all.length - 1,
    }));

    return (
        <div className="space-y-6">
            <div className="grid gap-6 xl:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Configurable pipeline</CardTitle>
                        <CardDescription>
                            Create ordered stages with forecast probabilities.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        <Input
                            value={pipelineName}
                            onChange={(e) => setPipelineName(e.target.value)}
                            placeholder="Pipeline name"
                        />
                        <Textarea
                            value={stageText}
                            onChange={(e) => setStageText(e.target.value)}
                        />
                        <Button
                            onClick={() =>
                                save(
                                    'pipelines',
                                    {
                                        name: pipelineName,
                                        is_default: pipelines.length === 0,
                                        stages,
                                    },
                                    'Pipeline saved.',
                                )
                            }
                        >
                            <Save className="mr-2 h-4 w-4" />
                            Save pipeline
                        </Button>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>New opportunity</CardTitle>
                        <CardDescription>
                            Track weighted value, close probability, and next
                            stage.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-3 sm:grid-cols-2">
                        <Input
                            value={opportunityName}
                            onChange={(e) => setOpportunityName(e.target.value)}
                            placeholder="Opportunity name"
                        />
                        <Input
                            type="number"
                            value={value}
                            onChange={(e) => setValue(e.target.value)}
                            placeholder="Value"
                        />
                        <select
                            className="h-10 rounded-md border px-3"
                            value={customerId}
                            onChange={(e) => setCustomerId(e.target.value)}
                        >
                            <option value="">Customer</option>
                            {customers.map((c) => (
                                <option value={c.id} key={c.id}>
                                    {c.name || c.phone_number}
                                </option>
                            ))}
                        </select>
                        <select
                            className="h-10 rounded-md border px-3"
                            value={pipelineId}
                            onChange={(e) => {
                                setPipelineId(e.target.value);
                                setStageId('');
                            }}
                        >
                            <option value="">Pipeline</option>
                            {pipelines.map((p) => (
                                <option value={p.id} key={p.id}>
                                    {p.name}
                                </option>
                            ))}
                        </select>
                        <select
                            className="h-10 rounded-md border px-3"
                            value={stageId}
                            onChange={(e) => setStageId(e.target.value)}
                        >
                            <option value="">Stage</option>
                            {activePipeline?.stages.map((s) => (
                                <option value={s.id} key={s.id}>
                                    {s.name}
                                </option>
                            ))}
                        </select>
                        <Button
                            onClick={() =>
                                save(
                                    'opportunities',
                                    {
                                        name: opportunityName,
                                        value,
                                        customer_id: Number(customerId),
                                        pipeline_id: Number(pipelineId),
                                        pipeline_stage_id: Number(stageId),
                                        currency: workspace.currency,
                                    },
                                    'Opportunity created.',
                                )
                            }
                        >
                            Create opportunity
                        </Button>
                    </CardContent>
                </Card>
            </div>
            <div className="grid gap-4 md:grid-cols-3 xl:grid-cols-4">
                {opportunities.map((opportunity) => (
                    <Card key={opportunity.id}>
                        <CardContent className="p-4">
                            <Badge variant="outline">
                                {opportunity.stage?.name}
                            </Badge>
                            <div className="mt-3 font-medium">
                                {opportunity.name}
                            </div>
                            <div className="text-sm text-muted-foreground">
                                {opportunity.customer?.name || 'Customer'} ·{' '}
                                {workspace.currency}{' '}
                                {Number(opportunity.value).toLocaleString()}
                            </div>
                            <div className="mt-3 text-xs">
                                {opportunity.probability}% weighted
                            </div>
                            {opportunity.stage?.is_won && (
                                <Button
                                    className="mt-3 w-full"
                                    size="sm"
                                    onClick={() =>
                                        save(
                                            `opportunities/${opportunity.id}/convert`,
                                            {},
                                            'Order and project created.',
                                        )
                                    }
                                >
                                    Create order & project
                                </Button>
                            )}
                        </CardContent>
                    </Card>
                ))}
            </div>
        </div>
    );
}

export function MarketingPanel({
    campaigns,
    customerGroups,
    messageTemplates,
}: Props & {
    save: (path: string, payload: unknown, success: string) => Promise<void>;
}) {
    return (
        <div className="space-y-6">
            <div className="grid gap-4 md:grid-cols-3">
                <MetricCard
                    label="Campaigns"
                    value={campaigns.length}
                    detail="Draft, scheduled, and sent"
                />
                <MetricCard
                    label="Audience groups"
                    value={customerGroups.length}
                    detail="Reusable customer segments"
                />
                <MetricCard
                    label="Message templates"
                    value={messageTemplates.length}
                    detail="Approved workspace copy"
                />
            </div>
            <Card>
                <CardHeader className="flex-row items-center justify-between">
                    <div>
                        <CardTitle>WhatsApp campaigns</CardTitle>
                        <CardDescription>
                            Consent-aware broadcasts, scheduling, delivery
                            state, retries, and recipient snapshots use the
                            existing QR connector.
                        </CardDescription>
                    </div>
                    <Button
                        onClick={() => {
                            window.location.href = '/automation/broadcasts';
                        }}
                    >
                        <Plus className="mr-2 h-4 w-4" />
                        Manage campaigns
                    </Button>
                </CardHeader>
                <CardContent className="space-y-3">
                    {campaigns.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            No campaigns yet. Create one from the campaign
                            manager.
                        </p>
                    )}
                    {campaigns.map((campaign) => (
                        <div
                            key={campaign.id}
                            className="flex items-center justify-between rounded-lg border p-4"
                        >
                            <div>
                                <div className="font-medium">
                                    {campaign.name}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {campaign.audience_count ?? 0} recipients
                                    {campaign.scheduled_at
                                        ? ` · ${formatDateTime(
                                              campaign.scheduled_at,
                                          )}`
                                        : ''}
                                </div>
                            </div>
                            <Badge variant="outline">{campaign.status}</Badge>
                        </div>
                    ))}
                </CardContent>
            </Card>
        </div>
    );
}

function AutomationPanel({
    workflows,
    capabilities,
    save,
}: Props & {
    save: (path: string, payload: unknown, success: string) => Promise<void>;
}) {
    const [name, setName] = useState('');
    const defaultGraph = useMemo(
        () =>
            JSON.stringify(
                {
                    nodes: [
                        {
                            id: 'start',
                            type: 'trigger',
                            config: { event: 'lead.created' },
                        },
                        { id: 'assign', type: 'assign_member', config: {} },
                        { id: 'send', type: 'send_whatsapp', config: {} },
                    ],
                    edges: [
                        { source: 'start', target: 'assign' },
                        { source: 'assign', target: 'send' },
                    ],
                },
                null,
                2,
            ),
        [],
    );
    const [graph, setGraph] = useState(defaultGraph);
    const publish = () => {
        try {
            void save(
                'workflows',
                { name, graph: JSON.parse(graph), publish: true },
                'Workflow validated and published.',
            );
        } catch {
            toast.error('Workflow graph must be valid JSON.');
        }
    };

    return (
        <div className="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
            <Card>
                <CardHeader>
                    <CardTitle>Visual automation definition</CardTitle>
                    <CardDescription>
                        The persisted graph is versioned, validated, cycle-safe,
                        and ready for the canvas renderer.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-3">
                    <Input
                        value={name}
                        onChange={(e) => setName(e.target.value)}
                        placeholder="Workflow name"
                    />
                    <Textarea
                        className="min-h-80 font-mono text-xs"
                        value={graph}
                        onChange={(e) => setGraph(e.target.value)}
                    />
                    <Button onClick={publish}>
                        <GitBranch className="mr-2 h-4 w-4" />
                        Validate and publish
                    </Button>
                </CardContent>
            </Card>
            <Card>
                <CardHeader>
                    <CardTitle>Curated node catalog</CardTitle>
                </CardHeader>
                <CardContent className="flex flex-wrap gap-2">
                    {capabilities.workflowNodes.map((node) => (
                        <Badge key={node} variant="outline">
                            {node.replaceAll('_', ' ')}
                        </Badge>
                    ))}
                    <div className="mt-5 w-full space-y-3">
                        {workflows.map((workflow) => (
                            <div
                                key={workflow.id}
                                className="rounded-lg border p-4"
                            >
                                <div className="font-medium">
                                    {workflow.name}
                                </div>
                                <div className="text-sm text-muted-foreground">
                                    {workflow.status} · version{' '}
                                    {workflow.published_version || 'draft'}
                                </div>
                            </div>
                        ))}
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}

function ProjectsPanel({
    projects,
    customers,
    save,
}: Props & {
    save: (path: string, payload: unknown, success: string) => Promise<void>;
}) {
    const [name, setName] = useState('');
    const [customerId, setCustomerId] = useState('');
    const [due, setDue] = useState('');

    return (
        <div className="space-y-6">
            <Card>
                <CardHeader>
                    <CardTitle>Project execution</CardTitle>
                    <CardDescription>
                        Turn won work into client-visible milestones and
                        delivery progress.
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid gap-3 sm:grid-cols-4">
                    <Input
                        value={name}
                        onChange={(e) => setName(e.target.value)}
                        placeholder="Project name"
                    />
                    <select
                        className="h-10 rounded-md border px-3"
                        value={customerId}
                        onChange={(e) => setCustomerId(e.target.value)}
                    >
                        <option value="">Customer</option>
                        {customers.map((c) => (
                            <option key={c.id} value={c.id}>
                                {c.name || c.phone_number}
                            </option>
                        ))}
                    </select>
                    <Input
                        type="date"
                        value={due}
                        onChange={(e) => setDue(e.target.value)}
                    />
                    <Button
                        onClick={() =>
                            save(
                                'projects',
                                {
                                    name,
                                    customer_id: customerId
                                        ? Number(customerId)
                                        : null,
                                    status: 'planned',
                                    due_on: due || null,
                                    milestones: [
                                        { name: 'Kickoff', due_on: null },
                                        {
                                            name: 'Delivery',
                                            due_on: due || null,
                                        },
                                    ],
                                },
                                'Project created.',
                            )
                        }
                    >
                        Create project
                    </Button>
                </CardContent>
            </Card>
            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                {projects.map((project) => (
                    <Card key={project.id}>
                        <CardContent className="p-4">
                            <div className="flex justify-between">
                                <div className="font-medium">
                                    {project.name}
                                </div>
                                <Badge>{project.status}</Badge>
                            </div>
                            <div className="mt-3 h-2 overflow-hidden rounded-full bg-muted">
                                <div
                                    className="h-full bg-primary"
                                    style={{ width: `${project.progress}%` }}
                                />
                            </div>
                            <div className="mt-3 text-xs text-muted-foreground">
                                {project.milestones.length} milestones ·{' '}
                                {project.progress}% complete
                            </div>
                        </CardContent>
                    </Card>
                ))}
            </div>
        </div>
    );
}

function SupportPanel({
    tickets,
    customers,
    save,
}: Props & {
    save: (path: string, payload: unknown, success: string) => Promise<void>;
}) {
    const [subject, setSubject] = useState('');
    const [body, setBody] = useState('');
    const [customerId, setCustomerId] = useState('');

    return (
        <div className="grid gap-6 xl:grid-cols-[400px_1fr]">
            <Card>
                <CardHeader>
                    <CardTitle>New support ticket</CardTitle>
                    <CardDescription>
                        Customer-linked cases with priority, SLA, ownership, and
                        internal history.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-3">
                    <select
                        className="h-10 w-full rounded-md border px-3"
                        value={customerId}
                        onChange={(e) => setCustomerId(e.target.value)}
                    >
                        <option value="">Customer</option>
                        {customers.map((c) => (
                            <option key={c.id} value={c.id}>
                                {c.name || c.phone_number}
                            </option>
                        ))}
                    </select>
                    <Input
                        value={subject}
                        onChange={(e) => setSubject(e.target.value)}
                        placeholder="Subject"
                    />
                    <Textarea
                        value={body}
                        onChange={(e) => setBody(e.target.value)}
                        placeholder="Initial message"
                    />
                    <Button
                        className="w-full"
                        onClick={() =>
                            save(
                                'tickets',
                                {
                                    customer_id: Number(customerId),
                                    subject,
                                    body,
                                    priority: 'normal',
                                },
                                'Ticket created.',
                            )
                        }
                    >
                        Create ticket
                    </Button>
                </CardContent>
            </Card>
            <Card>
                <CardHeader>
                    <CardTitle>Ticket queue</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    {tickets.map((ticket) => (
                        <div
                            key={ticket.id}
                            className="flex items-center justify-between rounded-lg border p-4"
                        >
                            <div>
                                <div className="font-medium">
                                    {ticket.subject}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {ticket.number} · {ticket.messages_count}{' '}
                                    messages
                                </div>
                            </div>
                            <div className="flex gap-2">
                                <Badge variant="outline">
                                    {ticket.priority}
                                </Badge>
                                <Badge>{ticket.status}</Badge>
                            </div>
                        </div>
                    ))}
                </CardContent>
            </Card>
        </div>
    );
}

function ProposalsPanel({
    proposals,
    customers,
    workspace,
    save,
}: Props & {
    save: (path: string, payload: unknown, success: string) => Promise<void>;
}) {
    const [customerId, setCustomerId] = useState('');
    const [description, setDescription] = useState('');
    const [price, setPrice] = useState('');
    const [taxRate, setTaxRate] = useState('18');

    return (
        <div className="grid gap-6 xl:grid-cols-[420px_1fr]">
            <Card>
                <CardHeader>
                    <CardTitle>New proposal</CardTitle>
                    <CardDescription>
                        Create a public proposal linked to a customer.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-3">
                    <select
                        className="h-10 w-full rounded-md border px-3"
                        value={customerId}
                        onChange={(event) => setCustomerId(event.target.value)}
                    >
                        <option value="">Customer</option>
                        {customers.map((customer) => (
                            <option key={customer.id} value={customer.id}>
                                {customer.name || customer.phone_number}
                            </option>
                        ))}
                    </select>
                    <Input
                        value={description}
                        onChange={(event) => setDescription(event.target.value)}
                        placeholder="Proposal item"
                    />
                    <div className="grid grid-cols-2 gap-2">
                        <Input
                            type="number"
                            value={price}
                            onChange={(event) => setPrice(event.target.value)}
                            placeholder="Price"
                        />
                        <Input
                            type="number"
                            value={taxRate}
                            onChange={(event) => setTaxRate(event.target.value)}
                            placeholder="Tax %"
                        />
                    </div>
                    <Button
                        className="w-full"
                        disabled={!customerId || !description || !price}
                        onClick={() =>
                            save(
                                'proposals',
                                {
                                    customer_id: Number(customerId),
                                    currency: workspace.currency,
                                    items: [
                                        {
                                            description,
                                            quantity: 1,
                                            unit_price: Number(price),
                                            tax_rate: Number(taxRate),
                                        },
                                    ],
                                },
                                'Proposal created.',
                            )
                        }
                    >
                        Create proposal
                    </Button>
                </CardContent>
            </Card>
            <Card>
                <CardHeader>
                    <CardTitle>Proposals</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    {proposals.map((proposal) => (
                        <div
                            key={proposal.id}
                            className="flex items-center justify-between rounded-lg border p-4"
                        >
                            <div>
                                <a
                                    className="font-medium text-primary hover:underline"
                                    href={`/proposals/${proposal.public_token}`}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    {proposal.number}
                                </a>
                                <div className="text-xs text-muted-foreground">
                                    {proposal.currency}{' '}
                                    {Number(proposal.total).toLocaleString()}
                                </div>
                            </div>
                            <Badge variant="outline">{proposal.status}</Badge>
                        </div>
                    ))}
                </CardContent>
            </Card>
        </div>
    );
}

function FinancePanel({
    documents,
    proposals,
    customers,
    capabilities,
    workspace,
    save,
}: Props & {
    save: (path: string, payload: unknown, success: string) => Promise<void>;
}) {
    const [customerId, setCustomerId] = useState('');
    const [type, setType] = useState('invoice');
    const [description, setDescription] = useState('');
    const [quantity, setQuantity] = useState('1');
    const [unitPrice, setUnitPrice] = useState('');
    const [taxRate, setTaxRate] = useState('18');
    const [proposalDescription, setProposalDescription] = useState('');
    const [proposalPrice, setProposalPrice] = useState('');

    return (
        <div className="grid gap-6 xl:grid-cols-[420px_1fr]">
            <Card>
                <CardHeader>
                    <CardTitle>Financial document</CardTitle>
                    <CardDescription>
                        Create calculated quotations, estimates, GST invoices,
                        invoices, and credit notes.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-3">
                    <select
                        className="h-10 w-full rounded-md border px-3"
                        value={customerId}
                        onChange={(e) => setCustomerId(e.target.value)}
                    >
                        <option value="">Customer</option>
                        {customers.map((c) => (
                            <option key={c.id} value={c.id}>
                                {c.name || c.phone_number}
                            </option>
                        ))}
                    </select>
                    <select
                        className="h-10 w-full rounded-md border px-3"
                        value={type}
                        onChange={(e) => setType(e.target.value)}
                    >
                        {[
                            'quotation',
                            'estimate',
                            'invoice',
                            'gst_invoice',
                            'credit_note',
                        ].map((item) => (
                            <option key={item}>{item}</option>
                        ))}
                    </select>
                    <Input
                        value={description}
                        onChange={(e) => setDescription(e.target.value)}
                        placeholder="Line item"
                    />
                    <div className="grid grid-cols-3 gap-2">
                        <Input
                            type="number"
                            value={quantity}
                            onChange={(e) => setQuantity(e.target.value)}
                            placeholder="Qty"
                        />
                        <Input
                            type="number"
                            value={unitPrice}
                            onChange={(e) => setUnitPrice(e.target.value)}
                            placeholder="Price"
                        />
                        <Input
                            type="number"
                            value={taxRate}
                            onChange={(e) => setTaxRate(e.target.value)}
                            placeholder="Tax %"
                        />
                    </div>
                    <Button
                        className="w-full"
                        onClick={() =>
                            save(
                                'financial-documents',
                                {
                                    customer_id: Number(customerId),
                                    type,
                                    issued_on: todayInKolkata(),
                                    currency: workspace.currency,
                                    items: [
                                        {
                                            description,
                                            quantity: Number(quantity),
                                            unit_price: Number(unitPrice),
                                            tax_rate: Number(taxRate),
                                        },
                                    ],
                                },
                                'Financial document created.',
                            )
                        }
                    >
                        Create document
                    </Button>
                </CardContent>
            </Card>
            <div className="space-y-4">
                <div className="flex flex-wrap gap-2">
                    {capabilities.payments.map((gateway) => (
                        <Badge
                            key={gateway.key}
                            className={
                                gateway.configured
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : 'bg-amber-100 text-amber-700'
                            }
                        >
                            <ShieldCheck className="mr-1 h-3 w-3" />
                            {gateway.key}
                        </Badge>
                    ))}
                </div>
                <Card>
                    <CardHeader>
                        <CardTitle>Documents</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {documents.map((document) => (
                            <div
                                key={document.id}
                                className="flex items-center justify-between rounded-lg border p-4"
                            >
                                <div>
                                    <div className="font-medium">
                                        {document.number}
                                    </div>
                                    <div className="text-xs text-muted-foreground capitalize">
                                        {document.type.replaceAll('_', ' ')}
                                    </div>
                                </div>
                                <div className="text-right">
                                    <div className="font-medium">
                                        {document.currency}{' '}
                                        {Number(
                                            document.total,
                                        ).toLocaleString()}
                                    </div>
                                    <Badge variant="outline">
                                        {document.status}
                                    </Badge>
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
                {proposals.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Proposals</CardTitle>
                            <CardDescription>
                                Create a public, customer-approvable proposal
                                from the selected customer.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            <div className="grid gap-2 sm:grid-cols-[1fr_140px_auto]">
                                <Input
                                    value={proposalDescription}
                                    onChange={(e) =>
                                        setProposalDescription(e.target.value)
                                    }
                                    placeholder="Proposal item"
                                />
                                <Input
                                    type="number"
                                    value={proposalPrice}
                                    onChange={(e) =>
                                        setProposalPrice(e.target.value)
                                    }
                                    placeholder="Price"
                                />
                                <Button
                                    onClick={() =>
                                        save(
                                            'proposals',
                                            {
                                                customer_id: Number(customerId),
                                                currency: workspace.currency,
                                                items: [
                                                    {
                                                        description:
                                                            proposalDescription,
                                                        quantity: 1,
                                                        unit_price:
                                                            Number(
                                                                proposalPrice,
                                                            ),
                                                        tax_rate:
                                                            Number(taxRate),
                                                    },
                                                ],
                                            },
                                            'Proposal created.',
                                        )
                                    }
                                >
                                    Create
                                </Button>
                            </div>
                            {proposals.map((proposal) => (
                                <div
                                    key={proposal.id}
                                    className="flex items-center justify-between rounded-lg border p-4"
                                >
                                    <div>
                                        <a
                                            className="font-medium text-primary hover:underline"
                                            href={`/proposals/${proposal.public_token}`}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            {proposal.number}
                                        </a>
                                        <div className="text-xs text-muted-foreground">
                                            {proposal.currency}{' '}
                                            {Number(
                                                proposal.total,
                                            ).toLocaleString()}
                                        </div>
                                    </div>
                                    <Badge variant="outline">
                                        {proposal.status}
                                    </Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}
            </div>
        </div>
    );
}

function UsagePanel({
    subscriptionPlans,
    subscription,
    usage,
    capabilities,
    workspace,
    save,
}: Props & {
    save: (path: string, payload: unknown, success: string) => Promise<void>;
}) {
    const [provider, setProvider] = useState(
        capabilities.payments.find((gateway) => gateway.configured)?.key ??
            'razorpay',
    );
    const [cycle, setCycle] = useState('monthly');

    return (
        <div className="space-y-6">
            <Card>
                <CardHeader>
                    <CardTitle>Current subscription</CardTitle>
                    <CardDescription>
                        Plans, prices, and limits are supplied by configurable
                        entitlements, never hard-coded in this panel.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {subscription ? (
                        <div className="flex flex-wrap items-center gap-3">
                            <Badge>{subscription.status}</Badge>
                            <span className="font-medium">
                                {subscription.plan.name}
                            </span>
                            <span className="text-sm text-muted-foreground">
                                {subscription.billing_cycle}
                            </span>
                        </div>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            No subscription is attached to this workspace.
                        </p>
                    )}
                </CardContent>
            </Card>
            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                {subscriptionPlans.map((plan) => (
                    <Card key={plan.id}>
                        <CardHeader>
                            <CardTitle>{plan.name}</CardTitle>
                            <CardDescription>
                                {plan.currency}{' '}
                                {Number(
                                    cycle === 'annual'
                                        ? plan.annual_price
                                        : plan.monthly_price,
                                ).toLocaleString()}{' '}
                                / {cycle === 'annual' ? 'year' : 'month'}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            <select
                                className="h-10 w-full rounded-md border px-3"
                                value={cycle}
                                onChange={(e) => setCycle(e.target.value)}
                            >
                                <option value="monthly">Monthly</option>
                                <option value="annual">Annual</option>
                            </select>
                            <select
                                className="h-10 w-full rounded-md border px-3"
                                value={provider}
                                onChange={(e) => setProvider(e.target.value)}
                            >
                                {capabilities.payments.map((gateway) => (
                                    <option
                                        key={gateway.key}
                                        value={gateway.key}
                                        disabled={!gateway.configured}
                                    >
                                        {gateway.key}
                                        {gateway.configured
                                            ? ''
                                            : ' (setup required)'}
                                    </option>
                                ))}
                            </select>
                            <Button
                                className="w-full"
                                disabled={
                                    !capabilities.payments.some(
                                        (gateway) =>
                                            gateway.key === provider &&
                                            gateway.configured,
                                    )
                                }
                                onClick={() =>
                                    save(
                                        'subscriptions',
                                        {
                                            subscription_plan_id: plan.id,
                                            provider,
                                            billing_cycle: cycle,
                                        },
                                        'Subscription checkout initialized.',
                                    )
                                }
                            >
                                Select plan
                            </Button>
                        </CardContent>
                    </Card>
                ))}
            </div>
            <Card>
                <CardHeader>
                    <CardTitle>Workspace usage</CardTitle>
                    <CardDescription>
                        Metered consumption for {workspace.name}.
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    {Object.entries(usage).map(([key, value]) => (
                        <div key={key} className="rounded-lg border p-4">
                            <div className="text-xs text-muted-foreground uppercase">
                                {key.replaceAll('_', ' ')}
                            </div>
                            <div className="mt-1 text-2xl font-medium">
                                {Number(value).toLocaleString()}
                            </div>
                        </div>
                    ))}
                    {Object.keys(usage).length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            Usage appears here as workspace services execute.
                        </p>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}

BusinessOsPage.layout = {
    breadcrumbs: [{ title: 'Business OS', href: '/business-os' }],
};
