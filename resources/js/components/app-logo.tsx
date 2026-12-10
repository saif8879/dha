export default function AppLogo() {
    return (
        <div className="flex items-center gap-2.5">
            <div className="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-900/90 dark:bg-slate-800 p-1.5 shadow-sm ring-1 ring-white/20 group-data-[collapsible=icon]:mx-auto group-data-[collapsible=icon]:h-9 group-data-[collapsible=icon]:w-9">
                <img
                    src="/images/dhanode_mark.png"
                    alt="Dhanode Logo"
                    className="h-full w-full object-contain"
                />
            </div>
            <div className="grid min-w-0 flex-1 text-left text-sm group-data-[collapsible=icon]:hidden">
                <span className="truncate text-[16px] leading-tight font-bold tracking-wide text-sidebar-foreground dark:text-white">
                    Dhanode
                </span>
            </div>
        </div>
    );
}
