import { Head } from '@inertiajs/react';
import type { WebsitePlan } from '@/types/website-pricing';
import Pricing from '@/website/components/Pricing.jsx';
import Shell from '@/website/components/Shell.jsx';

/** /pricing: the live price list from Super Admin > Plans. */
export default function PricingPage({ plans }: { plans: WebsitePlan[] }) {
    return (
        <>
            <Head title="Pricing" />
            <Shell page="pricing">
                <Pricing plans={plans} />
            </Shell>
        </>
    );
}
