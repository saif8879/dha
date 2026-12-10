import { Head, useForm } from '@inertiajs/react';
import {
    BarChart3,
    Building2,
    CalendarCheck,
    CheckCircle2,
    CreditCard,
    Download,
    GitBranch,
    Globe2,
    LockKeyhole,
    MessageCircleHeart,
    Route,
    Save,
    Search,
    ShieldCheck,
    Users,
} from 'lucide-react';
import type { ComponentType } from 'react';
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

type Workspace = {
    id: number;
    name: string;
    timezone: string;
    currency: string;
    settings?: { crm_profile?: Record<string, string> };
};

type Branch = { id: number; name: string; department?: string; settings?: Record<string, string> };

type Props = { workspace: Workspace; branches: Branch[] };

type Feature = {
    title: string;
    status: 'ready' | 'simple' | 'later';
    note: string;
    link?: string;
};

type Module = {
    title: string;
    icon: ComponentType<{ className?: string }>;
    summary: string;
    features: Feature[];
};

const statusLabel = {
    ready: 'Available now',
    simple: 'Option added / simple build',
    later: 'Advanced later',
};

const statusClass = {
    ready: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300',
    simple: 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950 dark:text-blue-300',
    later: 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300',
};

const modules: Module[] = [
    {
        title: '1. Business & branch setup',
        icon: Building2,
        summary: 'Owner can create business, branch, profile, GST, logo and invoice setup without touching WhatsApp/AI core.',
        features: [
            { title: 'Add business', status: 'ready', note: 'Use Workspace as Business.', link: '/employees' },
            { title: 'Add branch', status: 'ready', note: 'Use Team as Branch.', link: '/employees' },
            { title: 'Website scrape setup', status: 'ready', note: 'Fetch logo, title and description from website.' },
            { title: 'Business profile update', status: 'ready', note: 'GST, currency, timezone, invoice prefix, support details.' },
            { title: 'Branch hierarchy labels', status: 'simple', note: 'Head Office / Regional / Local branch labels.' },
        ],
    },
    {
        title: '2. Leads & sales pipeline',
        icon: GitBranch,
        summary: 'Keep existing leads/pipeline, add branch-aware routing and transfer controls gradually.',
        features: [
            { title: 'Branch-wise lead filter', status: 'simple', note: 'Dropdown on leads list.', link: '/sales/leads' },
            { title: 'Manual lead transfer', status: 'simple', note: 'Move lead from one branch to another.' },
            { title: 'Round-robin / workload assignment', status: 'simple', note: 'Simple rule setup before heavy automation.' },
            { title: 'Custom pipeline stages', status: 'ready', note: 'Existing pipeline module available.', link: '/sales/pipeline' },
            { title: 'Auto routing by pincode/source/IP', status: 'later', note: 'After branch area/pincode data is filled.' },
        ],
    },
    {
        title: '3. Staff, role & access',
        icon: Users,
        summary: 'Simple staff control: branch, role, scope, offboarding.',
        features: [
            { title: 'Employee invite', status: 'ready', note: 'Branch + role assignment.', link: '/employees' },
            { title: 'Role templates', status: 'ready', note: 'Reception, Sales, Marketing, Manager.' },
            { title: 'Data scope', status: 'simple', note: 'Own / Team / Branch / All branches.' },
            { title: 'Offboarding reassign', status: 'simple', note: 'Deactivate and move leads/tasks to another user.' },
            { title: 'CRUD/export permission matrix', status: 'later', note: 'Keep hidden under advanced permissions.' },
        ],
    },
    {
        title: '4. Customer 360',
        icon: MessageCircleHeart,
        summary: 'Current customer/inbox timeline stays core; branch filters are add-on only.',
        features: [
            { title: 'Contact directory', status: 'ready', note: 'Existing customers page.', link: '/customers' },
            { title: 'Duplicate detection', status: 'simple', note: 'Phone/email warning at import/create.' },
            { title: 'Branch activity timeline', status: 'simple', note: 'Branch badges on activity.' },
            { title: 'Tags, LTV, location filters', status: 'simple', note: 'Useful filters, no heavy rebuild.' },
        ],
    },
    {
        title: '5. Billing, invoice & expense',
        icon: CreditCard,
        summary: 'Branch invoice prefix and simple expense tracking, not full accounting ERP.',
        features: [
            { title: 'Invoice prefix per branch', status: 'ready', note: 'Profile field added for prefix.', link: '/finance/documents' },
            { title: 'Quotation/proposal', status: 'ready', note: 'Existing sales proposal module.', link: '/sales/proposals' },
            { title: 'Branch expense tracker', status: 'simple', note: 'Petty cash, staff claim, proof upload.' },
            { title: 'Gateway mapping', status: 'ready', note: 'Payment settings page exists.', link: '/settings/payment-gateway' },
        ],
    },
    {
        title: '6. Communication & automation',
        icon: Route,
        summary: 'Dhanode moat: WhatsApp, templates, AI training and workflows stay untouched.',
        features: [
            { title: 'Branch WhatsApp mapping', status: 'simple', note: 'Map connected number to branch.', link: '/whatsapp/connections' },
            { title: 'Templates per branch', status: 'simple', note: 'Filter templates by branch.', link: '/marketing/templates' },
            { title: 'Workflow builder', status: 'ready', note: 'Existing workflow module.', link: '/automation/workflows' },
            { title: 'Task & appointment reminders', status: 'ready', note: 'Existing appointment/conversation task flow.', link: '/appointments' },
        ],
    },
    {
        title: '7. Field staff',
        icon: CalendarCheck,
        summary: 'Sales visit plan first; GPS/geofence later because it adds mobile/privacy complexity.',
        features: [
            { title: 'Visit scheduling', status: 'ready', note: 'Use appointments.', link: '/appointments' },
            { title: 'Beat plan', status: 'simple', note: 'Daily route/client visit plan.' },
            { title: 'GPS check-in', status: 'later', note: 'Needs mobile permissions.' },
            { title: 'Geo-fencing', status: 'later', note: 'Advanced compliance feature.' },
        ],
    },
    {
        title: '8. Reports & analytics',
        icon: BarChart3,
        summary: 'Owner gets consolidated and branch comparison views.',
        features: [
            { title: 'Owner dashboard', status: 'ready', note: 'Existing dashboard/reports.', link: '/reports' },
            { title: 'Branch comparison', status: 'simple', note: 'Lead count, conversion, revenue, response time.' },
            { title: 'Targets & incentives', status: 'simple', note: 'Monthly target per staff/branch.' },
            { title: 'Export alerts', status: 'later', note: 'Security alert after export controls.' },
        ],
    },
    {
        title: '9. Security & compliance',
        icon: LockKeyhole,
        summary: 'Keep safe defaults; advanced restrictions optional only.',
        features: [
            { title: 'Audit logs', status: 'ready', note: 'Backend audit model exists.' },
            { title: 'Working-hour restriction', status: 'simple', note: 'Optional staff policy.' },
            { title: 'IP whitelist', status: 'later', note: 'Can block field/mobile users.' },
            { title: 'Data isolation', status: 'ready', note: 'Workspace isolation is already used.' },
        ],
    },
];

