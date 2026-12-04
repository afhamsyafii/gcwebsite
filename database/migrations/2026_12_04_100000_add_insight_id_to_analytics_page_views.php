<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('analytics_page_views', function (Blueprint $table) {
            // Retained analytics must not block deletion of editorial content.
            $table->unsignedBigInteger('insight_id')->nullable();
            $table->index(['session_id', 'insight_id']);
        });
    }

    public function down(): void
    {
        Schema::table('analytics_page_views', function (Blueprint $table) {
            $table->dropIndex(['session_id', 'insight_id']);
            $table->dropColumn('insight_id');
        });
    }
};
