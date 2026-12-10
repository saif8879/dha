import { Head } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';
import { Button } from '@/components/ui/button';

export default function AccessNotConfigured() {
    return (
        <>
            <Head title="Access not configured" />
            <main className="flex min-h-[70vh] items-center justify-center p-6">
                <div className="max-w-md text-center">
                    <ShieldAlert className="mx-auto mb-5 size-12 text-amber-500" />
                    <h1 className="text-2xl font-medium text-slate-900">
                        Access not configured
                    </h1>
                    <p className="mt-3 text-slate-600">
                        No application pages have been assigned to your account.
                        Contact your administrator to request access.
                    </p>
                    <Button asChild variant="outline" className="mt-6">
                        <a href="/settings/profile">Open profile settings</a>
                    </Button>
                </div>
            </main>
        </>
    );
}
