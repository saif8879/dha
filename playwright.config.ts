import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
    testDir: './tests/e2e', fullyParallel: true, forbidOnly: Boolean(process.env.CI), retries: process.env.CI ? 2 : 0, workers: process.env.CI ? 2 : 4,
    reporter: [['html', { outputFolder: 'storage/app/playwright-report', open: 'never' }], ['list']],
    use: { baseURL: process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8010', trace: 'retain-on-failure', screenshot: 'only-on-failure', video: 'retain-on-failure' },
    webServer: process.env.E2E_BASE_URL ? undefined : {
        command: 'node tests/e2e/start-server.mjs',
        url: 'http://127.0.0.1:8010/admin/authentication/login-email-or-mobile', reuseExistingServer: true, timeout: 180_000,
    },
    projects: [
        { name: 'setup', testMatch: /auth\.setup\.ts/ },
        { name: 'desktop-chromium', use: { ...devices['Desktop Chrome'], storageState: 'storage/app/e2e/user.json' }, dependencies: ['setup'] },
        { name: 'mobile-chromium', use: { ...devices['Pixel 7'], storageState: 'storage/app/e2e/user.json' }, dependencies: ['setup'] },
    ],
});
