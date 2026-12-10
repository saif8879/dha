import { ChevronRight } from 'lucide-react';
import { useRef } from 'react';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { navigationPreferenceKey } from '@/lib/navigation-preferences';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

export function NavMain({
    items = [],
    onHideItem,
}: {
    items: NavItem[];
    onHideItem?: (item: NavItem) => void;
}) {
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const timers = useRef(new Map<string, ReturnType<typeof setTimeout>>());
    const longPressed = useRef(new Set<string>());
    const longPressProps = (item: NavItem) => {
        const key = navigationPreferenceKey(item);
        const cancel = () => {
            const timer = timers.current.get(key);

            if (timer) {
                clearTimeout(timer);
                timers.current.delete(key);
            }
        };

        return {
            onPointerDown: () => {
                if (!onHideItem) {
                    return;
                }

                cancel();
                timers.current.set(
                    key,
                    setTimeout(() => {
                        longPressed.current.add(key);
                        onHideItem(item);
                        timers.current.delete(key);
                    }, 650),
                );
            },
            onPointerUp: cancel,
            onPointerLeave: cancel,
            onPointerCancel: cancel,
            onContextMenu: (event: React.MouseEvent) => {
                if (onHideItem) {
                    event.preventDefault();
                }
            },
            onClickCapture: (event: React.MouseEvent) => {
                if (!longPressed.current.has(key)) {
                    return;
                }

                event.preventDefault();
                event.stopPropagation();
                longPressed.current.delete(key);
            },
        };
    };

    return (
        <SidebarGroup className="px-3 py-0 group-data-[collapsible=icon]:items-center group-data-[collapsible=icon]:px-0">
            <SidebarGroupLabel className="mb-1 px-2 text-[10px] font-semibold tracking-[0.12em] text-slate-400 uppercase group-data-[collapsible=icon]:hidden">
                Dashboard
            </SidebarGroupLabel>
            <SidebarMenu className="gap-1 group-data-[collapsible=icon]:items-center">
                {items.map((item) => {
                    const children = item.children ?? [];
                    const active =
                        isCurrentUrl(item.href) ||
                        children.some((child) =>
                            isCurrentOrParentUrl(child.href),
                        );

                    if (children.length) {
                        return (
                            <Collapsible
                                key={item.title}
                                asChild
                                defaultOpen={active}
                                className="group/collapsible"
                            >
                                <SidebarMenuItem>
                                    <CollapsibleTrigger asChild>
                                        <SidebarMenuButton
                                            isActive={active}
                                            tooltip={{
                                                children: item.title,
                                            }}
                                            className="relative rounded-lg px-3 py-3 font-medium text-slate-300 transition-all duration-200 group-data-[collapsible=icon]:px-0 group-data-[collapsible=icon]:py-0 hover:bg-white/8 hover:text-white data-[active=true]:bg-[#7c5cc4] data-[active=true]:font-semibold data-[active=true]:text-white data-[active=true]:shadow-[0_6px_14px_rgba(124,92,196,0.28)] data-[active=true]:[&>svg]:text-white"
                                        >
                                            {item.icon && (
                                                <item.icon className="h-5 w-5 text-blue-100/75" />
                                            )}
                                            <span className="min-w-0 truncate text-[14px] group-data-[collapsible=icon]:hidden">
                                                {item.title}
                                            </span>
                                            <ChevronRight className="ml-auto text-blue-100/60 transition-transform group-data-[collapsible=icon]:hidden group-data-[state=open]/collapsible:rotate-90" />
                                        </SidebarMenuButton>
                                    </CollapsibleTrigger>
                                    <CollapsibleContent>
                                        <SidebarMenuSub className="mt-1 gap-1 border-white/15">
                                            {children.map((child) => (
                                                <SidebarMenuSubItem
                                                    key={child.title}
                                                >
                                                    <SidebarMenuSubButton
                                                        asChild
                                                        isActive={isCurrentOrParentUrl(
                                                            child.href,
                                                        )}
                                                        className="rounded-lg py-3.5 font-medium text-blue-100/75 hover:bg-white/10 hover:text-white data-[active=true]:bg-white/10 data-[active=true]:font-semibold data-[active=true]:text-white"
                                                        {...longPressProps(
                                                            child,
                                                        )}
                                                    >
                                                        <a
                                                            href={toUrl(
                                                                child.href,
                                                            )}
                                                        >
                                                            {child.icon && (
                                                                <child.icon />
                                                            )}
                                                            <span className="min-w-0 truncate">
                                                                {child.title}
                                                            </span>
                                                        </a>
                                                    </SidebarMenuSubButton>
                                                </SidebarMenuSubItem>
                                            ))}
                                        </SidebarMenuSub>
                                    </CollapsibleContent>
                                </SidebarMenuItem>
                            </Collapsible>
                        );
                    }

                    return (
                        <SidebarMenuItem key={item.title}>
                            <SidebarMenuButton
                                asChild
                                isActive={active}
                                tooltip={{ children: item.title }}
                                className={`relative rounded-lg px-3 py-4 transition-all duration-200 group-data-[collapsible=icon]:px-0 group-data-[collapsible=icon]:py-0 ${
                                    active
                                        ? 'bg-[#7c5cc4] font-semibold text-white shadow-[0_6px_14px_rgba(124,92,196,0.28)]'
                                        : 'font-medium text-slate-300 hover:bg-white/8 hover:text-white'
                                }`}
                                {...longPressProps(item)}
                            >
                                <a
                                    href={toUrl(item.href)}
                                    className="flex min-w-0 items-center gap-3 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:gap-0"
                                >
                                    {item.icon && (
                                        <item.icon
                                            className={`h-5 w-5 ${active ? 'text-white' : 'text-blue-100/75'}`}
                                        />
                                    )}
                                    <span className="min-w-0 truncate text-[14px] group-data-[collapsible=icon]:hidden">
                                        {item.title}
                                    </span>
                                </a>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    );
                })}
            </SidebarMenu>
        </SidebarGroup>
    );
}
