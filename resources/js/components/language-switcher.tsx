import { router } from '@inertiajs/react';
import { Languages } from 'lucide-react';
import {
    DropdownMenuItem,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
} from '@/components/ui/dropdown-menu';

let useTranslation: () => { t: (key: string) => string; i18n: { changeLanguage: (l: string) => Promise<unknown> } };

try {
    // eslint-disable-next-line @typescript-eslint/no-require-imports
    useTranslation = require('react-i18next').useTranslation;
} catch {
    useTranslation = () => ({
        t: (key: string) => (key === 'common.language' ? 'Language' : key === 'common.english' ? 'English' : 'Hinglish'),
        i18n: { changeLanguage: async () => {} },
    });
}

export function LanguageSwitcher() {
    const { t, i18n } = useTranslation();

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
    const setLocale = (locale: 'en-IN' | 'hi-Latn-IN') => {
        if (i18n?.changeLanguage) {
            void i18n.changeLanguage(locale);
        }
        router.put('/settings/language', { locale }, { preserveScroll: true });
    };

    return <DropdownMenuSub>
        <DropdownMenuSubTrigger className={menuItemClass}>
            <Languages className="mr-2 size-4" />
            {translate('common.language', 'Language')}
        </DropdownMenuSubTrigger>
        <DropdownMenuSubContent className="rounded-xl border border-slate-200 bg-white p-1 text-slate-900 shadow-xl">
            <DropdownMenuItem className={menuItemClass} onClick={() => setLocale('en-IN')}>
                {translate('common.english', 'English')}
            </DropdownMenuItem>
            <DropdownMenuItem className={menuItemClass} onClick={() => setLocale('hi-Latn-IN')}>
                {translate('common.hinglish', 'Hinglish')}
            </DropdownMenuItem>
        </DropdownMenuSubContent>
    </DropdownMenuSub>;
}
