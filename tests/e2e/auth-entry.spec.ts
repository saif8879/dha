import { test, expect } from '@playwright/test';

test.use({ storageState: { cookies: [], origins: [] } });

for (const [name, path, heading] of [
    ['login', '/admin/authentication/login-email-or-mobile', 'Sign in'],
    ['registration', '/admin/registration-onboarding/registration-start', 'Create account'],
] as const) {
    test(`${name}: centered Dhanode entry card and working navigation`, async ({ page }, info) => {
        await page.setViewportSize(info.project.name.includes('mobile') ? { width: 360, height: 800 } : { width: 1600, height: 900 });
        const response = await page.goto(path);
        expect(response?.status()).toBe(200);
        await expect(page.getByRole('heading', { name: heading, exact: true })).toBeVisible();
        await expect(page.getByRole('button', { name: 'Send OTP' })).toBeEnabled();
        await page.evaluate(() => document.fonts.ready);
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
        const card = await page.locator('.entry-card').boundingBox();
        expect(card).not.toBeNull();
        expect(Math.abs(card!.x + card!.width / 2 - page.viewportSize()!.width / 2)).toBeLessThan(2);
        expect(await page.locator('.entry-brand-mark img').evaluate((img: HTMLImageElement) => img.complete && img.naturalWidth > 0)).toBe(true);
        await page.screenshot({ path: `outputs/auth-${name}-${info.project.name}.png`, fullPage: true });
        // Invalid empty form must not submit an OTP request or leave the button disabled.
        await page.getByRole('button', { name: 'Send OTP' }).click();
        await expect(page.getByRole('button', { name: 'Send OTP' })).toBeEnabled();
        await expect(page).toHaveURL(new RegExp(path + '$'));
        if (name === 'registration') {
            await expect(page.getByLabel('Country code')).toHaveValue('+91');
            await page.locator('#mobile').fill('ab98765c43210');
            await expect(page.locator('#mobile')).toHaveValue(/^[0-9]*$/);
        }
        await page.getByRole('link', { name: name === 'login' ? 'Create account' : 'Sign in', exact: true }).click();
        await expect(page.getByRole('heading', { name: name === 'login' ? 'Create account' : 'Sign in', exact: true })).toBeVisible();
        await page.getByRole('link', { name: 'Need help?', exact: true }).click();
        await expect(page).toHaveURL(/forgot-recover-access/);
    });
}
