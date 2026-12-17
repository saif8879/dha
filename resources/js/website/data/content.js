/*
 * All website text in one place. Edit here, not inside components.
 * Items marked "SAMPLE" are demo data shown with a "Sample" label on the page.
 */

export const LOGIN_URL = '/login';
export const SIGN_UP_URL = '/admin/registration-onboarding/registration-start';
/* "Start free trial": a new customer signs up first; a signed-in owner goes straight to Billing, where the trial starts. */
export const TRIAL_URL = `${SIGN_UP_URL}?plan=trial`;

/* Only a fallback: the pages get these details from config/company.php (resources/js/website/lib/site.js). */
export const CONTACT = {
  company: 'Dhanode Technologies LLP',
  address: 'Wakad, Pune, Maharashtra 411057, India',
  phone: '+91 90360 41446',
  phoneHref: 'tel:+919036041446',
  email: 'connect@dhanode.com',
};

/* Lead sources the app really takes in. Add a channel here only once the app can receive it. */
export const CHANNELS = [
  { name: 'WhatsApp', c: '#25D366' },
  { name: 'Instagram DM', c: 'linear-gradient(45deg,#F58529,#DD2A7B,#8134AF)' },
  { name: 'Threads', c: '#0F1419' },
  { name: 'Meta Lead Ads', c: '#0866FF' },
  { name: 'Google Ads lead forms', c: '#FBBC04' },
  { name: 'Website forms' },
  { name: 'IndiaMART' },
  { name: 'Justdial' },
  { name: 'Google Sheets' },
  { name: 'Phone calls' },
  { name: 'Webhooks & API' },
];

export const LEAKS = [
  { p: 'Slow replies', d: "A buyer messages at 10 pm. You reply next morning. By then, they've called someone else.", f: 'AI replies in seconds, day and night' },
  { p: 'Missed calls', d: 'The team is busy, the phone rings out, and the enquiry is written nowhere.', f: 'Calls are logged in the CRM with a follow-up' },
  { p: 'WhatsApp on personal phones', d: "Chats sit on one employee's phone. When they leave, your leads leave too.", f: 'One shared business inbox for the whole team' },
  { p: 'Forgotten follow-ups', d: 'Follow-ups depend on someone remembering. Usually, nobody does.', f: 'Automatic follow-ups and reminders' },
  { p: 'Leads stuck in Excel', d: "Sheets get messy. Nobody knows who owns a lead or what stage it's in.", f: 'One CRM with stages, tags and owners' },
  { p: "No idea what's working", d: "You spend on ads every month but can't say which campaign brought the sale.", f: 'Revenue traced back to every campaign' },
];

export const STEPS = [
  { icon: 'inbox', h: 'Capture every lead', p: 'Leads from Meta ads, WhatsApp, Instagram, website forms and calls land in one CRM, tagged by source.' },
  { icon: 'chat', h: 'Reply in seconds', p: 'Your trained AI answers on WhatsApp and Instagram DM, in English, Hindi or Hinglish.' },
  { icon: 'funnel', h: 'Qualify automatically', p: 'The AI asks the right questions about budget, need, location and timing, and tags the lead for you.' },
  { icon: 'route', h: 'Assign to the right person', p: 'Rules route each lead by location, product, language, availability, campaign or round-robin.' },
  { icon: 'ucheck', h: 'Hand over with full context', p: 'When the buyer is ready, your salesperson steps in with the whole chat history. No "can you repeat that?"' },
  { icon: 'chart', h: 'Follow up and track revenue', p: "Automatic follow-ups keep the deal warm. The pipeline shows what's won, and which campaign paid for it." },
];

export const TRAINING_ITEMS = [
  'Business identity', 'Products & services', 'Pricing rules', 'FAQs', 'Sales questions',
  'Brand tone', 'Policies', "Do's & don'ts", 'Human handover', 'Testing & approval',
];

