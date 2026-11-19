<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seo_settings') || Schema::hasTable('seo_entries')) {
            throw new RuntimeException('SEO tables already exist. Reconcile their schema and migration history using the Phase 3C instructions; no tables were replaced.');
        }
        Schema::create('seo_settings', function (Blueprint $table) {
            $table->id();
            $table->json('values');
            $table->timestamps();
        });
        Schema::create('seo_entries', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->json('values');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('seo_settings')->exists() || DB::table('seo_entries')->exists()) {
            throw new RuntimeException('Preserve populated SEO tables; roll back application code with retained schema.');
        }
        Schema::dropIfExists('seo_entries');
        Schema::dropIfExists('seo_settings');
    }
};
