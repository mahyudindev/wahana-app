<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesPlaygroundFixtures;
use Tests\TestCase;

class AllEndpointsCoverageTest extends TestCase
{
    use CreatesPlaygroundFixtures;
    use RefreshDatabase;

    public function test_remaining_api_endpoints_and_reversal_and_adjustments(): void
    {
        $owner = $this->createStaff(UserRole::Owner, '123456');
        $cashier = $this->createStaff(UserRole::Cashier);
        $operator = $this->createStaff(UserRole::Operator);
        $paired = $this->createPairedDevice($owner, 'POS-ALL');
        $this->ensureSettings(['card_issuance_fee' => 0]);

        // Owner manages wahana & devices
        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/devices')->assertOk();
        $wahanaRes = $this->postJson('/api/v1/wahana', [
            'code' => 'WHN-ALL-1',
            'name' => 'Bom-Bom Car',
            'price' => 20000,
            'weekend_price' => 20000,
            'status' => 'active',
        ])->assertCreated();
        $wahanaId = $wahanaRes->json('data.id');

        $this->patchJson("/api/v1/wahana/{$wahanaId}", [
            'price' => 22000,
            'weekend_price' => 22000,
        ])->assertOk()->assertJsonPath('data.price', 22000);

        // Cashier opens shift, registers member, edits, suspends/unsuspends, blocks secondary card
        Sanctum::actingAs($cashier);
        $this->withHeaders($paired['headers'])->postJson('/api/v1/devices/heartbeat', ['app_version' => '1.0.0'])->assertOk();
        $this->withHeaders($paired['headers'])->postJson('/api/v1/shifts/open', ['opening_cash' => 50000])->assertCreated();

        $reg = $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson('/api/v1/members', [
            'full_name' => 'Andi Wijaya',
            'phone_number' => '081311112222',
            'card_uid' => '01020304',
        ])->assertCreated();

        $memberId = $reg->json('data.member.id');

        $this->getJson('/api/v1/members?search=Andi')->assertOk()->assertJsonPath('total', 1);
        $this->getJson("/api/v1/members/{$memberId}")->assertOk()->assertJsonPath('data.full_name', 'Andi Wijaya');
        $this->patchJson("/api/v1/members/{$memberId}", ['full_name' => 'Andi Wijaya Putra'])->assertOk();

        // Issue a secondary card then block it
        $secCard = $this->postJson("/api/v1/members/{$memberId}/cards", ['uid' => '05060708'])->assertCreated();
        $secCardId = $secCard->json('data.id');
        $this->getJson("/api/v1/members/{$memberId}/cards")->assertOk();
        $this->postJson("/api/v1/cards/{$secCardId}/block", ['reason' => 'Kartu cadangan dinonaktifkan'])->assertOk();

        // Suspend and re-activate member (requires supervisor/owner/admin)
        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/members/{$memberId}/suspend", ['status' => 'suspended', 'reason' => 'Cek'])
            ->assertOk()
            ->assertJsonPath('data.status', 'suspended');
        $this->postJson("/api/v1/members/{$memberId}/suspend", ['status' => 'active'])
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        // Wallet adjustment (+50,000) via Supervisor/Owner PIN
        $this->withHeaders(['Idempotency-Key' => (string) Str::uuid7()])
            ->postJson('/api/v1/wallet/adjustments', [
                'member_id' => $memberId,
                'signed_amount' => 50000,
                'reason' => 'Saldo kompensasi promo pembukaan',
                'pin' => '123456',
            ])->assertCreated()->assertJsonPath('data.balance_after', 50000);

        $this->getJson("/api/v1/members/{$memberId}/wallet")->assertOk()->assertJsonPath('data.balance', 50000);
        $this->getJson("/api/v1/members/{$memberId}/wallet/ledger")->assertOk()->assertJsonPath('total', 1);

        // Operator charges play, then Owner reverses it
        Sanctum::actingAs($operator);
        $play = $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson('/api/v1/transactions/play', [
            'card_uid' => '01020304',
            'wahana_id' => $wahanaId,
        ])->assertCreated();

        $playId = $play->json('data.transaction.id');
        $this->getJson("/api/v1/transactions/{$playId}")->assertOk();

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/transactions')->assertOk();
        $this->withHeaders(['Idempotency-Key' => (string) Str::uuid7()])
            ->postJson("/api/v1/transactions/{$playId}/reverse", [
                'reason' => 'Salah input operator',
                'pin' => '123456',
            ])->assertCreated()->assertJsonPath('data.balance_after', 50000);

        // All remaining report endpoints
        $this->getJson('/api/v1/reports/revenue?period=today')->assertOk();
        $this->getJson('/api/v1/reports/topups?period=today')->assertOk();
        $this->getJson('/api/v1/reports/wahana?period=today')->assertOk();
        $this->getJson('/api/v1/reports/cashiers?period=today')->assertOk();

        // Auth me & logout
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.user.email', $owner->email);
        $this->postJson('/api/v1/auth/logout')->assertOk();
    }
}
