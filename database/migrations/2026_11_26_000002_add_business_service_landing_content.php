<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('hero_tagline', 160)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->index(['sort_order', 'id']);
        });

        Schema::create('service_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('title', 140);
            $table->string('description', 600);
            $table->string('icon', 255)->nullable();
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
            $table->unique(['service_id', 'kind', 'sort_order']);
        });

        Schema::create('faq_service', function (Blueprint $table) {
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('faq_id')->constrained()->cascadeOnDelete();
            $table->primary(['service_id', 'faq_id']);
            $table->index('faq_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faq_service');
        Schema::dropIfExists('service_sections');

        Schema::table('services', function (Blueprint $table) {
            $table->dropIndex(['sort_order', 'id']);
            $table->dropColumn(['hero_tagline', 'sort_order']);
        });
    }
};
