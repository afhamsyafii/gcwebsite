<?php

use App\Jobs\ProcessPasswordRecovery;
use App\Models\Career;
use App\Models\CompanyDetails;
use App\Models\Contact;
use App\Models\ContactReceipt;
use App\Models\CustomForm;
use App\Models\Faq;
use App\Models\FormSubmission;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\Notification as StaffNotice;
use App\Models\RecaptchaSetting;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Forms\CaptchaScope;
use App\Services\Forms\Recaptcha;
use App\Services\StaffInvitations;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

const CAPTCHA_ENDPOINT_FIXTURE = 'https://www.google.com/recaptcha/api/siteverify';

function captchaSettings(array $scopes, array $overrides = []): RecaptchaSetting
{
    $row = (new RecaptchaSetting)->forceFill($overrides + [
        'id' => 1, 'enabled' => true, 'public_forms' => false, 'type' => 'v2_checkbox',
        'site_key' => 'synthetic-site', 'secret_key' => 'synthetic-secret-fixture',
        'hostnames' => ['goldcheers.com.my', 'www.goldcheers.com.my'],
        'protected_scopes' => array_fill_keys($scopes, true), 'version' => 1,
    ]);
    $row->save();

    return $row;
}

function captchaPayload(array $overrides = []): array
{
    return $overrides + ['success' => true, 'hostname' => 'goldcheers.com.my', 'challenge_ts' => now()->toIso8601String()];
}

function captchaFormToken($test, string $path): string
{
    preg_match('/name="submission_token" value="([^"]+)"/', $test->get($path)->assertOk()->getContent(), $matches);
    expect($matches)->toHaveCount(2);

    return html_entity_decode($matches[1], ENT_QUOTES);
}

function captchaRoot(): User
{
    $actor = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $actor->id, '--reviewed' => true]);

    return $actor->fresh();
}

beforeEach(function () {
    Http::preventStrayRequests();
    CompanyDetails::firstOrCreate(['company_name' => 'Synthetic CAPTCHA test'], ['brand_name' => 'Gold-Cheers']);
    config(['mail.default' => 'array', 'queue.default' => 'database']);
});

it('rejects malformed or missing challenges without making a provider request', function ($token) {
    captchaSettings(['contact']);
    Http::fake([CAPTCHA_ENDPOINT_FIXTURE => Http::response(captchaPayload())]);
    expect(fn () => app(Recaptcha::class)->verifyFor(CaptchaScope::Contact, $token))->toThrow(ValidationException::class);
    Http::assertNothingSent();
})->with(fn () => [[null], [''], ['   '], [['bad shape']], [str_repeat('x', 8193)]]);

it('rejects invalid provider outcomes without retrying or sending identity fields', function (string $case) {
    captchaSettings(['contact']);
    $payload = match ($case) {
        'hostname' => captchaPayload(['hostname' => 'goldcheers.com.my.example.test']),
        'old' => captchaPayload(['challenge_ts' => now()->subSeconds(121)->toIso8601String()]),
        'future' => captchaPayload(['challenge_ts' => now()->addSeconds(11)->toIso8601String()]),
        'invalid clock' => captchaPayload(['challenge_ts' => '2026-02-31T00:00:00Z']),
        'relative clock' => captchaPayload(['challenge_ts' => 'now']),
        'nonboolean' => captchaPayload(['success' => 'true']),
        'duplicate' => captchaPayload(['success' => false, 'error-codes' => ['timeout-or-duplicate']]),
        'credentials' => captchaPayload(['success' => false, 'error-codes' => ['invalid-input-secret']]),
        'errors' => captchaPayload(['error-codes' => ['over-quota']]),
        'malformed errors' => captchaPayload(['error-codes' => false]),
        'malformed JSON' => 'invalid JSON',
        default => captchaPayload(),
    };
    $attempts = 0;
    Http::fake(function ($request) use ($case, $payload, &$attempts) {
        $attempts++;
        expect($request->url())->toBe(CAPTCHA_ENDPOINT_FIXTURE);
        expect(array_keys($request->data()))->toEqualCanonicalizing(['secret', 'response']);
        if ($case === 'timeout') {
            throw new ConnectionException('Synthetic timeout');
        }

        return Http::response($payload, $case === 'http status' ? 503 : 200);
    });
    expect(fn () => app(Recaptcha::class)->verifyFor(CaptchaScope::Contact, 'synthetic-challenge'))->toThrow(ValidationException::class);
    expect($attempts)->toBe(1);
})->with(['hostname', 'old', 'future', 'invalid clock', 'relative clock', 'nonboolean', 'duplicate', 'credentials', 'errors', 'malformed errors', 'malformed JSON', 'timeout', 'http status']);

