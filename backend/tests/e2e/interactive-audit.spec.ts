import { expect, test } from '@playwright/test';

test.describe('Interactive Controls, Tabs, Modals & Tablet Breakpoint Audit', () => {
    test('verify tabs, create modals, filters, and tablet 768px layout with zero console errors', async ({ page }) => {
        const consoleErrors: string[] = [];
        page.on('console', (msg) => {
            if (msg.type() === 'error') consoleErrors.push(msg.text());
        });

        await page.setViewportSize({ width: 768, height: 1024 });

        await page.goto('/login');
        await page.getByLabel('Email Staf').fill('owner@playground.id');
        await page.getByLabel('Kata Sandi').fill('password123');
        await page.getByRole('button', { name: 'Masuk Dashboard' }).click();
        await page.waitForURL('**/dashboard');

        // Dashboard filters via shadcn Select & shadcn Calendar DatePicker
        await page.locator('#dash-period').click();
        await page.getByRole('option', { name: 'Rentang Kustom' }).click();
        await page.locator('#dash-from').click();
        await expect(page.locator('[data-slot="popover-content"]')).toBeVisible();
        await page.locator('[data-slot="popover-content"] [data-bits-day]:not([data-outside-month])').first().click();
        await expect(page.locator('[data-slot="popover-content"]')).toBeHidden();
        await page.locator('#dash-period').click();
        await page.getByRole('option', { name: 'Bulan Ini' }).click();

        // Wahana create & cancel modal + category modal
        await page.goto('/wahana');
        await page.getByRole('button', { name: 'Tambah Wahana' }).click();
        await expect(page.getByLabel('Kode Wahana')).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(page.getByLabel('Kode Wahana')).toBeHidden();

        const wahanaCode = `WHN-PW-${Date.now().toString().slice(-4)}`;
        await page.getByRole('button', { name: 'Tambah Wahana' }).click();
        await page.getByLabel('Kode Wahana').fill(wahanaCode);
        await page.getByLabel('Nama Wahana').fill('Wahana Playwright');
        await page.getByLabel('Tarif Weekday (IDR)').fill('18000');
        await page.getByRole('button', { name: 'Simpan Wahana' }).click();
        await expect(page.getByText(/Wahana Wahana Playwright berhasil ditambahkan/)).toBeVisible();

        // Reports tabs click-through
        await page.goto('/reports');
        for (const tabName of ['Laporan Wahana', 'Jam Ramai', 'Shift & Kasir', 'Member Teraktif', 'Pendapatan Harian']) {
            await page.getByRole('tab', { name: tabName }).click();
            await expect(page.getByRole('tab', { name: tabName })).toHaveAttribute('data-state', 'active');
        }

        // Settings Audit Logs tab
        await page.goto('/settings');
        await page.getByRole('tab', { name: /Audit Logs/i }).click();
        await expect(page.getByRole('region', { name: 'Tabel audit logs' })).toBeVisible();

        // Devices register dialog & pairing banner
        await page.goto('/devices');
        const devCode = `POS-PW-${Date.now().toString().slice(-4)}`;
        await page.getByRole('button', { name: 'Daftarkan Terminal Baru' }).click();
        await page.getByLabel('Kode Terminal').fill(devCode);
        await page.getByLabel('Nama Terminal').fill('Terminal Uji Playwright');
        await page.getByRole('button', { name: 'Buat Kode Pairing' }).click();
        await expect(page.getByText(/Kode Pairing Terminal POS \(Tampil 1 Kali\)/)).toBeVisible();

        // Staff create dialog open/close
        await page.goto('/staff');
        await page.getByRole('button', { name: 'Tambah Staf' }).click();
        await expect(page.getByLabel('Email')).toBeVisible();
        await page.keyboard.press('Escape');

        const overflow768 = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow768).toBeLessThanOrEqual(1);
        expect(consoleErrors).toEqual([]);
    });
});
