<?php

use App\Models\CareerApplication;
use App\Models\User;
use App\Services\ApplicantDocuments;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Administrator membership can only be changed through trusted server-side CLI access.
Artisan::command('security:admin {email} {--revoke}', function () {
    $user = User::where('email', $this->argument('email'))->firstOrFail();
    $user->forceFill(['is_admin' => ! $this->option('revoke'), 'auth_version' => Str::random(64), 'remember_token' => Str::random(60)])->save();
    Password::deleteToken($user);
    $this->info('Administrator membership updated for the selected existing account.');
})->purpose('Grant or revoke administrator access for a reviewed existing account');

Artisan::command('security:privatize-applicant-documents {--apply}', function () {
    $public = Storage::disk('public');
    $private = Storage::disk('local');
    foreach (CareerApplication::cursor() as $application) {
        foreach (['resume_path', 'additional_doc_path'] as $field) {
            $path = $application->$field;
            if (! $path) {
                continue;
            }
            if (! preg_match('#^(resumes|additional_docs)/[a-zA-Z0-9._-]+$#D', $path)) {
                throw new RuntimeException('Unsafe document path; investigate before migration.');
            }
            if (! $public->exists($path)) {
                if (! $private->exists($path)) {
                    throw new RuntimeException('A referenced document is missing from both disks.');
                }

                continue;
            }
            $contents = $public->get($path);
            if (! is_string($contents)) {
                throw new RuntimeException('Public document could not be read; original retained.');
            }
            if ($private->exists($path) && ! hash_equals(hash('sha256', $contents), hash('sha256', $private->get($path)))) {
                throw new RuntimeException('Private copy differs; original retained.');
            }
            if (! $this->option('apply')) {
                $this->line('Public document requires migration: application '.$application->id.' '.$field);

                continue;
            }
            if (! $private->exists($path) && ! $private->put($path, $contents)) {
                throw new RuntimeException('Private document copy failed; original retained.');
            }
            if (! hash_equals(hash('sha256', $contents), hash('sha256', $private->get($path)))) {
                throw new RuntimeException('Private copy differs; original retained.');
            }
            if (! $public->delete($path)) {
                throw new RuntimeException('Public copy could not be removed after verification.');
            }
        }
    }
    $this->info($this->option('apply') ? 'Document migration complete.' : 'Dry run complete; no files changed.');
})->purpose('Inventory or copy, verify and privatize existing applicant documents');

Artisan::command('security:cleanup-document-files {--apply}', function () {
    // Grace period protects files from in-flight requests. Run with writers stopped.
    foreach (DB::table('document_file_tasks')->where('created_at', '<=', now()->subDay())->orderBy('id')->get() as $task) {
        $this->line('Pending document file task: '.$task->id);
        if ($this->option('apply') && ! app(ApplicantDocuments::class)->cleanup($task->id)) {
            $this->warn('Task retained: file is referenced or requires investigation.');
        }
    }
})->purpose('Inventory or retry journaled orphan/retired document cleanup after a grace period');
