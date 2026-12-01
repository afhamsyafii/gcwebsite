<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corporate_profiles', function (Blueprint $table) {
            $table->enum('profile_key', ['corporate'])->primary();
            $table->string('hero_eyebrow', 120)->nullable();
            $table->string('hero_heading', 180)->nullable();
            $table->text('hero_description')->nullable();
            $table->string('introduction_heading', 180)->nullable();
            $table->text('introduction_content')->nullable();
            $table->text('vision')->nullable();
            $table->text('mission')->nullable();
            foreach (['hero', 'introduction', 'team', 'careers'] as $image) {
                $table->string($image.'_image_path')->nullable();
                $table->string($image.'_image_alt', 180)->nullable();
            }
            $table->json('values');
            $table->json('milestones');
            $table->boolean('show_video')->default(false);
            $table->text('video_captions')->nullable();
            $table->text('video_transcript')->nullable();
            $table->timestamps();
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->text('bio')->nullable();
            $table->boolean('is_public')->default(false);
            $table->boolean('is_leadership')->default(false);
            $table->boolean('publish_linkedin')->default(false);
            $table->index(['is_public', 'sort_order', 'id'], 'employees_public_order');
        });

        // The previous public page listed every employee. Preserve that visibility only for existing rows.
        DB::table('employees')->update(['is_public' => true]);
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex('employees_public_order');
            $table->dropColumn(['bio', 'is_public', 'is_leadership', 'publish_linkedin']);
        });
        Schema::dropIfExists('corporate_profiles');
    }
};
