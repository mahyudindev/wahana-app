import { expect, test } from '@playwright/test';
import fs from 'node:fs';

test.describe('Owner Monitoring Web Dashboard E2E', () => {
    test('login, KostPOS navy theme, read-only monitoring pages, settings, and PDF/Excel downloads', async ({ page, isMobile }) => {
        const consoleErrors: string[] = [];
        const pageErrors: string[] = [];
        page.on('console', (msg) => {
            if (msg.type() === 'error') consoleErrors.push(msg.text());
        });
        page.on('pageerror', (err) => pageErrors.push(err.message));

        // 1. Login validation error then valid Owner login
        await page.goto('/login');
        await page.getByLabel('Email Staf').fill('owner@playground.id');
        await page.getByLabel('Kata Sandi').fill('wrong-password');
        await page.getByRole('button', { name: 'Masuk Dashboard' }).click();
        await expect(page.locator('[data-sonner-toast]').filter({ hasText: 'Email atau kata sandi tidak sesuai.' }).first()).toBeVisible();
        await expect(page.getByRole('main').getByText('Email atau kata sandi tidak sesuai.')).toBeVisible();

        await page.getByLabel('Kata Sandi').fill('password123');
        await page.getByRole('button', { name: 'Masuk Dashboard' }).click();
        await page.waitForURL('**/dashboard');
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Ringkasan Operasional');

        // Confirm no transactional CTA or export buttons exist on Owner dashboard
        await expect(page.getByRole('link', { name: /Buka Shift Kasir|Top-Up \/ Kasir|Export PDF|Export Excel/i })).toHaveCount(0);

        // 2. Zero horizontal overflow, full-width layout, Light Mode only, & KostPOS navy sidebar color
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow).toBeLessThanOrEqual(1);
        if (!isMobile) {
            await page.setViewportSize({ width: 1920, height: 1080 });
            const rect = await page.locator('#main-content').boundingBox();
            expect(rect).toBeTruthy();
            expect(rect!.x + rect!.width).toBeGreaterThanOrEqual(1910);
            const sidebarBg = await page.locator('[data-sidebar="sidebar"]').first().evaluate((el) => getComputedStyle(el).backgroundColor);
            expect(sidebarBg).toBe('rgb(18, 65, 124)');
            await page.setViewportSize({ width: 1280, height: 720 });
        }

        await expect(page.locator('html')).not.toHaveClass(/dark/);
        await expect(page.getByRole('button', { name: /Aktifkan mode gelap/i })).toHaveCount(0);
        await page.evaluate(() => localStorage.setItem('playground-theme', 'dark'));
        await page.reload();
        await expect(page.locator('html')).not.toHaveClass(/dark/);

        // 3. Responsive Navigation Check (Mobile Sheet Drawer vs Desktop Sidebar)
        if (isMobile) {
            const menuBtn = page.getByRole('button', { name: 'Buka menu navigasi' });
            await expect(menuBtn).toBeVisible();
            const box = await menuBtn.boundingBox();
            expect(box?.height ?? 0).toBeGreaterThanOrEqual(44);
            await menuBtn.click();
            await expect(page.getByRole('navigation', { name: 'Menu mobile' })).toBeVisible();
            await page.keyboard.press('Escape');
            await expect(page.getByRole('navigation', { name: 'Menu mobile' })).toBeHidden();
        } else {
            const collapseBtn = page.getByRole('button', { name: 'Ciutkan sidebar' });
            await expect(collapseBtn).toHaveAttribute('aria-expanded', 'true');
            await collapseBtn.click();
            await expect(page.getByRole('button', { name: 'Perluas sidebar' })).toHaveAttribute('aria-expanded', 'false');
            await page.getByRole('button', { name: 'Perluas sidebar' }).click();
        }

        // 4. Settings: configure free/custom card pricing & thermal printer defaults
        await page.goto('/settings');
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Pengaturan & Audit Log');
        await page.getByLabel(/Biaya Kartu Baru/i).fill('10000');
        await page.getByLabel(/Biaya Ganti Kartu Hilang/i).fill('15000');

        await page.locator('#set_printer_mode').click();
        await page.getByRole('option', { name: 'Built-in Blueprint mPOS332' }).click();
        await page.locator('#set_paper_width').click();
        await page.getByRole('option', { name: '80 mm (48 Karakter)' }).click();
        await page.locator('#set_copies').click();
        await page.getByRole('option', { name: '2 Lembar' }).click();

        await page.getByRole('button', { name: 'Simpan Pengaturan' }).click();
        const savedToast = page.locator('[data-sonner-toast]').filter({ hasText: 'Pengaturan Playground dan tarif kartu berhasil disimpan.' }).first();
        await expect(savedToast).toBeVisible();
        if (!isMobile) {
            const toastBox = await savedToast.boundingBox();
            expect(toastBox).toBeTruthy();
            expect(toastBox!.x).toBeGreaterThan(700);
            expect(toastBox!.y).toBeLessThan(180);
        }

        await page.reload();
        await expect(page.locator('#set_printer_mode')).toContainText('Built-in Blueprint mPOS332');
        await expect(page.locator('#set_paper_width')).toContainText('80 mm (48 Karakter)');
        await expect(page.locator('#set_copies')).toContainText('2 Lembar');

        // Restore Bluetooth 58mm default
        await page.locator('#set_printer_mode').click();
        await page.getByRole('option', { name: 'Bluetooth Thermal ESC/POS' }).click();
        await page.locator('#set_paper_width').click();
        await page.getByRole('option', { name: '58 mm (32 Karakter)' }).click();
        await page.locator('#set_copies').click();
        await page.getByRole('option', { name: '1 Lembar' }).click();
        await page.getByRole('button', { name: 'Simpan Pengaturan' }).click();
        await expect(page.locator('[data-sonner-toast]').filter({ hasText: 'Pengaturan Playground dan tarif kartu berhasil disimpan.' }).first()).toBeVisible();

        // 5. Verify Shifts, Members, Wallet, Transactions have no transactional buttons and no read-only notice banners
        await page.goto('/shifts');
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Pantau Shift Kasir');
        await expect(page.getByText(/bersifat read-only/i)).toHaveCount(0);
        await expect(page.getByRole('button', { name: /Buka Shift Sekarang|Tutup Shift/i })).toHaveCount(0);

        await page.goto('/members');
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Member & Kartu NFC');
        await expect(page.getByText(/Pendaftaran member baru, blokir kartu/i)).toHaveCount(0);
        await expect(page.getByRole('button', { name: /Daftarkan Member/i })).toHaveCount(0);

        await page.goto('/wallet');
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Pantau Wallet & Ledger');
        await expect(page.getByText(/hanya diproses melalui aplikasi Flutter POS/i)).toHaveCount(0);
        await expect(page.getByRole('button', { name: /Proses Top-Up Saldo|Penyesuaian PIN/i })).toHaveCount(0);

        await page.goto('/transactions');
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Riwayat Transaksi');
        await expect(page.getByText(/Otorisasi refund dan pembatalan/i)).toHaveCount(0);
        await expect(page.getByRole('button', { name: /Refund PIN|^Refund$/i })).toHaveCount(0);

        // 6. Verify remaining management pages load with zero horizontal overflow
        for (const path of ['/tickets', '/expenses', '/staff', '/devices', '/shifts', '/members', '/wallet', '/transactions']) {
            await page.goto(path);
            const pathOverflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
            expect(pathOverflow, `Horizontal overflow on ${path}`).toBeLessThanOrEqual(1);
        }

        // 7. Reports & PDF / Excel Downloads
        await page.goto('/reports?tab=summary');
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Ringkasan Laporan');

        const [pdfDownload] = await Promise.all([
            page.waitForEvent('download'),
            page.getByRole('link', { name: 'Download PDF' }).click(),
        ]);
        const pdfPath = await pdfDownload.path();
        expect(pdfPath).toBeTruthy();
        expect(fs.readFileSync(pdfPath!).subarray(0, 5).toString()).toBe('%PDF-');

        const [excelDownload] = await Promise.all([
            page.waitForEvent('download'),
            page.getByRole('link', { name: 'Download Excel (.xlsx)' }).click(),
        ]);
        const excelPath = await excelDownload.path();
        expect(excelPath).toBeTruthy();
        expect(fs.readFileSync(excelPath!).subarray(0, 2).toString()).toBe('PK');

        expect(consoleErrors, 'Browser console errors').toEqual([]);
        expect(pageErrors, 'Uncaught page errors').toEqual([]);
    });
});
