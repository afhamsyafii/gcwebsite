<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contact_receipts')) {
            throw new RuntimeException('Reconcile existing contact receipts and migration history without removing accepted messages.');
        }
        Schema::create('contact_receipts', function (Blueprint $t) {
            $t->string('submission_key', 64)->primary();
            $t->uuid('reference')->unique();
            $t->foreignId('contact_id')->nullable()->unique()->constrained('contacts')->nullOnDelete();
            $t->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $t->string('kind', 10);
            $t->string('mail_status', 20)->default('pending');
            $t->unsignedInteger('dispatch_failures')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('contact_receipts')->exists()) {
            throw new RuntimeException('Retain contact acceptance and delivery history; roll back code with additive schema retained.');
        }
        Schema::drop('contact_receipts');
    }
};