it('fails closed with unavailable keys and honors exact separately configured deployment hostnames', function () {
    captchaSettings(['contact'], ['secret_key' => null]);
    Http::fake([CAPTCHA_ENDPOINT_FIXTURE => Http::sequence()->push(captchaPayload(['hostname' => 'stage.example.test']))->push(captchaPayload(['hostname' => 'other.example.test']))]);
    $captcha = app(Recaptcha::class);
    expect(fn () => $captcha->verifyFor(CaptchaScope::Contact, 'token'))->toThrow(ValidationException::class);
    Http::assertNothingSent();

    $this->app->instance('env', 'staging');
    config(['recaptcha.non_production' => ['hostnames' => ['stage.example.test', '*.example.test', 'goldcheers.com.my'], 'site_key' => 'synthetic-stage', 'secret_key' => 'synthetic-stage-secret']]);
    expect($captcha->hostnames($captcha->settings()))->toBe(['stage.example.test']);
    expect($captcha->verifyFor(CaptchaScope::Contact, 'token'))->toBeString();
    expect(fn () => $captcha->verifyFor(CaptchaScope::Contact, 'token'))->toThrow(ValidationException::class);

    $this->app->instance('env', 'production');
    RecaptchaSetting::firstOrFail()->update(['site_key' => '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI', 'secret_key' => 'synthetic-production-fixture']);
    expect($captcha->hostnames($captcha->settings()))->toBe(['goldcheers.com.my', 'www.goldcheers.com.my']);
    expect(fn () => $captcha->verifyFor(CaptchaScope::Contact, 'token'))->toThrow(ValidationException::class);
    Http::assertSentCount(2);
});

it('enforces independent contact and quote scopes while leaving bound receipts idempotent', function () {
    captchaSettings(['contact', 'service_quote']);
    Http::fake([CAPTCHA_ENDPOINT_FIXTURE => Http::response(captchaPayload())]);
    $service = Service::create(['service_title' => 'Synthetic Quote', 'service_slug' => 'captcha-quote', 'service_desc' => 'Synthetic', 'service_content' => '<p>Details</p>', 'file_path' => '', 'service_icon' => 'bi bi-briefcase']);
    $fields = ['full_name' => 'Synthetic Caller', 'email' => 'caller@example.test', 'phone' => '0123', 'subject' => 'Synthetic enquiry', 'message' => 'Synthetic private contents'];
    foreach (['/contact-us' => null, '/services/'.$service->service_slug => $service->id] as $path => $serviceId) {
        if ($serviceId) {
            $this->travel(61)->seconds();
            unset($fields['subject']);
        }
        $fields['submission_token'] = captchaFormToken($this, $path);
        $before = Contact::count();
        $this->postJson($path, $fields)->assertUnprocessable()->assertJsonValidationErrors('g-recaptcha-response');
        expect(Contact::count())->toBe($before);
        $this->post($path, $fields + ['g-recaptcha-response' => 'synthetic-challenge'])->assertRedirect($path);
        $this->post($path, $fields)->assertRedirect($path);
        expect(Contact::count())->toBe($before + 1);
    }
    expect(ContactReceipt::where('kind', 'quote')->sole()->service_id)->toBe($service->id);
    expect(StaffNotice::count())->toBe(2);
    Http::assertSentCount(2);
    Http::assertSent(fn ($request) => array_keys($request->data()) === ['secret', 'response']);
});

