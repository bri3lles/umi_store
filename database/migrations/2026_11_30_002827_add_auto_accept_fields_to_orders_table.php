<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Tujuan (id RajaOngkir/Komerce) disimpan di pesanan supaya resi bisa dibuat meski pembeli kemudian mengganti alamat.
            $table->unsignedBigInteger('destination_id')->nullable()->after('area');
            // Nomor order di Komerce Delivery API; mencegah order ganda bila permintaan jemput diulang.
            $table->string('komerce_order_no', 60)->nullable()->after('tracking_number');
        });

        // Pesanan lama yang sudah dibayar dan masih "menunggu konfirmasi" ikut diterima otomatis.
        $stuck = DB::table('orders')->where('status', 'new')->where('payment_status', 'paid');
        (clone $stuck)->whereNull('confirmed_at')->update(['confirmed_at' => now()]);
        $stuck->update(['status' => 'to_pack']);
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['destination_id', 'komerce_order_no']));
    }
};