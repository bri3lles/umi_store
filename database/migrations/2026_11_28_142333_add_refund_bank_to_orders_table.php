<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::table('orders', function (Blueprint $table) {
        $table->string('refund_bank_name', 60)->nullable();
        $table->string('refund_bank_account', 20)->nullable();
        $table->string('refund_bank_holder', 60)->nullable();
    });
}

public function down(): void
{
    Schema::table('orders', function (Blueprint $table) {
        $table->dropColumn(['refund_bank_name', 'refund_bank_account', 'refund_bank_holder']);
    });
}
};
