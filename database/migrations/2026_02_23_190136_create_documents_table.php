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
       Schema::create('documents', function (Blueprint $table) {
            $table->id();

            $table->string('number')->unique();      // DOC-0001
            $table->string('type');                  // DocumentType (string)
            $table->string('file_path')->nullable(); // plus tard pdf
            $table->boolean('emailed')->default(false);

            // polymorphique
            $table->morphs('documentable'); // documentable_id + documentable_type

            // qui a créé (optionnel, plus tard avec auth)
            $table->foreignId('created_by')->nullable()
                  ->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
