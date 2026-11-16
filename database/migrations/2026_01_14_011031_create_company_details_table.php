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
        Schema::create('company_details', function (Blueprint $table) {
            $table->id();

            // Company identity
            $table->string('company_name');
            $table->string('brand_name')->nullable();

            // Branding
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();

            // SEO
            $table->text('meta_description')->nullable();
            $table->text('meta_keywords')->nullable();

            // Contact
            $table->string('email')->nullable();
            $table->string('phone')->nullable();

            // Address & map
            $table->text('address')->nullable();
            $table->text('map_embed')->nullable();

            // Social media
            $table->string('facebook')->nullable();
            $table->string('tiktok')->nullable();
            $table->string('instagram')->nullable();
            $table->string('youtube')->nullable();

            // Operations
            $table->string('operating_hour')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_details');
    }
};
