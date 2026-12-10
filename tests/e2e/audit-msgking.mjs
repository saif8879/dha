import { chromium } from '@playwright/test';

const username = process.env.MSGKING_AUDIT_USERNAME;
const password = process.env.MSGKING_AUDIT_PASSWORD;

if (!username || !password) {
  throw new Error('MsgKing audit credentials are required.');
}

const browser = await chromium.launch({ headless: true });
const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
const visited = new Map();

page.on('response', (response) => {
  if (response.request().resourceType() === 'document') {
    visited.set(response.url(), response.status());
  }
});

await page.goto('https://msgkingcloud.com/login', { waitUntil: 'domcontentloaded' });
const inputs = page.locator('input');
await inputs.nth(0).fill(username);
await inputs.nth(1).fill(password);
await Promise.all([
  page.waitForLoadState('domcontentloaded'),
  page.locator('button[type="submit"], input[type="submit"]').first().click(),
]);

const inventory = [];
for (let depth = 0; depth < 4; depth += 1) {
  const links = await page.locator('a[href]').evaluateAll((anchors) =>
    anchors.map((anchor) => ({
      label: (anchor.textContent || '').replace(/\s+/g, ' ').trim(),
      href: anchor.href,
    })),
  );
  for (const link of links) {
    if (link.href.startsWith('https://msgkingcloud.com/')) {
      inventory.push(link);
    }
  }
  const unique = [...new Map(inventory.map((item) => [item.href, item])).values()];
  const next = unique.find((item) => !visited.has(item.href));
  if (!next) break;
  await page.goto(next.href, { waitUntil: 'domcontentloaded' });
}

const uniqueInventory = [...new Map(inventory.map((item) => [item.href, item])).values()]
  .sort((a, b) => a.href.localeCompare(b.href));
console.log(JSON.stringify({
  finalUrl: page.url(),
  title: await page.title(),
  links: uniqueInventory,
  documents: [...visited.entries()].map(([url, status]) => ({ url, status })),
}, null, 2));

await browser.close();
