import { expect, test } from '@playwright/test';
import crypto from 'node:crypto';

function randomHexUid(): string {
    return crypto.randomBytes(4).toString('hex').toUpperCase();
}

test.describe('REST API v1 End-to-End Flow', () => {
    test('device pairing, login, shift, member registration, idempotent topup, multi-tap play, lost card replace, refund, exports', async ({ request }) => {
        const health = await request.get('/api/v1/health');
        expect(health.status()).toBe(200);
        const healthBody = await health.json();
        expect(healthBody.status).toBe('ok');
        expect(healthBody.database).toBe('connected');

        // Login as seeded owner to register a fresh POS device for this test run
        const ownerLogin = await request.post('/api/v1/auth/login', {
            data: { email: 'owner@playground.id', password: 'password123' },
        });
        expect(ownerLogin.status()).toBe(200);
        const ownerToken = (await ownerLogin.json()).data.token as string;
        const ownerAuth = { Authorization: `Bearer ${ownerToken}` };

        const deviceCode = `POS-E2E-${Date.now().toString().slice(-5)}`;
        const regDev = await request.post('/api/v1/devices/register', {
            headers: ownerAuth,
            data: { device_code: deviceCode, name: 'Playwright POS Terminal' },
        });
        expect(regDev.status()).toBe(201);
        const pairingCode = (await regDev.json()).data.pairing_code as string;

        const pairRes = await request.post('/api/v1/devices/pair', {
            data: { device_code: deviceCode, pairing_code: pairingCode, app_version: '1.0.0' },
        });
        expect(pairRes.status()).toBe(200);
        const pairData = (await pairRes.json()).data;
        const deviceHeaders = {
            'X-Device-Id': pairData.device_id as string,
            'X-Device-Token': pairData.device_token as string,
            'X-App-Version': '1.0.0',
        };

        // Ensure cashier has no dangling open shift, or login as cashier + open shift
        const cashierLogin = await request.post('/api/v1/auth/login', {
            headers: deviceHeaders,
            data: { email: 'kasir@playground.id', password: 'password123' },
        });
        expect(cashierLogin.status()).toBe(200);
        const cashierToken = (await cashierLogin.json()).data.token as string;
        const cashierHeaders = { ...deviceHeaders, Authorization: `Bearer ${cashierToken}` };

        const currentShift = await request.get('/api/v1/shifts/current', { headers: cashierHeaders });
        expect(currentShift.status()).toBe(200);
        let shiftId = (await currentShift.json()).data?.id as string | undefined;

        if (!shiftId) {
            const openShift = await request.post('/api/v1/shifts/open', {
                headers: cashierHeaders,
                data: { opening_cash: 100000, notes: 'E2E API shift' },
            });
            expect(openShift.status()).toBe(201);
            shiftId = (await openShift.json()).data.id as string;
        }

        // Register member with mandatory name + phone + unique card UID
        const uid1 = randomHexUid();
        const uid2 = randomHexUid();
        const regMember = await request.post('/api/v1/members', {
            headers: { ...cashierHeaders, 'Idempotency-Key': crypto.randomUUID() },
            data: {
                full_name: 'Playwright Member',
                phone_number: '081234567801',
                card_uid: uid1,
                payment_method: 'cash',
            },
        });
        expect(regMember.status()).toBe(201);
        const regJson = await regMember.json();
        const memberId = regJson.data.member.id as string;
        const oldCardId = regJson.data.card.id as string;

        // Idempotent top-up Rp 100,000 + retry check
        const topupKey = crypto.randomUUID();
        const topup1 = await request.post('/api/v1/wallet/topups', {
            headers: { ...cashierHeaders, 'Idempotency-Key': topupKey },
            data: { card_uid: uid1, amount: 100000, payment_method: 'cash' },
        });
        expect(topup1.status()).toBe(201);
        const topup1Body = await topup1.json();

        const topupRetry = await request.post('/api/v1/wallet/topups', {
            headers: { ...cashierHeaders, 'Idempotency-Key': topupKey },
            data: { card_uid: uid1, amount: 100000, payment_method: 'cash' },
        });
        expect(topupRetry.status()).toBe(201);
        expect((await topupRetry.json()).data.transaction.transaction_number).toBe(topup1Body.data.transaction.transaction_number);
        expect((await topupRetry.json()).data.balance_after).toBe(100000);

        // Fetch ticket packages list and login as operator for 2 consecutive taps (2 guests)
        const ticketsRes = await request.get('/api/v1/tickets?active_only=1', { headers: cashierHeaders });
        expect(ticketsRes.status()).toBe(200);
        const ticket = (await ticketsRes.json()).data[0];

        const opLogin = await request.post('/api/v1/auth/login', {
            headers: deviceHeaders,
            data: { email: 'operator@playground.id', password: 'password123' },
        });
        expect(opLogin.status()).toBe(200);
        const opToken = (await opLogin.json()).data.token as string;
        const opHeaders = { ...deviceHeaders, Authorization: `Bearer ${opToken}` };

        const tap1 = await request.post('/api/v1/transactions/entry', {
            headers: { ...opHeaders, 'Idempotency-Key': crypto.randomUUID() },
            data: { card_uid: uid1, ticket_type_id: ticket.id },
        });
        expect(tap1.status()).toBe(201);
        const balAfterTap1 = (await tap1.json()).data.balance_after as number;
        expect(balAfterTap1).toBe(100000 - ticket.effective_price);

        const tap2 = await request.post('/api/v1/transactions/entry', {
            headers: { ...opHeaders, 'Idempotency-Key': crypto.randomUUID() },
            data: { card_uid: uid1, ticket_type_id: ticket.id },
        });
        expect(tap2.status()).toBe(201);
        const tap2Body = await tap2.json();
        expect(tap2Body.data.balance_after).toBe(100000 - ticket.effective_price * 2);

        // Replace lost card -> balance preserved, old UID blocked
        const replaceRes = await request.post(`/api/v1/cards/${oldCardId}/replace`, {
            headers: { ...cashierHeaders, 'Idempotency-Key': crypto.randomUUID() },
            data: { new_uid: uid2, reason: 'E2E lost card test', payment_method: 'cash' },
        });
        expect(replaceRes.status()).toBe(201);
        expect((await replaceRes.json()).data.wallet.balance).toBe(100000 - ticket.effective_price * 2);

        const oldLookup = await request.post('/api/v1/cards/lookup', {
            headers: opHeaders,
            data: { uid: uid1 },
        });
        expect(oldLookup.status()).toBe(422);
        expect((await oldLookup.json()).error.code).toBe('CARD_LOST');

        const newLookup = await request.post('/api/v1/cards/lookup', {
            headers: opHeaders,
            data: { uid: uid2 },
        });
        expect(newLookup.status()).toBe(200);
        expect((await newLookup.json()).data.member.id).toBe(memberId);

        // Owner PIN refund on tap 2
        const refundRes = await request.post(`/api/v1/transactions/${tap2Body.data.transaction.id}/refund`, {
            headers: { ...ownerAuth, 'Idempotency-Key': crypto.randomUUID() },
            data: { reason: 'E2E refund test', pin: '123456' },
        });
        expect(refundRes.status()).toBe(201);
        expect((await refundRes.json()).data.balance_after).toBe(balAfterTap1);

        // Reports + PDF + Excel via API
        const rptOverview = await request.get('/api/v1/reports/overview?period=today', { headers: ownerAuth });
        expect(rptOverview.status()).toBe(200);

        const pdfRes = await request.get('/api/v1/reports/export/pdf?period=today', { headers: ownerAuth });
        expect(pdfRes.status()).toBe(200);
        expect((await pdfRes.body()).subarray(0, 5).toString()).toBe('%PDF-');

        const excelRes = await request.get('/api/v1/reports/export/excel?period=today', { headers: ownerAuth });
        expect(excelRes.status()).toBe(200);
        expect((await excelRes.body()).subarray(0, 2).toString()).toBe('PK');

        // Close cashier shift & revoke device
        const summaryRes = await request.get(`/api/v1/shifts/${shiftId}/summary`, { headers: cashierHeaders });
        const expectedCash = (await summaryRes.json()).data.computed_expected_cash as number;

        const closeShift = await request.post('/api/v1/shifts/close', {
            headers: cashierHeaders,
            data: { shift_id: shiftId, actual_cash: expectedCash, notes: 'Closed by E2E' },
        });
        expect(closeShift.status()).toBe(200);
        expect((await closeShift.json()).data.cash_variance).toBe(0);

        const revokeRes = await request.post(`/api/v1/devices/${pairData.device_id}/revoke`, { headers: ownerAuth });
        expect(revokeRes.status()).toBe(200);
    });
});
