<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('career_submission_receipts') || Schema::hasColumn('career_applications', 'internal_notes')) {
            throw new RuntimeException('Career receipt/notes schema already exists. Reconcile schema and migration history without overwriting applicants.');
        }
        Schema::table('career_applications', fn (Blueprint $t) => $t->text('internal_notes')->nullable());
        Schema::create('career_submission_receipts', function (Blueprint $t) {
            $t->string('submission_key', 64)->primary();
            $t->uuid('public_reference')->unique();
            $t->foreignId('application_id')->nullable()->unique()->constrained('career_applications')->nullOnDelete();
            $t->foreignId('career_id')->nullable()->constrained('careers')->nullOnDelete();
            $t->string('consent_version', 40);
            $t->timestamp('consented_at');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('career_submission_receipts')->exists() || DB::table('career_applications')->whereNotNull('internal_notes')->exists()) {
            throw new RuntimeException('Retain receipts and internal notes; roll back application code with additive schema retained.');
        }
        Schema::drop('career_submission_receipts');
        Schema::table('career_applications', fn (Blueprint $t) => $t->dropColumn('internal_notes'));
    }
};
