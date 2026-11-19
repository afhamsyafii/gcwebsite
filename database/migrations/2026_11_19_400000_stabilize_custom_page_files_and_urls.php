<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_page_urls', function (Blueprint $table) {
            $table->id();
            $table->string('path', 512)->unique();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
        });
        Schema::create('custom_page_file_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('path')->unique();
            $table->timestamps();
        });
        // Normalize only already-deleted rows from the development branch.
        // Older application versions lack a SoftDeletes scope.
        DB::table('pages')->whereNotNull('deleted_at')->update(['is_active' => false]);
    }

    public function down(): void
    {
        if (DB::table('custom_page_urls')->exists() || DB::table('custom_page_file_tasks')->exists() || DB::table('page_groups')->exists() || DB::table('pages')->whereNotNull('file_path')->exists()) {
            throw new RuntimeException('Retain custom page URL history and pending file cleanup; roll back application code instead.');
        }
        Schema::dropIfExists('custom_page_file_tasks');
        Schema::dropIfExists('custom_page_urls');
    }
};