export const POST_CAPTION = 'AI caption: This Diwali, light up your home with our festive offers. Book your visit today!'; // SAMPLE
/* One post goes to these together (Content Studio). YouTube and LinkedIn have their own publishing pages. */
export const PLATFORMS = [
  { name: 'Instagram', c: 'linear-gradient(45deg,#F58529,#DD2A7B,#8134AF)' },
  { name: 'Threads', c: '#0F1419' },
];

export const LANG_BUBBLES = [
  { t: 'Hello! How can I help you today?' },
  { t: 'नमस्ते! मैं आपकी क्या मदद कर सकती हूँ?', lang: 'hi' },
  { t: 'Hi! Aapko 2BHK chahiye ya 3BHK?' },
  { t: 'مرحبا! كيف يمكنني مساعدتك؟', lang: 'ar', dir: 'rtl', soon: true },
];
// The same stage names the app uses (LeadCatalog::STATUSES), so a buyer sees the board they were shown.
export const STAGES = ['New', 'Customer Contacted', 'Qualified', 'Appointment Booked', 'Proposal Shared', 'Follow-up', 'Won'];

export const SMALL_FEATURES = [
  { icon: 'route', h: 'Smart assignment', p: 'Route leads by location, product, language, availability, campaign or round-robin.' },
  { icon: 'bell', h: 'Follow-up automation', p: 'Reminders and follow-up messages go out on time, every time.' },
  { icon: 'target', h: 'Meta Ads, managed', p: 'Our in-house Dhanode Meta Experts run your ads, and every lead flows into your CRM.' },
  { icon: 'share', h: 'Social publishing', p: 'Plan and schedule posts for Instagram, Threads, YouTube and LinkedIn from one app, with AI-written captions.' },
  { icon: 'image', h: 'AI images and videos', needs: 'video', without: 'AI images', p: 'Write a prompt, or let the AI come up with the idea and make the creative.' },
  { icon: 'mega', h: 'Bulk WhatsApp campaigns', p: 'Structured, trackable campaigns to your own contacts. Not a spam tool.' },
];

/* SAMPLE campaign revenue */
export const REPORT_ROWS = [
  { name: 'Diwali offer · Meta', w: 100, v: '₹1.8L' },
  { name: 'Instagram reels', w: 54, v: '₹96K' },
  { name: 'Website form', w: 30, v: '₹54K' },
];

export const INDUSTRIES = [
  { id: 'real-estate', icon: 'building', name: 'Real estate', p: 'Flat enquiries qualified on budget and location, then booked for site visits.', msg: 'Site visit booked · Sun, 11 AM', bg: '#E3EDFF', fg: '#0B6CFF' },
  { id: 'spa-wellness', icon: 'leaf', name: 'Spa & wellness', p: 'Branch-wise timings, therapies and charges answered, and slots booked.', msg: 'Deep tissue · 60 min · Booked', bg: '#E2F5EA', fg: '#15803D' },
  { id: 'clinics', icon: 'cross', name: 'Clinics', p: 'Appointment requests sorted and confirmed without a phone queue.', msg: 'Appointment confirmed · Tue, 5 PM', bg: '#E0F4FA', fg: '#0E7490' },
  { id: 'education', icon: 'cap', name: 'Education & coaching', p: 'Course enquiries followed up all the way to admission.', msg: 'Demo class booked · Batch B', bg: '#FFF3D1', fg: '#B45309' },
  { id: 'ecommerce', icon: 'bag', name: 'E-commerce', p: 'Product, price and order questions answered instantly.', msg: 'Order status sent · 2s', bg: '#FDE7EF', fg: '#BE185D' },
  { id: 'interiors', icon: 'sofa', name: 'Interiors & kitchens', p: 'Budget and site details collected before your designer visits.', msg: 'Budget ₹4–6L · Visit set', bg: '#F2EBE3', fg: '#92400E' },
  { id: 'restaurants', icon: 'food', name: 'Restaurants & cloud kitchens', p: 'Table bookings and bulk-order enquiries handled on WhatsApp.', msg: 'Table for 6 · Sat, 8 PM', bg: '#FFE7D9', fg: '#C2410C' },
  { id: 'agencies', icon: 'mega', name: 'Agencies', p: "Every client's leads managed from one place.", msg: '3 clients · 1 dashboard', bg: '#ECE9FE', fg: '#6D28D9' },
];

