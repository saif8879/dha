export type WebsitePricing = {
    plans: {
        code: string;
        name: string;
        description: string;
        interval: string;
        price: string;
        featured: boolean;
        features: string[];
    }[];
    comparison: { name: string; values: string[] }[];
    trialDays: number;
};
