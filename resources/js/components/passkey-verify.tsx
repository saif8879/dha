import type { UrlMethodPair } from '@inertiajs/core';
import { router } from '@inertiajs/react';
import { usePasskeyVerify } from '@laravel/passkeys/react';
import { KeyRound } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';

type Props = {
    routes?: {
        options: UrlMethodPair;
        submit: UrlMethodPair;
    };
    label?: string;
    loadingLabel?: string;
    separator?: string;
    separatorPosition?: 'top' | 'bottom';
    compact?: boolean;
};

export default function PasskeyVerify({
    routes,
    label,
    loadingLabel,
    separator,
    separatorPosition = 'bottom',
    compact = false,
}: Props = {}) {
    const { verify, isLoading, error, isSupported } = usePasskeyVerify({
        ...(routes && {
            routes: {
                options: routes.options.url,
                submit: routes.submit.url,
            },
        }),
        onSuccess: (response) => {
            router.visit(response.redirect ?? '/app');
        },
    });

    if (!isSupported) {
        return null;
    }

    const separatorNode = (
        <div className={`relative ${compact ? 'my-4' : 'my-6'}`}>
            <div className="absolute inset-0 flex items-center">
                <Separator className="w-full" />
            </div>
            <div className="relative flex justify-center text-xs font-medium tracking-widest uppercase">
                <span className="bg-white px-2 text-slate-400">
                    {separator ?? 'Or continue with email'}
                </span>
            </div>
        </div>
    );

    return (
        <>
            {separatorPosition === 'top' && separatorNode}
            <div className="grid gap-2">
                <Button
                    type="button"
                    variant="outline"
                    className={`${compact ? 'h-11 rounded-2xl' : 'h-12 rounded-md'} w-full border-slate-200 bg-white font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50`}
                    onClick={verify}
                    disabled={isLoading}
                >
                    {isLoading ? (
                        <Spinner className="mr-2" />
                    ) : (
                        <KeyRound className="mr-2 h-4 w-4 text-slate-500" />
                    )}
                    {isLoading
                        ? (loadingLabel ?? 'Authenticating...')
                        : (label ?? 'Sign in with a passkey')}
                </Button>
                {error && (
                    <InputError message={error} className="text-center" />
                )}
            </div>
            {separatorPosition === 'bottom' && separatorNode}
        </>
    );
}
