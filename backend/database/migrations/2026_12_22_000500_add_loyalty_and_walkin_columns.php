<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->unsignedInteger('loyalty_stamp_count')->default(0)->after('notes');
            $table->unsignedInteger('loyalty_free_tickets')->default(0)->after('loyalty_stamp_count');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->boolean('is_loyalty_free')->default(false)->after('total_amount');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('is_loyalty_free');
        });

        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['loyalty_stamp_count', 'loyalty_free_tickets']);
        });
    }
};
