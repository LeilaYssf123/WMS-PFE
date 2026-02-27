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
       Schema::create('customer_orders', function (Blueprint $table) {
            $table->id();

            $table->string('number')->unique();              // CO-0001
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();

            $table->date('order_date')->nullable();
            $table->date('requested_delivery_date')->nullable();

            $table->string('priority')->default('NORMAL');   // NORMAL / URGENT
            $table->string('status')->default('DRAFT');      // DRAFT / CONFIRMED / PREPARING / READY_TO_SHIP / SHIPPED / CANCELLED

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_orders');
    }
};
