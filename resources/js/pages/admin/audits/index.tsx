import { Head, Link, router } from '@inertiajs/react';
import { ChevronDown, Filter, History, RotateCcw, Search } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDateTime } from '@/lib/utils';

type Option = { value: string; label: string };
type Audit = {
    id: number;
    event: string;
    auditable_type: string;
    auditable_label: string;
    auditable_id: string | number;
    actor: string;
    actor_type: string | null;
    actor_id: string | number | null;
    ip_address: string | null;
    url: string | null;
    user_agent: string | null;
    tags: string | null;
    old_values: Record<string, unknown>;
    new_values: Record<string, unknown>;
    created_at: string | null;
};
type PageLink = { url: string | null; label: string; active: boolean };
type AuditPage = {
    data: Audit[];
    links: PageLink[];
    from: number | null;
    to: number | null;
    total: number;
};
type Filters = {
    search?: string;
    event?: string;
    auditable_type?: string;
    auditable_id?: string;
    actor?: string;
    ip_address?: string;
    tags?: string;
    date_from?: string;
    date_to?: string;
    per_page?: number;
};
type Props = {
    audits: AuditPage;
    filters: Filters;
    events: string[];
    modelTypes: Option[];
    actors: Option[];
};

const inputClass =
    'h-10 w-full rounded-md border border-border bg-background px-3 text-sm text-foreground shadow-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20';

function displayValue(value: unknown) {
    if (value === null) {
        return 'null';
    }

    if (value === undefined) {
        return '—';
    }

    if (typeof value === 'object') {
        return JSON.stringify(value, null, 2);
    }

    return String(value);
}

