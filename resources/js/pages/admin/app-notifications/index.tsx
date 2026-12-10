import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

type User = { id: number; name: string; email: string };
type AppNotification = {
    id: number;
    title: string;
    body?: string | null;
    url?: string | null;
    created_at?: string | null;
    user?: User | null;
};

type Props = { notifications: AppNotification[]; users: User[] };
type Template = { code: string; bodies: Record<string, string>; variables: string[]; route?: string | null };
type Delivery = { id: number; template_code?: string | null; title: string; status: string; locale: string; scheduled_at?: string | null; sent_at?: string | null; error?: string | null; user?: User | null };

export default function AppNotifications({ notifications, users, templates = [], deliveries = [] }: Props & {templates?: Template[]; deliveries?: Delivery[]}) {
    const form = useForm({ title: '', body: '', url: '', user_id: '', template_code: '', variables: {} as Record<string, string>, scheduled_at: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/admin/app-notifications', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <>
            <Head title="App Notifications" />
            <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-8">
                <Heading
                    title="App notifications"
                    description="Send a simple in-app notification. Bell icon in Android app opens these messages."
                />

                <Card>
                    <CardContent className="pt-6">
                        <form onSubmit={submit} className="grid gap-4">
                            <div className="grid gap-2 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="template_code">Lifecycle template</Label>
                                    <select id="template_code" value={form.data.template_code} onChange={(event) => {
                                        const code = event.target.value;
                                        const template = templates.find((item) => item.code === code);
                                        form.setData((data) => ({...data, template_code: code, title: template ? 'Dhanode' : data.title, body: template?.bodies['en-IN'] ?? data.body, url: template?.route ?? data.url}));
                                    }} className="h-10 rounded-md border border-input bg-background px-3 text-sm">
                                        <option value="">Manual message</option>
                                        {templates.map((template) => <option key={template.code} value={template.code}>{template.code}</option>)}
                                    </select>
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="scheduled_at">Schedule time</Label>
                                    <Input id="scheduled_at" type="datetime-local" value={form.data.scheduled_at} onChange={(event) => form.setData('scheduled_at', event.target.value)} />
                                </div>
                            </div>
                            {(templates.find((item) => item.code === form.data.template_code)?.variables ?? []).map((variable) => (
                                <div key={variable} className="grid gap-2">
                                    <Label htmlFor={`variable-${variable}`}>{variable.replaceAll('_', ' ')}</Label>
                                    <Input id={`variable-${variable}`} value={form.data.variables[variable] ?? ''} onChange={(event) => form.setData('variables', {...form.data.variables, [variable]: event.target.value})} required />
                                </div>
                            ))}
                            <div className="grid gap-2">
                                <Label htmlFor="title">Title</Label>
                                <Input
                                    id="title"
                                    value={form.data.title}
                                    onChange={(event) =>
                                        form.setData('title', event.target.value)
                                    }
                                    required
                                    maxLength={255}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="body">Message</Label>
                                <Textarea
                                    id="body"
                                    value={form.data.body}
                                    onChange={(event) =>
                                        form.setData('body', event.target.value)
                                    }
                                    rows={4}
                                />
                            </div>
                            <div className="grid gap-2 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="url">Open URL / route</Label>
                                    <Input
                                        id="url"
                                        value={form.data.url}
                                        onChange={(event) =>
                                            form.setData('url', event.target.value)
                                        }
                                        placeholder="/dashboard"
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="user_id">User</Label>
                                    <select
                                        id="user_id"
                                        value={form.data.user_id}
                                        onChange={(event) =>
                                            form.setData('user_id', event.target.value)
                                        }
                                        className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                    >
                                        <option value="">All app users</option>
                                        {users.map((user) => (
                                            <option key={user.id} value={user.id}>
                                                {user.name} — {user.email}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                            <Button type="submit" disabled={form.processing}>
                                Send to app
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card><CardContent className="pt-5"><div className="mb-3 font-semibold">Firebase delivery log</div><div className="grid gap-2">
                    {deliveries.map((delivery) => <div key={delivery.id} className="rounded-lg border p-3 text-sm">
                        <div className="font-medium">{delivery.template_code ?? 'Manual'} · {delivery.title}</div>
                        <div className="text-xs text-slate-500">{delivery.user?.email ?? 'Installation'} · {delivery.locale} · {delivery.status} · {delivery.sent_at ?? delivery.scheduled_at ?? ''}</div>
                        {delivery.error && <div className="mt-1 text-xs text-red-600">{delivery.error}</div>}
                    </div>)}
                </div></CardContent></Card>

                <div className="grid gap-3">
                    {notifications.map((item) => (
                        <Card key={item.id}>
                            <CardContent className="pt-5">
                                <div className="flex flex-col gap-1">
                                    <div className="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                        {item.title}
                                    </div>
                                    {item.body && (
                                        <div className="text-sm text-slate-600 dark:text-slate-300">
                                            {item.body}
                                        </div>
                                    )}
                                    <div className="text-xs text-slate-500">
                                        {item.user
                                            ? `${item.user.name} (${item.user.email})`
                                            : 'All users'}{' '}
                                        · {item.created_at ?? ''}
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </>
    );
}