const setupOptions = [
    'Website scrape: logo, title, description',
    'Business profile: GST, currency, timezone, invoice prefix',
    'Branch profile: area, pincode, type, WhatsApp number',
    'Lead routing: branch filter, manual transfer, round-robin',
    'Staff scope: own/team/branch/all branches',
    'Offboarding: deactivate + reassign leads/tasks',
    'Reports: branch vs branch comparison',
    'Security: audit log, working hour policy',
];

// User-facing page should stay focused: keep setup/actions at the top, hide the long roadmap/info blocks below.
const showDetailedCrmInfo = false;

export default function CrmExpansionPage({ workspace, branches }: Props) {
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
        <>
            <Head title="Multi-Branch CRM" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Multi-Business & Multi-Branch CRM Add-on"
                    description="Start me website se logo/profile pull karo, phir business, branch, staff aur CRM options setup karo. Main Dhanode WhatsApp/AI flow untouched rahega."
                />

                <div className="grid gap-4 xl:grid-cols-3">
                    <Card className="xl:col-span-2">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2"><Globe2 className="size-5 text-indigo-600" /> Start setup from website</CardTitle>
                            <CardDescription>Website URL do — system logo, title, description pull karega. Baad me fields manually update kar sakte ho.</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid gap-3 md:grid-cols-[1fr_auto]">
                                <Input placeholder="https://company.com" value={website.data.website_url} onChange={(e) => website.setData('website_url', e.target.value)} />
                                <Button onClick={() => website.post('/crm-expansion/scan-website', { preserveScroll: true })} disabled={website.processing}>
                                    <Search className="mr-2 size-4" /> Fetch website data
                                </Button>
                            </div>
                            <div className="grid gap-3 md:grid-cols-2">
                                <Input placeholder="Business name" value={crmProfile.data.business_name} onChange={(e) => crmProfile.setData('business_name', e.target.value)} />
                                <Input placeholder="Logo URL" value={crmProfile.data.logo_url} onChange={(e) => crmProfile.setData('logo_url', e.target.value)} />
                                <Input placeholder="Website URL" value={crmProfile.data.website_url} onChange={(e) => crmProfile.setData('website_url', e.target.value)} />
                                <Input placeholder="GST / Tax number" value={crmProfile.data.gst_number} onChange={(e) => crmProfile.setData('gst_number', e.target.value)} />
                                <Input placeholder="Currency" value={crmProfile.data.currency} onChange={(e) => crmProfile.setData('currency', e.target.value)} />
                                <Input placeholder="Timezone" value={crmProfile.data.timezone} onChange={(e) => crmProfile.setData('timezone', e.target.value)} />
                                <Input placeholder="Invoice prefix e.g. MUM/2026" value={crmProfile.data.invoice_prefix} onChange={(e) => crmProfile.setData('invoice_prefix', e.target.value)} />
                                <Input placeholder="Business type" value={crmProfile.data.business_type} onChange={(e) => crmProfile.setData('business_type', e.target.value)} />
                                <Input placeholder="Support phone" value={crmProfile.data.support_phone} onChange={(e) => crmProfile.setData('support_phone', e.target.value)} />
                                <Input placeholder="Support email" value={crmProfile.data.support_email} onChange={(e) => crmProfile.setData('support_email', e.target.value)} />
                            </div>
                            <Textarea placeholder="Brand summary / services / website description" value={crmProfile.data.brand_summary} onChange={(e) => crmProfile.setData('brand_summary', e.target.value)} />
                            <Button variant="outline" onClick={() => crmProfile.post('/crm-expansion/profile', { preserveScroll: true })} disabled={crmProfile.processing}>
                                <Save className="mr-2 size-4" /> Update profile
                            </Button>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Quick create</CardTitle>
                            <CardDescription>Business aur branch yahin se add karo.</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="rounded-2xl border p-4 space-y-3">
                                <div className="font-semibold">Add business</div>
                                <Input placeholder="Business name" value={business.data.name} onChange={(e) => business.setData('name', e.target.value)} />
                                <select className="h-10 w-full rounded-md border bg-background px-3 text-sm" value={business.data.industry} onChange={(e) => business.setData('industry', e.target.value)}>
                                    <option>Real estate</option><option>Spa</option><option>Clinic</option><option>Education</option><option>Retail</option><option>Other</option>
                                </select>
                                <Button className="w-full" onClick={() => business.post('/businesses', { preserveScroll: true })} disabled={business.processing}>Add business</Button>
                            </div>
                            <div className="rounded-2xl border p-4 space-y-3">
                                <div className="font-semibold">Add branch</div>
                                <Input placeholder="Branch name" value={branch.data.name} onChange={(e) => branch.setData('name', e.target.value)} />
                                <select className="h-10 w-full rounded-md border bg-background px-3 text-sm" value={branch.data.department} onChange={(e) => branch.setData('department', e.target.value)}>
                                    <option>Head Office</option><option>Regional Office</option><option>Local Branch</option><option>Franchise</option>
                                </select>
                                <Input placeholder="Area / pincode / address" value={branch.data.address} onChange={(e) => branch.setData('address', e.target.value)} />
                                <Button className="w-full" onClick={() => branch.post('/branches', { preserveScroll: true })} disabled={branch.processing}>Add branch</Button>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-4 md:grid-cols-4">
                    <Card><CardContent className="p-4"><div className="text-2xl font-semibold">{workspace.name}</div><div className="text-sm text-muted-foreground">Current business</div></CardContent></Card>
                    <Card><CardContent className="p-4"><div className="text-2xl font-semibold">{branches.length}</div><div className="text-sm text-muted-foreground">Branches</div></CardContent></Card>
                    <Card><CardContent className="p-4"><div className="text-2xl font-semibold">9</div><div className="text-sm text-muted-foreground">CRM modules</div></CardContent></Card>
                    <Card><CardContent className="p-4"><div className="text-2xl font-semibold">0</div><div className="text-sm text-muted-foreground">core flow rewrites</div></CardContent></Card>
                </div>

                {showDetailedCrmInfo && (
                    <>
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2"><Download className="size-5 text-emerald-600" /> Setup options added</CardTitle>
                                <CardDescription>Ye maximum options user-level add-on me safe hain. Heavy enterprise items ko later badge diya hai.</CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                                {setupOptions.map((item) => <div key={item} className="rounded-2xl border p-4 text-sm font-medium">{item}</div>)}
                            </CardContent>
                        </Card>

                        <div className="grid gap-4 xl:grid-cols-2">
                            {modules.map((module) => {
                                const Icon = module.icon;
                                return (
                                    <Card key={module.title}>
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2"><Icon className="size-5 text-indigo-600" />{module.title}</CardTitle>
                                            <CardDescription>{module.summary}</CardDescription>
                                        </CardHeader>
                                        <CardContent className="space-y-3">
                                            {module.features.map((feature) => (
                                                <div key={feature.title} className="rounded-2xl border p-4">
                                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                                        <div className="flex items-center gap-2 font-medium"><CheckCircle2 className="size-4 text-emerald-600" />{feature.title}</div>
                                                        <Badge variant="outline" className={statusClass[feature.status]}>{statusLabel[feature.status]}</Badge>
                                                    </div>
                                                    <div className="mt-2 text-sm text-muted-foreground">{feature.note}</div>
                                                    {feature.link && <Button asChild size="sm" variant="ghost" className="mt-2 px-0"><a href={feature.link}>Open page</a></Button>}
                                                </div>
                                            ))}
                                        </CardContent>
                                    </Card>
                                );
                            })}
                        </div>
                    </>
                )}
            </div>
        </>
    );
}

CrmExpansionPage.layout = {
    breadcrumbs: [{ title: 'Multi-Branch CRM', href: '/crm-expansion' }],
};
