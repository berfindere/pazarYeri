<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sellers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('store_name');
            $table->string('slug')->unique();
            $table->string('tax_number', 11);
            $table->string('iban', 34);
            $table->string('status')->default('pending')->index();
            // Boşsa kategorinin komisyon oranı geçerlidir.
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sellers');
    }
};
