<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wahana_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->integer('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('wahana', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('category_id')->nullable()->constrained('wahana_categories')->nullOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->bigInteger('price');
            $table->bigInteger('weekend_price')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->string('status', 20)->default('active');
            $table->integer('display_order')->default(0);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['status', 'display_order']);
        });

        DB::statement('ALTER TABLE wahana ADD CONSTRAINT chk_wahana_price_nonneg CHECK (price >= 0 AND (weekend_price IS NULL OR weekend_price >= 0))');

        Schema::create('shifts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('shift_number', 40)->unique();
            $table->foreignUuid('cashier_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('pos_device_id')->nullable()->constrained('pos_devices')->restrictOnDelete();
            $table->string('status', 20)->default('open');
            $table->bigInteger('opening_cash')->default(0);
            $table->bigInteger('expected_cash')->nullable();
            $table->bigInteger('actual_cash')->nullable();
            $table->bigInteger('cash_variance')->nullable();
            $table->bigInteger('cash_topup_total')->default(0);
            $table->bigInteger('noncash_topup_total')->default(0);
            $table->bigInteger('card_fee_cash_total')->default(0);
            $table->bigInteger('card_fee_noncash_total')->default(0);
            $table->timestampTz('opened_at');
            $table->timestampTz('closed_at')->nullable();
            $table->foreignUuid('closed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->index(['cashier_user_id', 'opened_at']);
            $table->index(['status', 'opened_at']);
        });

        DB::statement('ALTER TABLE shifts ADD CONSTRAINT chk_shifts_opening_cash_nonneg CHECK (opening_cash >= 0)');
        DB::statement("CREATE UNIQUE INDEX uq_shifts_open_cashier ON shifts (cashier_user_id) WHERE status = 'open'");
        DB::statement("CREATE UNIQUE INDEX uq_shifts_open_device ON shifts (pos_device_id) WHERE status = 'open' AND pos_device_id IS NOT NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('wahana');
        Schema::dropIfExists('wahana_categories');
    }
};
