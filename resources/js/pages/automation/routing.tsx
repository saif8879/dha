import { Head, router } from '@inertiajs/react';
import { Workflow, Settings2, Route, Info } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import WorkspaceModuleTabs from '@/components/workspace-module-tabs';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { apiFetch } from '@/lib/api';
import type { RoutingRule, WhatsappInstance } from '@/types';

type Props = {
    instances: WhatsappInstance[];
    routingRules: Array<
        RoutingRule & {
            default_assignee?: { id: number; name: string } | null;
            whatsapp_instance?: { id: number; name: string } | null;
        }
    >;
    agents: Array<{ id: number; name: string }>;
};

export default function RoutingPage({
    instances,
    routingRules,
    agents,
}: Props) {
    const [name, setName] = useState('Primary inbox routing');
    const [strategy, setStrategy] =
        useState<RoutingRule['strategy']>('default_assignee');
    const [instanceId, setInstanceId] = useState('');
    const [busy, setBusy] = useState(false);

    const saveRule = async () => {
        setBusy(true);

        try {
            await apiFetch('/api/routing-rules', {
                method: 'POST',
                body: JSON.stringify({
                    name,
                    strategy,
                    whatsapp_instance_id: instanceId
                        ? Number(instanceId)
                        : null,
                    default_assignee_user_id: agents[0]?.id ?? null,
                    pool_user_ids: agents.map((agent) => agent.id),
                    is_active: true,
                }),
            });

            toast.success('Routing rule saved.');
            router.reload({ only: ['routingRules'] });
        } catch {
            toast.error('Failed to save the routing rule.');
        } finally {
            setBusy(false);
        }
    };

    return (
        <>
            <Head title="Routing Rules" />
            <div className="flex flex-1 flex-col gap-6 rounded-md p-4 md:p-6">
                <Heading
                    title="Routing rules"
                    description="Manage how new conversations are assigned across your WhatsApp sessions."
                />

                <WorkspaceModuleTabs />

                <div className="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
                    <Card className="rounded-md border border-border bg-white shadow-sm transition-shadow hover:shadow-md">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-foreground">
                                <Settings2 className="h-5 w-5 text-muted-foreground" />
                                Create or update rule
                            </CardTitle>
                            <CardDescription>
                                Use manual, round-robin, or last-interacted
                                assignment on top of the current session inbox.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="space-y-2">
                                <label className="text-sm font-medium text-foreground">
                                    Rule Name
                                </label>
                                <Input
                                    value={name}
                                    onChange={(event) =>
                                        setName(event.target.value)
                                    }
                                    placeholder="e.g. Primary inbox routing"
                                    className="bg-background"
                                />
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium text-foreground">
                                    Routing Strategy
                                </label>
                                <select
                                    value={strategy}
                                    onChange={(event) =>
                                        setStrategy(
                                            event.target
                                                .value as RoutingRule['strategy'],
                                        )
                                    }
                                    className="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus:ring-2 focus:ring-ring focus:ring-offset-2 focus:outline-none"
                                >
                                    <option value="default_assignee">
                                        Default assignee
                                    </option>
                                    <option value="round_robin">
                                        Round robin
                                    </option>
                                    <option value="last_interacted">
                                        Last interacted
                                    </option>
                                    <option value="ai_intent">
                                        AI Intent-Based
                                    </option>
                                </select>
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium text-foreground">
                                    WhatsApp Instance
                                </label>
                                <select
                                    value={instanceId}
                                    onChange={(event) =>
                                        setInstanceId(event.target.value)
                                    }
                                    className="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus:ring-2 focus:ring-ring focus:ring-offset-2 focus:outline-none"
                                >
                                    <option value="">
                                        All WhatsApp instances
                                    </option>
                                    {instances.map((instance) => (
                                        <option
                                            key={instance.id}
                                            value={instance.id}
                                        >
                                            {instance.name} ({instance.status})
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="flex gap-3 rounded-md border border-border bg-muted/50 p-4 text-xs text-muted-foreground">
                                <Info className="h-4 w-4 shrink-0 text-primary" />
                                <div>
                                    Current UI supports one-user setup cleanly
                                    today. The same rule model is ready for
                                    broader team pools later.
                                </div>
                            </div>
                            <Button
                                onClick={saveRule}
                                disabled={busy}
                                className="w-full shadow-md transition-all hover:shadow-lg"
                            >
                                Save routing rule
                            </Button>
                        </CardContent>
                    </Card>

                    <Card className="rounded-md border border-border bg-white shadow-sm transition-shadow hover:shadow-md">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-foreground">
                                <Workflow className="h-5 w-5 text-muted-foreground" />
                                Active rules
                            </CardTitle>
                            <CardDescription>
                                Rules already attached to this account.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {routingRules.length === 0 ? (
                                <div className="flex flex-col items-center justify-center rounded-md border border-dashed border-border bg-muted/20 p-8 text-center">
                                    <Route className="mb-3 h-8 w-8 text-muted-foreground/50" />
                                    <div className="text-sm font-medium text-foreground">
                                        No routing rules
                                    </div>
                                    <div className="mt-1 text-xs text-muted-foreground">
                                        Define your first routing rule to
                                        automate assignment.
                                    </div>
                                </div>
                            ) : (
                                routingRules.map((rule) => (
                                    <div
                                        key={rule.id}
                                        className="rounded-md border border-border bg-card p-5 shadow-sm transition-all hover:border-primary/50 hover:shadow-md"
                                    >
                                        <div className="flex items-center justify-between gap-3">
                                            <div>
                                                <div className="font-medium text-foreground">
                                                    {rule.name}
                                                </div>
                                                <div className="mt-1 text-xs text-muted-foreground">
                                                    {rule.whatsapp_instance
                                                        ?.name ??
                                                        'All instances'}{' '}
                                                    |{' '}
                                                    {rule.strategy.replaceAll(
                                                        '_',
                                                        ' ',
                                                    )}
                                                </div>
                                            </div>
                                            <div className="rounded-full bg-primary/10 px-2.5 py-1 text-xs font-medium text-primary">
                                                {rule.is_active
                                                    ? 'Active'
                                                    : 'Inactive'}
                                            </div>
                                        </div>
                                        <div className="mt-4 grid gap-3 text-xs text-muted-foreground sm:grid-cols-2">
                                            <div className="flex flex-col gap-1">
                                                <span className="font-medium text-foreground/80">
                                                    Default Assignee
                                                </span>
                                                <span>
                                                    {rule.default_assignee
                                                        ?.name ?? 'None'}
                                                </span>
                                            </div>
                                            <div className="flex flex-col gap-1">
                                                <span className="font-medium text-foreground/80">
                                                    Next Index
                                                </span>
                                                <span>{rule.next_index}</span>
                                            </div>
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