function ChangeDetails({ audit }: { audit: Audit }) {
    const keys = Array.from(
        new Set([
            ...Object.keys(audit.old_values),
            ...Object.keys(audit.new_values),
        ]),
    );

    return (
        <details className="group">
            <summary className="flex cursor-pointer list-none items-center gap-2 font-medium text-primary">
                <ChevronDown className="h-4 w-4 transition-transform group-open:rotate-180" />
                {keys.length} changed {keys.length === 1 ? 'field' : 'fields'}
            </summary>
            <div className="mt-3 overflow-hidden rounded-md border border-border">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Field</TableHead>
                            <TableHead>Before</TableHead>
                            <TableHead>After</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {keys.length === 0 ? (
                            <TableRow>
                                <TableCell
                                    colSpan={3}
                                    className="text-muted-foreground"
                                >
                                    No attribute values were recorded.
                                </TableCell>
                            </TableRow>
                        ) : (
                            keys.map((key) => (
                                <TableRow key={key}>
                                    <TableCell className="font-mono text-xs font-medium">
                                        {key}
                                    </TableCell>
                                    <TableCell className="max-w-md">
                                        <pre className="font-mono text-xs break-all whitespace-pre-wrap text-rose-700">
                                            {displayValue(
                                                audit.old_values[key],
                                            )}
                                        </pre>
                                    </TableCell>
                                    <TableCell className="max-w-md">
                                        <pre className="font-mono text-xs break-all whitespace-pre-wrap text-emerald-700">
                                            {displayValue(
                                                audit.new_values[key],
                                            )}
                                        </pre>
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
            </div>
            <dl className="mt-3 grid gap-2 text-xs text-muted-foreground md:grid-cols-2">
                <div>
                    <dt className="font-medium">URL</dt>
                    <dd className="break-all">{audit.url ?? '—'}</dd>
                </div>
                <div>
                    <dt className="font-medium">User agent</dt>
                    <dd className="break-all">{audit.user_agent ?? '—'}</dd>
                </div>
            </dl>
        </details>
    );
}

export default function AuditIndex({
    audits,
    filters,
    events,
    modelTypes,
    actors,
}: Props) {
    const [form, setForm] = useState({
        search: filters.search ?? '',
        event: filters.event ?? '',
        auditable_type: filters.auditable_type ?? '',
        auditable_id: filters.auditable_id ?? '',
        actor: filters.actor ?? '',
        ip_address: filters.ip_address ?? '',
        tags: filters.tags ?? '',
        date_from: filters.date_from ?? '',
        date_to: filters.date_to ?? '',
        per_page: String(filters.per_page ?? 25),
    });

    const set = (key: keyof typeof form, value: string) =>
        setForm((current) => ({ ...current, [key]: value }));

    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.get('/admin/audits', form, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const reset = () => {
        setForm({
            search: '',
            event: '',
            auditable_type: '',
            auditable_id: '',
            actor: '',
            ip_address: '',
            tags: '',
            date_from: '',
            date_to: '',
            per_page: '25',
        });
        router.get('/admin/audits');
    };

    return (
        <>
            <Head title="Audit log" />
            <div className="mx-auto flex w-full max-w-[1600px] flex-1 flex-col gap-6 p-4 md:p-8">
                <div className="flex flex-col justify-between gap-3 md:flex-row md:items-end">
                    <Heading
                        title="Audit log"
                        description="Review who changed any record, what changed, and where the request came from."
                    />
                    <div className="text-sm text-muted-foreground">
                        Showing{' '}
                        <strong className="text-foreground">
                            {audits.from ?? 0}–{audits.to ?? 0}
                        </strong>{' '}
                        of{' '}
                        <strong className="text-foreground">
                            {audits.total}
                        </strong>
                    </div>
                </div>

                <Card>
                    <CardContent className="p-4 md:p-6">
                        <form
                            onSubmit={submit}
                            className="grid gap-4 md:grid-cols-2 xl:grid-cols-5"
                        >
                            <label className="relative xl:col-span-2">
                                <span className="mb-1.5 block text-xs font-medium text-muted-foreground">
                                    Search all audit data
                                </span>
                                <Search className="absolute bottom-3 left-3 h-4 w-4 text-muted-foreground" />
                                <Input
                                    value={form.search}
                                    onChange={(e) =>
                                        set('search', e.target.value)
                                    }
                                    className="pl-9"
                                    placeholder="Model, value, URL, IP or tag…"
                                />
                            </label>
                            <FilterSelect
                                label="Event"
                                value={form.event}
                                onChange={(value) => set('event', value)}
                                options={events.map((event) => ({
                                    value: event,
                                    label: event,
                                }))}
                            />
                            <FilterSelect
                                label="Model"
                                value={form.auditable_type}
                                onChange={(value) =>
                                    set('auditable_type', value)
                                }
                                options={modelTypes}
                            />
                            <label>
                                <span className="mb-1.5 block text-xs font-medium text-muted-foreground">
                                    Record ID
                                </span>
                                <input
                                    className={inputClass}
                                    value={form.auditable_id}
                                    onChange={(e) =>
                                        set('auditable_id', e.target.value)
                                    }
                                    placeholder="Any ID"
                                />
                            </label>
                            <FilterSelect
                                label="Actor"
                                value={form.actor}
                                onChange={(value) => set('actor', value)}
                                options={actors}
                            />
                            <label>
                                <span className="mb-1.5 block text-xs font-medium text-muted-foreground">
                                    IP address
                                </span>
                                <input
                                    className={inputClass}
                                    value={form.ip_address}
                                    onChange={(e) =>
                                        set('ip_address', e.target.value)
                                    }
                                    placeholder="Any IP"
                                />
                            </label>
                            <label>
                                <span className="mb-1.5 block text-xs font-medium text-muted-foreground">
                                    Tag
                                </span>
                                <input
                                    className={inputClass}
                                    value={form.tags}
                                    onChange={(e) =>
                                        set('tags', e.target.value)
                                    }
                                    placeholder="Any tag"
                                />
                            </label>
                            <label>
                                <span className="mb-1.5 block text-xs font-medium text-muted-foreground">
                                    From date
                                </span>
                                <input
                                    type="date"
                                    className={inputClass}
                                    value={form.date_from}
                                    onChange={(e) =>
                                        set('date_from', e.target.value)
                                    }
                                />
                            </label>
                            <label>
                                <span className="mb-1.5 block text-xs font-medium text-muted-foreground">
                                    To date
                                </span>
                                <input
                                    type="date"
                                    className={inputClass}
                                    value={form.date_to}
                                    onChange={(e) =>
                                        set('date_to', e.target.value)
                                    }
                                />
                            </label>
                            <FilterSelect
                                label="Rows per page"
                                value={form.per_page}
                                onChange={(value) => set('per_page', value)}
                                options={[25, 50, 100].map((value) => ({
                                    value: String(value),
                                    label: String(value),
                                }))}
                                includeAll={false}
                            />
                            <div className="flex items-end gap-2 xl:col-span-4 xl:justify-end">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={reset}
                                >
                                    <RotateCcw className="mr-2 h-4 w-4" />
                                    Reset
                                </Button>
                                <Button type="submit">
                                    <Filter className="mr-2 h-4 w-4" />
                                    Apply filters
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card className="overflow-hidden">
                    <div className="overflow-x-auto">
                        <Table className="min-w-[1100px]">
                            <TableHeader>
                                <TableRow>
                                    <TableHead>When</TableHead>
                                    <TableHead>Event</TableHead>
                                    <TableHead>Record</TableHead>
                                    <TableHead>Actor</TableHead>
                                    <TableHead>IP / Tags</TableHead>
                                    <TableHead className="w-[420px]">
                                        Changes
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {audits.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell
                                            colSpan={6}
                                            className="h-40 text-center text-muted-foreground"
                                        >
                                            <History className="mx-auto mb-3 h-8 w-8 opacity-40" />
                                            No audits match these filters.
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    audits.data.map((audit) => (
                                        <TableRow
                                            key={audit.id}
                                            className="align-top"
                                        >
                                            <TableCell className="text-sm whitespace-nowrap">
                                                {formatDateTime(
                                                    audit.created_at,
                                                    '—',
                                                )}
                                                <div className="mt-1 text-xs text-muted-foreground">
                                                    #{audit.id}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <EventBadge
                                                    event={audit.event}
                                                />
                                            </TableCell>
                                            <TableCell>
                                                <div className="font-medium">
                                                    {audit.auditable_label} #
                                                    {audit.auditable_id}
                                                </div>
                                                <div className="mt-1 font-mono text-xs text-muted-foreground">
                                                    {audit.auditable_type}
                                                </div>
                                            </TableCell>
                                            <TableCell className="max-w-[240px] text-sm">
                                                {audit.actor}
                                            </TableCell>
                                            <TableCell className="text-sm">
                                                <div>
                                                    {audit.ip_address ?? '—'}
                                                </div>
                                                {audit.tags && (
                                                    <Badge
                                                        variant="outline"
                                                        className="mt-2"
                                                    >
                                                        {audit.tags}
                                                    </Badge>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <ChangeDetails audit={audit} />
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                    {audits.links.length > 3 && (
                        <div className="flex flex-wrap justify-center gap-1 border-t p-4">
                            {audits.links.map((link, index) =>
                                link.url ? (
                                    <Button
                                        key={index}
                                        asChild
                                        size="sm"
                                        variant={
                                            link.active ? 'default' : 'outline'
                                        }
                                    >
                                        <Link
                                            href={link.url}
                                            preserveScroll
                                            dangerouslySetInnerHTML={{
                                                __html: link.label,
                                            }}
                                        />
                                    </Button>
                                ) : (
                                    <Button
                                        key={index}
                                        size="sm"
                                        variant="outline"
                                        disabled
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                ),
                            )}
                        </div>
                    )}
                </Card>
            </div>
        </>
    );
}

function FilterSelect({
    label,
    value,
    onChange,
    options,
    includeAll = true,
}: {
    label: string;
    value: string;
    onChange: (value: string) => void;
    options: Option[];
    includeAll?: boolean;
}) {
    return (
        <label>
            <span className="mb-1.5 block text-xs font-medium text-muted-foreground">
                {label}
            </span>
            <select
                className={inputClass}
                value={value}
                onChange={(event) => onChange(event.target.value)}
            >
                {includeAll && <option value="">All</option>}
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label.replaceAll('_', ' ')}
                    </option>
                ))}
            </select>
        </label>
    );
}

function EventBadge({ event }: { event: string }) {
    const styles: Record<string, string> = {
        created: 'border-emerald-200 bg-emerald-50 text-emerald-700',
        updated: 'border-blue-200 bg-blue-50 text-blue-700',
        deleted: 'border-rose-200 bg-rose-50 text-rose-700',
        restored: 'border-amber-200 bg-amber-50 text-amber-700',
    };

    return (
        <Badge variant="outline" className={styles[event] ?? ''}>
            {event}
        </Badge>
    );
}
