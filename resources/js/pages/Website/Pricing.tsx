import { Head } from '@inertiajs/react';
import type { WebsiteBundle } from '@/types/website-pricing';
import Pricing from '@/website/components/Pricing.jsx';
import Shell from '@/website/components/Shell.jsx';

/** /pricing: the Monthly Bundle price list (config/monthly-bundle.json), in INR and USD. */
export default function PricingPage({ bundle }: { bundle: WebsiteBundle }) {
    return (
        <>
            <Head title="Pricing" />
            <Shell page="pricing">
                <Pricing bundle={bundle} />
            </Shell>
        </>
    );
}
