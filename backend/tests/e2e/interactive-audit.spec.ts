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

        // Dashboard period pills & shadcn Calendar DatePicker
        await page.getByRole('button', { name: 'Kustom' }).click();
        await page.locator('#dash-from').click();
        await expect(page.locator('[data-slot="popover-content"]')).toBeVisible();
        await page.locator('[data-slot="popover-content"] [data-bits-day]:not([data-outside-month])').first().click();
        await expect(page.locator('[data-slot="popover-content"]')).toBeHidden();
        await page.getByRole('button', { name: 'Bulan Ini' }).click();

        // Tickets create & cancel modal
        await page.goto('/tickets');
        await page.getByRole('button', { name: 'Tambah Paket / Tiket' }).click();
        await expect(page.getByLabel('Kode Tiket')).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(page.getByLabel('Kode Tiket')).toBeHidden();

        const ticketCode = `TKT-PW-${Date.now().toString().slice(-4)}`;
        await page.getByRole('button', { name: 'Tambah Paket / Tiket' }).click();
        await page.getByLabel('Kode Tiket').fill(ticketCode);
        await page.getByLabel('Nama Paket / Tiket').fill('Paket Playwright');
        await page.getByLabel('Tarif Weekday (IDR)').fill('28000');
        await page.getByRole('button', { name: 'Simpan Paket / Tiket' }).click();
        await expect(page.getByText(/Paket \/ tiket Paket Playwright berhasil ditambahkan/)).toBeVisible();

        // Expenses create modal
        await page.goto('/expenses');
        await page.getByRole('button', { name: 'Catat Pengeluaran' }).click();
        await page.getByLabel('Judul Pengeluaran').fill('Beli Sabun Uji');
        await page.getByLabel('Nominal (IDR)').fill('25000');
        await page.getByRole('button', { name: 'Simpan' }).click();
        await expect(page.getByText(/Pengeluaran Beli Sabun Uji berhasil dicatat/)).toBeVisible();

        // Reports sidebar submenu navigation
        await page.goto('/reports?tab=summary');
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Ringkasan Laporan');
        await page.goto('/reports?tab=transactions');
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Laporan Transaksi');
        await page.goto('/reports?tab=expenses');
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Laporan Pengeluaran');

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
