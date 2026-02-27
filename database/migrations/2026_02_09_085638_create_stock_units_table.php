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
         Schema::create('stock_units', function (Blueprint $table) {
        $table->id();

        $table->foreignId('article_id')->constrained()->cascadeOnDelete();
        $table->foreignId('location_id')->constrained()->cascadeOnDelete();

        $table->integer('quantity');
        $table->integer('reservedQuantity')->default(0);

        $table->date('entryDate')->nullable();
        $table->string('lotNumber')->nullable();
        $table->date('expiryDate')->nullable();

        $table->string('status')->default('AVAILABLE');

        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_units');
    }
};
