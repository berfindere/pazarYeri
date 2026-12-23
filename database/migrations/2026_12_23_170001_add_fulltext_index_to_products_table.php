<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Arama sonuçlarını ilgililiğe göre sıralamak için. Testlerin kullandığı SQLite desteklemez.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            Schema::table('products', fn (Blueprint $table) => $table->fullText('name'));
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            Schema::table('products', fn (Blueprint $table) => $table->dropFullText(['name']));
        }
    }
};
