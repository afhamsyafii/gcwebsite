<?php

use App\Models\CareerApplication;
use App\Models\Contact;
use App\Models\ContactReceipt;
use App\Models\RecaptchaSetting;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Analytics\Settings;
use App\Services\ApplicantDocuments;
use App\Services\EmailReservations;
use App\Services\Forms\CaptchaScope;
use App\Services\Queues\WorkerDeployment;
use App\Services\StaffInvitations;
use App\Services\Website\ContactMail;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Administrator membership can only be changed through trusted server-side CLI access.
Artisan::command('security:admin {email} {--revoke}', function () {
    return Rbac::mutate(function () {
        if (! $this->option('revoke') && Rbac::state()->enforced) {
            $this->error('Use reviewed RBAC assignment or rbac:super-admin after enforcement.');

            return 1;
        }

        $user = User::where('email', $this->argument('email'))->lockForUpdate()->firstOrFail();
        if (! $this->option('revoke') && $user->roles()->exists()) {
            $this->error('Use reviewed RBAC assignment or Super Admin bootstrap for role-bearing accounts.');

            return 1;
        }
        $user->forceFill(['is_admin' => ! $this->option('revoke'), 'auth_version' => Str::random(64), 'remember_token' => Str::random(60)])->save();
        Password::deleteToken($user);
        Rbac::audit('administrator.cli', 'user:'.$user->id, ['cms_access' => $user->is_admin]);
        $this->info('Administrator membership updated for the selected existing account.');
    });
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
            app(ApplicantDocuments::class)->path($path);
            $sourceRoot = realpath($public->path(''));
            $walk = rtrim($public->path(''), DIRECTORY_SEPARATOR);
            foreach (explode('/', $path) as $segment) {
                $walk .= DIRECTORY_SEPARATOR.$segment;
                if (is_link($walk)) {
                    throw new RuntimeException('Linked public document requires investigation; originals retained.');
                }
            }
            if (file_exists($walk) && (! $sourceRoot || ! str_starts_with(realpath($walk), $sourceRoot.DIRECTORY_SEPARATOR))) {
                throw new RuntimeException('Public document escapes its storage root; originals retained.');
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

Artisan::command('rbac:install', function () {
    Rbac::mutate(function () {
        Rbac::lock();
        Rbac::install();
    });
    $this->info('Default definitions installed. No accounts were assigned roles.');
});
Artisan::command('rbac:super-admin {user : Reviewed existing user ID} {--reviewed} {--revoke}', function () {
    if (! $this->option('reviewed')) {
        $this->error('Verify identity/recovery ownership, then supply --reviewed.');

        return 1;
    }
    Rbac::mutate(function () {
        Rbac::lock();
        Rbac::install();
        $user = User::findOrFail($this->argument('user'));
        Rbac::$bootstrap = true;
        try {
            if ($this->option('revoke')) {
                $user->removeRole('Super Admin');
                $user->forceFill(['is_admin' => false, 'rbac_managed' => true])->save();
            } else {
                $user->forceFill(['is_admin' => true, 'is_active' => true, 'suspended_at' => null, 'rbac_managed' => true])->save();
                $user->assignRole('Super Admin');
                DB::table('rbac_state')->where('id', 1)->update(['bootstrapped' => true]);
            }
            Rbac::invariant();
            Rbac::revoke($user);
            Rbac::audit('super-admin.cli', 'user:'.$user->id, ['revoke' => (bool) $this->option('revoke')]);
        } finally {
            Rbac::$bootstrap = false;
        }
    });
    $this->info('Reviewed membership updated; sessions and recovery tokens revoked.');
});
Artisan::command('rbac:enforce {--reviewed}', function () {
    if (! $this->option('reviewed')) {
        return 1;
    }
    Rbac::mutate(function () {
        Rbac::lock();
        if (Rbac::activeSupers() < 1) {
            throw new RuntimeException('Bootstrap a reviewed Super Admin first.');
        }
        DB::table('rbac_state')->where('id', 1)->update(['enforced' => true]);
        foreach (User::where('is_admin', true)->get() as $user) {
            Rbac::revoke($user);
        }
        Rbac::audit('rbac.enforced', 'system', ['enforced' => true]);
    });
    $this->info('Explicit permissions now required for every CMS account. Unassigned legacy administrators fail closed.');
});
Artisan::command('rbac:rollback {--reviewed}', function () {
    if (! $this->option('reviewed')) {
        return 1;
    }
    Rbac::mutate(function () {
        Rbac::lock();
        // Before removing RBAC, demote every managed account. Never restore broad admin access.
        $managed = User::where('rbac_managed', true)->get();
        DB::table('rbac_state')->where('id', 1)->update(['bootstrapped' => false, 'enforced' => false]);
        foreach ($managed as $user) {
            $user->forceFill(['is_admin' => false, 'rbac_managed' => false])->save();
            Rbac::revoke($user);
        }
        Rbac::audit('rbac.rollback', 'system', ['demoted_user_ids' => $managed->modelKeys()]);
    });
    $this->info('Managed accounts demoted. Restore only identity-reviewed legacy administrators through CLI after approved rollback.');
});

Artisan::command('rbac:repair-state {--reviewed}', function () {
    if (! $this->option('reviewed')) {
        $this->error('Use a maintenance window and verify account/state integrity, then supply --reviewed.');

        return 1;
    }
    // Explicit break-glass repair only. All CMS-capable accounts are demoted before commit.
    // Incomplete DDL must be reconciled separately; this command never creates missing tables.
    DB::transaction(function () {
        $before = DB::table('rbac_state')->orderBy('id')->lockForUpdate()->get()->toArray();
        DB::table('rbac_state')->delete();
        DB::table('rbac_state')->insert(['id' => 1, 'enforced' => false, 'bootstrapped' => false]);
        Rbac::mutate(function () use ($before) {
            $users = User::where('is_admin', true)->orWhere('rbac_managed', true)->lockForUpdate()->get();
            foreach ($users as $user) {
                $user->forceFill(['is_admin' => false, 'rbac_managed' => true])->save();
                Rbac::revoke($user);
            }
            Rbac::audit('rbac.state-repaired', 'system', ['before' => $before, 'demoted_user_ids' => $users->modelKeys()]);
        });
    });
    $this->info('State repaired; CMS accounts demoted and sessions revoked. Bootstrap only identity-reviewed accounts before enforcement.');
});

Artisan::command('staff:expire-invitations', function () {
    $this->info(app(StaffInvitations::class)->expire().' invitations expired.');
})->purpose('Audit expired staff invitations without removing history');
Artisan::command('staff:expire-email-reservations', function () {
    $this->info(app(EmailReservations::class)->expire().' expired email reservations released.');
})->purpose('Release only expired or legacy unverified email requests, retaining current addresses');
Artisan::command('security:prune-auth-activity {--days=90}', function () {
    $days = filter_var($this->option('days'), FILTER_VALIDATE_INT);
    if ($days === false || $days < 7 || $days > 3650) {
        $this->error('Choose a retention of 7 to 3650 days.');

        return 1;
    }
    $count = DB::table('security_audit_logs')->whereIn('action', ['auth.login_succeeded', 'auth.login_failed', 'auth.login_denied'])->where('created_at', '<', now()->subDays($days))->delete();
    $this->info($count.' authentication activity records pruned. Security mutation history is retained.');
})->purpose('Prune only bounded authentication telemetry');
Schedule::command('staff:expire-invitations')->hourly();
Schedule::command('staff:expire-email-reservations')->hourly();
Schedule::command('security:prune-auth-activity --days=90')->daily();

if (config('analytics.auto_prune') === true) {
    Schedule::command('analytics:prune --apply')->dailyAt('03:35')
        ->timezone(Settings::timezone())
        ->withoutOverlapping(30)
        ->runInBackground()
        ->appendOutputTo(storage_path('logs/analytics-retention.log'));
}

if (WorkerDeployment::mode() === WorkerDeployment::SCHEDULER) {
    foreach (WorkerDeployment::lanes() as $lane) {
        Schedule::command('queues:work '.$lane.' --mode=scheduler')
            ->everyFifteenSeconds()
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/queue-scheduler-'.$lane.'.log'));
    }
}

Artisan::command('contacts:mail-retry {reference?} {--apply} {--confirm-uncertain}', function () {
    $ref = $this->argument('reference');
    if ($ref && ! Str::isUuid($ref)) {
        $this->error('Use a valid receipt reference.');

        return 1;
    }
    if ($this->option('confirm-uncertain') && (! $ref || ! $this->option('apply'))) {
        $this->error('Review one receipt, pause workers and confirm transport outcome before explicitly applying an uncertain retry.');

        return 1;
    }
    $rows = ContactReceipt::when($ref, fn ($q) => $q->where('reference', $ref))->whereIn('mail_status', ['pending', 'sending', 'uncertain'])->orderBy('created_at')->limit(100)->get();
    foreach ($rows as $row) {
        $this->line($row->reference.' '.$row->kind.' '.$row->mail_status);
        if (! $this->option('apply')) {
            continue;
        }
        $ready = Rbac::mutate(function () use ($row) {
            $current = ContactReceipt::whereKey($row->getKey())->lockForUpdate()->first();
            if (! $current || ! $current->contact_id || ! Contact::whereKey($current->contact_id)->exists() || ! in_array($current->mail_status, ['pending', 'sending', 'uncertain'])) {
                return null;
            }
            if ($current->mail_status !== 'pending' && ! $this->option('confirm-uncertain')) {
                return null;
            }
            $current->update(['mail_status' => 'pending']);
            Rbac::audit('contact.mail-retry', 'contact:'.$current->contact_id, []);

            return $current;
        });
        if ($ready) {
            app(ContactMail::class)->dispatch($ready);
        }
    }
    $this->info($this->option('apply') ? 'Eligible mail queued; inspect delivery state. Ambiguous outcomes require separate reconciliation.' : 'Dry run only. Pending delivery may be applied; sending/uncertain requires a specific reviewed reference and stopped workers.');
})->purpose('Inspect/retry contact notification delivery without duplicating accepted messages');

Artisan::command('recaptcha:recover-auth {--reviewed}', function () {
    if (! $this->option('reviewed')) {
        $this->error('Confirm the authorised incident procedure with --reviewed.');

        return 1;
    }

    Rbac::mutate(function () {
        $settings = RecaptchaSetting::whereKey(1)->lockForUpdate()->first();
        if ($settings === null) {
            return;
        }
        $scopes = $settings->protected_scopes ?? [];
        foreach (CaptchaScope::cases() as $scope) {
            if ($scope->authentication()) {
                unset($scopes[$scope->value]);
            }
        }
        $settings->forceFill(['protected_scopes' => $scopes, 'version' => $settings->version + 1, 'updated_by' => null])->save();
        Rbac::audit('forms.captcha.auth_recovery', 'captcha:global', []);
    });
    $this->info('Authentication CAPTCHA scopes are disabled. Existing account controls and public form settings are in effect.');

    return 0;
})->purpose('Restore access during a reviewed CAPTCHA incident through trusted CLI access');
