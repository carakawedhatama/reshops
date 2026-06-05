<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_catalog_id')->constrained()->restrictOnDelete();
            $table->string('condition_self_reported');
            $table->string('status')->default('quote_pending');
            $table->decimal('offered_price', 10, 2);
            $table->decimal('final_price', 10, 2)->nullable();
            $table->string('idempotency_key')->unique()->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['customer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_ins');
    }
};
