<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Services\ReconciliationService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesPlaygroundFixtures;
use Tests\TestCase;

class FinancialLedgerAndIdempotencyTest extends TestCase
{
    use CreatesPlaygroundFixtures;
    use RefreshDatabase;

    public function test_topup_idempotency_and_sequential_multi_tap_play_and_refund(): void
    {
        $supervisor = $this->createStaff(UserRole::Supervisor, '654321');
        $cashier = $this->createStaff(UserRole::Cashier);
        $operator = $this->createStaff(UserRole::Operator);
        $paired = $this->createPairedDevice($supervisor, 'POS-PLAY');
        $ticket = $this->createTicket(price: 25000, weekendPrice: 25000);
        $this->ensureSettings(['card_issuance_fee' => 0]);

        Sanctum::actingAs($cashier);
        $this->withHeaders($paired['headers'])->postJson('/api/v1/shifts/open', ['opening_cash' => 0])->assertCreated();

        $memberRes = $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson('/api/v1/members', [
            'full_name' => 'Raka Pratama',
            'phone_number' => '081999888777',
            'card_uid' => '11223344',
        ])->assertCreated();

        $memberId = $memberRes->json('data.member.id');
        $topupKey = (string) Str::uuid7();

        // Top-up Rp 100,000
        $firstTopup = $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => $topupKey,
        ])->postJson('/api/v1/wallet/topups', [
            'card_uid' => '11223344',
            'amount' => 100000,
            'payment_method' => 'cash',
        ])->assertCreated();

        // Exact retry with same key replays without crediting again
        $retryTopup = $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => $topupKey,
        ])->postJson('/api/v1/wallet/topups', [
            'card_uid' => '11223344',
            'amount' => 100000,
            'payment_method' => 'cash',
        ])->assertCreated();

        $this->assertSame($firstTopup->json('data.transaction.transaction_number'), $retryTopup->json('data.transaction.transaction_number'));
        $this->assertSame(100000, $retryTopup->json('data.balance_after'));

        // Reusing key with different amount must fail 409 IDEMPOTENCY_CONFLICT
        $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => $topupKey,
        ])->postJson('/api/v1/wallet/topups', [
            'card_uid' => '11223344',
            'amount' => 50000,
            'payment_method' => 'cash',
        ])->assertStatus(409)->assertJsonPath('error.code', 'IDEMPOTENCY_CONFLICT');

        // Operator taps card TWICE for 2 guests (distinct Idempotency-Keys)
        Sanctum::actingAs($operator);
        $tap1Key = (string) Str::uuid7();
        $tap2Key = (string) Str::uuid7();

        $tap1 = $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => $tap1Key,
        ])->postJson('/api/v1/transactions/entry', [
            'card_uid' => '11223344',
            'ticket_type_id' => $ticket->id,
        ])->assertCreated();

        $this->assertSame(75000, $tap1->json('data.balance_after'));

        // Network recovery check by idempotency key
        $this->withHeaders($paired['headers'])
            ->getJson("/api/v1/transactions/by-idempotency/{$tap1Key}")
            ->assertOk()
            ->assertJsonPath('data.transaction_number', $tap1->json('data.transaction.transaction_number'));

        // Second tap for 2nd guest
        $tap2 = $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => $tap2Key,
        ])->postJson('/api/v1/transactions/entry', [
            'card_uid' => '11223344',
            'ticket_type_id' => $ticket->id,
        ])->assertCreated();

        $this->assertSame(50000, $tap2->json('data.balance_after'));

        // Entry charge with quantity = 3 (needs 75,000, has 50,000) -> 422 INSUFFICIENT_BALANCE
        $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson('/api/v1/transactions/entry', [
            'card_uid' => '11223344',
            'ticket_type_id' => $ticket->id,
            'quantity' => 3,
        ])->assertStatus(422)->assertJsonPath('error.code', 'INSUFFICIENT_BALANCE');

        // Supervisor PIN refund of tap 2
        Sanctum::actingAs($supervisor);
        $tap2TxId = $tap2->json('data.transaction.id');

        $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson("/api/v1/transactions/{$tap2TxId}/refund", [
            'reason' => 'Wahana tutup mendadak',
            'pin' => '654321',
        ])->assertCreated()->assertJsonPath('data.balance_after', 75000);

        // Double refund rejected
        $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson("/api/v1/transactions/{$tap2TxId}/refund", [
            'reason' => 'Coba refund dua kali',
            'pin' => '654321',
        ])->assertStatus(422)->assertJsonPath('error.code', 'ALREADY_REFUNDED');

        // Ledger reconciliation passes 100%
        $reconcile = app(ReconciliationService::class)->run(false);
        $this->assertTrue($reconcile['ok']);

        // PostgreSQL immutability trigger blocks direct UPDATE/DELETE on wallet_ledger
        $ledgerRow = DB::table('wallet_ledger')->where('member_id', $memberId)->first();
        $this->expectException(QueryException::class);
        DB::table('wallet_ledger')->where('id', $ledgerRow->id)->update(['signed_amount' => 999999]);
    }
}
