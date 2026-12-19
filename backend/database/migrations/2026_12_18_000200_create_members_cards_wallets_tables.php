<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('member_code', 40)->unique();
            $table->string('full_name');
            $table->string('phone_number', 32)->index();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestampTz('anonymized_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['status', 'created_at']);
            $table->index('full_name');
        });

        Schema::create('member_cards', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('uid', 64)->unique();
            $table->foreignUuid('member_id')->constrained('members')->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestampTz('issued_at');
            $table->timestampTz('blocked_at')->nullable();
            $table->string('blocked_reason')->nullable();
            $table->uuid('replaced_by_card_id')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['member_id', 'status']);
        });

        Schema::create('wallets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('member_id')->unique()->constrained('members')->restrictOnDelete();
            $table->char('currency', 3)->default('IDR');
            $table->bigInteger('balance')->default(0);
            $table->bigInteger('last_sequence_no')->default(0);
            $table->string('status', 20)->default('active');
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE wallets ADD CONSTRAINT chk_wallets_balance_non_negative CHECK (balance >= 0)");
        DB::statement("ALTER TABLE wallets ADD CONSTRAINT chk_wallets_seq_non_negative CHECK (last_sequence_no >= 0)");
        DB::statement("ALTER TABLE wallets ADD CONSTRAINT chk_wallets_currency_idr CHECK (currency = 'IDR')");
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('member_cards');
        Schema::dropIfExists('members');
    }
};
