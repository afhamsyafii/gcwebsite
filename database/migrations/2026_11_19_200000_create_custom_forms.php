<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('can_manage_forms')->default(false);
            $table->boolean('can_manage_form_security')->default(false);
        });
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('public_description')->nullable();
            $table->string('status')->default('draft');
            $table->string('submit_button_text')->default('Submit');
            $table->text('success_message');
            $table->string('redirect_url')->nullable();
            $table->boolean('accepts_submissions')->default(true);
            $table->boolean('requires_recaptcha')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('submission_limit')->nullable();
            $table->unsignedInteger('submission_count')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('retention_days')->nullable();
            $table->string('retention_action')->default('archive');
            $table->json('settings')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('form_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('forms');
            $table->string('field_key');
            $table->string('type');
            $table->string('label');
            $table->unsignedInteger('sort_order');
            $table->json('definition');
            $table->timestamps();
            $table->unique(['form_id', 'field_key']);
        });
        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('forms');
            $table->uuid('submission_reference')->unique();
            $table->string('idempotency_key', 64);
            $table->unsignedInteger('form_version');
            // Immutable key/label/type/value snapshots; no FK to mutable field definitions.
            $table->json('values');
            $table->json('files');
            $table->string('status')->default('new');
            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('internal_notes')->nullable();
            $table->timestamp('anonymized_at')->nullable();
            $table->timestamps();
            $table->unique(['form_id', 'idempotency_key']);
            $table->index(['form_id', 'submitted_at']);
            $table->index('status');
        });
        Schema::create('form_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_submission_id')->constrained('form_submissions')->cascadeOnDelete();
            $table->string('recipient');
            $table->string('kind');
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->unique(['form_submission_id', 'recipient', 'kind']);
        });
        Schema::create('recaptcha_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->string('type')->default('v2_checkbox');
            $table->string('site_key')->nullable();
            $table->text('secret_key')->nullable();
            $table->boolean('public_forms')->default(true);
            $table->boolean('auth_forms')->default(false);
            $table->json('hostnames');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recaptcha_settings');
        Schema::dropIfExists('form_deliveries');
        Schema::dropIfExists('form_submissions');
        Schema::dropIfExists('form_fields');
        Schema::dropIfExists('forms');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['can_manage_forms', 'can_manage_form_security']));
    }
};
