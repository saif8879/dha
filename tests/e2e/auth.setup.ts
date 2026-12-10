import { expect, test as setup } from '@playwright/test';
import { mkdirSync } from 'node:fs';

setup('authenticate business owner with OTP', async ({ page }) => {
    mkdirSync('storage/app/e2e', { recursive: true });
    await page.goto('/admin/authentication/login-email-or-mobile');
    await page.locator('input[name="login"]').fill(process.env.E2E_EMAIL ?? 'parity.owner@example.test');
    await page.getByRole('button', { name: /send|continue|otp|login/i }).click();
    await expect(page).toHaveURL(/otp-verification/);
    const displayedOtp = (await page.getByText(/Test OTP:/).textContent())?.match(/\d{6}/)?.[0];
    await page.locator('input[name="otp"]').fill(process.env.E2E_OTP ?? displayedOtp ?? '');
    await page.getByRole('button', { name: /verify|continue|login/i }).click();
    await expect(page).toHaveURL(/admin\/dashboard\/owner-dashboard/);
    await page.context().storageState({ path: 'storage/app/e2e/user.json' });
});