export const TRUST = [
  { icon: 'lock', h: 'Separate for every business', p: 'Other businesses on Dhanode cannot see your leads or chats.' },
  { icon: 'mobile', h: 'OTP login', p: 'Your team logs in with a one-time code. Add an authenticator app for a second check.' },
  { icon: 'ucheck', h: 'You choose who sees what', p: 'Give each team member a role, so they open only the parts they need.' },
  { icon: 'log', h: 'Activity log', p: 'See who changed customer records, exported leads or ordered credits, and when.' },
];

/* Package names, prices, limits and add-ons are not here: they come from config/monthly-bundle.json (PlanCatalogService::forWebsite). */

/* ===== Pricing page (/pricing) ===== */
export const PRICING_TICKS = ['AI credits included every month', 'Free 14-day trial', 'Pay in ₹ or $'];

export const PRICING_INCLUDES = [
  { icon: 'inbox', h: 'Every lead in one place', p: 'Leads from WhatsApp, Instagram, Meta lead ads, Google Ads, website forms, IndiaMART and Justdial land in one CRM.' },
  { icon: 'bot', h: 'AI trained on your business', p: 'Replies in English, Hindi or Hinglish once its training reaches 100%.' },
  { icon: 'kanban', h: 'CRM with stages and owners', p: 'Every lead has a stage, tags, an owner and the full chat history.' },
  { icon: 'bell', h: 'Follow-up reminders', p: 'Follow-ups go out on time, so deals do not go cold.' },
  { icon: 'lock', h: 'OTP login and roles', p: 'Your team signs in with a one-time code and sees only what you allow.' },
  { icon: 'log', h: 'Activity log', p: 'See who changed records, exported leads or ordered credits, and when.' },
];

/* Answers written as a function get the price list (`b`, from config/monthly-bundle.json), so their numbers always match it. */
const rateOf = (b, code) => Number(b.rates.find((r) => r.code === code)?.credits ?? 0).toString();
export const PRICING_FAQS = [
  {
    q: 'What are credits?',
    a: (b) => `Credits pay for the work the AI does. ₹1 buys ${b.currency_rule.credits_per.INR} credit and $1 buys ${b.currency_rule.credits_per.USD} credits. A standard AI reply uses ${rateOf(b, 'ai_reply')} credit and a standard AI image uses ${rateOf(b, 'ai_image')} credits. Videos, prompt writing, captions, LinkedIn posts and brand ambassadors are listed in the AI wallet above. Replies your team types are free. Credits can be used only in Dhanode and have no cash value.`,
  },
  {
    q: 'How are dollar prices set?',
    a: (b) => `Dollar prices are fixed. Each package and add-on costs its rupee price at ₹${b.currency_rule.inr_per_usd} = $1, plus ${b.currency_rule.markup_percent}%, rounded up to a whole dollar. Credits have their own rate: $1 buys ${b.currency_rule.credits_per.USD} credits. An AI action uses the same number of credits whichever currency you pay in.`,
  },
  { q: 'What happens to unused credits?', a: 'Your package\'s credits are used first and reset every month, so unused included credits end with the month. Credits you buy as a top-up are used after them and never expire.' },
  { q: 'What if I run out of credits?', a: 'AI replies pause and new chats go to your team until you top up. You can top up any amount, and we tell you at 80% and 100% of your monthly credits.' },
  { q: 'Do I see the full price before I pay?', a: 'Yes. The package fee, any add-ons and any top-up are shown as separate amounts before you pay. Taxes and Meta delivery charges are shown separately.' },
  { q: 'Can I add more team members or branches?', a: 'Yes. Extra user logins, WhatsApp numbers and branches are monthly add-ons, charged only for what is above your package. Prices are shown above.' },
  { q: 'Which package is right for me?', a: 'Launch is for a business just starting, Grow is for more leads and sales, Scale is for a growing team, and Empire is a custom quote for big businesses. Book a free demo and we will suggest one.' },
  { q: 'What if a charge looks wrong?', a: 'Write to us with the order number and we will check it.' },
  { q: 'Can I stop using Dhanode?', a: 'Yes. You can stop using Dhanode and ask for account deletion at any time.' },
];

