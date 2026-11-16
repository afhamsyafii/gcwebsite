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
        Schema::create('insights', function (Blueprint $table) {
            $table->id();

            $table->uuid('uuid')->unique();

            $table->foreignId('category_id')
                  ->constrained('insight_categories')
                  ->cascadeOnDelete();

            $table->string('author')->nullable();

            $table->string('title');
            $table->string('slug')->unique();

            $table->longText('content');

            $table->string('featured_image')->nullable();

            $table->enum('status', ['draft','published','archived'])
                  ->default('draft');

            $table->timestamp('published_at')->nullable();

            $table->unsignedBigInteger('view_count')->default(0);

            // SEO
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('insights');
    }
};
