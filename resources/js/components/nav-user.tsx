import { usePage } from '@inertiajs/react';
import { ChevronsUpDown } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { UserInfo } from '@/components/user-info';
import { UserMenuContent } from '@/components/user-menu-content';
import { useIsMobile } from '@/hooks/use-mobile';

export function NavUser() {
    const { auth } = usePage().props;
    const { state } = useSidebar();
    const isMobile = useIsMobile();

    if (!auth.user) {
        return null;
    }

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <SidebarMenuButton
                            size="lg"
                            className="group h-11 rounded-xl border border-white/10 bg-white/10 text-white shadow-[0_10px_28px_rgba(0,0,0,.18)] ring-1 ring-white/10 transition-all duration-200 group-data-[collapsible=icon]:mx-auto group-data-[collapsible=icon]:justify-center hover:border-white/20 hover:bg-[#123f78] hover:text-white hover:shadow-[0_14px_34px_rgba(0,0,0,.24)] data-[state=open]:border-white/20 data-[state=open]:bg-[#123f78] data-[state=open]:text-white [&_[data-slot=avatar-fallback]]:bg-blue-100 [&_[data-slot=avatar-fallback]]:font-bold [&_[data-slot=avatar-fallback]]:text-[#06264d] [&_[data-slot=avatar]]:ring-1 [&_[data-slot=avatar]]:ring-white/25"
                            data-test="sidebar-menu-button"
                        >
                            <UserInfo user={auth.user} textColor="text-white" />
                            <ChevronsUpDown className="ml-auto size-4 text-white/80 group-data-[collapsible=icon]:hidden" />
                        </SidebarMenuButton>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        className="w-(--radix-dropdown-menu-trigger-width) min-w-60 rounded-2xl border border-slate-200 bg-white p-1.5 text-slate-900 shadow-[0_20px_50px_rgba(8,47,102,.14)]"
                        align="end"
                        side={
                            isMobile
                                ? 'bottom'
                                : state === 'collapsed'
                                  ? 'left'
                                  : 'bottom'
                        }
                    >
                        <UserMenuContent user={auth.user} />
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}
