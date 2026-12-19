<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\CreatesPlaygroundFixtures;
use Tests\TestCase;

class RbacAndReportsTest extends TestCase
{
    use CreatesPlaygroundFixtures;
    use RefreshDatabase;

    public function test_rbac_restrictions_and_accounting_reports_and_pdf_excel_exports(): void
    {
        $owner = $this->createStaff(UserRole::Owner, '123456');
        $cashier = $this->createStaff(UserRole::Cashier);
        $operator = $this->createStaff(UserRole::Operator);
        $paired = $this->createPairedDevice($owner, 'POS-RPT');
        $wahana = $this->createWahana(price: 30000, weekendPrice: 30000);
        $this->ensureSettings(['card_issuance_fee' => 10000]);

        // Operator cannot register member, top up, create wahana, or view reports
        Sanctum::actingAs($operator);
        $this->postJson('/api/v1/wahana', ['code' => 'X', 'name' => 'X', 'price' => 1000])->assertForbidden();
        $this->getJson('/api/v1/reports/overview')->assertForbidden();
        $this->postJson('/api/v1/wallet/topups', ['card_uid' => 'AABBCCDD', 'amount' => 10000, 'payment_method' => 'cash'])->assertForbidden();

        // Cashier opens shift, registers member (card fee 10,000), tops up 100,000
        Sanctum::actingAs($cashier);
        $this->withHeaders($paired['headers'])->postJson('/api/v1/shifts/open', ['opening_cash' => 50000])->assertCreated();

        $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson('/api/v1/members', [
            'full_name' => 'Dewi Lestari',
            'phone_number' => '085611223344',
            'card_uid' => 'DEADBEEF',
            'payment_method' => 'cash',
        ])->assertCreated();

        $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson('/api/v1/wallet/topups', [
            'card_uid' => 'DEADBEEF',
            'amount' => 100000,
            'payment_method' => 'cash',
        ])->assertCreated();

        // Operator plays once (30,000)
        Sanctum::actingAs($operator);
        $playRes = $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson('/api/v1/transactions/play', [
            'card_uid' => 'DEADBEEF',
            'wahana_id' => $wahana->id,
        ])->assertCreated();

        $playTxId = $playRes->json('data.transaction.id');

        // Cashier cannot approve refund
        Sanctum::actingAs($cashier);
        $this->postJson("/api/v1/transactions/{$playTxId}/refund", ['reason' => 'Test', 'pin' => '123456'])->assertForbidden();

        // Owner checks accounting separation in overview report
        Sanctum::actingAs($owner);
        $overview = $this->getJson('/api/v1/reports/overview?period=today')->assertOk();
        $overview->assertJsonPath('data.overview.gross_play_revenue', 30000)
            ->assertJsonPath('data.overview.net_play_revenue', 30000)
            ->assertJsonPath('data.overview.card_fee_revenue', 10000)
            ->assertJsonPath('data.overview.topup_volume', 100000)
            ->assertJsonPath('data.overview.outstanding_wallet_liability', 70000)
            ->assertJsonPath('data.overview.cash_collected', 110000);

        // Export PDF
        $pdfRes = $this->get('/api/v1/reports/export/pdf?period=today');
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        // Export Excel & verify actual readable .xlsx workbook
        $excelRes = $this->get('/api/v1/reports/export/excel?period=today');
        $excelRes->assertOk();
        $xlsxContent = $excelRes->streamedContent();
        $this->assertStringStartsWith('PK', $xlsxContent);

        $tmpFile = tempnam(sys_get_temp_dir(), 'wahana_xlsx_');
        file_put_contents($tmpFile, $xlsxContent);
        $spreadsheet = IOFactory::load($tmpFile);
        unlink($tmpFile);

        $this->assertSame('Ringkasan KPI', $spreadsheet->getSheet(0)->getTitle());
        $this->assertSame(30000, $spreadsheet->getSheet(0)->getCell('B5')->getValue());
        $this->assertSame(10000, $spreadsheet->getSheet(0)->getCell('B8')->getValue());
        $this->assertSame(100000, $spreadsheet->getSheet(0)->getCell('B9')->getValue());
    }
}
