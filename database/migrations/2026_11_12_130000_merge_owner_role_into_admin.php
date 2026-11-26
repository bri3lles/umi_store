<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Role tinggal "admin" dan "customer" (pembeli): akun owner lama menjadi admin.
return new class extends Migration {
    public function up(): void
    {
        DB::table('users')->where('role', 'owner')->update(['role' => 'admin']);
    }

    public function down(): void
    {
        // Tidak bisa dipulihkan: akun owner lama sudah tidak dibedakan dari admin.
    }
};
