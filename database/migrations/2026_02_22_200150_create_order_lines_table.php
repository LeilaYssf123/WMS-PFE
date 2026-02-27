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
       Schema::create('order_lines', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_order_id')->constrained('customer_orders')->cascadeOnDelete();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();

            $table->integer('requested_qty')->default(0);
            $table->integer('reserved_qty')->default(0);
            $table->integer('picked_qty')->default(0);

            $table->timestamps();

            // éviter 2 fois le même article dans la même commande (optionnel mais propre)
            $table->unique(['customer_order_id', 'article_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_lines');
    }
};
