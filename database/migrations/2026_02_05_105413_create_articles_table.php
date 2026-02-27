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
       Schema::create('articles', function (Blueprint $table) {
    $table->id();

    $table->string('code', 50)->unique();
    $table->string('designation', 255);
    $table->string('barcode', 100)->nullable();

    $table->decimal('unitWeightKg', 10, 3)->nullable();
    $table->decimal('unitVolumeM3', 10, 3)->nullable();

    $table->unsignedInteger('minStock')->default(0);
    $table->unsignedInteger('safetyStock')->default(0);

    $table->string('valuationMethod', 10)->default('FIFO'); // FIFO, LIFO, PMP
    $table->boolean('lotManaged')->default(false);
    $table->boolean('expiryManaged')->default(false);

    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
