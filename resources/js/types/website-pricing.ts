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
    /** The rupee price with 18% GST, for businesses in India. */
    price_with_gst: string | null;
    credits: string | null;
    limits: Record<'users' | 'whatsapp_numbers' | 'businesses' | 'branches' | 'customer_records', string> | null;
    team_access: string;
    support: string;
    image: string;
};

export type WebsiteBundle = {
    version: string;
    currency: BundleCurrency;
    packages: BundlePackage[];
    add_ons: { code: string; name: string; price: Record<BundleCurrency, string> }[];
    add_on_example: string;
    rates: { code: string; name: string; credits: string; price: Record<BundleCurrency, string> }[];
    trial: { days: number; credits: string; replies: number; setup: Record<BundleCurrency, string> };
    included: string[];
    /** Videos, prompts, captions, LinkedIn posts and brand ambassadors (CreditPriceList). "10" or "10 to 40" when it depends on the model. */
    more_rates: { code: string; name: string; unit: string; credits: string; price: Record<BundleCurrency, string>; ready: boolean }[];
    /** Credits that ₹1 or $1 buys, the price of one credit, the rule that sets dollar package prices, and GST for India. */
    currency_rule: { credits_per: Record<BundleCurrency, string>; credit_price: Record<BundleCurrency, string>; markup_percent: number; gst_percent: number };
};
