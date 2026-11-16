<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_active')->default(true);
            $t->boolean('rbac_managed')->default(false);
        });
        Schema::table('roles', function (Blueprint $t) {
            $t->text('description')->nullable();
            $t->boolean('is_system')->default(false);
        });
        Schema::create('rbac_state', function (Blueprint $t) {
            $t->id();
            $t->boolean('enforced')->default(false);
            $t->boolean('bootstrapped')->default(false);
        });
        DB::table('rbac_state')->insert(['id' => 1, 'enforced' => false, 'bootstrapped' => false]);
        Schema::create('security_audit_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('action');
            $t->string('subject');
            $t->json('changes');
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        // Schema rollback must never silently restore broad legacy access.
        if (DB::table('users')->where('rbac_managed', true)->exists()) {
            throw new RuntimeException('Run rbac:rollback before schema rollback.');
        }
        if (DB::table('security_audit_logs')->exists()) {
            throw new RuntimeException('Preserve audit history; use application rollback without dropping RBAC tables.');
        }
        Schema::dropIfExists('security_audit_logs');
        Schema::dropIfExists('rbac_state');
        Schema::table('roles', fn (Blueprint $t) => $t->dropColumn(['description', 'is_system']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['is_active', 'rbac_managed']));
    }
};
