<?php

use App\Models\CareerApplication;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Administrator membership can only be changed through trusted server-side CLI access.
Artisan::command('security:admin {email} {--revoke}', function () {
    $user = User::where('email', $this->argument('email'))->firstOrFail();
    $user->forceFill(['is_admin' => ! $this->option('revoke')])->save();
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
            if (! $this->option('apply')) {
                $this->line('Public document requires migration: application '.$application->id.' '.$field);

                continue;
            }
            $contents = $public->get($path);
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
