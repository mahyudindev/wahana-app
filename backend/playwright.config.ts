import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
    testDir: './tests/e2e',
    timeout: 60000,
    fullyParallel: false,
    forbidOnly: !!process.env.CI,
    retries: 0,
    workers: 1,
    reporter: 'list',
    use: {
        baseURL: 'http://127.0.0.1:8010',
        trace: 'on-first-retry',
        channel: 'chrome',
        headless: true,
    },
    projects: [
        {
            name: 'desktop-chrome',
            use: {
                ...devices['Desktop Chrome'],
                channel: 'chrome',
                viewport: { width: 1280, height: 800 },
            },
        },
        {
            name: 'mobile-chrome',
            use: {
                ...devices['Pixel 7'],
                channel: 'chrome',
                viewport: { width: 390, height: 844 },
            },
        },
    ],
    webServer: {
        command: 'php artisan serve --host=127.0.0.1 --port=8010',
        url: 'http://127.0.0.1:8010/api/v1/health',
        reuseExistingServer: false,
        timeout: 30000,
    },
});
