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
            $t->string('phone', 32)->nullable();
            $t->string('pending_email')->nullable()->unique();
            $t->timestamp('suspended_at')->nullable()->index();
            $t->timestamp('last_login_at')->nullable()->index();
        });
        Schema::create('staff_invitations', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('name');
            $t->string('email')->index();
            $t->unsignedBigInteger('issuer_id')->index();
            $t->string('issuer_version', 64);
            $t->json('role_snapshot');
            $t->string('token_hash', 64);
            $t->timestamp('expires_at')->index();
            $t->timestamp('accepted_at')->nullable();
            $t->unsignedBigInteger('accepted_user_id')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamp('expired_at')->nullable();
            $t->timestamp('last_sent_at')->nullable();
            $t->timestamp('delivery_failed_at')->nullable();
            $t->unsignedInteger('resend_count')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('staff_invitations')->exists() || DB::table('users')->whereNotNull('phone')->orWhereNotNull('pending_email')->orWhereNotNull('suspended_at')->orWhereNotNull('last_login_at')->exists()) {
            throw new RuntimeException('Retain staff data and invitation history; roll back application code under maintenance.');
        }
        Schema::dropIfExists('staff_invitations');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['phone', 'pending_email', 'suspended_at', 'last_login_at']));
    }
};
