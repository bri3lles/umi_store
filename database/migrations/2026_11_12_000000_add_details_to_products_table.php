<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Konten halaman detail produk: lead (paragraf pembuka), specs, advantages, care,
    // size_chart, dan sold (jumlah terjual). Disimpan satu kolom JSON supaya tidak
    // menambah banyak kolom di tabel products.
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'details')) {
                $table->json('details')->nullable()->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('details');
        });
    }
};