it('checks recruitment verification before persisting any attachment or receipt', function () {
    Storage::fake('local');
    captchaSettings(['career_application']);
    Http::fake([CAPTCHA_ENDPOINT_FIXTURE => Http::response(captchaPayload())]);
    $career = Career::create(['uuid' => Str::uuid(), 'career_title' => 'Synthetic Vacancy', 'slug' => 'synthetic-captcha-vacancy', 'career_description' => '<p>Synthetic role</p>', 'status' => 'open']);
    $url = '/careers/'.$career->slug.'/apply';
    $payload = fn () => ['submission_token' => $this->app['session']->get('careers.tokens.'.$career->id.'.token'), 'consent' => '1',
        'full_name' => 'Synthetic Applicant', 'email' => 'synthetic@example.test', 'phone' => '0000', 'address' => 'Synthetic address',
        'resume_path' => UploadedFile::fake()->createWithContent('synthetic.pdf', '%PDF-1.4 synthetic recruitment fixture')];

    captchaFormToken($this, $url);
    $this->postJson($url, $payload())->assertUnprocessable()->assertJsonValidationErrors('g-recaptcha-response');
    $this->assertDatabaseCount('career_applications', 0)->assertDatabaseCount('career_submission_receipts', 0)->assertDatabaseCount('notifications', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
    $this->post($url, $payload() + ['g-recaptcha-response' => 'synthetic-challenge'])->assertRedirect('/careers');
    $this->assertDatabaseCount('career_applications', 1);
    expect(Storage::disk('local')->allFiles())->toHaveCount(1);
});

it('protects public custom forms and allows a verified receipt replay without consuming another challenge', function () {
    captchaSettings(['custom_forms']);
    Http::fake([CAPTCHA_ENDPOINT_FIXTURE => Http::response(captchaPayload())]);
    $form = CustomForm::create(['title' => 'Synthetic protected form', 'slug' => 'synthetic-protected', 'status' => 'published', 'success_message' => 'Received', 'requires_recaptcha' => false]);
    $path = '/forms/'.$form->slug;
    $fields = ['submission_token' => captchaFormToken($this, $path), 'form_context' => $form->id];
    $this->postJson($path, $fields)->assertUnprocessable()->assertJsonValidationErrors('g-recaptcha-response');
    $first = $this->postJson($path, $fields + ['g-recaptcha-response' => 'synthetic-challenge'])->assertOk()->json('reference');
    $this->postJson($path, $fields)->assertOk()->assertJsonPath('reference', $first);
    expect(FormSubmission::count())->toBe(1);
    Http::assertSentCount(1);
});

it('rechecks credentials after Google verification and requires a new challenge after rollback', function () {
    $settings = captchaSettings(['contact']);
    $path = '/contact-us';
    $fields = ['submission_token' => captchaFormToken($this, $path), 'full_name' => 'Synthetic Caller', 'email' => 'caller@example.test', 'phone' => '0123', 'subject' => 'Synthetic enquiry', 'message' => 'Synthetic'];
    $rotate = true;
    Http::fake(function () use ($settings, &$rotate) {
        if ($rotate) {
            $settings->update(['version' => $settings->version + 1]);
            $rotate = false;
        }

        return Http::response(captchaPayload());
    });
    $this->postJson($path, $fields + ['g-recaptcha-response' => 'synthetic-first'])->assertUnprocessable()->assertJsonValidationErrors('g-recaptcha-response');
    expect(Contact::count())->toBe(0);

    StaffNotice::creating(fn () => throw new RuntimeException('Synthetic rollback'));
    try {
        $this->post($path, $fields + ['g-recaptcha-response' => 'synthetic-second'])->assertStatus(503);
        expect(ContactReceipt::count())->toBe(0);
    } finally {
        StaffNotice::flushEventListeners();
    }
    $this->postJson($path, $fields)->assertUnprocessable()->assertJsonValidationErrors('g-recaptcha-response');
    $this->post($path, $fields + ['g-recaptcha-response' => 'synthetic-fresh'])->assertRedirect();
    expect(ContactReceipt::count())->toBe(1);
});

it('requires separate challenges for Knowledge Center and FAQ feedback without changing deduplication', function () {
    captchaSettings(['knowledge_feedback', 'faq_feedback']);
    Http::fake([CAPTCHA_ENDPOINT_FIXTURE => Http::response(captchaPayload())]);
    $category = KnowledgeCategory::create(['name' => 'Synthetic Topics', 'slug' => 'synthetic-captcha-topic']);
    $common = ['category_id' => $category->id, 'slug' => 'synthetic-captcha-content', 'status' => 'published', 'published_at' => now()->subDay()];
    $article = KnowledgeArticle::create($common + ['title' => 'Synthetic guide', 'excerpt' => 'Synthetic guidance', 'content' => '<p>Guide</p>']);
    $faq = Faq::create($common + ['question' => 'Synthetic question?', 'answer' => '<p>Answer</p>']);
    foreach (['knowledge-center' => $article, 'faqs' => $faq] as $prefix => $record) {
        $page = '/'.$prefix.'/'.$record->slug;
        $this->get($page)->assertOk()->assertSee('data-captcha-deferred', false);
        $this->postJson($page.'/feedback', ['helpful' => '1'])->assertUnprocessable()->assertJsonValidationErrors('g-recaptcha-response');
        expect($record->feedback()->count())->toBe(0);
        $this->post($page.'/feedback', ['helpful' => '1', 'g-recaptcha-response' => 'synthetic-challenge'])->assertRedirect($page);
        expect($record->feedback()->count())->toBe(1);
    }
});

it('verifies login and reset actions before session changes and recovery notifications', function () {
    captchaSettings(['login', 'forgot_password', 'reset_password']);
    config(['queue.default' => 'database']);
    Notification::fake();
    Http::fake([CAPTCHA_ENDPOINT_FIXTURE => Http::sequence()
        ->push(captchaPayload(['success' => false]))
        ->push(captchaPayload(['challenge_ts' => now()->subMinutes(3)->toIso8601String()]))
        ->push(captchaPayload())->push(captchaPayload())->push(captchaPayload())]);
    $user = User::factory()->create(['password' => Hash::make('synthetic-old-password')]);
    $login = ['email' => $user->email, 'password' => 'synthetic-old-password'];
    $this->postJson('/login', $login)->assertUnprocessable()->assertJsonValidationErrors('g-recaptcha-response');
    $this->assertGuest();
    foreach ([[], ['g-recaptcha-response' => 'synthetic-invalid-recovery'], ['g-recaptcha-response' => 'synthetic-expired-recovery']] as $challenge) {
        $this->postJson('/forgot-password', ['email' => $user->email] + $challenge)->assertUnprocessable()->assertJsonValidationErrors('g-recaptcha-response');
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        Notification::assertNothingSent();
        $this->assertDatabaseCount('jobs', 0);
    }
    $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email, 'g-recaptcha-response' => 'synthetic-recovery'])->assertRedirect('/forgot-password');
    $this->assertDatabaseCount('password_reset_tokens', 0);
    Notification::assertNothingSent();
    $this->artisan('queue:work', ['connection' => 'database', '--queue' => ProcessPasswordRecovery::QUEUE, '--once' => true])->assertExitCode(0);
    $token = Notification::sent($user, ResetPassword::class)->sole()->token;
    expect(Password::tokenExists($user, $token))->toBeTrue();
    $new = 'synthetic-replaced-password';
    $reset = ['email' => $user->email, 'token' => $token, 'password' => $new, 'password_confirmation' => $new];
    $this->postJson('/reset-password', $reset)->assertUnprocessable()->assertJsonValidationErrors('g-recaptcha-response');
    expect(Hash::check($login['password'], $user->fresh()->password))->toBeTrue();
    $this->post('/reset-password', $reset + ['g-recaptcha-response' => 'synthetic-reset'])->assertRedirect('/login');
    expect(Password::tokenExists($user, $token))->toBeFalse();
    $this->post('/login', ['email' => $user->email, 'password' => $new, 'g-recaptcha-response' => 'synthetic-login'])->assertRedirect();
    $this->assertAuthenticatedAs($user);
    Http::assertSentCount(5);
});

