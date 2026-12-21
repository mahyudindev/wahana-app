<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('transaction_number', 48)->unique();
            $table->string('type', 32);
            $table->string('status', 20)->default('completed');
            $table->foreignUuid('member_id')->nullable()->constrained('members')->restrictOnDelete();
            $table->foreignUuid('card_id')->nullable()->constrained('member_cards')->restrictOnDelete();
            $table->foreignUuid('wallet_id')->nullable()->constrained('wallets')->restrictOnDelete();
            $table->foreignUuid('shift_id')->nullable()->constrained('shifts')->restrictOnDelete();
            $table->foreignUuid('pos_device_id')->nullable()->constrained('pos_devices')->restrictOnDelete();
            $table->foreignUuid('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('payment_method', 20);
            $table->bigInteger('total_amount');
            $table->uuid('reference_transaction_id')->nullable();
            $table->uuid('idempotency_key')->nullable();
            $table->text('notes')->nullable();
            $table->timestampTz('transacted_at');
            $table->timestampsTz();

            $table->index(['transacted_at']);
            $table->index(['type', 'status', 'transacted_at']);
            $table->index(['member_id', 'transacted_at']);
            $table->index(['shift_id', 'type']);
            $table->index(['actor_user_id', 'transacted_at']);
            $table->index(['idempotency_key']);
        });

        DB::statement('ALTER TABLE transactions ADD CONSTRAINT chk_transactions_amount_nonneg CHECK (total_amount >= 0)');

        Schema::create('transaction_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('transaction_id')->constrained('transactions')->restrictOnDelete();
            $table->foreignUuid('ticket_type_id')->nullable()->constrained('ticket_types')->restrictOnDelete();
            $table->string('item_name');
            $table->bigInteger('unit_price');
            $table->integer('quantity')->default(1);
            $table->integer('guests_per_unit')->default(1);
            $table->integer('guest_count')->default(1);
            $table->bigInteger('subtotal');
            $table->timestampsTz();

            $table->index(['ticket_type_id', 'created_at']);
        });

        DB::statement('ALTER TABLE transaction_items ADD CONSTRAINT chk_tx_items_math CHECK (unit_price >= 0 AND quantity > 0 AND guests_per_unit > 0 AND guest_count = quantity * guests_per_unit AND subtotal = unit_price * quantity)');

        Schema::create('wallet_ledger', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->foreignUuid('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignUuid('transaction_id')->constrained('transactions')->restrictOnDelete();
            $table->foreignUuid('shift_id')->nullable()->constrained('shifts')->restrictOnDelete();
            $table->foreignUuid('pos_device_id')->nullable()->constrained('pos_devices')->restrictOnDelete();
            $table->foreignUuid('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('entry_type', 32);
            $table->bigInteger('signed_amount');
            $table->bigInteger('balance_before');
            $table->bigInteger('balance_after');
            $table->bigInteger('sequence_no');
            $table->text('notes')->nullable();
            $table->timestampTz('created_at');

            $table->unique(['wallet_id', 'sequence_no'], 'uq_ledger_wallet_seq');
            $table->index(['wallet_id', 'created_at']);
            $table->index(['member_id', 'created_at']);
            $table->index(['transaction_id']);
        });

        DB::statement('ALTER TABLE wallet_ledger ADD CONSTRAINT chk_ledger_nonzero CHECK (signed_amount <> 0)');
        DB::statement('ALTER TABLE wallet_ledger ADD CONSTRAINT chk_ledger_balance_non_negative CHECK (balance_before >= 0 AND balance_after >= 0)');
        DB::statement('ALTER TABLE wallet_ledger ADD CONSTRAINT chk_ledger_math CHECK (balance_after = balance_before + signed_amount)');

        Schema::create('refunds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('original_transaction_id')->unique()->constrained('transactions')->restrictOnDelete();
            $table->foreignUuid('compensating_transaction_id')->unique()->constrained('transactions')->restrictOnDelete();
            $table->string('refund_type', 20);
            $table->bigInteger('amount');
            $table->text('reason');
            $table->foreignUuid('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('approved_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
        });

        DB::statement('ALTER TABLE refunds ADD CONSTRAINT chk_refunds_amount_pos CHECK (amount > 0)');

        Schema::create('expenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('expense_number', 48)->unique();
            $table->string('category', 40);
            $table->string('title');
            $table->bigInteger('amount');
            $table->string('payment_method', 20)->default('cash');
            $table->timestampTz('spent_at');
            $table->text('notes')->nullable();
            $table->foreignUuid('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index(['spent_at']);
            $table->index(['category', 'spent_at']);
            $table->index(['actor_user_id', 'spent_at']);
        });

        DB::statement('ALTER TABLE expenses ADD CONSTRAINT chk_expenses_amount_pos CHECK (amount > 0)');

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('scope_key', 120);
            $table->uuid('idempotency_key');
            $table->char('request_hash', 64);
            $table->string('status', 20)->default('completed');
            $table->smallInteger('response_status');
            $table->jsonb('response_body');
            $table->uuid('resource_id')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('expires_at')->index();

            $table->unique(['scope_key', 'idempotency_key'], 'uq_idempotency_scope_key');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('pos_device_id')->nullable()->constrained('pos_devices')->nullOnDelete();
            $table->string('action', 80);
            $table->string('entity_type', 80);
            $table->string('entity_id', 80)->nullable();
            $table->jsonb('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestampTz('created_at');

            $table->index(['action', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
            $table->index(['created_at']);
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION prevent_financial_mutation()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION '% is immutable and append-only; use compensating entries instead.', TG_TABLE_NAME;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER trg_wallet_ledger_immutable
                BEFORE UPDATE OR DELETE ON wallet_ledger
                FOR EACH ROW EXECUTE FUNCTION prevent_financial_mutation();

            CREATE TRIGGER trg_transactions_immutable
                BEFORE UPDATE OR DELETE ON transactions
                FOR EACH ROW EXECUTE FUNCTION prevent_financial_mutation();

            CREATE TRIGGER trg_transaction_items_immutable
                BEFORE UPDATE OR DELETE ON transaction_items
                FOR EACH ROW EXECUTE FUNCTION prevent_financial_mutation();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS trg_transaction_items_immutable ON transaction_items;
            DROP TRIGGER IF EXISTS trg_transactions_immutable ON transactions;
            DROP TRIGGER IF EXISTS trg_wallet_ledger_immutable ON wallet_ledger;
            DROP FUNCTION IF EXISTS prevent_financial_mutation();
        SQL);

        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('wallet_ledger');
        Schema::dropIfExists('transaction_items');
        Schema::dropIfExists('transactions');
    }
};
