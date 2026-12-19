<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('default_printer_mode', 24)->default('bluetooth');
            $table->smallInteger('receipt_paper_width')->default(58);
            $table->boolean('auto_print_receipt')->default(true);
            $table->smallInteger('receipt_copies')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'default_printer_mode',
                'receipt_paper_width',
                'auto_print_receipt',
                'receipt_copies',
            ]);
        });
    }
};
