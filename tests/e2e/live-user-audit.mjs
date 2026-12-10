import { chromium, devices } from 'playwright';
import fs from 'node:fs/promises';

const baseUrl = process.env.LIVE_BASE_URL || 'https://replica.dhanode.com';
const storageState = process.env.LIVE_STORAGE_STATE || 'storage/app/live-user.json';
const output = process.env.LIVE_AUDIT_OUTPUT || 'storage/app/audits/live-user-web-audit.json';
const ignoredConsole = [
  'static.cloudflareinsights.com/beacon.min.js',
  'violates the following Content Security Policy directive',
];
const excluded = /logout|download|export|callback|oauth|webhook|\/media(?:\/|\?|$)|impersonate|delete|destroy/i;

const normalize = (raw) => {
  try {
    const url = new URL(raw, baseUrl);
    if (url.origin !== new URL(baseUrl).origin || !url.pathname.startsWith('/admin/') || excluded.test(url.pathname)) return null;
    url.hash = '';
    return url.pathname + url.search;
  } catch {
    return null;
  }
};

async function discover(browser) {
  const context = await browser.newContext({ storageState, viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();
  const queue = ['/admin/dashboard/owner-dashboard'];
  const visited = new Set();
  while (queue.length && visited.size < 250) {
    const path = queue.shift();
    if (visited.has(path)) continue;
    visited.add(path);
    try {
      const response = await page.goto(baseUrl + path, { waitUntil: 'domcontentloaded', timeout: 30000 });
      if (!response || response.status() >= 400) continue;
      if (/\/authentication\/(?:login-email-or-mobile|otp-verification)$/.test(new URL(page.url()).pathname)) throw new Error('Authenticated session redirected to login');
      const links = await page.locator('a[href]').evaluateAll((nodes) => nodes.map((node) => node.href));
      for (const link of links) {
        const candidate = normalize(link);
        if (candidate && !visited.has(candidate) && !queue.includes(candidate)) queue.push(candidate);
      }
    } catch {
      // The verification pass records the detailed failure.
    }
  }
  await context.close();
  return [...visited].sort();
}

async function verify(browser, pages, profile, options) {
  const context = await browser.newContext({ storageState, ...options });
  const page = await context.newPage();
  const results = [];
  for (const path of pages) {
    const pageErrors = [];
    const failedResponses = [];
    const consoleErrors = [];
    const onPageError = (error) => pageErrors.push(error.message);
    const onResponse = (response) => {
      if (response.status() >= 400) failedResponses.push({ status: response.status(), url: response.url() });
    };
    const onConsole = (message) => {
      if (message.type() !== 'error') return;
      const text = message.text();
      if (!ignoredConsole.some((ignored) => text.includes(ignored))) consoleErrors.push(text);
    };
    page.on('pageerror', onPageError);
    page.on('response', onResponse);
    page.on('console', onConsole);
    const started = Date.now();
    let status = null;
    let finalUrl = null;
    let title = null;
    let overflow = false;
    let error = null;
    try {
      const response = await page.goto(baseUrl + path, { waitUntil: 'domcontentloaded', timeout: 30000 });
      await page.waitForTimeout(350);
      status = response?.status() ?? null;
      finalUrl = page.url();
      title = await page.title();
      overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 2);
      if (/\/authentication\/(?:login-email-or-mobile|otp-verification)$/.test(new URL(finalUrl).pathname)) error = 'Redirected to authentication';
    } catch (failure) {
      error = failure.message;
    }
    page.off('pageerror', onPageError);
    page.off('response', onResponse);
    page.off('console', onConsole);
    const working = !error && status !== null && status < 400 && !overflow && pageErrors.length === 0 && failedResponses.length === 0 && consoleErrors.length === 0;
    results.push({ profile, path, status, final_url: finalUrl, title, working, overflow, page_errors: pageErrors, failed_responses: failedResponses, console_errors: consoleErrors, error, duration_ms: Date.now() - started });
  }
  await context.close();
  return results;
}

const browser = await chromium.launch({ headless: true });
const pages = await discover(browser);
const desktop = await verify(browser, pages, 'desktop', { viewport: { width: 1440, height: 900 } });
const mobile = await verify(browser, pages, 'mobile-pixel-7', devices['Pixel 7']);
await browser.close();
const all = [...desktop, ...mobile];
const report = {
  generated_at: new Date().toISOString(),
  base_url: baseUrl,
  discovered_pages: pages.length,
  checks: all.length,
  summary: {
    working: all.filter((item) => item.working).length,
    failed: all.filter((item) => !item.working).length,
    server_errors: all.filter((item) => item.status >= 500 || item.failed_responses.length).length,
    layout_overflows: all.filter((item) => item.overflow).length,
    javascript_errors: all.filter((item) => item.page_errors.length || item.console_errors.length).length,
  },
  pages: all,
};
await fs.mkdir(new URL('../../storage/app/audits/', import.meta.url), { recursive: true });
await fs.writeFile(output, JSON.stringify(report, null, 2) + '\n');
console.log(JSON.stringify(report.summary));
console.log('Discovered pages:', pages.length);
console.log('Report:', output);
