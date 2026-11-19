
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->foreignId('page_group_id')
                ->nullable()
                ->constrained('page_groups')
                ->nullOnDelete();

            $table->string('page_type')
                ->default('wysiwyg');

            $table->string('file_path')
                ->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('page_groups')->exists() || DB::table('pages')->whereNotNull('page_group_id')->orWhere('page_type', '!=', 'wysiwyg')->orWhereNotNull('file_path')->exists()) {
            throw new RuntimeException('Retain custom page groups, types and file references; use application rollback.');
        }
        Schema::table('pages', function (Blueprint $table) {
            $table->dropForeign(['page_group_id']);

            $table->dropColumn([
                'page_group_id',
                'page_type',
                'file_path',
            ]);
        });
    }
};
