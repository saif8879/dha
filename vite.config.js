import { defineConfig } from 'vite';
import inertia from '@inertiajs/vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            // website.tsx: the smaller start file for the public website pages (see app.blade.php).
            // chrome.css: the website's top bar, footer and buttons for the plain policy pages (components/website-page.blade.php).
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/app.tsx', 'resources/js/website.tsx', 'resources/js/website/styles/chrome.css'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
                // Public website only (see app.blade.php). latin-ext holds the rupee sign.
                bunny('Inter', { weights: [400, 500, 600], subsets: ['latin', 'latin-ext'], preload: false }),
                bunny('Inter Tight', { weights: [600, 700, 800], subsets: ['latin', 'latin-ext'], preload: false }),
                bunny('Instrument Serif', { weights: [400], styles: ['italic'], preload: false }),
            ],
        }),
        inertia(),
        react({
            babel: { plugins: ['babel-plugin-react-compiler'] },
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
