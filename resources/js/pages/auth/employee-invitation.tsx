import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

type Props = {
    token: string;
    name: string;
    email: string;
    workspaceName: string;
};

export default function EmployeeInvitation({
    token,
    name,
    email,
    workspaceName,
}: Props) {
    return (
        <>
            <Head title="Accept employee invitation" />
            <Form
                action={`/employee-invitations/${token}`}
                method="post"
                resetOnSuccess={['password', 'password_confirmation']}
            >
                {({ processing, errors }) => (
                    <div className="grid gap-6">
                        <div className="rounded-lg border bg-slate-50 p-4 text-sm">
                            <div className="font-medium text-slate-900">
                                {workspaceName}
                            </div>
                            <div className="text-slate-600">
                                Create your employee login as {name}.
                            </div>
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="email">Email</Label>
                            <Input id="email" value={email} readOnly />
                            <InputError message={errors.email} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password">Password</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                autoFocus
                            />
                            <InputError message={errors.password} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Confirm password
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                            />
                            <InputError
                                message={errors.password_confirmation}
                            />
                        </div>
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            Create employee account
                        </Button>
                    </div>
                )}
            </Form>
        </>
    );
}

EmployeeInvitation.layout = {
    title: 'Join your workspace',
    description:
        'Choose a password to finish setting up your employee account.',
};
