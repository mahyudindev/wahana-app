<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('playground_name')->default('Playground Arena');
            $table->text('playground_address')->nullable();
            $table->string('playground_phone', 32)->nullable();
            $table->text('receipt_footer')->default('Terima kasih telah bermain bersama kami!');
            $table->bigInteger('card_issuance_fee')->default(0);
            $table->bigInteger('card_replacement_fee')->default(15000);
            $table->bigInteger('max_wallet_balance')->default(1000000);
            $table->integer('daily_tx_limit_per_card')->default(50);
            $table->bigInteger('daily_spend_limit_per_card')->default(2000000);
            $table->string('min_app_version', 32)->default('1.0.0');
            $table->boolean('allow_manual_noncash_topup')->default(true);
            $table->string('default_printer_mode', 24)->default('bluetooth');
            $table->smallInteger('receipt_paper_width')->default(58);
            $table->boolean('auto_print_receipt')->default(true);
            $table->smallInteger('receipt_copies')->default(1);
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE settings ADD CONSTRAINT chk_settings_fees_nonneg CHECK (card_issuance_fee >= 0 AND card_replacement_fee >= 0 AND max_wallet_balance > 0 AND daily_tx_limit_per_card > 0 AND daily_spend_limit_per_card > 0)');

        Schema::create('pos_devices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('device_code', 40)->unique();
            $table->string('name');
            $table->string('model', 80)->default('Blueprint mPOS332');
            $table->string('branch_location')->nullable();
            $table->string('pairing_code_hash')->nullable();
            $table->string('device_token_hash', 64)->nullable()->unique();
            $table->string('status', 20)->default('pending')->index();
            $table->string('app_version', 32)->nullable();
            $table->timestampTz('last_seen_at')->nullable();
            $table->timestampTz('paired_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_devices');
        Schema::dropIfExists('settings');
    }
};
