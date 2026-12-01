<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('file_classification', 24)->nullable();
            $table->char('file_sha256', 64)->nullable();
        });

        Schema::create('client_file_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('path', 64)->unique();
            $table->timestamps();
            $table->index('created_at');
        });

        foreach (['clients.download', 'clients.publish'] as $permission) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $permission, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (DB::table('clients')->whereNotNull('file_classification')->orWhereNotNull('file_sha256')->exists()
            || DB::table('client_file_tasks')->exists()) {
            throw new RuntimeException('Keep the Client file schema and containment while classified files or recovery tasks exist.');
        }

        DB::table('permissions')->where('guard_name', 'web')->whereIn('name', ['clients.download', 'clients.publish'])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Schema::dropIfExists('client_file_tasks');
        Schema::table('clients', fn (Blueprint $table) => $table->dropColumn(['file_classification', 'file_sha256']));
    }
};
