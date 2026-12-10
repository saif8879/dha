import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { MobileVerificationBanner } from '@/components/mobile-verification-banner';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar" className="min-w-0 overflow-x-hidden">
                <MobileVerificationBanner />
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                <div className="min-w-0 flex-1">{children}</div>
            </AppContent>
        </AppShell>
    );
}
