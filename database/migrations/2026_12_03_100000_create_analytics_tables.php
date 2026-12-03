<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_visitors', function (Blueprint $table) {
            $table->id();
            $table->char('browser_hash', 64)->unique();
            $table->dateTime('first_seen_at');
            $table->dateTime('last_seen_at')->index();
        });

        Schema::create('analytics_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_id')->constrained('analytics_visitors')->restrictOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('last_activity_at')->index();
            $table->string('landing_path', 255);
            $table->string('traffic_source', 16);
            $table->string('referring_domain', 128)->nullable();
            $table->string('device', 8);
            $table->string('browser_family', 12);
            $table->index(['visitor_id', 'id']);
        });

        Schema::create('analytics_page_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('analytics_sessions')->restrictOnDelete();
            $table->char('event_id', 32)->unique();
            $table->string('path', 255);
            $table->string('route_name', 80)->nullable();
            $table->dateTime('viewed_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_page_views');
        Schema::dropIfExists('analytics_sessions');
        Schema::dropIfExists('analytics_visitors');
    }
};