it('rejects recovery authorization after CAPTCHA settings rotate during provider verification', function () {
    $settings = captchaSettings(['forgot_password']);
    config(['queue.default' => 'database']);
    $user = User::factory()->create();
    Notification::fake();
    Http::fake(function () use ($settings) {
        $settings->update(['secret_key' => 'synthetic-rotated-secret', 'version' => 2]);

        return Http::response(captchaPayload());
    });

    $this->postJson('/forgot-password', ['email' => $user->email, 'g-recaptcha-response' => 'synthetic-stale-challenge'])
        ->assertUnprocessable()->assertJsonValidationErrors('g-recaptcha-response');
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    Notification::assertNothingSent();
    $this->assertDatabaseCount('jobs', 0);
});

it('requires verification before accepting an otherwise valid staff invitation', function () {
    $root = captchaRoot();
    captchaSettings(['staff_invitation']);
    Http::fake([CAPTCHA_ENDPOINT_FIXTURE => Http::response(captchaPayload())]);
    $invitation = app(StaffInvitations::class)->create($root, $root->auth_version, ['name' => 'Synthetic Staff', 'email' => 'synthetic-staff@example.test', 'role_ids' => [Role::findByName('Viewer')->id]]);
    $token = str_repeat('c', 64);
    Rbac::mutate(fn () => $invitation->forceFill(['token_hash' => hash('sha256', $token)])->save());
    $data = ['invitation_token' => $token, 'email' => $invitation->email, 'password' => 'synthetic-staff-password', 'password_confirmation' => 'synthetic-staff-password'];
    $path = route('staff.invitation.accept', $invitation);
    $this->postJson($path, $data)->assertUnprocessable()->assertJsonValidationErrors('g-recaptcha-response');
    $this->assertDatabaseMissing('users', ['email' => $invitation->email]);
    $this->postJson($path, $data + ['g-recaptcha-response' => 'synthetic-invite'])->assertOk();
    expect($invitation->fresh()->accepted_user_id)->not->toBeNull();
});

