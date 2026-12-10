import * as React from 'react';
import { SidebarInset } from '@/components/ui/sidebar';
import type { AppVariant } from '@/types';

type Props = React.ComponentProps<'main'> & {
    variant?: AppVariant;
};

export function AppContent({ variant = 'sidebar', children, ...props }: Props) {
    if (variant === 'sidebar') {
        return (
            <SidebarInset
                {...props}
                className={`min-w-0 bg-[#f5f6fa] dark:bg-[radial-gradient(circle_at_top_left,rgba(99,102,241,0.22),transparent_30%),linear-gradient(180deg,#0f172a_0%,#111827_100%)] ${props.className ?? ''}`}
            >
                {children}
            </SidebarInset>
        );
    }

    return (
        <main
            className="mx-auto flex h-full w-full max-w-7xl min-w-0 flex-1 flex-col gap-4 rounded-md bg-[#f5f6fa] dark:bg-[radial-gradient(circle_at_top_left,rgba(99,102,241,0.22),transparent_30%),linear-gradient(180deg,#0f172a_0%,#111827_100%)]"
            {...props}
        >
            {children}
        </main>
    );
}
