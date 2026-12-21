<?php

namespace Tests\Feature\Web;

use App\Enums\UserRole;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesPlaygroundFixtures;
use Tests\TestCase;

class WebDashboardTest extends TestCase
{
    use CreatesPlaygroundFixtures;
    use RefreshDatabase;

    public function test_owner_web_dashboard_is_monitoring_only_for_transactions(): void
    {
        $owner = $this->createStaff(UserRole::Owner, '123456');
        $cashier = $this->createStaff(UserRole::Cashier);
        $this->createTicket(price: 35000, weekendPrice: 35000);
        Setting::current();

        $this->get('/login')->assertOk();
        $this->get('/dashboard')->assertRedirect('/login');

        // Login as owner
        $this->post('/login', [
            'email' => $owner->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        // Visit all Inertia monitoring & management pages
        $this->get('/dashboard')->assertOk();
        $this->get('/shifts')->assertOk();
        $this->get('/members')->assertOk();
        $this->get('/wallet')->assertOk();
        $this->get('/transactions')->assertOk();
        $this->get('/tickets')->assertOk();
        $this->get('/expenses')->assertOk();
        $this->get('/reports')->assertOk();
        $this->get('/staff')->assertOk();
        $this->get('/devices')->assertOk();
        $this->get('/settings')->assertOk();

        // Transactional mutations are disabled on Web (Flutter POS API only)
        $this->post('/shifts/open', ['opening_cash' => 100000])->assertStatus(404);
        $this->post('/members', [
            'full_name' => 'Web Member',
            'phone_number' => '081277778888',
            'card_uid' => 'AABB1122',
            'idempotency_key' => (string) Str::uuid7(),
        ])->assertStatus(405);
        $this->post('/wallet/topups', [
            'card_uid' => 'AABB1122',
            'amount' => 50000,
            'payment_method' => 'cash',
            'idempotency_key' => (string) Str::uuid7(),
        ])->assertStatus(404);
        $this->post('/wallet/adjustments', [
            'member_id' => (string) Str::uuid7(),
            'signed_amount' => 10000,
            'reason' => 'Test blocked',
            'pin' => '123456',
        ])->assertStatus(404);

        // Read-only ledger integrity verification still works
        $this->post('/wallet/reconcile')->assertRedirect();

        // Owner creates expense via Web
        $this->post('/expenses', [
            'category' => 'operasional',
            'title' => 'Pembelian Kebersihan',
            'amount' => 45000,
            'payment_method' => 'cash',
            'spent_at' => now()->setTimezone('Asia/Jakarta')->toDateString(),
        ])->assertRedirect();

        // Owner settings update still works
        $this->patch('/settings', [
            'playground_name' => 'Playground Test',
            'playground_address' => 'Jakarta',
            'playground_phone' => '0215551234',
            'receipt_footer' => 'Sampai jumpa!',
            'card_issuance_fee' => 0,
            'card_replacement_fee' => 15000,
            'max_wallet_balance' => 1000000,
            'daily_tx_limit_per_card' => 50,
            'daily_spend_limit_per_card' => 2000000,
            'min_app_version' => '1.0.0',
            'allow_manual_noncash_topup' => true,
            'default_printer_mode' => 'bluetooth',
            'receipt_paper_width' => 80,
            'auto_print_receipt' => true,
            'receipt_copies' => 2,
        ])->assertRedirect();

        // Web PDF, Excel, CSV downloads
        $this->get('/reports/export/pdf?period=today')->assertOk();
        $this->get('/reports/export/excel?period=today')->assertOk();
        $this->get('/reports/export/csv?period=today')->assertOk();

        // Cashier forbidden from Owner settings & staff pages
        $this->actingAs($cashier);
        $this->get('/settings')->assertForbidden();
        $this->get('/staff')->assertForbidden();
        $this->get('/reports')->assertForbidden();
        $this->get('/expenses')->assertForbidden();
    }
}
