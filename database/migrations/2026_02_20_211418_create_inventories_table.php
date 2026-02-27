<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
         Schema::create('inventories', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();                // INV-0001
            $table->string('type')->default('CYCLE');          // CYCLE / ANNUAL...
            $table->date('start_date')->nullable();

            // workflow
            $table->string('status')->default('DRAFT');        // DRAFT / IN_PROGRESS / VALIDATED / CANCELLED

            $table->foreignId('warehouse_id')->nullable()
                ->constrained()->nullOnDelete();

            $table->foreignId('launched_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->foreignId('validated_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->timestamp('launched_at')->nullable();
            $table->timestamp('validated_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};