/* ===== Contact page (/contact) ===== */
export const CONTACT_HELP = [
  { icon: 'spark', h: 'See Dhanode at work', p: 'Book a free demo and we will call you to fix a time.', demo: true, cta: 'Book free demo' },
  { icon: 'ucheck', h: 'Already a customer?', p: 'Sign in and open Support to create a ticket. You can follow the answer there.', href: '/login', cta: 'Sign in' },
  { icon: 'lock', h: 'Your data', p: 'Read how we handle data, or ask us to delete your account.', href: '/privacy-policy', cta: 'Privacy policy' },
];
export const CONTACT_MAP_URL = 'https://www.google.com/maps/search/?api=1&query=Wakad%2C%20Pune%2C%20Maharashtra%20411057';

export const FAQS = [
  { q: 'What exactly does Dhanode do?', a: 'It captures leads from your ads and channels, replies instantly with trained AI, puts every lead in a CRM, assigns it to your team and keeps following up until the deal is won or lost.' },
  { q: 'How is your AI different from a normal chatbot?', a: 'We train your AI on your business: products, prices, FAQs, policies and handover rules. It starts talking to customers only when training reaches 100%, and our team helps you through it.' },
  { q: 'Which languages can the AI reply in?', a: 'English, Hindi and Hinglish today. Arabic and Urdu are coming next for UAE businesses.' },
  { q: 'What are credits?', a: 'Every package includes AI credits each month. A standard AI reply uses 0.25 credit and an AI image uses 8 credits. The pricing page lists the price of every AI action, including videos. You can top up anytime: ₹1 buys 1 credit.' },
  { q: 'Can my whole team use it?', a: 'Yes. Launch includes 3 users, Grow 10 and Scale 25, with the owner counted as one. Extra user logins are ₹199 a month.' },
  { q: 'Do you run Meta ads for us?', a: 'Yes. Our in-house Dhanode Meta Experts can run your ads, and every lead flows straight into your CRM.' },
  { q: 'Is my data safe?', a: 'Other businesses on Dhanode cannot see your leads or chats. Your team logs in with a one-time code, you decide what each person can open, and important changes are kept in an activity log. You can also ask for a copy of your data, or ask us to delete your account.' },
];

export const INDUSTRY_OPTIONS = [
  'Real estate', 'Spa & wellness', 'Clinic', 'Education & coaching', 'E-commerce',
  'Interiors & kitchens', 'Restaurant', 'Agency', 'Other',
];

export const FOOTER_ABOUT = 'Capture every lead, reply with trained AI and follow up until the deal is won, all from one CRM.';

/* Dhanode's own social profiles. Add real links only, for example
   { label: 'LinkedIn', href: 'https://www.linkedin.com/company/…', icon: 'linkedin' }.
   Icons available: linkedin, instagram, facebook, youtube. The footer shows the row once a link is added. */
export const SOCIAL = [];

/*
 * Footer link columns. Only pages that exist: add About and Blog once those pages are written.
 * `demo: true` opens the Book free demo form; `prefs: true` opens the cookie choice again (public/assets/website/consent.js).
 * Every published policy is listed (config/legal.php has the same pages; the policy pages repeat these columns
 * in resources/views/website/_site-footer.blade.php).
 */
