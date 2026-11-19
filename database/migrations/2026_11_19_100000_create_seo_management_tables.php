<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_settings', function (Blueprint $table) {
            $table->id();
            $table->json('values');
            $table->timestamps();
        });
        Schema::create('seo_entries', function (Blueprint $table) {
            $table->id();
            // Stable model type + primary key, or a named static route.
            $table->string('reference')->unique();
            $table->json('values');
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('can_manage_seo')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('can_manage_seo'));
        Schema::dropIfExists('seo_entries');
        Schema::dropIfExists('seo_settings');
    }
};
