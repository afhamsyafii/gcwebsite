<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('pending_email_expires_at')->nullable()->index());
        // Legacy pending requests have no lease and cannot be confirmed. They are
        // released on demand or by the expiry command; current identities stay intact.
    }

    public function down(): void
    {
        throw new RuntimeException('Retain reservation expiry metadata; roll back application code under maintenance, not this schema.');
    }
};
