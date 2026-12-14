import { expect, test } from '@playwright/test';

test('workspace styling and navigation remain usable', async ({ page }, info) => {
    await page.goto('/admin/dashboard/owner-dashboard');
    await expect(page.locator('body')).toHaveCSS('font-family', 'Nunito, system-ui, sans-serif');
    await expect(page.getByRole('heading', { name: 'Follow-up Tasks' })).toBeVisible();
    if (!info.project.name.includes('mobile')) {
        await page.getByRole('button', { name: 'Search pages' }).click();
        const search = page.getByRole('searchbox', { name: 'Find a navigation page' });
        await search.fill('Voice Calling');
        await expect(page.locator('aside').getByRole('link', { name: 'Voice Calling' })).toBeVisible();
        await expect(page.locator('aside').getByRole('link', { name: 'Customers', exact: true })).toBeHidden();
        await search.fill('');
    } else {
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBeTruthy();
        await page.locator('[data-bs-target="#mobileSidebar"]').click();
        await expect(page.locator('#mobileSidebar')).toBeVisible();
        await expect(page.locator('#mobileSidebar').getByRole('link', { name: 'Voice Calling' })).toBeVisible();
    }
});

test('voice page loads database state and keeps modal validation visible', async ({ page }) => {
    const failures: string[] = [];
    page.on('pageerror', error => failures.push(error.message));
    await page.goto('/admin/voice-calling');
    await expect(page.locator('#voiceNotice')).toContainText('Live calling is unavailable');
    await page.getByRole('button', { name: 'New template', exact: true }).click();
    await expect(page.locator('#voiceModal')).toContainText('maximum 30 seconds');
    await expect(page.locator('#voiceModalSave')).toHaveText('Submit for workspace review');
    await page.locator('#voiceModal .btn-close').click();
    await page.getByRole('tab', { name: 'Call Reports' }).click();
    await expect(page.locator('#voiceReportFilter')).toBeVisible();
    expect(failures).toEqual([]);
});
