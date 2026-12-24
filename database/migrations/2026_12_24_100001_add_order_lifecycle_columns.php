<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sub_orders', function (Blueprint $table) {
            // 14 günlük iade süresi bu tarihten başlar.
            $table->timestamp('delivered_at')->nullable()->after('tracking_number');
        });

        Schema::table('order_items', function (Blueprint $table) {
            // İade edilen kalemin komisyonu hakedişten düşülebilsin diye kalem bazında saklanır.
            $table->decimal('commission_amount', 10, 2)->default(0)->after('quantity');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('refunded_amount', 10, 2)->default(0)->after('amount');
        });

        DB::table('sub_orders')->where('status', 'delivered')->update(['delivered_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('sub_orders', fn (Blueprint $table) => $table->dropColumn('delivered_at'));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('commission_amount'));
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('refunded_amount'));
    }
};
