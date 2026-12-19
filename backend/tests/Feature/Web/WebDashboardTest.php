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

    public function test_owner_web_dashboard_full_operational_workflow(): void
    {
        $owner = $this->createStaff(UserRole::Owner, '123456');
        $cashier = $this->createStaff(UserRole::Cashier);
        $this->createWahana(price: 25000, weekendPrice: 25000);
        Setting::current();

        $this->get('/login')->assertOk();

        // Unauthenticated redirect to login
        $this->get('/dashboard')->assertRedirect('/login');

        // Login as owner
        $this->post('/login', [
            'email' => $owner->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        // Visit main Inertia pages
        $this->get('/dashboard')->assertOk();
        $this->get('/shifts')->assertOk();
        $this->get('/members')->assertOk();
        $this->get('/wallet')->assertOk();
        $this->get('/transactions')->assertOk();
        $this->get('/wahana')->assertOk();
        $this->get('/reports')->assertOk();
        $this->get('/staff')->assertOk();
        $this->get('/devices')->assertOk();
        $this->get('/settings')->assertOk();

        // Update settings (free card issuance = 0, replacement = 15000)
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

        // Open shift + register member + topup via Web
        $this->post('/shifts/open', ['opening_cash' => 100000])->assertRedirect();
        $this->post('/members', [
            'full_name' => 'Web Member',
            'phone_number' => '081277778888',
            'card_uid' => 'AABB1122',
            'idempotency_key' => (string) Str::uuid7(),
        ])->assertRedirect();

        $this->post('/wallet/topups', [
            'card_uid' => 'AABB1122',
            'amount' => 50000,
            'payment_method' => 'cash',
            'idempotency_key' => (string) Str::uuid7(),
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
    }
}
