<?php

use App\Http\Controllers\Admin\CorporateProfileController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Jobs\ProcessPasswordRecovery;
use App\Jobs\SendContactNotification;
use App\Models\Contact;
use App\Models\ContactReceipt;
use App\Models\CorporateProfile;
use App\Models\CustomForm;
use App\Models\Employee;
use App\Models\FormSubmission;
use App\Models\Institution;
use App\Models\Notification;
use App\Models\Partner;
use App\Models\Product;
use App\Models\RecaptchaSetting;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Forms\Submissions;
use App\Services\RbacAdministration;
use App\Services\Website\Administration;
use App\Services\Website\ContactAdministration;
use App\Services\Website\ContactSubmissions;
use App\Services\Website\NotificationAdministration;
use App\Services\Website\OrganisationLogoAdministration;
use App\Services\Website\OrganisationLogoFiles;
use App\Services\Website\PublicImageUploads;
use App\Support\CmsHtml;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\RawMessage;
use Tests\Support\ConcurrencyFailure;
use Tests\Support\ConcurrencyRunner;
use Tests\Support\ConcurrencyScenarios;

require_once dirname(__DIR__).'/Support/ConcurrencyRunner.php';
require_once dirname(__DIR__).'/Support/ConcurrencyScenarios.php';
$runner = new ConcurrencyRunner('website', ConcurrencyScenarios::for('website'), ($argv[1] ?? '') === '--worker');
$runner->run(function () use ($runner, $argv) {
    if (getenv('RBAC_CONCURRENCY_TEST') !== '1' || getenv('APP_ENV') !== 'testing' || getenv('MAIL_MAILER') !== 'array' || getenv('QUEUE_CONNECTION') !== 'database' || getenv('DB_CONNECTION') !== 'mysql' || getenv('DB_HOST') !== '127.0.0.1' || ! str_starts_with((string) getenv('DB_DATABASE'), 'gc_rbac_website_')) {
        throw new ConcurrencyFailure('Isolated local gc_rbac_website_* MariaDB database and array mail required.');
    }
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    function wcSay(string $s): void
    {
        echo $s."\n";
        flush();
    }
    function wcCheck(bool $v, string $s): void
    {
        if (! $v) {
            throw new ConcurrencyFailure($s);
        }
    }
    function wcProceed(): void
    {
        wcCheck(ConcurrencyRunner::current()->readLine(STDIN) === 'continue', 'Missing barrier release');
    }
    function wcFields(): array
    {
        return ['full_name' => 'Synthetic Concurrent Contact', 'email' => 'concurrent@example.test', 'phone' => '0000', 'subject' => 'Synthetic', 'message' => 'Synthetic message'];
    }
    if ($portraitRoot = getenv('CORPORATE_WEBSITE_CONCURRENCY_STORAGE')) {
        wcCheck(str_starts_with($portraitRoot, '/tmp/gc-website-portraits-'), 'Use isolated synthetic portrait storage');
        config(['filesystems.disks.public.root' => $portraitRoot]);
    }
    if (($argv[1] ?? '') === '--worker') {
        [$mode,$serviceId,$contactId,$noteId,$productId,$actorId,$key,$reference,$employeeId] = array_slice($argv, 2);
        if (in_array($mode, ['recovery-sent', 'recovery-failed', 'recovery-stale'], true)) {
            $transport = new class($mode === 'recovery-failed') extends ArrayTransport
            {
                public function __construct(private bool $fail)
                {
                    parent::__construct();
                }

                public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
                {
                    wcSay(DB::transactionLevel() === 0 ? 'mail' : 'mail:transaction');
                    wcProceed();
                    if ($this->fail) {
                        throw new TransportException('Synthetic recovery transport diagnostic');
                    }

                    return parent::send($message, $envelope);
                }
            };
            Mail::mailer()->setSymfonyTransport($transport);
            if ($mode === 'recovery-stale') {
                Event::listen(JobProcessing::class, fn () => wcSay('reserved'));
            }
            wcCheck(Artisan::call('queue:work', ['connection' => 'database', '--queue' => ProcessPasswordRecovery::QUEUE, '--once' => true]) === 0, 'Recovery worker failed to run');
            wcCheck($transport->messages()->count() === ($mode === 'recovery-sent' ? 1 : 0), 'Unexpected recovery transport result');
            wcSay('ok');

            return;
        }

        if (str_starts_with($mode, 'captcha-') || str_starts_with($mode, 'recovery-admit')) {
            Http::preventStrayRequests();
            Http::fake(function () {
                wcCheck(DB::transactionLevel() === 0, 'Provider verification held a transaction open');
                wcSay('provider');
                wcProceed();

                return Http::response(['success' => true, 'hostname' => 'goldcheers.com.my', 'challenge_ts' => now()->toIso8601String()]);
            });
            try {
                if (str_starts_with($mode, 'recovery-admit')) {
                    $user = User::findOrFail($actorId);
                    $session = app('session')->driver();
                    $session->start();
                    $request = Request::create('/forgot-password', 'POST', ['email' => $user->email, 'g-recaptcha-response' => 'synthetic-recovery-challenge']);
                    $request->setLaravelSession($session);
                    app()->instance('request', $request);
                    if ($mode === 'recovery-admit-bounded') {
                        wcSay('ready');
                    }
                    $response = app()->call([app(PasswordResetLinkController::class), 'store'], ['request' => $request]);
                    wcCheck($response->getStatusCode() === 302, 'Recovery did not redirect');
                    if ($mode === 'recovery-admit-bounded') {
                        $errors = $session->get('errors');
                        wcCheck($session->has('status') || $errors?->has('email'), 'Recovery returned no feedback');

                        return;
                    }
                    wcCheck($session->has('status'), 'Recovery did not return its generic result');
                } elseif ($mode === 'captcha-form') {
                    $form = CustomForm::findOrFail((int) $key);
                    $session = app('session')->driver();
                    $session->start();
                    $request = Request::create('/forms/'.$form->slug, 'POST', [
                        'submission_token' => app(Submissions::class)->token($form),
                        'g-recaptcha-response' => 'synthetic-challenge',
                    ]);
                    $request->setLaravelSession($session);
                    app(Submissions::class)->submit($form, $request);
                } else {
                    app(ContactSubmissions::class)->accept($key, wcFields(), captchaToken: 'synthetic-challenge');
                }
                wcSay('ok');
            } catch (ValidationException $failure) {
                wcCheck(array_key_exists('g-recaptcha-response', $failure->errors()), 'Unexpected validation failure');
                wcSay('blocked:captcha');
            } catch (HttpException $failure) {
                wcSay('blocked:'.$failure->getStatusCode());
            }

            return;
        }

        $actor = User::findOrFail($actorId);
        $epoch = $actor->auth_version;
        $service = Service::find($serviceId);
        $product = Product::find($productId);
        $version = $product ? Administration::version($product) : ($service ? Administration::version($service) : '');
        $employee = $employeeId > 0 ? Employee::findOrFail($employeeId) : null;
        $corporate = str_starts_with($mode, 'profile-') ? CorporateProfile::current() : null;
        $operation = function (string $op) use ($actor, $epoch, $serviceId, $service, $contactId, $noteId, $product, $key, $version, $mode, $corporate, $employee) {
            if (in_array($op, ['logo-institution', 'logo-partner'], true)) {
                [$id, $submitted] = explode(':', $key);
                $record = $op === 'logo-institution' ? Institution::findOrFail($id) : Partner::findOrFail($id);
                $image = new UploadedFile(public_path('img/default-logo.png'), 'logo.png', 'image/png', null, true);
                $label = str_ends_with($mode, '-held') ? 'Winning logo' : 'Staged logo';

                return app(OrganisationLogoAdministration::class)->save($actor, $epoch, $record, $label, $image, $submitted);
            }
            if (in_array($op, ['accept', 'quote'])) {
                return app(ContactSubmissions::class)->accept($key, wcFields(), $op === 'quote' ? (int) $serviceId : null);
            }
            if ($op === 'read') {
                return app(NotificationAdministration::class)->read($actor, $epoch, (int) $noteId);
            }
            if ($op === 'delete-contact') {
                return app(ContactAdministration::class)->delete($actor, $epoch, (int) $contactId);
            }
            if ($op === 'revoke') {
                return Rbac::revoke($actor);
            }
            if ($op === 'role') {
                $root = User::whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))->firstOrFail();

                return app(RbacAdministration::class)->assign($root, $actor, ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]);
            }
            $r = Request::create('/synthetic', 'POST', ['_version' => $version, 'service_title' => 'Updated synthetic service', 'service_icon' => 'bi bi-clock', 'service_desc' => 'Existing description', 'service_content' => '<p>Existing formatting</p>', 'product_name' => 'Synthetic product', 'product_type' => 'Cloud', 'product_group' => 'General', 'product_desc' => 'Existing facts', 'features' => [['feature_title' => 'Updated synthetic feature']]]);
            if ($op === 'service-sections') {
                $r->replace([
                    '_version' => $version,
                    'service_title' => $service->service_title,
                    'service_desc' => $service->service_desc,
                    'service_content' => $service->service_content,
                    'sections' => ['process' => [[
                        'title' => str_ends_with($mode, '-held') ? 'Committed step' : 'Stale step',
                        'description' => 'A synthetic structured edit',
                    ]]],
                ]);
            }
            if ($corporate !== null) {
                $value = $corporate->values[0] ?? ['description' => 'Synthetic profile edit', 'is_active' => true];
                $value['title'] = match ($mode) {
                    'profile-first-held' => 'First saved value',
                    'profile-children-held' => 'Committed value',
                    default => 'Stale value',
                };
                $r->replace(['_version' => Administration::version($corporate), 'values' => [$value]]);
            }
            if ($op === 'employee-photo') {
                $r->replace([
                    '_version' => Administration::version($employee),
                    'employee_name' => str_ends_with($mode, '-held') ? 'Committed Employee' : 'Stale Employee',
                    'employee_designation' => 'Synthetic development',
                ]);
                $r->files->set('file_path', new UploadedFile(public_path('img/default-logo.png'), 'portrait.png', 'image/png', null, true));
            }
            $r->setLaravelSession(app('session')->driver());
            $r->session()->put('auth_version', $epoch);
            app()->instance('request', $r);
            $r->setUserResolver(fn () => $actor);

            if ($corporate !== null) {
                $response = app(CorporateProfileController::class)->update($r, app(CmsHtml::class), app(PublicImageUploads::class));
                wcCheck($response->getStatusCode() === 302, 'Profile operation did not commit');

                return $response;
            }
            if ($op === 'employee-photo') {
                $response = app(EmployeeController::class)->update($r, $employee, app(PublicImageUploads::class));
                wcCheck($response->getStatusCode() === 302, 'Portrait operation did not commit');

                return $response;
            }

            return match ($op) {
                'service-update', 'service-sections' => app(ServiceController::class)->update($service, $r), 'delete-service' => app(ServiceController::class)->destroy($r, (string) $serviceId), 'product-update' => app(ProductController::class)->update($r, $product), default => throw new ConcurrencyFailure('Unknown operation')
            };
        };
        try {
            if ($mode === 'mail-held') {
                Mail::shouldReceive('raw')->once()->andReturnUsing(function () {
                    wcSay('held');
                    wcProceed();
                });
                (new SendContactNotification($reference))->handle();
                wcSay('ok');
            } elseif (str_ends_with($mode, '-held')) {
                Rbac::mutate(function () use ($operation, $mode) {
                    $operation(substr($mode, 0, -5));
                    wcSay('held');
                    wcProceed();
                });
                wcSay('ok');
            } else {
                $announced = false;
                DB::connection()->beforeExecuting(function ($sql) use (&$announced) {
                    if (! $announced && str_contains($sql, 'rbac_state') && str_contains(strtolower($sql), 'for update')) {
                        $announced = true;
                        wcSay('attempting');
                    }
                });
                if ($mode === 'mail') {
                    Mail::shouldReceive('raw')->andReturnUsing(fn () => throw new ConcurrencyFailure('Unexpected duplicate transport'));
                    (new SendContactNotification($reference))->handle();
                } else {
                    $operation($mode);
                }
                wcSay('ok');
            }
        } catch (AuthenticationException|AuthorizationException $e) {
            wcSay('blocked:'.class_basename($e));
        } catch (ModelNotFoundException) {
            wcSay('blocked:404');
        } catch (HttpException $e) {
            wcSay('blocked:'.$e->getStatusCode());
        }

        return;
    }
    function wcWorker(string $mode, Service $s, ?ContactReceipt $r, ?Notification $n, ?Product $p, User $u, string $key, ?Employee $employee = null): array
    {
        $process = proc_open([PHP_BINARY, __FILE__, '--worker', $mode, (string) $s->id, (string) ($r?->contact_id ?? 0), (string) ($n?->id ?? 0), (string) ($p?->id ?? 0), (string) $u->id, $key, $r?->reference ?? '-', (string) ($employee?->id ?? 0)], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());

        return ConcurrencyRunner::current()->track($process, $pipes);
    }
    function wcExpect(array $w, string $s): void
    {
        $actual = ConcurrencyRunner::current()->readLine($w[1][1]);
        wcCheck($actual === $s, "Expected $s; got $actual");
    }
    wcCheck(DB::getDriverName() === 'mysql' && User::count() === 0, 'Empty migrated synthetic database required; never clears users');
    $root = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]);
    $root->refresh();
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Website concurrency', 'permissions' => ['notifications.view', 'notifications.update', 'contacts.view', 'contacts.delete', 'services.update']]);
    $staff = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $staff, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    foreach (ConcurrencyScenarios::for('website') as $case) {
        $runner->begin($case);
        $staff->refresh();
        $s = Service::create(['service_title' => 'Synthetic service', 'service_slug' => 'concurrent-'.Str::uuid(), 'service_desc' => 'Existing description', 'service_content' => '<p>Existing formatting</p>', 'file_path' => '', 'service_icon' => 'bi bi-briefcase'])->fresh();
        $key = hash('sha256', $case.':'.$s->id);
        if (str_starts_with($case, 'institution.') || str_starts_with($case, 'partner.')) {
            [$singular, $scenario] = explode('.', $case);
            $revoked = $scenario === 'revoked-logo';
            $folder = $singular === 'institution' ? OrganisationLogoFiles::INSTITUTION_FOLDER : OrganisationLogoFiles::PARTNER_FOLDER;
            $model = $singular === 'institution' ? Institution::class : Partner::class;
            $name = $singular.'_name';
            $disk = Storage::disk('public');
            $original = $folder.'/'.Str::uuid().'.png';
            $bytes = file_get_contents(public_path('img/default-logo.png'));
            $disk->put($original, $bytes);
            $record = $model::create([$name => 'Previous logo', 'file_path' => $original])->fresh();
            $before = count($disk->allFiles($folder));
            $key = $record->id.':'.Administration::version($record);
            $editor = $root;
            if ($revoked) {
                $roleToRevoke = app(RbacAdministration::class)->role($root, null, ['name' => $singular.' logo fixture', 'permissions' => [$record->getTable().'.update']]);
                $editor = User::factory()->create();
                app(RbacAdministration::class)->assign($root, $editor, ['roles' => [$roleToRevoke->id], 'cms_access' => true, 'is_active' => true]);
                $editor->refresh();
            }
            $first = wcWorker($revoked ? 'role-held' : 'logo-'.$singular.'-held', $s, null, null, null, $editor, $key);
            wcExpect($first, 'held');
            $second = wcWorker('logo-'.$singular, $s, null, null, null, $editor, $key);
            wcExpect($second, 'attempting');
            wcCheck(count($disk->allFiles($folder)) === $before + ($revoked ? 1 : 2), 'The second independent request did not stage before the lock.');
            fwrite($first[1][0], "continue\n");
            fflush($first[1][0]);
            wcExpect($first, 'ok');
            wcExpect($second, $revoked ? 'blocked:AuthenticationException' : 'blocked:409');
            $runner->finish($first);
            $runner->finish($second);

            $current = $record->fresh();
            wcCheck(count($disk->allFiles($folder)) === $before + ($revoked ? 0 : 1) && $disk->get($original) === $bytes, 'Original or unadopted file state was inconsistent.');
            wcCheck($current->$name === ($revoked ? 'Previous logo' : 'Winning logo') && $disk->get($current->file_path) === $bytes, 'Winning logo reference did not match the final bytes.');
            $runner->pass($case, 'Independent staged requests respected current authorization and record version.');

            continue;
        }
        if ($case === 'recovery.concurrent-cap') {
            $queue = DB::table('jobs')->where('queue', ProcessPasswordRecovery::QUEUE);
            wcCheck(! RecaptchaSetting::exists() && $queue->count() === 0, 'Recovery cap requires a fresh settings and queue fixture');
            DB::table('jobs')->insert(array_fill(0, 249, [
                'queue' => ProcessPasswordRecovery::QUEUE,
                'payload' => '{}',
                'attempts' => 0,
                'available_at' => now()->timestamp,
                'created_at' => now()->timestamp,
            ]));
            $user = User::factory()->create();
            $workers = Rbac::mutate(function () use ($s, $user, $key) {
                $first = wcWorker('recovery-admit-bounded', $s, null, null, null, $user, $key);
                $second = wcWorker('recovery-admit-bounded', $s, null, null, null, $user, $key);
                wcExpect($first, 'ready');
                wcExpect($second, 'ready');

                return [$first, $second];
            });
            foreach ($workers as $worker) {
                $runner->finish($worker);
            }
            wcCheck($queue->count() === 250, 'Concurrent requests exceeded the queue cap or did not fill the last slot');
            wcCheck(! DB::table('password_reset_tokens')->where('email', $user->email)->exists(), 'Admission issued a recovery token');
            $queue->delete();
            $runner->pass($case, 'Two independent admissions competed for one queue slot before any CAPTCHA settings row existed');

            continue;
        }
        if (str_starts_with($case, 'recovery.')) {
            $fails = $case === 'recovery.failed-mail';
            $scopes = $fails ? ['contact' => true] : ['contact' => true, 'forgot_password' => true];
            $settings = (new RecaptchaSetting)->forceFill(['id' => 1, 'enabled' => true, 'public_forms' => false,
                'type' => 'v2_checkbox', 'site_key' => 'synthetic-site', 'secret_key' => 'synthetic-secret',
                'hostnames' => ['goldcheers.com.my'], 'protected_scopes' => $scopes, 'version' => 1]);
            $settings->save();
            $user = User::factory()->create();
            $tokenIssued = fn () => DB::table('password_reset_tokens')->where('email', $user->email)->exists();
            $rotate = fn () => Rbac::mutate(fn () => $settings->update(['secret_key' => 'synthetic-rotated-secret', 'version' => 2]));
            $queued = fn () => DB::table('jobs')->where('queue', ProcessPasswordRecovery::QUEUE)->count();
            wcCheck($queued() === 0, 'Recovery fixture started with pending jobs');
            $recovery = wcWorker('recovery-admit', $s, null, null, null, $user, $key);
            if (! $fails) {
                wcExpect($recovery, 'provider');
                wcCheck(! $tokenIssued() && $queued() === 0, 'Recovery changed token or queue state before verifying CAPTCHA');
                if ($case === 'recovery.settings-rotation') {
                    $rotate();
                }
                fwrite($recovery[1][0], "continue\n");
                fflush($recovery[1][0]);
            }

            if ($case === 'recovery.settings-rotation') {
                wcExpect($recovery, 'blocked:captcha');
                $runner->finish($recovery);
                wcCheck(! $tokenIssued() && $queued() === 0, 'Recovery changed token or queue state after CAPTCHA settings rotated');
                $runner->pass($case, 'Rotation during provider verification prevented token issuance and mail transport');
            } elseif ($case === 'recovery.email-reassigned') {
                wcExpect($recovery, 'ok');
                $runner->finish($recovery);
                wcCheck(! $tokenIssued() && $queued() === 1, 'Admission changed broker state or did not enqueue exactly once');
                $oldEmail = $user->email;
                $worker = Rbac::mutate(function () use ($user, $oldEmail, $s, $key) {
                    $worker = wcWorker('recovery-stale', $s, null, null, null, $user, $key);
                    wcExpect($worker, 'reserved');
                    $user->update(['email' => 'new-'.Str::uuid().'@example.test']);
                    User::factory()->create(['email' => $oldEmail]);

                    return $worker;
                });
                wcExpect($worker, 'ok');
                $runner->finish($worker);
                wcCheck(! $tokenIssued() && ! DB::table('password_reset_tokens')->where('email', $user->email)->exists() && $queued() === 0, 'Stale job changed recovery state after the address was reassigned');
                $runner->pass($case, 'An email reassignment committed under RBAC while the worker held the reservation; neither account received a token');
            } else {
                wcExpect($recovery, 'ok');
                $runner->finish($recovery);
                wcCheck(! $tokenIssued() && $queued() === 1, 'HTTP recovery did not complete with encrypted admission only');
                $recovery = wcWorker($fails ? 'recovery-failed' : 'recovery-sent', $s, null, null, null, $user, $key);
                wcExpect($recovery, 'mail');
                wcCheck($tokenIssued(), 'Recovery reached the transport before committing token issuance');
                $contact = wcWorker('captcha-contact', $s, null, null, null, $root, $key);
                wcExpect($contact, 'provider');
                fwrite($contact[1][0], "continue\n");
                fflush($contact[1][0]);
                wcExpect($contact, 'ok');
                $runner->finish($contact);
                wcCheck(ContactReceipt::whereKey($key)->exists(), 'Protected contact did not commit during recovery mail');
                $rotate();
                wcCheck($settings->fresh()->version === 2, 'CAPTCHA settings could not rotate during recovery mail');
                fwrite($recovery[1][0], "continue\n");
                fflush($recovery[1][0]);
                wcExpect($recovery, 'ok');
                $runner->finish($recovery);
                wcCheck($tokenIssued() && $queued() === 0, 'Broker did not retain its token and throttle or recovery did not drain');
                if ($fails) {
                    $failed = DB::table('failed_jobs')->where('queue', ProcessPasswordRecovery::QUEUE)->sole();
                    wcCheck(str_contains($failed->exception, 'Password recovery processing failed.') && ! str_contains($failed->exception, 'transport diagnostic') && ! str_contains($failed->payload.$failed->exception, $user->email), 'Failure diagnostics contain sensitive recovery data');
                }
                $runner->pass($case, 'HTTP admission finished before transport; protected contact and settings changes committed while the worker transport was paused');
            }
            $settings->delete();

            continue;
        }
        if (str_starts_with($case, 'captcha.')) {
            $settings = (new RecaptchaSetting)->forceFill(['id' => 1, 'enabled' => true, 'public_forms' => false,
                'type' => 'v2_checkbox', 'site_key' => 'synthetic-site', 'secret_key' => 'synthetic-secret',
                'hostnames' => ['goldcheers.com.my'], 'protected_scopes' => ['contact' => true], 'version' => 1]);
            $settings->save();
            $mode = 'captcha-contact';
            $form = null;
            if ($case === 'captcha.form-closure') {
                $form = CustomForm::create(['title' => 'Synthetic protected form', 'slug' => 'protected-concurrency-form', 'status' => 'published', 'success_message' => 'Received', 'requires_recaptcha' => true]);
                $mode = 'captcha-form';
            }

            $contacts = Contact::count();
            $jobs = DB::table('jobs')->count();
            $argument = $form ? (string) $form->id : $key;
            $first = wcWorker($mode, $s, null, null, null, $root, $argument);
            wcExpect($first, 'provider');
            $second = null;
            if ($case === 'captcha.settings-rotation') {
                Rbac::mutate(fn () => $settings->update(['site_key' => 'synthetic-rotated-site', 'version' => 2]));
            } elseif ($form) {
                $form->update(['accepts_submissions' => false, 'version' => 2]);
            } else {
                $second = wcWorker($mode, $s, null, null, null, $root, $argument);
                wcExpect($second, 'provider');
            }
            fwrite($first[1][0], 'continue
');
            fflush($first[1][0]);
            wcExpect($first, match ($case) {
                'captcha.settings-rotation' => 'blocked:captcha',
                'captcha.form-closure' => 'blocked:409',
                default => 'ok',
            });
            $runner->finish($first);
            if ($second) {
                fwrite($second[1][0], 'continue
');
                fflush($second[1][0]);
                wcExpect($second, 'ok');
                $runner->finish($second);
                $accepted = ContactReceipt::whereKey($key)->firstOrFail();
                wcCheck(Contact::count() === $contacts + 1 && DB::table('jobs')->count() === $jobs + 1, 'Protected race duplicated acceptance or queue admission');
                wcCheck(Notification::where('link', '/admin/contacts/'.$accepted->contact_id)->count() === 1, 'Protected race duplicated notification');
            } else {
                wcCheck(Contact::count() === $contacts && DB::table('jobs')->count() === $jobs && ! ContactReceipt::whereKey($key)->exists(), 'Rejected preflight committed a side effect');
                if ($form) {
                    wcCheck(! FormSubmission::where('form_id', $form->id)->exists() && $form->fresh()->submission_count === 0, 'Closed form accepted feedback');
                }
            }
            $settings->delete();
            $runner->pass($case, 'Provider ran outside the write transaction; protected write invariants held');

            continue;
        }
        $r = null;
        $n = null;
        $p = null;
        $employee = null;
        if (! str_starts_with($case, 'quote.') && $case !== 'contact.duplicate') {
            $r = app(ContactSubmissions::class)->accept($key, wcFields());
            $n = Notification::where('link', '/admin/contacts/'.$r->contact_id)->firstOrFail();
        }
        if ($case === 'product.stale-features') {
            $p = Product::create(['product_name' => 'Synthetic product', 'product_type' => 'Cloud', 'product_group' => 'General', 'product_desc' => 'Existing facts', 'status' => true])->fresh();
            $p->features()->create(['feature_title' => 'Original feature', 'sort_order' => 0]);
        }
        if ($case === 'service.stale-sections') {
            $s->sections()->create(['kind' => 'process', 'title' => 'Original step', 'description' => 'Initial scope', 'sort_order' => 0]);
        }
        if ($case === 'corporate-profile.concurrent-create') {
            wcCheck(CorporateProfile::count() === 0, 'First profile race requires an unconfigured site');
        }
        if ($case === 'employee.stale-photo') {
            $portraitRoot = '/tmp/gc-website-portraits-'.Str::uuid();
            wcCheck(mkdir($portraitRoot, 0700), 'Could not allocate synthetic portrait storage');
            putenv('CORPORATE_WEBSITE_CONCURRENCY_STORAGE='.$portraitRoot);
            config(['filesystems.disks.public.root' => $portraitRoot]);
            Storage::forgetDisk('public');
            Storage::disk('public')->put('employee_images/previous.png', 'Synthetic previous portrait');
            $employee = Employee::create(['employee_name' => 'Original Employee', 'employee_designation' => 'Synthetic development',
                'file_path' => 'employee_images/previous.png', 'sort_order' => 0]);
        }
        [$held,$pending,$expected] = match ($case) {
            'contact.duplicate' => ['accept-held', 'accept', 'ok'], 'quote.delete-submit' => ['delete-service-held', 'quote', 'blocked:404'], 'quote.submit-delete' => ['quote-held', 'delete-service', 'ok'],
            'notification.revoked-session' => ['revoke-held', 'read', 'blocked:AuthenticationException'], 'notification.revoked-role' => ['role-held', 'read', 'blocked:AuthenticationException'],
            'notification.deleted-target' => ['delete-contact-held', 'read', 'blocked:404'], 'contact.double-delete' => ['delete-contact-held', 'delete-contact', 'blocked:404'],
            'mail.double-claim' => ['mail-held', 'mail', 'ok'], 'contact.deleted-before-mail' => ['delete-contact-held', 'mail', 'ok'],
            'service.stale-update' => ['service-update-held', 'service-update', 'blocked:409'], 'service.revoked-update' => ['revoke-held', 'service-update', 'blocked:AuthenticationException'],
            'service.stale-sections' => ['service-sections-held', 'service-sections', 'blocked:409'],
            'product.stale-features' => ['product-update-held', 'product-update', 'blocked:409'],
            'corporate-profile.concurrent-create' => ['profile-first-held', 'profile-first', 'blocked:409'],
            'corporate-profile.stale-children' => ['profile-children-held', 'profile-children', 'blocked:409'],
            'employee.stale-photo' => ['employee-photo-held', 'employee-photo', 'blocked:409']
        };
        $limited = in_array($case, ['notification.revoked-session', 'notification.revoked-role', 'service.revoked-update']);
        $actor = $limited ? $staff : $root;
        $first = wcWorker($held, $s, $r, $n, $p, $actor, $key, $employee);
        wcExpect($first, 'held');
        $second = wcWorker($pending, $s, $r, $n, $p, $actor, $key, $employee);
        wcExpect($second, 'attempting');
        if ($case === 'mail.double-claim') {
            wcExpect($second, $expected);
            $runner->finish($second);
        }
        fwrite($first[1][0], "continue\n");
        fflush($first[1][0]);
        wcExpect($first, 'ok');
        $runner->finish($first);
        if ($case !== 'mail.double-claim') {
            wcExpect($second, $expected);
            $runner->finish($second);
        }
        if (in_array($case, ['contact.duplicate', 'quote.submit-delete'])) {
            $receipt = ContactReceipt::whereKey($key)->firstOrFail();
            wcCheck(Contact::whereKey($receipt->contact_id)->exists(), 'Lost acceptance');
            wcCheck(Notification::where('link', '/admin/contacts/'.$receipt->contact_id)->count() === 1, 'Duplicate/missing notification');
            if ($case === 'quote.submit-delete') {
                wcCheck($receipt->service_id === null, 'Deleted service reference not reconciled');
            }
        }
        if ($case === 'quote.delete-submit') {
            wcCheck(! ContactReceipt::whereKey($key)->exists(), 'Deleted service accepted a quote');
        }
        if (str_contains($case, 'deleted') || $case === 'contact.double-delete') {
            wcCheck($r->fresh()->contact_id === null && $r->fresh()->mail_status === 'cancelled', 'Deletion did not cancel delivery/tombstone');
        }
        if (str_starts_with($case, 'notification.revoked')) {
            wcCheck(! $n->fresh()->is_read, 'Revoked notification changed');
        }
        if ($case === 'mail.double-claim') {
            wcCheck($r->fresh()->mail_status === 'sent', 'Concurrent mail claim did not deliver once');
        }
        if ($case === 'service.stale-update') {
            wcCheck($s->fresh()->service_title === 'Updated synthetic service', 'Stale update overwrote service');
        }
        if ($case === 'product.stale-features') {
            wcCheck($p->features()->sole()->feature_title === 'Updated synthetic feature', 'Feature version protection failed');
        }
        if ($case === 'service.stale-sections') {
            wcCheck($s->fresh()->getRawOriginal() === $s->getRawOriginal(), 'Structured edit unexpectedly changed the parent record');
            wcCheck($s->sections()->sole()->title === 'Committed step', 'Stale edit overwrote the committed step');
        }
        if ($case === 'service.revoked-update') {
            wcCheck($s->fresh()->service_title === 'Synthetic service', 'Revoked service edit persisted');
        }
        if ($case === 'notification.revoked-role') {
            app(RbacAdministration::class)->assign($root, $staff->fresh(), ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
        }
        if (str_starts_with($case, 'corporate-profile.')) {
            $firstSave = $case === 'corporate-profile.concurrent-create';
            wcCheck(CorporateProfile::count() === 1, 'Expected exactly one corporate profile after the race');
            wcCheck(CorporateProfile::current()->values[0]['title'] === ($firstSave ? 'First saved value' : 'Committed value'), 'Stale edit overwrote the committed profile value');
            wcCheck(DB::table('security_audit_logs')->where('action', 'corporate_profile.updated')->count() === ($firstSave ? 1 : 2), 'Profile audit did not remain atomic');
        }
        if ($case === 'employee.stale-photo') {
            $disk = Storage::disk('public');
            $final = $employee->fresh();
            wcCheck($final->employee_name === 'Committed Employee' && $final->file_path !== 'employee_images/previous.png', 'Stale employee edit won the race');
            wcCheck($disk->exists($final->file_path) && $disk->get('employee_images/previous.png') === 'Synthetic previous portrait', 'Committed or prior portrait was lost');
            wcCheck(count($disk->allFiles('employee_images')) === 2, 'Losing staged portrait was not discarded');
        }
        $runner->pass($case, 'Independent real transactions and explicit worker barriers verified');
    }
    wcSay('Database: '.DB::selectOne('select version() as version')->version.'; isolation: '.DB::selectOne('select @@tx_isolation as isolation_level')->isolation_level);
});
