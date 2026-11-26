<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('returns', function (Blueprint $table) {
            $table->json('photos')->nullable();
            $table->string('return_method')->nullable();      // pickup | dropoff
            $table->string('bank_name')->nullable();
            $table->string('bank_account')->nullable();
            $table->string('bank_holder')->nullable();
            $table->string('offer_response')->nullable();     // accepted | declined (jawaban pembeli atas penawaran toko)
            $table->timestamp('offer_responded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('returns', function (Blueprint $table) {
            $table->dropColumn(['photos', 'return_method', 'bank_name', 'bank_account', 'bank_holder', 'offer_response', 'offer_responded_at']);
        });
    }
};
