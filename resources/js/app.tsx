import { createInertiaApp } from '@inertiajs/react';
import { lazy, Suspense } from 'react';
import GlobalPageLoader from '@/components/global-page-loader';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import i18n from '@/i18n';

const AppLayout = lazy(() => import('@/layouts/app-layout'));
const AuthLayout = lazy(() => import('@/layouts/auth-layout'));
const SettingsLayout = lazy(() => import('@/layouts/settings/layout'));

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
            void i18n.changeLanguage(locale);
        }

        return (
            <TooltipProvider delayDuration={0}>
                <Suspense fallback={<p role="status" className="p-4">Loading…</p>}>
                    {app}
                </Suspense>
                {/* The website opens straight away. The loader is for the workspace. */}
                {!page.component.startsWith('Website/') && <GlobalPageLoader />}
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
