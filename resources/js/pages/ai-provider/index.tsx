import { Head } from '@inertiajs/react';
import {
    AlertTriangle,
    BrainCircuit,
    CheckCircle2,
    Cloud,
    KeyRound,
    Server,
} from 'lucide-react';
import { useState } from 'react';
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
import { Label } from '@/components/ui/label';
import { apiFetch } from '@/lib/api';
import { cn, formatDateTime } from '@/lib/utils';

type Provider = {
    key: 'openai' | 'gemini' | 'claude' | 'ollama';
    label: string;
    default_model: string;
    requires_key: boolean;
    requires_base_url: boolean;
};

type Settings = {
    mode: 'platform' | 'user';
    provider: Provider['key'];
    model: string;
    base_url: string | null;
    has_key: boolean;
    test_status: 'platform' | 'untested' | 'success' | 'failed';
    last_tested_at: string | null;
    last_error: string | null;
    platform: {
        provider: string;
        model: string;
    };
};

type Props = {
    settings: Settings;
    providers: Provider[];
};

export default function AiProviderPage({
    settings: initialSettings,
    providers,
}: Props) {
    const [settings, setSettings] = useState(initialSettings);
    const [mode, setMode] = useState(initialSettings.mode);
    const [provider, setProvider] = useState(initialSettings.provider);
    const [model, setModel] = useState(initialSettings.model ?? '');
    const [apiKey, setApiKey] = useState('');
    const [baseUrl, setBaseUrl] = useState(
        initialSettings.base_url ?? 'http://localhost:11434',
    );
    const [busy, setBusy] = useState(false);
    const [testing, setTesting] = useState(false);

    const selectedProvider =
        providers.find((item) => item.key === provider) ?? providers[0];

    function changeProvider(nextProvider: Provider['key']) {
        const definition = providers.find((item) => item.key === nextProvider);
        setProvider(nextProvider);
        setModel(definition?.default_model ?? '');
        setApiKey('');
    }

    async function save() {
        setBusy(true);

        try {
            const response = await apiFetch<Settings>('/api/v1/ai-provider', {
                method: 'PUT',
                body: JSON.stringify({
                    mode,
                    provider,
                    model,
                    api_key: apiKey || null,
                    base_url: provider === 'ollama' ? baseUrl : null,
                }),
            });
            setSettings(response);
            setMode(response.mode);
            setApiKey('');
            toast.success(
                response.mode === 'platform'
                    ? 'Platform AI defaults restored.'
                    : 'Personal AI provider saved.',
            );
        } catch (error) {
            toast.error(
                readError(error, 'Unable to save AI provider settings.'),
            );
        } finally {
            setBusy(false);
        }
    }

    async function testConnection() {
        setTesting(true);

        try {
            const response = await apiFetch<Settings>(
                '/api/v1/ai-provider/test',
                {
                    method: 'POST',
                    body: '{}',
                },
            );
            setSettings(response);
            toast.success('AI provider connection succeeded.');
        } catch (error) {
            toast.error(readError(error, 'AI provider connection failed.'));
            window.setTimeout(() => window.location.reload(), 800);
        } finally {
            setTesting(false);
        }
    }

    async function reset() {
        setBusy(true);

        try {
            const response = await apiFetch<Settings>('/api/v1/ai-provider', {
                method: 'DELETE',
            });
            setSettings(response);
            setMode('platform');
            setProvider(response.provider);
            setModel(response.model);
            setApiKey('');
            toast.success('Personal credentials removed.');
        } catch (error) {
            toast.error(
                readError(error, 'Unable to reset AI provider settings.'),
            );
        } finally {
            setBusy(false);
        }
    }

    return (
        <>
            <Head title="AI Provider & Model" />
            <div className="flex flex-1 flex-col gap-6 rounded-md p-4 md:p-6">
                <Heading
                    title="AI Provider & Model"
                    description="Use the platform AI configuration or connect your own provider for your single AI agent."
                />

                <div className="grid gap-6 xl:grid-cols-[1fr_0.72fr]">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <BrainCircuit className="h-5 w-5" />
                                Provider configuration
                            </CardTitle>
                            <CardDescription>
                                Personal keys are encrypted and never shown
                                again after saving.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-6">
                            <div className="grid gap-3 sm:grid-cols-2">
                                <button
                                    type="button"
                                    onClick={() => setMode('platform')}
                                    className={cn(
                                        'rounded-lg border p-4 text-left transition',
                                        mode === 'platform'
                                            ? 'border-primary bg-primary/5 ring-1 ring-primary'
                                            : 'hover:bg-muted/50',
                                    )}
                                >
                                    <Cloud className="mb-3 h-5 w-5" />
                                    <div className="font-medium">
                                        Platform default
                                    </div>
                                    <div className="mt-1 text-sm text-muted-foreground">
                                        Continue using the existing managed AI
                                        configuration.
                                    </div>
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setMode('user')}
                                    className={cn(
                                        'rounded-lg border p-4 text-left transition',
                                        mode === 'user'
                                            ? 'border-primary bg-primary/5 ring-1 ring-primary'
                                            : 'hover:bg-muted/50',
                                    )}
                                >
                                    <KeyRound className="mb-3 h-5 w-5" />
                                    <div className="font-medium">
                                        Personal provider
                                    </div>
                                    <div className="mt-1 text-sm text-muted-foreground">
                                        Use your own provider, model, and
                                        credentials.
                                    </div>
                                </button>
                            </div>

                            {mode === 'platform' ? (
                                <div className="rounded-lg border bg-muted/30 p-4">
                                    <div className="text-sm font-medium">
                                        Current platform configuration
                                    </div>
                                    <div className="mt-2 text-sm text-muted-foreground">
                                        Provider: {settings.platform.provider}
                                        <br />
                                        Model: {settings.platform.model}
                                    </div>
                                </div>
                            ) : (
                                <div className="space-y-4">
                                    <div className="space-y-2">
                                        <Label htmlFor="provider">
                                            Provider
                                        </Label>
                                        <select
                                            id="provider"
                                            value={provider}
                                            onChange={(event) =>
                                                changeProvider(
                                                    event.target
                                                        .value as Provider['key'],
                                                )
                                            }
                                            className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                                        >
                                            {providers.map((item) => (
                                                <option
                                                    key={item.key}
                                                    value={item.key}
                                                >
                                                    {item.label}
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <div className="space-y-2">
                                        <Label htmlFor="model">Model</Label>
                                        <Input
                                            id="model"
                                            value={model}
                                            onChange={(event) =>
                                                setModel(event.target.value)
                                            }
                                            placeholder={
                                                selectedProvider?.default_model
                                            }
                                        />
                                    </div>

                                    {selectedProvider?.requires_key && (
                                        <div className="space-y-2">
                                            <Label htmlFor="api-key">
                                                API key
                                            </Label>
                                            <Input
                                                id="api-key"
                                                type="password"
                                                autoComplete="new-password"
                                                value={apiKey}
                                                onChange={(event) =>
                                                    setApiKey(
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder={
                                                    settings.has_key &&
                                                    settings.provider ===
                                                        provider
                                                        ? 'API key configured — leave blank to keep it'
                                                        : 'Enter API key'
                                                }
                                            />
                                        </div>
                                    )}

                                    {selectedProvider?.requires_base_url && (
                                        <div className="space-y-2">
                                            <Label htmlFor="base-url">
                                                Ollama base URL
                                            </Label>
                                            <Input
                                                id="base-url"
                                                value={baseUrl}
                                                onChange={(event) =>
                                                    setBaseUrl(
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder="https://ollama.example.com"
                                            />
                                            <p className="text-xs text-muted-foreground">
                                                Private hosts must be allowed by
                                                the platform administrator.
                                            </p>
                                        </div>
                                    )}
                                </div>
                            )}

                            <div className="flex flex-wrap gap-2">
                                <Button
                                    onClick={save}
                                    disabled={
                                        busy ||
                                        (mode === 'user' &&
                                            (!provider || !model))
                                    }
                                >
                                    {busy ? 'Saving...' : 'Save settings'}
                                </Button>
                                {settings.mode === 'user' && (
                                    <>
                                        <Button
                                            variant="outline"
                                            onClick={testConnection}
                                            disabled={testing || busy}
                                        >
                                            {testing
                                                ? 'Testing...'
                                                : 'Test connection'}
                                        </Button>
                                        <Button
                                            variant="outline"
                                            onClick={reset}
                                            disabled={busy || testing}
                                        >
                                            Reset to platform default
                                        </Button>
                                    </>
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Server className="h-5 w-5" />
                                Connection status
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <Status settings={settings} />
                            <div className="rounded-lg border p-4 text-sm">
                                <div className="font-medium">Active source</div>
                                <div className="mt-2 text-muted-foreground">
                                    {settings.mode === 'platform'
                                        ? 'Platform-managed credentials'
                                        : 'Your encrypted credentials'}
                                </div>
                            </div>
                            <div className="rounded-lg border p-4 text-sm">
                                <div className="font-medium">
                                    Failure behavior
                                </div>
                                <p className="mt-2 text-muted-foreground">
                                    A failed personal provider will not use
                                    platform billing. WhatsApp sends the
                                    standard human-follow-up response instead.
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

function Status({ settings }: { settings: Settings }) {
    if (settings.test_status === 'success') {
        return (
            <div className="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">
                <div className="flex items-center gap-2 font-medium">
                    <CheckCircle2 className="h-5 w-5" />
                    Connection successful
                </div>
                {settings.last_tested_at && (
                    <div className="mt-2 text-xs">
                        Last tested {formatDateTime(settings.last_tested_at)}
                    </div>
                )}
            </div>
        );
    }

    if (settings.test_status === 'failed') {
        return (
            <div className="rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-900">
                <div className="flex items-center gap-2 font-medium">
                    <AlertTriangle className="h-5 w-5" />
                    Connection failed
                </div>
                <p className="mt-2 text-sm">
                    {settings.last_error ?? 'Check your provider settings.'}
                </p>
            </div>
        );
    }

    return (
        <div className="rounded-lg border p-4">
            <Badge variant="outline">
                {settings.test_status === 'platform'
                    ? 'Platform managed'
                    : 'Not tested'}
            </Badge>
            <p className="mt-3 text-sm text-muted-foreground">
                {settings.test_status === 'platform'
                    ? 'The current platform AI configuration remains active.'
                    : 'Save and test the provider before relying on it for customer conversations.'}
            </p>
        </div>
    );
}

function readError(error: unknown, fallback: string): string {
    if (!(error instanceof Error)) {
        return fallback;
    }

    try {
        const parsed = JSON.parse(error.message) as {
            message?: string;
            errors?: Record<string, string[]>;
        };

        return (
            parsed.message ??
            Object.values(parsed.errors ?? {})[0]?.[0] ??
            fallback
        );
    } catch {
        return fallback;
    }
}
