
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
