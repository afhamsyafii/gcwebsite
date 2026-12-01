<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recaptcha_settings', fn (Blueprint $table) => $table->json('protected_scopes')->nullable());
    }

    public function down(): void
    {
        foreach (DB::table('recaptcha_settings')->pluck('protected_scopes') as $scopes) {
            if (array_filter(json_decode($scopes ?? '[]', true, flags: JSON_THROW_ON_ERROR))) {
                throw new RuntimeException('Disable the explicitly selected CAPTCHA scopes before rolling back.');
            }
        }
        Schema::table('recaptcha_settings', fn (Blueprint $table) => $table->dropColumn('protected_scopes'));
    }
};
