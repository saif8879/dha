import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

export const navigationPreferencesChanged = 'navigation-preferences-changed';

export function navigationPreferenceKey(item: NavItem): string {
    if (item.navigationKey) {
        return item.navigationKey;
    }

    return toUrl(item.href).split(/[?#]/, 1)[0] || '/';
}

export function publishNavigationPreferences(keys: string[]) {
    window.dispatchEvent(
        new CustomEvent<string[]>(navigationPreferencesChanged, {
            detail: keys,
        }),
    );
}
