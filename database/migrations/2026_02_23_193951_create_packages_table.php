<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
         Schema::create('packages', function (Blueprint $table) {
            $table->id();

            $table->string('number')->unique(); // PKG-00001
            $table->foreignId('customer_order_id')
                  ->constrained('customer_orders')
                  ->cascadeOnDelete();

            $table->decimal('weightKg', 10, 2)->nullable();
            $table->decimal('volumeM3', 10, 3)->nullable();

            $table->string('status')->default('CREATED'); // CREATED, PACKED, SHIPPED

            $table->timestamps();

            $table->index(['customer_order_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
