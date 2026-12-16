/** The Monthly Bundle price list, from config/monthly-bundle.json through PlanCatalogService::forWebsite(). */
export type BundleCurrency = 'INR' | 'USD';

export type BundlePackage = {
    code: string;
    name: string;
    name_hi: string;
    tagline: string;
    featured: boolean;
    custom_quote: boolean;
    self_checkout: boolean;
    price: Record<BundleCurrency, string> | null;
    credits: string | null;
    limits: Record<'users' | 'whatsapp_numbers' | 'businesses' | 'branches' | 'customer_records', string> | null;
    team_access: string;
    support: string;
    image: string;
};

export type WebsiteBundle = {
    version: string;
    packages: BundlePackage[];
    add_ons: { code: string; name: string; price: Record<BundleCurrency, string> }[];
    rates: { code: string; name: string; credits: string; price: Record<BundleCurrency, string> }[];
    trial: { days: number; credits: string; replies: number; setup: Record<BundleCurrency, string> };
    included: string[];
};
