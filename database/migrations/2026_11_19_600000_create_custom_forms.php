<?php

use App\Models\Permission;
use App\Security\Rbac;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['forms', 'form_fields', 'form_submissions', 'form_deliveries', 'recaptcha_settings'] as $table) {
            if (Schema::hasTable($table)) {
                throw new RuntimeException('Forms tables already exist. Reconcile schema and migration history using Phase 3D instructions; no existing table was changed.');
            }
        }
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
            $table->timestamp('anonymization_pending_at')->nullable();
            $table->timestamp('anonymized_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->unique(['form_id', 'idempotency_key']);
            $table->index(['form_id', 'submitted_at']);
            $table->index('status');
        });
        Schema::create('form_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_submission_id')->constrained('form_submissions')->cascadeOnDelete();
            $table->text('recipient');
            $table->string('recipient_hash', 64);
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('subject');
            $table->text('message');
            $table->unsignedInteger('dispatch_failures')->default(0);
            $table->string('kind');
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->unique(['form_submission_id', 'recipient_hash', 'kind']);
        });
        Schema::create('recaptcha_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->string('type')->default('v2_checkbox');
            $table->string('site_key')->nullable();
            $table->text('secret_key')->nullable();
            $table->boolean('public_forms')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->json('hostnames');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Rbac::mutate(function () {
            foreach (['forms.view', 'forms.create', 'forms.update', 'forms.publish', 'forms.archive', 'submissions.view', 'submissions.update', 'submissions.download', 'submissions.export', 'submissions.anonymize', 'recaptcha.manage'] as $name) {
                Permission::findOrCreate($name, 'web');
            }
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        foreach (['forms', 'form_submissions', 'form_deliveries', 'recaptcha_settings'] as $table) {
            if (DB::table($table)->exists()) {
                throw new RuntimeException('Preserve populated Forms tables; use application rollback with retained schema and private files.');
            }
        }
        Schema::dropIfExists('recaptcha_settings');
        Schema::dropIfExists('form_deliveries');
        Schema::dropIfExists('form_submissions');
        Schema::dropIfExists('form_fields');
        Schema::dropIfExists('forms');
        // Permission definitions are retained. No existing role assignment is removed.
    }
};
