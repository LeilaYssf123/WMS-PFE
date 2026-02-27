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
         Schema::create('order_allocations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_order_id')
                ->constrained('customer_orders')
                ->cascadeOnDelete();

            $table->foreignId('order_line_id')
                ->constrained('order_lines')
                ->cascadeOnDelete();

            $table->foreignId('stock_unit_id')
                ->constrained('stock_units')
                ->cascadeOnDelete();

            $table->unsignedInteger('qty_reserved');
            $table->unsignedInteger('qty_picked')->default(0);

            $table->timestamps();

            $table->index(['customer_order_id']);
            $table->index(['order_line_id']);
            $table->index(['stock_unit_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_allocations');
    }
};
