import { Head } from '@inertiajs/react';
import type { WebsitePlan } from '@/types/website-pricing';
import App from '@/website/App.jsx';

/** The public website is one page. Its sections, text and styles live in resources/js/website. */
export default function Home({ plans, ready }: { plans: WebsitePlan[]; ready: { voice: boolean; video: boolean } }) {
    return (
        <>
            <Head title="AI WhatsApp CRM that catches every lead" />
            <App plans={plans} ready={ready} />
        </>
    );
}
