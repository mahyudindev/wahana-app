import { expect, test } from '@playwright/test';
import crypto from 'node:crypto';
import fs from 'node:fs';

function uniqueUid(): string {
    return crypto.randomBytes(4).toString('hex').toUpperCase();
}

test.describe('Owner & Cashier Web Dashboard E2E', () => {
    test('login, responsive navigation, theme toggle, member/wallet/shift workflow, and PDF/Excel downloads', async ({ page, isMobile }) => {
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

        // 2. Zero horizontal overflow, full-width layout, & strict Light Mode enforcement
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow).toBeLessThanOrEqual(1);
        if (!isMobile) {
            await page.setViewportSize({ width: 1920, height: 1080 });
            const rect = await page.locator('#main-content').boundingBox();
            expect(rect).toBeTruthy();
            expect((rect!.x + rect!.width)).toBeGreaterThanOrEqual(1910);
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

        // 4. Settings: configure free/custom card pricing & thermal printer defaults via shadcn Select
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
        const restoredToast = page.locator('[data-sonner-toast]').filter({ hasText: 'Pengaturan Playground dan tarif kartu berhasil disimpan.' }).first();
        await expect(restoredToast).toBeVisible();

        // 5. Open Shift if not open
        await page.goto('/shifts');
        const closeBtn = page.getByRole('button', { name: /Tutup Shift & Hitung Kas/i });
        if ((await closeBtn.count()) === 0) {
            await page.getByLabel('Modal Awal Kasir (IDR)').fill('100000');
            await page.getByRole('button', { name: 'Buka Shift Sekarang' }).click();
            await expect(page.getByText(/Shift .* berhasil dibuka/)).toBeVisible();
        }

        // 6. Register Member (mandatory Name + Phone + NFC UID)
        const uid1 = uniqueUid();
        const uid2 = uniqueUid();
        const memberName = `Anak E2E ${uid1}`;
        await page.goto('/members');
        await page.getByRole('button', { name: 'Daftarkan Member' }).click();
        await page.getByLabel('Nama Lengkap Member').fill(memberName);
        await page.getByLabel('Nomor HP (Wajib)').fill('081299887766');
        await page.getByLabel('UID Kartu NFC (Hex)').fill(uid1);
        await page.getByRole('button', { name: 'Simpan & Aktifkan Kartu' }).click();

        await page.waitForURL('**/members/*');
        const memberUrl = page.url();
        await expect(page.getByRole('heading', { level: 1 })).toContainText(memberName);

        // 7. Top-Up Wallet
        await page.goto('/wallet');
        await page.getByLabel('Atau UID Kartu NFC').fill(uid1);
        await page.getByRole('button', { name: '100.000' }).click();
        await page.getByRole('button', { name: 'Proses Top-Up Saldo' }).click();
        await expect(page.getByText(/Top-up .* berhasil\. Saldo baru: Rp 100\.000/)).toBeVisible();

        // 8. Replace Lost Card on Member Detail preserving Rp 100.000 balance
        await page.goto(memberUrl);
        await page.getByRole('button', { name: 'Ganti Kartu Hilang' }).click();
        await page.getByLabel('UID Kartu Baru (Hex)').fill(uid2);
        await page.getByRole('button', { name: 'Terbitkan Kartu Pengganti' }).click();
        await expect(page.getByText(/Kartu lama diganti ke .* Saldo member tetap utuh: Rp 100\.000/)).toBeVisible();

        // 9. Verify Wahana, Transactions, Staff, Devices pages load with zero overflow
        for (const path of ['/wahana', '/transactions', '/staff', '/devices']) {
            await page.goto(path);
            const pathOverflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
            expect(pathOverflow, `Horizontal overflow on ${path}`).toBeLessThanOrEqual(1);
        }

        // 10. Reports & PDF / Excel / CSV Downloads
        await page.goto('/reports');
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Laporan Keuangan & Analitik');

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

        // 11. Close Shift cleanly
        await page.goto('/shifts');
        await page.getByRole('button', { name: /Tutup Shift & Hitung Kas/i }).click();
        await page.getByRole('button', { name: 'Konfirmasi Tutup Shift' }).click();
        await expect(page.getByText(/Shift .* ditutup\. Selisih kas: Rp 0/)).toBeVisible();

        expect(consoleErrors, 'Browser console errors').toEqual([]);
        expect(pageErrors, 'Uncaught page errors').toEqual([]);
    });
});
