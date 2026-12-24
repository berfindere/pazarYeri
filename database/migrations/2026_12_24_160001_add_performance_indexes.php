<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * slug, seller_id, category_id ve status tek başına zaten indekslidir. Bunlar,
 * birlikte kullanılan sütunlar için bileşik indekslerdir.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Kategori sayfası: kategorideki aktif ürünler, yeniden eskiye
        Schema::table('products', fn (Blueprint $table) => $table->index(['category_id', 'status', 'created_at']));
        // Satış raporları: ödenmiş siparişler, tarihe göre
        Schema::table('orders', fn (Blueprint $table) => $table->index(['payment_status', 'created_at']));
        // Satıcının sipariş listesi ve aylık kazancı
        Schema::table('sub_orders', fn (Blueprint $table) => $table->index(['seller_id', 'status', 'delivered_at']));
        // Ürün puanı: yalnızca onaylı yorumlar
        Schema::table('reviews', fn (Blueprint $table) => $table->index(['product_id', 'is_approved', 'rating']));
    }

    public function down(): void
    {
        // MySQL, yabancı anahtarın kullandığı indeksi başka uygun indeks yoksa bırakmaz; önce tek sütunlusu eklenir.
        Schema::table('products', function (Blueprint $table) {
            $table->index('category_id');
            $table->dropIndex(['category_id', 'status', 'created_at']);
        });
        Schema::table('orders', fn (Blueprint $table) => $table->dropIndex(['payment_status', 'created_at']));
        Schema::table('sub_orders', function (Blueprint $table) {
            $table->index('seller_id');
            $table->dropIndex(['seller_id', 'status', 'delivered_at']);
        });
        Schema::table('reviews', function (Blueprint $table) {
            $table->index('product_id');
            $table->dropIndex(['product_id', 'is_approved', 'rating']);
        });
    }
};
