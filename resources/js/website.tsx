import { createInertiaApp } from '@inertiajs/react';
import type { ComponentType } from 'react';

/*
 * Start file for the public website (home, pricing and contact). It is much smaller than the workspace's app.tsx,
 * so the website opens faster on phones. Website pages reach the workspace through normal links,
 * so they never need the workspace's code.
 */
const appName = import.meta.env.VITE_APP_NAME || 'Dhanode';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => {
        const pages = import.meta.glob<{ default: ComponentType }>('./pages/Website/*.tsx');
        const page = pages[`./pages/${name}.tsx`];

        if (!page) {
            throw new Error(`Unknown website page: ${name}`);
        }

        return page().then((module) => module.default);
    },
    strictMode: true,
    withApp(app, { page }) {
        const locale = (page.props as { locale?: unknown }).locale;

        if (typeof locale === 'string') {
            document.documentElement.lang = locale;
        }

        return app;
    },
    progress: {
        color: '#4B5563',
    },
});
