<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Alamat pengiriman milik akun. Kolom `address` sudah ada (nullable);
     * di sini ditambah nama penerima, telepon penerima, dan catatan kurir.
     * Semuanya nullable karena form daftar tidak meminta alamat.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('address_recipient')->nullable()->after('address');
            $table->string('address_phone', 30)->nullable()->after('address_recipient');
            $table->string('address_note')->nullable()->after('address_phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['address_recipient', 'address_phone', 'address_note']);
        });
    }
};
