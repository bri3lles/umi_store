<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom/tabel tambahan yang dibutuhkan panel admin agar tidak lagi memakai data dummy:
 * pengiriman & status pesanan, balasan ulasan, alur retur, riwayat stok, dan pengaturan toko.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->string('receiver_name')->nullable();
            $t->string('area')->nullable();            // kecamatan / kota tujuan
            $t->string('payment_method')->nullable();  // payment_type dari Midtrans
            $t->string('courier')->nullable();         // jnt | sicepat | gosend
            $t->string('tracking_number')->nullable(); // nomor resi
            $t->string('reject_reason')->nullable();
            $t->string('reject_note')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('ready_at')->nullable();
            $t->timestamp('shipped_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->integer('delta');                      // selisih (+/-)
            $t->unsignedInteger('stock_after');
            $t->string('reason');
            $t->string('reference')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::table('reviews', function (Blueprint $t) {
            $t->text('admin_reply')->nullable();
            $t->timestamp('replied_at')->nullable();
            $t->boolean('reported')->default(false);
            $t->json('photos')->nullable();
        });

        Schema::table('returns', function (Blueprint $t) {
            $t->string('size')->nullable();
            $t->string('color')->nullable();
            $t->unsignedInteger('quantity')->default(1);
            $t->string('resolution')->nullable();      // refund | exchange
            $t->string('cost_bearer')->nullable();     // shop | buyer
            $t->string('exchange_to')->nullable();
            $t->string('courier_back')->nullable();
            $t->string('tracking_back')->nullable();
            $t->string('reject_reason')->nullable();
            $t->string('admin_note')->nullable();
            $t->string('qc_result')->nullable();       // ok | minor | bad
            $t->string('reference')->nullable();
            $t->string('offer_type')->nullable();      // discount | voucher
            $t->unsignedInteger('offer_value')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('arrived_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('rejected_at')->nullable();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');

        Schema::table('returns', function (Blueprint $t) {
            $t->dropColumn([
                'size', 'color', 'quantity', 'resolution', 'cost_bearer', 'exchange_to', 'courier_back',
                'tracking_back', 'reject_reason', 'admin_note', 'qc_result', 'reference', 'offer_type',
                'offer_value', 'approved_at', 'arrived_at', 'completed_at', 'rejected_at',
            ]);
        });

        Schema::table('reviews', function (Blueprint $t) {
            $t->dropColumn(['admin_reply', 'replied_at', 'reported', 'photos']);
        });

        Schema::dropIfExists('stock_movements');

        Schema::table('orders', function (Blueprint $t) {
            $t->dropColumn([
                'receiver_name', 'area', 'payment_method', 'courier', 'tracking_number', 'reject_reason',
                'reject_note', 'confirmed_at', 'ready_at', 'shipped_at', 'completed_at', 'cancelled_at',
            ]);
        });
    }
};
