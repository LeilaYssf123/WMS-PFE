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
       Schema::create('reception_lines', function (Blueprint $table) {
    $table->id();

    $table->foreignId('reception_id')->constrained('receptions')->cascadeOnDelete();
    $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();

    $table->integer('expected_qty');
    $table->integer('received_qty')->default(0);
    $table->integer('accepted_qty')->default(0);

    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reception_lines');
    }
};
