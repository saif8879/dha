import { Head } from '@inertiajs/react';
import { Clipboard, Download, FileText, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { dhanodeRequirements } from '@/data/dhanode-requirements';
const statuses = ['All', 'Done', 'In Progress', 'Planned', 'Gap'];
const priorities = ['All', 'MUST', 'SHOULD', 'CONFIG', 'OPEN'];
function csv(rows: typeof dhanodeRequirements) {
    const headers = ['ID', 'Area', 'Priority', 'Status', 'Requirement', 'Evidence', 'Implementation', 'Gap'];
    const esc = (value: string | number) => `"${String(value ?? '').replaceAll('\"', '\"\"')}"`;
    return [headers.join(','), ...rows.map((row) => [row.id, row.area, row.priority, row.status, row.requirement, row.evidence, row.implementation, row.gap].map(esc).join(','))].join('\n');
}
export default function RequirementTracker() {
    const [query, setQuery] = useState('');
    const [status, setStatus] = useState('All');
    const [priority, setPriority] = useState('All');
    const [limit, setLimit] = useState(25);
    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        return dhanodeRequirements.filter((row) => {
            const text = `${row.id} ${row.area} ${row.family} ${row.requirement} ${row.evidence} ${row.gap}`.toLowerCase();
            return (!q || text.includes(q)) && (status === 'All' || row.status === status) && (priority === 'All' || row.priority === priority);
        });
    }, [query, status, priority]);
    const visible = filtered.slice(0, limit);
    const totals = statuses.slice(1).map((name) => ({ name, total: dhanodeRequirements.filter((row) => row.status === name).length }));
    const copyRows = async () => navigator.clipboard.writeText(csv(filtered));
    const downloadCsv = () => {
        const blob = new Blob([csv(filtered)], { type: 'text/csv;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'dhanode-requirement-tracker.csv';
        link.click();
        URL.revokeObjectURL(url);
    };
    return (<><Head title="Requirement Tracker" /><div className="mx-auto flex w-full max-w-[1500px] flex-col gap-6 p-4 md:p-8"><div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-end"><Heading title="Requirement Tracker" description="Dhanode PDF mapped to current Dhanode codebase with simple status, evidence and remaining gaps." /><div className="grid grid-cols-2 gap-2 sm:grid-cols-4">{totals.map((item) => <div key={item.name} className="rounded-2xl border bg-card px-4 py-3 shadow-sm"><div className="text-xs font-medium text-muted-foreground">{item.name}</div><div className="text-2xl font-semibold">{item.total}</div></div>)}</div></div><Card className="border-border shadow-sm"><CardContent className="space-y-4 p-4 md:p-6"><div className="flex flex-col gap-3 xl:flex-row xl:items-center"><div className="relative flex-1"><Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" /><Input value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Search requirement, module, status, evidence..." className="pl-9" /></div><select value={status} onChange={(event) => setStatus(event.target.value)} className="h-10 rounded-md border bg-background px-3 text-sm">{statuses.map((item) => <option key={item}>{item}</option>)}</select><select value={priority} onChange={(event) => setPriority(event.target.value)} className="h-10 rounded-md border bg-background px-3 text-sm">{priorities.map((item) => <option key={item}>{item}</option>)}</select><select value={limit} onChange={(event) => setLimit(Number(event.target.value))} className="h-10 rounded-md border bg-background px-3 text-sm">{[25, 50, 100, 250].map((item) => <option key={item} value={item}>View {item}</option>)}</select><Button variant="outline" onClick={copyRows}><Clipboard className="mr-2 h-4 w-4" /> Copy</Button><Button variant="outline" onClick={downloadCsv}><Download className="mr-2 h-4 w-4" /> CSV</Button><Button variant="outline" onClick={() => window.print()}><FileText className="mr-2 h-4 w-4" /> PDF</Button></div><div className="overflow-x-auto rounded-2xl border"><table className="min-w-[1300px] text-sm"><thead className="bg-muted/70 text-left text-xs uppercase tracking-wide text-muted-foreground"><tr><th className="px-4 py-3">ID</th><th className="px-4 py-3">Area</th><th className="px-4 py-3">Priority</th><th className="px-4 py-3">Status</th><th className="px-4 py-3">Requirement</th><th className="px-4 py-3">Evidence</th><th className="px-4 py-3">Implementation note</th><th className="px-4 py-3">Gap / next step</th></tr></thead><tbody>{visible.map((row) => <tr key={row.id} className="border-t align-top hover:bg-muted/30"><td className="px-4 py-3 font-semibold text-primary">{row.id}</td><td className="min-w-48 px-4 py-3">{row.area}</td><td className="px-4 py-3">{row.priority}</td><td className="px-4 py-3"><span className="rounded-full border px-2 py-1 text-xs font-medium">{row.status}</span></td><td className="min-w-[360px] px-4 py-3">{row.requirement}</td><td className="min-w-[260px] px-4 py-3">{row.evidence}</td><td className="min-w-[300px] px-4 py-3">{row.implementation}</td><td className="min-w-[320px] px-4 py-3">{row.gap}</td></tr>)}</tbody></table></div><div className="flex flex-col gap-2 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between"><span>Showing {visible.length} of {filtered.length} filtered rows. Total requirements: {dhanodeRequirements.length}.</span>{limit < filtered.length && <Button variant="outline" onClick={() => setLimit((value) => Math.min(value + 25, filtered.length))}>View more</Button>}</div></CardContent></Card></div></>);
}