it('permits ordinary unprotected forms and applies an independent login verification limit', function () {
    $settings = captchaSettings([], ['enabled' => false]);
    $this->get('/contact-us')->assertOk()->assertDontSee('data-captcha-slot');
    $this->get('/login')->assertOk()->assertDontSee('data-captcha-slot');
    $this->get('/')->assertOk()->assertDontSee('recaptcha/api.js', false);
    $settings->update(['enabled' => true, 'protected_scopes' => ['login' => true]]);
    Http::fake([CAPTCHA_ENDPOINT_FIXTURE => Http::response(captchaPayload())]);
    for ($i = 0; $i < 10; $i++) {
        $this->postJson('/login', ['email' => "synthetic{$i}@example.test", 'password' => 'synthetic-password'])->assertUnprocessable();
    }
    $this->postJson('/login', ['email' => 'synthetic@example.test', 'password' => 'synthetic-password', 'g-recaptcha-response' => 'synthetic-last'])->assertStatus(429);
    Http::assertNothingSent();
});

it('keeps credentials confidential, rejects unauthorized settings changes and preserves legacy scopes during CLI recovery', function () {
    $row = captchaSettings(['contact', 'login', 'forgot_password', 'reset_password', 'staff_invitation'], ['public_forms' => true]);
    $before = $row->getRawOriginal('secret_key');
    $root = captchaRoot();
    $this->actingAs(User::factory()->create())->get('/admin/recaptcha')->assertForbidden();
    $this->actingAs($root)->get('/admin/recaptcha')->assertOk()->assertDontSee('synthetic-secret-fixture');
    expect($row->toArray())->not->toHaveKey('secret_key');
    $this->artisan('recaptcha:recover-auth')->assertExitCode(1);
    $this->artisan('recaptcha:recover-auth', ['--reviewed' => true])->assertExitCode(0);
    $row->refresh();
    expect($row->protected_scopes)->toBe(['contact' => true]);
    expect($row->getRawOriginal('secret_key'))->toBe($before);
    expect($row->public_forms)->toBeTrue();
    expect($row->version)->toBe(2);
    expect(DB::table('security_audit_logs')->where('action', 'forms.captcha.auth_recovery')->exists())->toBeTrue();
});
