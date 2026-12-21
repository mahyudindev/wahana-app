<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Services\EntryTransactionService;
use App\Services\ReconciliationService;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesPlaygroundFixtures;
use Tests\TestCase;

class ConcurrencyDebitTest extends TestCase
{
    use CreatesPlaygroundFixtures;
    use DatabaseTruncation;

    public function test_concurrent_parallel_debits_never_overdraw_wallet(): void
    {
        $owner = $this->createStaff(UserRole::Owner);
        $cashier = $this->createStaff(UserRole::Cashier);
        $operator = $this->createStaff(UserRole::Operator);
        $paired = $this->createPairedDevice($owner, 'POS-CONC');
        $ticket = $this->createTicket(price: 30000, weekendPrice: 30000);
        $this->ensureSettings(['card_issuance_fee' => 0]);

        Sanctum::actingAs($cashier);
        $this->withHeaders($paired['headers'])->postJson('/api/v1/shifts/open', ['opening_cash' => 0])->assertCreated();

        $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson('/api/v1/members', [
            'full_name' => 'Paralel Tester',
            'phone_number' => '081200001111',
            'card_uid' => 'CAFEBABE',
        ])->assertCreated();

        // Balance = 50,000; Wahana price = 30,000 -> at most 1 of 4 parallel debits may succeed!
        $this->withHeaders([
            ...$paired['headers'],
            'Idempotency-Key' => (string) Str::uuid7(),
        ])->postJson('/api/v1/wallet/topups', [
            'card_uid' => 'CAFEBABE',
            'amount' => 50000,
            'payment_method' => 'cash',
        ])->assertCreated();

        // Spawn 4 concurrent PHP child processes executing EntryTransactionService simultaneously
        $processes = [];
        $pipes = [];
        $script = <<<'PHP'
            require __DIR__ . '/vendor/autoload.php';
            $app = require __DIR__ . '/bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            $operator = App\Models\User::find($argv[1]);
            $device = App\Models\PosDevice::find($argv[2]);
            $ticketId = $argv[3];
            $key = $argv[4];
            try {
                $res = app(App\Services\EntryTransactionService::class)->chargeEntry(
                    $operator, 'CAFEBABE', $ticketId, 1, $device, $key
                );
                echo 'OK:' . $res['body']['data']['balance_after'];
            } catch (App\Exceptions\DomainException $e) {
                echo 'ERR:' . $e->errorCode;
            }
        PHP;

        for ($i = 0; $i < 4; $i++) {
            $cmd = [
                PHP_BINARY,
                '-r',
                $script,
                $operator->id,
                $paired['device']->id,
                $ticket->id,
                (string) Str::uuid7(),
            ];
            $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $procPipes, base_path());
            $processes[] = $proc;
            $pipes[] = $procPipes;
        }

        $results = [];
        foreach ($processes as $idx => $proc) {
            $results[] = trim((string) stream_get_contents($pipes[$idx][1]));
            fclose($pipes[$idx][1]);
            fclose($pipes[$idx][2]);
            proc_close($proc);
        }

        $okCount = count(array_filter($results, fn (string $r) => str_starts_with($r, 'OK:')));
        $errCount = count(array_filter($results, fn (string $r) => $r === 'ERR:INSUFFICIENT_BALANCE'));

        $this->assertSame(1, $okCount, 'Exactly one parallel debit should succeed: '.implode(', ', $results));
        $this->assertSame(3, $errCount, 'Three parallel debits should fail with INSUFFICIENT_BALANCE');

        $finalBalance = DB::table('wallets')->value('balance');
        $this->assertSame(20000, (int) $finalBalance);
        $this->assertTrue(app(ReconciliationService::class)->run(false)['ok']);
    }

    protected function tearDown(): void
    {
        DB::statement('TRUNCATE TABLE refunds, wallet_ledger, transaction_items, transactions, expenses, shifts, member_cards, wallets, members, ticket_types, pos_devices, settings, idempotency_keys, audit_logs, personal_access_tokens, users CASCADE');
        parent::tearDown();
    }
}
