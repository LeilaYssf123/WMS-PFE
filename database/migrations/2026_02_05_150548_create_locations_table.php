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
       Schema::create('locations', function (Blueprint $table) {
        $table->id();
        $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
        $table->string('address')->unique(); // ex: A-01-02-03
        $table->string('type')->nullable();  // Pallet, Shelf, Bin...
        $table->decimal('maxWeightKg', 10, 2)->nullable();
        $table->decimal('maxVolumeM3', 10, 3)->nullable();
        $table->string('currentStatus')->default('Free'); // Free, Occupied...
        $table->timestamps();
        
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
