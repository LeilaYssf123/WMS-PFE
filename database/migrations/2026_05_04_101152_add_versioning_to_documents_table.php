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
        
        Schema::table('documents', function (Blueprint $table) {
            $table->unsignedInteger('version')->default(1)->after('emailed');
            $table->boolean('is_latest')->default(true)->after('version');
            $table->string('generated_reason')->nullable()->after('is_latest');

            $table->index(['documentable_type', 'documentable_id', 'type', 'is_latest']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex(['documentable_type', 'documentable_id', 'type', 'is_latest']);

            $table->dropColumn([
                'version',
                'is_latest',
                'generated_reason',
            ]);
        });
    }
};
