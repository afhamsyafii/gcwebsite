<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('knowledge_categories')->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon', 80)->nullable();
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_visible', 'sort_order']);
        });
        Schema::create('knowledge_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('knowledge_categories')->restrictOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt');
            $table->longText('content');
            $table->string('keywords', 500)->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_public')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_technical')->default(false);
            $table->string('image_alt')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'is_public', 'published_at']);
        });
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('knowledge_categories')->restrictOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('question');
            $table->string('slug')->unique();
            $table->longText('answer');
            $table->string('keywords', 500)->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_public')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'is_public', 'published_at']);
        });
        Schema::create('knowledge_article_related', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained('knowledge_articles')->cascadeOnDelete();
            $table->foreignId('related_id')->constrained('knowledge_articles')->cascadeOnDelete();
            $table->primary(['article_id', 'related_id']);
        });
        Schema::create('knowledge_article_faq', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained('knowledge_articles')->cascadeOnDelete();
            $table->foreignId('faq_id')->constrained('faqs')->cascadeOnDelete();
            $table->primary(['article_id', 'faq_id']);
            $table->index('faq_id');
        });
        Schema::create('knowledge_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->nullable()->constrained('knowledge_articles')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('knowledge_categories')->cascadeOnDelete();
            $table->string('path')->unique();
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->string('role', 20)->default('attachment');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['article_id', 'is_active']);
        });
        Schema::create('knowledge_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->nullable()->constrained('knowledge_articles')->cascadeOnDelete();
            $table->foreignId('faq_id')->nullable()->constrained('faqs')->cascadeOnDelete();
            $table->string('fingerprint', 64);
            $table->boolean('helpful');
            $table->string('reason', 500)->nullable();
            $table->timestamps();
            $table->unique(['article_id', 'fingerprint']);
            $table->unique(['faq_id', 'fingerprint']);
            $table->index(['article_id', 'helpful']);
            $table->index(['faq_id', 'helpful']);
        });
    }

    public function down(): void
    {
        $tables = ['knowledge_feedback', 'knowledge_assets', 'knowledge_article_faq', 'knowledge_article_related', 'faqs', 'knowledge_articles', 'knowledge_categories'];
        foreach ($tables as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException('Knowledge rollback refused: preserve or explicitly export/remove module data through an approved process first.');
            }
        }
        foreach ($tables as $table) {
            Schema::dropIfExists($table);
        }
    }
};
