<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('destination_id')->nullable()->after('address_note');
            $table->string('destination_label')->nullable()->after('destination_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_etd')->nullable();
            $table->string('snap_token')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['destination_id', 'destination_label']));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['shipping_etd', 'snap_token']));
    }
};
