import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import type { User } from '@/types';

export function UserInfo({
    user,
    showEmail = false,
    textColor,
}: {
    user: User;
    showEmail?: boolean;
    textColor?: string;
}) {
    const getInitials = useInitials();

    return (
        <>
            <Avatar className="h-9 w-9 shrink-0 overflow-hidden rounded-full border border-slate-200">
                <AvatarImage src={user.avatar} alt={user.name} />
                <AvatarFallback className="rounded-lg bg-[#e7efff] font-bold text-[#0668f8]">
                    {getInitials(user.name)}
                </AvatarFallback>
            </Avatar>
            <div className="grid flex-1 text-left text-sm leading-tight group-data-[collapsible=icon]:hidden">
                <span className={`truncate font-bold ${textColor ?? 'text-slate-900'}`}>{user.name}</span>
                {showEmail && (
                    <span className="truncate text-xs font-semibold text-slate-500">
                        {user.email}
                    </span>
                )}
            </div>
        </>
    );
}
