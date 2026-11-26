<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data profil yang bisa diubah di halaman Pengaturan.
     * Semua nullable karena form daftar hanya meminta nama, telepon, email, dan kata sandi.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->date('tanggal_lahir')->nullable()->after('name');
            $table->string('jenis_kelamin', 20)->nullable()->after('tanggal_lahir');
            $table->string('foto_profil')->nullable()->after('jenis_kelamin');
        });

        // Nama penerima kini selalu nama lengkap akun (kolom lama dari migrasi alamat tidak dipakai lagi).
        if (Schema::hasColumn('users', 'address_recipient')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('address_recipient');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['tanggal_lahir', 'jenis_kelamin', 'foto_profil']);
        });

        if (! Schema::hasColumn('users', 'address_recipient')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('address_recipient')->nullable()->after('address');
            });
        }
    }
};
