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
        Schema::create('ai_forecasts', function (Blueprint $table) {
    $table->id();

    $table->foreignId('article_id')
        ->constrained('articles')
        ->onDelete('cascade');

    $table->integer('current_stock')->default(0);
    $table->decimal('daily_average', 10, 2)->default(0);
    $table->integer('forecast_7_days')->default(0);
    $table->integer('forecast_30_days')->default(0);
    $table->integer('days_until_stockout')->nullable();
    $table->integer('recommended_quantity')->default(0);

    $table->string('risk_level')->default('Low');
    $table->text('ai_comment')->nullable();

    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_forecasts');
    }
};
