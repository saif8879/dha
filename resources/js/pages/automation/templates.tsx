import { Head, router } from '@inertiajs/react';
import { usePage } from '@inertiajs/react';
import {
    Sparkles,
    MessageSquarePlus,
    Library,
    Info,
    FolderOpen,
} from 'lucide-react';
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
import { Textarea } from '@/components/ui/textarea';
import { apiFetch } from '@/lib/api';
import type { Auth, MessageTemplate } from '@/types';

type Props = {
    messageTemplates: MessageTemplate[];
};

type GeneratedTemplate = {
    body?: string;
    buttons?: Array<{ text: string }>;
};

export default function TemplatesPage({ messageTemplates }: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const canGenerate =
        auth.user?.plan?.entitlements?.ai_text_generation ?? true;
    const [name, setName] = useState('');
    const [category, setCategory] = useState('follow_up');
    const [body, setBody] = useState('');
    const [buttons, setButtons] = useState('');
    const [busy, setBusy] = useState(false);

    const [prompt, setPrompt] = useState('');
    const [generating, setGenerating] = useState(false);

    const generateTemplate = async () => {
        if (!prompt.trim()) {
return;
}

        setGenerating(true);

        try {
            const data = await apiFetch<GeneratedTemplate>(
                '/api/message-templates/generate',
                {
                    method: 'POST',
                    body: JSON.stringify({ prompt: prompt.trim() }),
                },
            );

            if (data.body) {
setBody(data.body);
}

            if (data.buttons && Array.isArray(data.buttons)) {
                setButtons(
                    data.buttons.map((button) => button.text).join(', '),
                );
            }

            toast.success('Template generated successfully!');
        } catch {
            toast.error('Failed to generate template.');
        } finally {
            setGenerating(false);
        }
    };

    const saveTemplate = async () => {
        if (!name.trim() || !body.trim()) {
            return;
        }

        setBusy(true);

        try {
            await apiFetch('/api/message-templates', {
                method: 'POST',
                body: JSON.stringify({
                    name: name.trim(),
                    category,
                    delivery_mode: 'session_service',
                    body: body.trim(),
                    buttons: buttons
                        .split(',')
                        .map((value) => value.trim())
                        .filter(Boolean)
                        .slice(0, 3)
                        .map((text, index) => ({
                            text,
                            id: `btn_${index + 1}`,
                        })),
                    requires_cloud_api: false,
                    is_active: true,
                }),
            });

            toast.success('Template saved.');
            setName('');
            setBody('');
            setButtons('');
            router.reload({ only: ['messageTemplates'] });
        } catch {
            toast.error('Failed to save the template.');
        } finally {
            setBusy(false);
        }
    };

    return (
        <>
            <Head title="Message Templates" />
            <div className="flex flex-1 flex-col gap-6 rounded-md p-4 md:p-6">
                <Heading
                    title="Message templates"
                    description="Create reusable outbound copy for replies, reminders, payment prompts, and handoff messages."
                />

                <WorkspaceModuleTabs />

                <div className="grid gap-6 xl:grid-cols-[0.95fr_1.05fr]">
                    <Card className="rounded-md border border-border bg-white shadow-sm transition-shadow hover:shadow-md">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-foreground">
                                <MessageSquarePlus className="h-5 w-5 text-muted-foreground" />
                                New template
                            </CardTitle>
                            <CardDescription>
                                Templates send through the current Dhanode
                                to Node WhatsApp service.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="space-y-2">
                                <label className="text-sm font-medium text-foreground">
                                    Template Name
                                </label>
                                <Input
                                    value={name}
                                    onChange={(event) =>
                                        setName(event.target.value)
                                    }
                                    placeholder="e.g. Reminder follow-up"
                                    className="bg-background"
                                />
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium text-foreground">
                                    Category
                                </label>
                                <Input
                                    value={category}
                                    onChange={(event) =>
                                        setCategory(event.target.value)
                                    }
                                    placeholder="e.g. follow_up"
                                    className="bg-background"
                                />
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium text-foreground">
                                    AI Generation Prompt
                                </label>
                                <div className="flex gap-2">
                                    <Input
                                        value={prompt}
                                        onChange={(event) =>
                                            setPrompt(event.target.value)
                                        }
                                        placeholder="Describe what you want the template to say..."
                                    />
                                    <Button
                                        onClick={generateTemplate}
                                        disabled={
                                            generating ||
                                            !prompt.trim() ||
                                            !canGenerate
                                        }
                                        variant="outline"
                                        className="shrink-0 gap-2 rounded-md border-primary text-primary hover:bg-primary hover:text-primary-foreground"
                                    >
                                        <Sparkles className="h-4 w-4" />
                                        {canGenerate
                                            ? 'Generate'
                                            : 'Upgrade to generate'}
                                    </Button>
                                </div>
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium text-foreground">
                                    Template Body
                                </label>
                                <Textarea
                                    value={body}
                                    onChange={(event) =>
                                        setBody(event.target.value)
                                    }
                                    placeholder="Enter your message template body here..."
                                    className="min-h-[140px] bg-background"
                                />
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium text-foreground">
                                    Interactive Buttons (Optional)
                                </label>
                                <Input
                                    value={buttons}
                                    onChange={(event) =>
                                        setButtons(event.target.value)
                                    }
                                    placeholder="e.g. Yes, No, Maybe (comma separated)"
                                    className="bg-background"
                                />
                            </div>
                            <div className="flex gap-3 rounded-md border border-border bg-muted/50 p-4 text-xs text-muted-foreground">
                                <Info className="h-4 w-4 shrink-0 text-primary" />
                                <div>
                                    Buttons are converted into visible numbered
                                    menu text on the current session transport.
                                    True native WhatsApp interactive buttons
                                    remain a Cloud API phase feature.
                                </div>
                            </div>
                            <Button
                                onClick={saveTemplate}
                                disabled={busy}
                                className="w-full shadow-md transition-all hover:shadow-lg"
                            >
                                Save template
                            </Button>
                        </CardContent>
                    </Card>

                    <Card className="rounded-md border border-border bg-white shadow-sm transition-shadow hover:shadow-md">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-foreground">
                                <Library className="h-5 w-5 text-muted-foreground" />
                                Template library
                            </CardTitle>
                            <CardDescription>
                                Saved outbound building blocks for the user
                                account.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {messageTemplates.length === 0 ? (
                                <div className="flex flex-col items-center justify-center rounded-md border border-dashed border-border bg-muted/20 p-8 text-center">
                                    <FolderOpen className="mb-3 h-8 w-8 text-muted-foreground/50" />
                                    <div className="text-sm font-medium text-foreground">
                                        No templates
                                    </div>
                                    <div className="mt-1 text-xs text-muted-foreground">
                                        Create a template to start automating
                                        messages.
                                    </div>
                                </div>
                            ) : (
                                messageTemplates.map((template) => (
                                    <div
                                        key={template.id}
                                        className="rounded-md border border-border bg-card p-5 shadow-sm transition-all hover:border-primary/50 hover:shadow-md"
                                    >
                                        <div className="flex items-center justify-between gap-3">
                                            <div>
                                                <div className="font-medium text-foreground">
                                                    {template.name}
                                                </div>
                                                <div className="mt-1 text-xs text-muted-foreground">
                                                    {template.category} |{' '}
                                                    {template.delivery_mode}
                                                </div>
                                            </div>
                                            <div className="rounded-full bg-primary/10 px-2.5 py-1 text-xs font-medium text-primary">
                                                {template.is_active
                                                    ? 'Active'
                                                    : 'Inactive'}
                                            </div>
                                        </div>
                                        <div className="mt-4 rounded-md border border-border bg-muted/30 p-3 text-sm whitespace-pre-wrap text-foreground/90">
                                            {template.body}
                                        </div>
                                        {template.buttons &&
                                            template.buttons.length > 0 && (
                                                <div className="mt-4 flex flex-wrap gap-2">
                                                    {template.buttons.map(
                                                        (button, index) => (
                                                            <span
                                                                key={`${template.id}-${index}`}
                                                                className="rounded-full border border-border bg-background px-3 py-1.5 text-xs font-medium text-foreground shadow-sm transition-colors hover:bg-muted"
                                                            >
                                                                {button.text}
                                                            </span>
                                                        ),
                                                    )}
                                                </div>
                                            )}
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
