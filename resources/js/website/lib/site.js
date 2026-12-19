import { usePage } from '@inertiajs/react';
import { CONTACT } from '../data/content.js';

/**
 * Our phone, email and address. Every website page gets them from config/company.php (PublicWebsiteController),
 * so the website, the policy pages and the invoices show the same email. CONTACT is only the fallback.
 */
export function useContact() {
  const company = usePage().props.company;

  if (!company) {
    return CONTACT;
  }

  return { ...CONTACT, ...company, phoneHref: `tel:${company.phone.replace(/\s+/g, '')}` };
}

/** Where "Go to dashboard" leads for a signed-in visitor, or null when nobody is signed in (then the bar shows "Log in"). */
export function useDashboard() {
  return usePage().props.dashboard ?? null;
}

/** The products in the logo's product switcher (config/product_switcher.php), or null on a page without them. */
export function useProducts() {
  const products = usePage().props.products;
  return products && Object.keys(products).length ? products : null;
}
