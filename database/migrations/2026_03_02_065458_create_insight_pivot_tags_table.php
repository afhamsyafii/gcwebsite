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
        Schema::create('insight_pivot_tags', function (Blueprint $table) {
            $table->id();

            $table->foreignId('insight_id')
                  ->constrained('insights')
                  ->cascadeOnDelete();

            $table->foreignId('tag_id')
                  ->constrained('insight_tags')
                  ->cascadeOnDelete();

            $table->unique(['insight_id', 'tag_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('insight_pivot_tags');
    }
};
