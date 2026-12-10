import { Link, router } from '@inertiajs/react';
import { LogOut, Settings } from 'lucide-react';
import { LanguageSwitcher } from '@/components/language-switcher';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { UserInfo } from '@/components/user-info';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

let useTranslation: () => { t: (key: string) => string };

try {
    // eslint-disable-next-line @typescript-eslint/no-require-imports
    useTranslation = require('react-i18next').useTranslation;
} catch {
    useTranslation = () => ({
        t: (key: string) => {
            if (key === 'common.settings') {
                return 'Settings';
            }

            if (key === 'common.logout') {
                return 'Log out';
            }

            return key;
        },
    });
}

type Props = {
    user: User;
};

export function UserMenuContent({ user }: Props) {
    const { t } = useTranslation();
    const cleanup = useMobileNavigation();

    const translate = (key: string, fallback: string) => {
        try {
            const val = t(key);
            if (val && val !== key) {
                return val;
            }
        } catch {
            // ignore
        }
        return fallback;
    };

    const menuItemClass =
        'flex items-center gap-2 cursor-pointer rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-[#edf5ff] hover:text-[#0668f8] focus:bg-[#edf5ff] focus:text-[#0668f8] data-[highlighted]:bg-[#edf5ff] data-[highlighted]:text-[#0668f8] [&_svg]:size-4 [&_svg]:text-slate-500 [&_svg]:transition-colors hover:[&_svg]:text-[#0668f8] focus:[&_svg]:text-[#0668f8] transition-colors';

    const handleLogout = () => {
        cleanup();
        router.flushAll();
    };

    return (
        <>
            <DropdownMenuLabel className="p-2 font-medium text-slate-900">
                <div className="flex items-center gap-3 px-1 py-1.5 text-left text-sm">
                    <UserInfo user={user} showEmail={true} />
                </div>
            </DropdownMenuLabel>
            <DropdownMenuSeparator className="my-1 bg-slate-100" />
            <DropdownMenuGroup>
                <DropdownMenuItem asChild className={menuItemClass}>
                    <a
                        className="flex w-full items-center cursor-pointer"
                        href={edit().url}
                        onClick={cleanup}
                    >
                        <Settings className="mr-2 size-4" />
                        {translate('common.settings', 'Settings')}
                    </a>
                </DropdownMenuItem>
            </DropdownMenuGroup>
            <DropdownMenuGroup><LanguageSwitcher /></DropdownMenuGroup>
            <DropdownMenuSeparator className="my-1 bg-slate-100" />
            <DropdownMenuItem asChild className={menuItemClass}>
                <Link
                    className="flex w-full items-center cursor-pointer text-red-600 hover:bg-red-50 hover:text-red-700 focus:bg-red-50 focus:text-red-700 data-[highlighted]:bg-red-50 data-[highlighted]:text-red-700 [&_svg]:text-red-500 hover:[&_svg]:text-red-600 focus:[&_svg]:text-red-600"
                    href={logout()}
                    as="button"
                    onClick={handleLogout}
                    data-test="logout-button"
                >
                    <LogOut className="mr-2 size-4" />
                    {translate('common.logout', 'Log out')}
                </Link>
            </DropdownMenuItem>
        </>
    );
}
