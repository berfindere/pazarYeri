<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ödeme sayfasına giden sepetin kopyası. Sipariş ancak ödeme onaylanınca oluşur;
 * o ana kadar sipariş, stok ve kupon kayıtlarına dokunulmaz.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_attempts', function (Blueprint $table) {
            $table->id();
            // Aynı form iki kez gönderilse de tek ödeme başlatılır.
            $table->uuid('idempotency_key')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider');
            $table->string('provider_token')->nullable()->unique();
            $table->text('payment_url')->nullable();
            $table->string('status')->default('pending')->index();
            $table->json('address');
            $table->json('lines');
            $table->json('seller_shipping');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('shipping', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_attempts');
    }
};
