import { Link, usePage } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';
import type { Auth } from '@/types';

export function MobileVerificationBanner() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const user = auth.user;
    const isAdmin =
        user.role === 'super_admin' || user.role === 'sub_super_admin';

    if (isAdmin || user.mobile_verified_at) {
        return null;
    }

    return (
        <div
            role="status"
            className="flex min-h-10 w-full items-center justify-center gap-2 border-b border-amber-300 bg-amber-100 px-4 py-2 text-center text-sm font-medium text-amber-950 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100"
        >
            <ShieldAlert className="size-4 shrink-0" />
            <span>Verify your mobile number to secure your account.</span>
            <Link
                href="/link-mobile"
                className="shrink-0 font-bold underline underline-offset-2 hover:no-underline"
            >
                Verify now
            </Link>
        </div>
    );
}
