<?php

use App\Models\Client;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('website_url', 2048)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->index(['file_classification', 'sort_order', 'id'], 'clients_catalogue_order');
        });
        Schema::create('client_historical_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id');
            $table->text('file_path');
            $table->string('file_classification', 24)->nullable();
            $table->char('file_sha256', 64)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('client_historical_files')->exists()
            || DB::table('clients')->where('file_classification', Client::HIDDEN_BRANDING)
                ->orWhereNotNull('website_url')->orWhere('sort_order', '!=', 0)->exists()) {
            throw new RuntimeException('Keep the Client logo schema while logo settings or preserved historical files exist.');
        }
        Schema::drop('client_historical_files');
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex('clients_catalogue_order');
            $table->dropColumn(['website_url', 'sort_order']);
        });
    }
};
