import { Head } from '@inertiajs/react';
import Contact from '@/website/components/Contact.jsx';
import Shell from '@/website/components/Shell.jsx';

/** /contact: phone, email, address and the contact form. */
export default function ContactPage({ topics }: { topics: { code: string; label: string }[] }) {
    return (
        <>
            <Head title="Contact us" />
            <Shell page="contact">
                <Contact topics={topics} />
            </Shell>
        </>
    );
}
