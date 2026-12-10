import { createInertiaApp } from '@inertiajs/react';
import GlobalPageLoader from '@/components/global-page-loader';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import i18n from '@/i18n';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';

const appName = import.meta.env.VITE_APP_NAME || 'Dhanode';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
            case name === 'website':
            case name.startsWith('Website/'):
            case name === 'terms':
            case name === 'privacy':
                return null;
            case name === 'payments/show':
            case name === 'payments/manage':
            case name === 'proposals/show':
            case name.startsWith('portal/'):
                return null;
            case name === 'auth/login':
            case name === 'auth/signup':
            case name === 'onboarding/complete-signup':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app, { page }) {
        const locale = (page.props as { locale?: unknown }).locale;

        if (typeof locale === 'string') {
            document.documentElement.lang = locale;
        }

        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <GlobalPageLoader />
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
