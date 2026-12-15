import { expect, test } from '@playwright/test';

const corePages = [
    ['/admin/dashboard/owner-dashboard', /dashboard/i],
    ['/admin/business-setup/business-profile', /business/i],
    ['/admin/business-setup/business-address', /address/i],
    ['/admin/business-setup/business-settings', /settings/i],
    ['/admin/business-setup/business-social-links', /social/i],
    ['/admin/branches/branch-list', /branch/i],
    ['/admin/branches/create-branch', /branch/i],
    ['/admin/team-access/employee-list', /employee|team/i],
    ['/admin/team-access/roles', /role|permission/i],
    ['/admin/leads/lead-list', /lead/i],
    ['/admin/leads/create-lead', /lead/i],
    ['/admin/leads/pipeline-kanban', /pipeline|lead/i],
    ['/admin/customers/customer-list', /customer/i],
    ['/admin/whatsapp/whatsapp-inbox', /whatsapp|inbox/i],
    ['/admin/ai-training/training-session', /training/i],
    ['/admin/ai-training/knowledge-sources', /knowledge/i],
    ['/admin/ai-training/business-qa', /business|question|answer/i],
    ['/admin/ai-content/image-generation', /image/i],
    ['/admin/ai-content/image-library', /image|library/i],
    ['/admin/ai-content/video-generation', /video/i],
    ['/admin/ai-content/motion-studio', /motion|video/i],
    ['/admin/ai-content/generated-assets', /asset|generated/i],
    ['/admin/ai-content/brand-ambassadors', /ambassador/i],
    ['/admin/meta-ads/campaign-list', /campaign|meta/i],
    ['/admin/meta-ads/ads-insights-dashboard', /insight|ads/i],
    ['/admin/billing-credits/credit-wallet', /credit|wallet/i],
    ['/admin/billing-credits/buy-credit-pack', /credit|pack/i],
    ['/admin/billing-credits/current-plan', /plan|subscription/i],
    ['/admin/integrations-system/notifications', /notification/i],
    ['/admin/authentication/profile-security', /profile|security/i],
] as const;

test.describe('public user entry', () => {
    test.use({ storageState: { cookies: [], origins: [] } });
    for (const path of [
        '/',
        '/login',
        '/authentication/login-email-or-mobile',
    ])
        test(`${path} renders without errors`, async ({ page }) => {
            const errors: string[] = [];
            page.on('console', (m) => {
                if (m.type() === 'error') errors.push(m.text());
            });
            page.on('pageerror', (e) => errors.push(e.message));
            const response = await page.goto(path, {
                waitUntil: 'domcontentloaded',
            });
            expect(response?.status()).toBeLessThan(500);
            if (path !== '/') await expect(page).toHaveURL(/\/login$/);
            await expect(page.locator('body')).not.toBeEmpty();
            expect(errors).toEqual([]);
        });
    test('protected workspace redirects anonymous visitor', async ({
        page,
    }) => {
        await page.goto('/admin/dashboard/owner-dashboard');
        await expect(page).toHaveURL(/\/login$/);
    });
    test('premium login presents branded responsive authentication UI', async ({ page }) => {
        await page.goto('/login');
        await expect(page.locator('.entry-card')).toBeVisible();
        await expect(page.getByRole('link', { name: 'Dhanode home' })).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Sign in', exact: true })).toBeVisible();
        await expect(page.getByRole('button', { name: 'Send OTP' })).toBeVisible();
        await expect(page.locator('form[data-otp-form]')).toHaveAttribute('action', /\/login$/);
        await expect(page.locator('input[name="login"]')).toHaveAttribute('autocomplete', 'username');
    });
    test('registration start presents progress and accessible account form', async ({ page }) => {
        await page.goto('/admin/registration-onboarding/registration-start');
        await expect(page.locator('.step-head')).toContainText('Step 1 of 6');
        await expect(page.getByRole('heading', { name: 'Create your account' })).toBeVisible();
        await expect(page.locator('input[name="name"]')).toBeVisible();
        await expect(page.locator('input[name="email"]')).toBeVisible();
        await expect(page.locator('input[name="mobile"]')).toBeVisible();
    });
});

test.describe('authenticated user feature parity', () => {
    for (const [path, copy] of corePages)
        test(`${path} is usable`, async ({ page }) => {
            const failures: string[] = [];
            page.on('response', (r) => {
                if (r.status() >= 500)
                    failures.push(`${r.status()} ${r.url()}`);
            });
            page.on('pageerror', (e) => failures.push(e.message));
            const response = await page.goto(path, {
                waitUntil: 'domcontentloaded',
            });
            expect(response?.status(), path).toBeLessThan(400);
            await expect(page.locator('body')).toContainText(copy);
            expect(failures, path).toEqual([]);
        });
    test('internal navigation has no placeholder links', async ({ page }) => {
        await page.goto('/admin/dashboard/owner-dashboard');
        const links = await page
            .locator('a[href]:not([data-bs-toggle]):not([role="button"])')
            .evaluateAll((es) => es.map((e) => ({ href: e.getAttribute('href'), html: e.outerHTML })));
        expect(
            links.filter(({ href }) => !href || href === '#' || href.startsWith('javascript:')),
        ).toEqual([]);
    });
    test('layout does not overflow horizontally', async ({ page }) => {
        await page.goto('/admin/dashboard/owner-dashboard');
        expect(
            await page.evaluate(
                () =>
                    document.documentElement.scrollWidth >
                    document.documentElement.clientWidth + 2,
            ),
        ).toBe(false);
    });
});
