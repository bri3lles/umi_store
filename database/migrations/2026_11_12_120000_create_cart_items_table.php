<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Keranjang disimpan per akun (bukan localStorage browser).
return new class extends Migration {
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('size', 40)->default('');
            $t->string('color', 80)->default('');
            $t->unsignedInteger('quantity')->default(1);
            $t->boolean('selected')->default(true);
            $t->timestamps();
            $t->unique(['user_id', 'product_id', 'size', 'color']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};
