import { Head } from '@inertiajs/react';
import App from '@/website/App.jsx';

type HomeProps = {
    ready: { voice: boolean; video: boolean };
};

/** The public home page. Its sections, text and styles live in resources/js/website. */
export default function Home({ ready }: HomeProps) {
    return (
        <>
            <Head title="AI WhatsApp CRM that catches every lead" />
            <App ready={ready} />
        </>
    );
}
