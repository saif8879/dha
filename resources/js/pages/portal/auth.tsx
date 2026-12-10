import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type Props = {
    workspace: { name: string; slug: string };
    mode: 'login' | 'register';
};

export default function PortalAuth({ workspace, mode }: Props) {
    const form = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        remember: false,
    });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(
            mode === 'login'
                ? `/portal/${workspace.slug}/login`
                : `/portal/${workspace.slug}/register`,
        );
    };

    return (
        <div className="flex min-h-screen items-center justify-center bg-slate-50 p-4">
            <Head title={`${workspace.name} Portal`} />
            <Card className="w-full max-w-md">
                <CardHeader>
                    <CardTitle>{workspace.name}</CardTitle>
                    <CardDescription>
                        {mode === 'login'
                            ? 'Sign in to your customer portal.'
                            : 'Activate your customer portal account.'}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form onSubmit={submit} className="space-y-4">
                        {mode === 'register' && (
                            <div>
                                <Input
                                    value={form.data.name}
                                    onChange={(e) =>
                                        form.setData('name', e.target.value)
                                    }
                                    placeholder="Your name"
                                />
                                <InputError message={form.errors.name} />
                            </div>
                        )}
                        <div>
                            <Input
                                type="email"
                                value={form.data.email}
                                onChange={(e) =>
                                    form.setData('email', e.target.value)
                                }
                                placeholder="Email"
                            />
                            <InputError message={form.errors.email} />
                        </div>
                        <div>
                            <Input
                                type="password"
                                value={form.data.password}
                                onChange={(e) =>
                                    form.setData('password', e.target.value)
                                }
                                placeholder="Password"
                            />
                            <InputError message={form.errors.password} />
                        </div>
                        {mode === 'register' && (
                            <Input
                                type="password"
                                value={form.data.password_confirmation}
                                onChange={(e) =>
                                    form.setData(
                                        'password_confirmation',
                                        e.target.value,
                                    )
                                }
                                placeholder="Confirm password"
                            />
                        )}
                        <Button className="w-full" disabled={form.processing}>
                            {mode === 'login' ? 'Sign in' : 'Create account'}
                        </Button>
                        <Link
                            className="block text-center text-sm text-primary"
                            href={
                                mode === 'login'
                                    ? `/portal/${workspace.slug}/register`
                                    : `/portal/${workspace.slug}/login`
                            }
                        >
                            {mode === 'login'
                                ? 'Activate an account'
                                : 'Already have an account?'}
                        </Link>
                    </form>
                </CardContent>
            </Card>
        </div>
    );
}
