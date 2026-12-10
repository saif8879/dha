import { Head } from '@inertiajs/react';
import { LockKeyhole } from 'lucide-react';
import { Button } from '@/components/ui/button';

export default function PermissionDenied() {
    return (
        <>
            <Head title="Permission denied" />
            <main className="flex min-h-[70vh] items-center justify-center p-6">
                <div className="max-w-md text-center">
                    <LockKeyhole className="mx-auto mb-5 size-12 text-indigo-600" />
                    <h1 className="text-2xl font-medium text-slate-900">
                        Permission denied
                    </h1>
                    <p className="mt-3 text-slate-600">
                        You do not have permission to access this page. Contact
                        your administrator if you need access.
                    </p>
                    <Button asChild className="mt-6">
                        <a href="/app">Go to an available page</a>
                    </Button>
                </div>
            </main>
        </>
    );
}
