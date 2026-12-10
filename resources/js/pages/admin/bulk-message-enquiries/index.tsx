import { Head, router } from '@inertiajs/react';
import { MessageSquareText, Search } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';

type Enquiry = {
    id: number;
    public_id: string;
    requested_recipient_count: number;
    note: string | null;
    status: 'new' | 'contacted' | 'closed';
    admin_notes: string | null;
    contacted_at: string | null;
    created_at: string;
    user: {
        name: string;
        email: string;
        mobile: string | null;
        business_name: string | null;
    };
};

type Props = {
    enquiries: {
        data: Enquiry[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    filters: { status: string; search: string };
    stats: { total: number; new: number; contacted: number; closed: number };
};

export default function BulkMessageEnquiries({ enquiries, filters, stats }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [notes, setNotes] = useState<Record<number, string>>({});

    const applyFilters = () =>
        router.get('/admin/bulk-message-enquiries', { search, status }, { preserveState: true });

    const update = (enquiry: Enquiry, nextStatus: Enquiry['status']) =>
        router.patch(
            `/admin/bulk-message-enquiries/${enquiry.id}`,
            {
                status: nextStatus,
                admin_notes: notes[enquiry.id] ?? enquiry.admin_notes ?? '',
            },
            { preserveScroll: true },
        );

    return (
        <>
            <Head title="Bulk message enquiries" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Bulk message enquiries"
                    description="Sales requests submitted from the WhatsApp campaigns panel."
                />

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {Object.entries(stats).map(([label, value]) => (
                        <Card key={label}>
                            <CardContent className="p-5">
                                <div className="text-sm capitalize text-muted-foreground">{label}</div>
                                <div className="mt-1 text-2xl font-semibold">{value}</div>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Card>
                    <CardContent className="flex flex-col gap-3 p-4 md:flex-row">
                        <div className="relative flex-1">
                            <Search className="absolute left-3 top-3 h-4 w-4 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                                onKeyDown={(event) => event.key === 'Enter' && applyFilters()}
                                placeholder="Search user, email, mobile or business"
                                className="pl-9"
                            />
                        </div>
                        <select
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                            className="h-10 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">All statuses</option>
                            <option value="new">New</option>
                            <option value="contacted">Contacted</option>
                            <option value="closed">Closed</option>
                        </select>
                        <Button onClick={applyFilters}>Apply</Button>
                    </CardContent>
                </Card>

                <div className="space-y-4">
                    {enquiries.data.length === 0 ? (
                        <Card><CardContent className="p-8 text-center text-muted-foreground">No enquiries found.</CardContent></Card>
                    ) : enquiries.data.map((enquiry) => (
                        <Card key={enquiry.id}>
                            <CardHeader className="pb-3">
                                <CardTitle className="flex flex-wrap items-center justify-between gap-3 text-base">
                                    <span className="flex items-center gap-2">
                                        <MessageSquareText className="h-5 w-5 text-primary" />
                                        {enquiry.user.business_name || enquiry.user.name}
                                    </span>
                                    <span className="rounded-full bg-muted px-3 py-1 text-xs uppercase">{enquiry.status}</span>
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-4 lg:grid-cols-[1fr_1fr_auto]">
                                <div className="space-y-1 text-sm">
                                    <div><strong>{enquiry.requested_recipient_count.toLocaleString()}</strong> requested recipients</div>
                                    <div>{enquiry.user.name} · {enquiry.user.email}</div>
                                    <div>{enquiry.user.mobile || 'Mobile not provided'}</div>
                                    <div className="text-muted-foreground">{new Date(enquiry.created_at).toLocaleString()}</div>
                                    {enquiry.note && <div className="pt-2">User note: {enquiry.note}</div>}
                                </div>
                                <Textarea
                                    value={notes[enquiry.id] ?? enquiry.admin_notes ?? ''}
                                    onChange={(event) => setNotes((current) => ({ ...current, [enquiry.id]: event.target.value }))}
                                    placeholder="Sales follow-up notes"
                                />
                                <div className="flex flex-col gap-2">
                                    <Button size="sm" onClick={() => update(enquiry, 'contacted')}>Mark contacted</Button>
                                    <Button size="sm" variant="outline" onClick={() => update(enquiry, 'closed')}>Close</Button>
                                    {enquiry.status !== 'new' && (
                                        <Button size="sm" variant="ghost" onClick={() => update(enquiry, 'new')}>Reopen</Button>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <div className="flex flex-wrap gap-2">
                    {enquiries.links.map((link, index) => (
                        <Button key={index} variant={link.active ? 'default' : 'outline'} size="sm" disabled={!link.url} asChild={Boolean(link.url)}>
                            {link.url ? <a href={link.url} dangerouslySetInnerHTML={{ __html: link.label }} /> : <span dangerouslySetInnerHTML={{ __html: link.label }} />}
                        </Button>
                    ))}
                </div>
            </div>
        </>
    );
}
