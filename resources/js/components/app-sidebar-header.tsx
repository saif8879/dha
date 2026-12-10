import { usePage } from '@inertiajs/react';
import {
    Bell,
    Building2,
    ChevronDown,
    GitBranch,
    HelpCircle,
    Menu,
    Plus,
    Search,
} from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { ReferAndEarnModal } from '@/components/refer-and-earn-modal';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { UserMenuContent } from '@/components/user-menu-content';
import { useInitials } from '@/hooks/use-initials';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { auth } = usePage().props as any;
    const getInitials = useInitials();
    const user = auth.user;
    const workspaceName =
        user?.workspace?.name || user?.business_name || 'Main business';
    const switchUrl = (scope: 'business' | 'branch', value: string) =>
        `/workspace?${scope}=${encodeURIComponent(value)}`;

    return (
        <header className="sticky top-0 z-30 flex h-[65px] min-w-0 shrink-0 items-center border-b border-[#e7e9f0] bg-white px-3 shadow-[0_1px_4px_rgba(30,35,55,0.04)] sm:px-5 dark:border-slate-800 dark:bg-slate-950">
            <div className="flex w-full min-w-0 items-center justify-between gap-2.5 lg:gap-4">
                <div className="flex items-center gap-2.5">
                    <SidebarTrigger className="size-10 shrink-0 rounded-lg border border-slate-200 bg-white text-slate-600 lg:hidden dark:border-slate-700 dark:bg-slate-900">
                        <Menu className="size-5" />
                    </SidebarTrigger>
                    {!['super_admin', 'sub_super_admin'].includes(
                        user?.role ?? '',
                    ) && (
                        <div className="hidden shrink-0 items-center gap-2.5 md:flex">
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <button
                                        type="button"
                                        className="flex h-10 items-center gap-2 rounded-xl border border-[#dce5f1] bg-white px-3.5 text-xs font-bold text-[#13233f] shadow-sm transition-all hover:border-[#0668f8] hover:bg-[#f4f9ff] hover:text-[#0668f8] focus:outline-none"
                                    >
                                        <Building2 className="size-4 text-[#0668f8]" />
                                        <span className="max-w-[130px] truncate">
                                            {workspaceName}
                                        </span>
                                        <ChevronDown className="size-3.5 text-slate-400" />
                                    </button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="start"
                                    className="w-60 rounded-2xl border border-slate-200 bg-white p-1.5 text-slate-900 shadow-[0_16px_40px_rgba(8,47,102,.14)]"
                                >
                                    <DropdownMenuLabel className="px-3 py-1.5 text-[10px] font-black text-slate-400 uppercase">
                                        Select Business
                                    </DropdownMenuLabel>
                                    <DropdownMenuItem
                                        onClick={() =>
                                            (window.location.href = switchUrl(
                                                'business',
                                                'main-business',
                                            ))
                                        }
                                        className="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-xs font-bold text-slate-800 hover:bg-[#edf5ff] hover:text-[#0668f8] focus:bg-[#edf5ff] focus:text-[#0668f8]"
                                    >
                                        <Building2 className="size-4 text-[#0668f8]" />
                                        <span className="truncate">
                                            {workspaceName}
                                        </span>
                                        <span className="ml-auto rounded-md bg-[#edf5ff] px-2 py-0.5 text-[10px] font-extrabold text-[#0668f8]">
                                            Active
                                        </span>
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator className="my-1 bg-slate-100" />
                                    <DropdownMenuItem
                                        onClick={() =>
                                            (window.location.href = switchUrl(
                                                'business',
                                                'new-business',
                                            ))
                                        }
                                        className="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-xs font-bold text-[#0668f8] hover:bg-[#edf5ff] focus:bg-[#edf5ff]"
                                    >
                                        <Plus className="size-4" />
                                        <span>Add / Switch business</span>
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>

                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <button
                                        type="button"
                                        className="hidden h-10 items-center gap-2 rounded-xl border border-[#dce5f1] bg-white px-3.5 text-xs font-bold text-[#13233f] shadow-sm transition-all hover:border-[#0668f8] hover:bg-[#f4f9ff] hover:text-[#0668f8] focus:outline-none xl:flex"
                                    >
                                        <GitBranch className="size-4 text-[#0668f8]" />
                                        <span className="max-w-[120px] truncate">
                                            Main branch
                                        </span>
                                        <ChevronDown className="size-3.5 text-slate-400" />
                                    </button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="start"
                                    className="w-60 rounded-2xl border border-slate-200 bg-white p-1.5 text-slate-900 shadow-[0_16px_40px_rgba(8,47,102,.14)]"
                                >
                                    <DropdownMenuLabel className="px-3 py-1.5 text-[10px] font-black text-slate-400 uppercase">
                                        Select Branch
                                    </DropdownMenuLabel>
                                    <DropdownMenuItem
                                        onClick={() =>
                                            (window.location.href = switchUrl(
                                                'branch',
                                                'main-branch',
                                            ))
                                        }
                                        className="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-xs font-bold text-slate-800 hover:bg-[#edf5ff] hover:text-[#0668f8] focus:bg-[#edf5ff] focus:text-[#0668f8]"
                                    >
                                        <GitBranch className="size-4 text-[#0668f8]" />
                                        <span className="truncate">
                                            Main branch
                                        </span>
                                        <span className="ml-auto rounded-md bg-[#edf5ff] px-2 py-0.5 text-[10px] font-extrabold text-[#0668f8]">
                                            Active
                                        </span>
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator className="my-1 bg-slate-100" />
                                    <DropdownMenuItem
                                        onClick={() =>
                                            (window.location.href = switchUrl(
                                                'branch',
                                                'new-branch',
                                            ))
                                        }
                                        className="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-xs font-bold text-[#0668f8] hover:bg-[#edf5ff] focus:bg-[#edf5ff]"
                                    >
                                        <Plus className="size-4" />
                                        <span>Add / Switch branch</span>
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                    )}
                </div>

                {/* <div className="hidden max-w-[320px] flex-1 items-center gap-2 rounded-lg border border-[#dce5f1] bg-[#fbfdff] px-3 py-2 text-slate-400 shadow-sm md:flex">
                    <Search className="size-4 shrink-0" />
                    <input aria-label="Search" placeholder="Search customers, leads..." className="w-full border-0 bg-transparent p-0 text-sm text-slate-800 outline-none placeholder:text-slate-400 focus:ring-0" />
                    <kbd className="hidden rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500 xl:block">⌘ K</kbd>
                </div> */}

                {breadcrumbs.length > 0 && (
                    <div className="hidden min-w-0 md:flex lg:hidden">
                        <Breadcrumbs breadcrumbs={breadcrumbs} />
                    </div>
                )}

                <div className="ml-auto flex shrink-0 items-center gap-2 sm:gap-3">
                    {/* Refer & Earn Top Badge Pill Modal */}
                    {!['super_admin', 'sub_super_admin'].includes(
                        user?.role ?? '',
                    ) && (
                        <div className="shrink-0">
                            <ReferAndEarnModal />
                        </div>
                    )}
                    <a
                        href="/support"
                        className="hidden size-9 items-center justify-center rounded-full text-[#13233f] hover:bg-slate-100 sm:flex"
                        aria-label="Help"
                    >
                        <HelpCircle className="size-5" />
                    </a>
                    <button
                        type="button"
                        className="relative flex size-9 items-center justify-center rounded-full text-[#13233f] hover:bg-slate-100"
                        aria-label="Notifications"
                        title="Notifications"
                    >
                        <Bell className="size-5" />
                        <span className="absolute top-1.5 right-1.5 size-2 rounded-full border-2 border-white bg-[#1264ed]" />
                    </button>
                    <DropdownMenu>
                        <DropdownMenuTrigger className="flex max-w-[210px] items-center gap-2 rounded-lg px-1.5 py-1 outline-none hover:bg-slate-100">
                            <Avatar className="size-9 border border-slate-200">
                                <AvatarImage src={user?.avatar} />
                                <AvatarFallback className="bg-[#e7efff] font-semibold text-[#1264ed]">
                                    {getInitials(user?.name ?? 'User')}
                                </AvatarFallback>
                            </Avatar>
                            <div className="hidden min-w-0 text-left lg:block">
                                <p className="max-w-[120px] truncate text-sm font-semibold text-[#13233f]">
                                    {user?.name ?? 'User'}
                                </p>
                                <p className="text-[11px] text-slate-500 capitalize">
                                    {user?.role?.replace('_', ' ') ?? 'User'}
                                </p>
                            </div>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="end"
                            className="w-60 rounded-2xl border border-slate-200 bg-white p-1.5 text-slate-900 shadow-[0_20px_50px_rgba(8,47,102,.14)]"
                        >
                            {user && <UserMenuContent user={user} />}
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </header>
    );
}
