<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesPlaygroundFixtures;
use Tests\TestCase;

class MemberCardAndShiftTest extends TestCase
{
    use CreatesPlaygroundFixtures;
    use RefreshDatabase;

    public function test_mandatory_shift_and_configurable_card_fees_and_lost_replacement(): void
    {
        $owner = $this->createStaff(UserRole::Owner);
        $cashier = $this->createStaff(UserRole::Cashier);
        $paired = $this->createPairedDevice($owner, 'POS-SHF');

        // Case 1: Card issuance is FREE (Rp 0), replacement is Rp 15,000
        $this->ensureSettings([
            'card_issuance_fee' => 0,
            'card_replacement_fee' => 15000,
        ]);

        Sanctum::actingAs($cashier);

        // Top-up without open shift must fail with SHIFT_REQUIRED
        $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson('/api/v1/wallet/topups', [
            'card_uid' => '04A1B2C3',
            'amount' => 50000,
            'payment_method' => 'cash',
        ])->assertStatus(422)->assertJsonPath('error.code', 'SHIFT_REQUIRED');

        // Open shift with Rp 100,000 float
        $openRes = $this->withHeaders($paired['headers'])->postJson('/api/v1/shifts/open', [
            'opening_cash' => 100000,
        ])->assertCreated();

        $shiftId = $openRes->json('data.id');

        // Duplicate open shift fails
        $this->withHeaders($paired['headers'])->postJson('/api/v1/shifts/open', [
            'opening_cash' => 50000,
        ])->assertStatus(409)->assertJsonPath('error.code', 'SHIFT_ALREADY_OPEN');

        // Register member with mandatory name + phone + free card
        $regRes = $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson('/api/v1/members', [
            'full_name' => 'Budi Santoso',
            'phone_number' => '+6281234567890',
            'card_uid' => '04:a1:b2:c3',
        ])->assertCreated();

        $memberId = $regRes->json('data.member.id');
        $oldCardId = $regRes->json('data.card.id');
        $this->assertSame('04A1B2C3', $regRes->json('data.card.uid'));
        $this->assertSame(0, $regRes->json('data.wallet.balance'));
        $this->assertSame(0, $regRes->json('data.card_fee'));

        // Top-up Rp 100,000 cash
        $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson('/api/v1/wallet/topups', [
            'member_id' => $memberId,
            'amount' => 100000,
            'payment_method' => 'cash',
        ])->assertCreated()->assertJsonPath('data.balance_after', 100000);

        // Lost card replacement -> new card assigned to existing member, balance preserved, Rp 15,000 fee charged
        $replaceRes = $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson("/api/v1/cards/{$oldCardId}/replace", [
            'new_uid' => '04 D4 E5 F6',
            'reason' => 'Kartu hilang di area bermain',
            'payment_method' => 'cash',
        ])->assertCreated();

        $this->assertSame(100000, $replaceRes->json('data.wallet.balance'));
        $this->assertSame(15000, $replaceRes->json('data.replacement_fee'));
        $this->assertSame('04D4E5F6', $replaceRes->json('data.new_card.uid'));

        // Old card UID is immediately rejected
        $this->withHeaders($paired['headers'])
            ->postJson('/api/v1/cards/lookup', ['uid' => '04A1B2C3'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'CARD_LOST');

        // New card UID returns existing member and full Rp 100,000 balance
        $this->withHeaders($paired['headers'])
            ->postJson('/api/v1/cards/lookup', ['uid' => '04D4E5F6'])
            ->assertOk()
            ->assertJsonPath('data.member.full_name', 'Budi Santoso')
            ->assertJsonPath('data.wallet.balance', 100000);

        // Close shift: expected = 100,000 float + 100,000 topup + 15,000 card replacement fee = 215,000
        $closeRes = $this->withHeaders($paired['headers'])->postJson('/api/v1/shifts/close', [
            'shift_id' => $shiftId,
            'actual_cash' => 210000,
            'notes' => 'Kurang Rp 5.000 kembalian',
        ])->assertOk();

        $this->assertSame(215000, $closeRes->json('data.expected_cash'));
        $this->assertSame(210000, $closeRes->json('data.actual_cash'));
        $this->assertSame(-5000, $closeRes->json('data.cash_variance'));
    }

    public function test_paid_card_issuance_fee_records_shift_cash_without_crediting_wallet(): void
    {
        $owner = $this->createStaff(UserRole::Owner);
        $cashier = $this->createStaff(UserRole::Cashier);
        $paired = $this->createPairedDevice($owner, 'POS-FEE');
        $this->ensureSettings(['card_issuance_fee' => 20000]);

        Sanctum::actingAs($cashier);

        $this->withHeaders($paired['headers'])->postJson('/api/v1/shifts/open', [
            'opening_cash' => 50000,
        ])->assertCreated();

        $res = $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson('/api/v1/members', [
            'full_name' => 'Siti Aminah',
            'phone_number' => '081398765432',
            'card_uid' => 'AABBCCDD',
            'payment_method' => 'cash',
        ])->assertCreated();

        $this->assertSame(0, $res->json('data.wallet.balance'));
        $this->assertSame(20000, $res->json('data.card_fee'));

        $shiftSummary = $this->withHeaders($paired['headers'])->getJson('/api/v1/shifts/current')->assertOk();
        $this->assertSame(20000, $shiftSummary->json('data.card_fee_cash_total'));
    }
}