export const FOOTER_COLUMNS = [
  {
    id: 'product',
    title: 'Product',
    links: [
      { href: '/#product', label: 'Product tour' },
      { href: '/#features', label: 'Features' },
      { href: '/#how', label: 'How it works' },
      { href: '/#industries', label: 'Industries' },
      { href: '/pricing', label: 'Pricing' },
    ],
  },
  {
    id: 'company',
    title: 'Company',
    links: [
      { href: '/contact', label: 'Contact us' },
      { demo: true, label: 'Book a free demo' },
      { href: TRIAL_URL, label: 'Start free trial' },
      { href: LOGIN_URL, label: 'Log in' },
    ],
  },
  {
    id: 'resources',
    title: 'Resources',
    links: [
      { href: '/resources', label: 'Help and guides' },
      { href: '/#faq', label: 'FAQ' },
      { href: '/support', label: 'Customer support' },
      { href: '/grievance-redressal-policy', label: 'Grievance redressal' },
      { href: '/account-deletion-request', label: 'Account deletion' },
      { prefs: true, label: 'Cookie preferences' },
    ],
  },
  {
    id: 'legal',
    title: 'Legal',
    links: [
      { href: '/privacy-policy', label: 'Privacy Policy' },
      { href: '/terms', label: 'Terms of Service' },
      { href: '/cookie-policy', label: 'Cookie Policy' },
      { href: '/acceptable-use-policy', label: 'Acceptable Use Policy' },
      { href: '/refund-and-cancellation-policy', label: 'Refunds and cancellation' },
      { href: '/copyright-and-takedown-policy', label: 'Copyright and takedown' },
    ],
  },
];

/* ===== Home page product tour (real screenshots, sample data) ===== */
/* `shot` is a screenshot in assets/shots; `demo: 'chat'` shows the moving chat instead. */
export const TOUR = [
  { id: 'inbox', icon: 'inbox', label: 'Shared inbox', h: 'Every chat in one inbox', p: 'WhatsApp chats land in one shared inbox, with Instagram DMs in the same app. Filter by unread, AI-handled or human, and switch AI replies on or off for each chat.', shot: 'inbox', alt: 'Dhanode Conversation Hub with a customer chat open' },
  { id: 'ai', icon: 'bot', label: 'AI replies', h: 'Replies in seconds, day and night', p: 'Your AI is trained on your products, prices and policies. It answers, asks the right questions, books the visit and hands over to your team with the full chat.', demo: 'chat' },
  { id: 'pipeline', icon: 'kanban', label: 'Pipeline', h: 'Every deal, stage by stage', p: 'Leads are grouped by stage, with the owner and priority on every card. Open a lead to move it to the next stage.', shot: 'pipeline', alt: 'Dhanode Pipeline Board with leads in stage columns' },
  { id: 'leads', icon: 'funnel', label: 'Leads CRM', h: 'Know which leads to call first', p: 'Search by name, phone or requirement. Filter by branch, status and AI temperature, and see each lead\u2019s score and owner.', shot: 'leads', alt: 'Dhanode Leads CRM with lead cards, scores and filters' },
  { id: 'reports', icon: 'chart', label: 'Reports', h: 'See which source brings sales', p: 'Leads, wins and conversion by source, branch, stage and team member, for any date range. Download any report as a CSV file.', shot: 'reports', alt: 'Dhanode Business Reports with lead sources and conversion' },
];

/* Real customer quotes only, shared with the customer's permission. The section stays hidden while this list is empty.
   Example: { quote: '…', name: 'Full name', role: 'Owner', company: 'Business name' } */
export const TESTIMONIALS = [];

/* ===== Top bar links ===== */
/* Links into the home page start with "/#" so they work from every page. `page` marks the open page. */
export const MENU = [
  { id: 'product', label: 'Product', href: '/#product' },
  { id: 'solutions', label: 'Solutions', href: '/#industries' },
  { id: 'resources', label: 'Resources', href: '/resources' },
  { id: 'pricing', label: 'Pricing', href: '/pricing', page: 'pricing' },
  { id: 'contact', label: 'Contact', href: '/contact', page: 'contact' },
];
