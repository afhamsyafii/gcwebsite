<?php

use App\Http\Controllers\Forms\SubmissionController;
use App\Jobs\SendFormDelivery;
use App\Models\CompanyDetails;
use App\Models\CustomForm;
use App\Models\FormDelivery;
use App\Models\FormSubmission;
use App\Models\Page;
use App\Models\RecaptchaSetting;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Forms\FieldSchema;
use App\Services\Forms\FormAdministration;
use App\Services\Forms\PrivateFiles;
use App\Services\Forms\Recaptcha;
use App\Services\Forms\SubmissionAdministration;
use App\Services\RbacAdministration;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function formsRoot(): User
{
    CompanyDetails::firstOrCreate(['company_name' => 'Forms test'], ['brand_name' => 'Gold-Cheers']);
    $user = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $user->id, '--reviewed' => true]);

    return $user->fresh();
}
function formsFields(): array
{
    return [['key' => 'name', 'type' => 'text', 'label' => 'Your name', 'required' => true], ['key' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => true]];
}
function formsData(array $overrides = []): array
{
    return array_replace(['title' => 'Contact Gold-Cheers', 'slug' => 'contact-gold-cheers', 'status' => 'published', 'submit_button_text' => 'Send enquiry', 'success_message' => 'Thank you for your enquiry.', 'accepts_submissions' => true, 'requires_recaptcha' => false, 'retention_action' => 'archive', 'field_definitions' => json_encode(formsFields()), 'notification_subject' => 'New Gold-Cheers enquiry', 'notification_message' => 'Review the new receipt.'], $overrides);
}
function formsFixture(User $root, array $overrides = [], ?array $fields = null): CustomForm
{
    $data = formsData($overrides);
    unset($data['field_definitions'],$data['notification_subject'],$data['notification_message']);
    $data['settings'] = $overrides['settings'] ?? [];

    return app(FormAdministration::class)->save($root, $root->auth_version, null, $data, app(FieldSchema::class)->definitions($fields ?? formsFields()), null)->fresh();
}
function formsToken($test, CustomForm $form): string
{
    $html = $test->get('/forms/'.$form->slug)->assertOk()->getContent();
    preg_match('/name="submission_token" value="([^"]+)"/', $html, $m);
    expect($m)->toHaveCount(2);

    return html_entity_decode($m[1], ENT_QUOTES);
}
function formsSend($test, CustomForm $form, array $values = [], ?string $token = null)
{
    $token ??= formsToken($test, $form);

    return $test->post('/forms/'.$form->slug, ['submission_token' => $token, 'values' => $values ?: ['name' => 'Visitor', 'email' => 'visitor@example.test'], 'form_context' => (string) $form->id]);
}

function formsRealUpload(string $name, string $bytes): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'gc-forms-upload-');
    file_put_contents($path, $bytes);

    return new UploadedFile($path, $name, null, null, true);
}

beforeEach(function () {
    Storage::fake('form_uploads');
    Queue::fake();
    Http::preventStrayRequests();
});

it('creates edits previews duplicates and archives forms without losing submissions', function () {
    $root = formsRoot();
    $this->actingAs($root)->get('/admin/forms/create')->assertOk()->assertSee('Visual field builder');
    $this->post('/admin/forms', formsData(['status' => 'draft']))->assertSessionHasNoErrors();
    $form = CustomForm::firstOrFail();
    $this->get('/admin/forms/'.$form->id.'/preview')->assertOk()->assertSee('Submissions are disabled');
    $this->get('/forms/'.$form->slug)->assertNotFound();
    $this->put('/admin/forms/'.$form->id, formsData(['_version' => $form->version]))->assertSessionHasNoErrors();
    $form->refresh();
    formsSend($this, $form)->assertRedirect();
    $submission = FormSubmission::firstOrFail();
    $snapshot = $submission->values;
    $this->put('/admin/forms/'.$form->id, formsData(['_version' => $form->version, 'field_definitions' => json_encode([['key' => 'question', 'type' => 'textarea', 'label' => 'Changed question']])]))->assertSessionHasNoErrors();
    expect($submission->fresh()->values)->toBe($snapshot);
    $this->post('/admin/forms/'.$form->id.'/duplicate')->assertRedirect();
    $copy = CustomForm::where('id', '!=', $form->id)->firstOrFail();
    expect($copy->status)->toBe('draft');
    expect($copy->submission_count)->toBe(0);
    $this->delete('/admin/forms/'.$form->id, ['_version' => $form->fresh()->version])->assertRedirect();
    $this->assertSoftDeleted('forms', ['id' => $form->id]);
    expect($submission->fresh()->values)->toBe($snapshot);
    $this->get('/forms/'.$form->slug)->assertNotFound();
});

it('keeps all new permissions unassigned to ordinary default roles and ignores obsolete flags', function (string $role) {
    $root = formsRoot();
    $u = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $u, ['roles' => [Role::findByName($role)->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($u->fresh());
    foreach (['/admin/forms', '/admin/forms/create', '/admin/form-submissions', '/admin/recaptcha'] as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->post('/admin/forms', formsData())->assertForbidden();
    expect(Rbac::catalog())->toContain('forms.view', 'forms.create', 'forms.update', 'forms.publish', 'forms.archive',
        'submissions.view', 'submissions.update', 'submissions.download', 'submissions.export', 'submissions.anonymize', 'recaptcha.manage');
    expect(Schema::hasColumn('users', 'can_manage_forms'))->toBeFalse();
    expect(Schema::hasColumn('users', 'can_manage_form_security'))->toBeFalse();
})->with(['Administrator', 'Editor', 'Author', 'Viewer']);

it('denies guests and ordinary users on every sensitive Forms route', function () {
    $root = formsRoot();
    $f = formsFixture($root);
    formsSend($this, $f)->assertRedirect();
    $s = FormSubmission::firstOrFail();
    foreach (['/admin/forms', '/admin/forms/create', '/admin/forms/'.$f->id.'/edit', '/admin/forms/'.$f->id.'/preview', '/admin/form-submissions', '/admin/form-submissions/export', '/admin/form-submissions/'.$s->id, '/admin/form-submissions/'.$s->id.'/files/0', '/admin/recaptcha'] as $url) {
        $this->get($url)->assertRedirect('/login');
    }
    $this->actingAs(User::factory()->create());
    foreach (['/admin/forms', '/admin/form-submissions', '/admin/recaptcha'] as $url) {
        $this->get($url)->assertForbidden();
    }
});

it('enforces publication privileges latest form state and optimistic conflict checks', function () {
    $root = formsRoot();
    $role = Rbac::mutate(function () {
        $r = Role::create(['name' => 'Form Drafter', 'guard_name' => 'web']);
        $r->syncPermissions(['forms.view', 'forms.create', 'forms.update']);

        return $r;
    });
    $user = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $user, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($user->fresh())->post('/admin/forms', formsData())->assertForbidden();
    $this->post('/admin/forms', formsData(['status' => 'draft']))->assertSessionHasNoErrors();
    $f = CustomForm::firstOrFail();
    $old = $f->version;
    app(FormAdministration::class)->save($root->fresh(), $root->fresh()->auth_version, $f->id, array_diff_key(formsData(), ['field_definitions' => 1, 'notification_subject' => 1, 'notification_message' => 1]) + ['settings' => []], formsFields(), $f->version);
    $this->put('/admin/forms/'.$f->id, formsData(['status' => 'draft', '_version' => $old]))->assertForbidden();
    $this->actingAs($root->fresh())->put('/admin/forms/'.$f->id, formsData(['_version' => $old]))->assertStatus(409);
});

it('validates field definitions and prevents conditional tampering', function () {
    $schema = app(FieldSchema::class);
    $fields = $schema->definitions([['key' => 'kind', 'type' => 'select', 'label' => 'Kind', 'options' => ['yes', 'no']], ['key' => 'detail', 'type' => 'text', 'label' => 'Details', 'required' => true, 'condition' => ['key' => 'kind', 'value' => 'yes']], ['key' => 'fixed', 'type' => 'hidden', 'label' => 'Fixed', 'default' => 'server-value']]);
    expect($schema->values($fields, ['kind' => 'no', 'detail' => 'ignored', 'fixed' => 'attacker']))->toBe(['kind' => 'no', 'fixed' => 'server-value']);
    expect(fn () => $schema->values($fields, ['kind' => 'yes']))->toThrow(ValidationException::class);
    expect(fn () => $schema->values($fields, ['kind' => ['bad']]))->toThrow(ValidationException::class);
    expect(fn () => $schema->definitions([['key' => 'bad', 'type' => 'text', 'label' => 'Bad', 'condition' => ['key' => 'future', 'value' => 'yes']]]))->toThrow(ValidationException::class);
    expect(fn () => $schema->values($fields, ['unexpected' => 'x']))->toThrow(ValidationException::class);
});

it('supports each scalar and choice field validator', function (string $type, mixed $value) {
    $f = ['key' => 'value', 'type' => $type, 'label' => 'Value', 'required' => true];
    if (in_array($type, ['select', 'radio', 'checkboxes'])) {
        $f['options'] = ['a', 'b'];
    }
    $schema = app(FieldSchema::class);
    $fields = $schema->definitions([$f]);
    expect($schema->values($fields, ['value' => $value]))->toHaveKey('value');
})->with([['text', 'hello'], ['textarea', 'words'], ['email', 'v@example.test'], ['phone', '+60 123'], ['number', '12.5'], ['date', '2026-11-19'], ['time', '12:30'], ['select', 'a'], ['radio', 'b'], ['checkboxes', ['a', 'b']], ['checkbox', '1'], ['consent', '1'], ['url', 'https://goldcheers.com.my']]);

it('accepts an idempotent receipt exactly once and rejects session version and expiry tampering', function () {
    $root = formsRoot();
    $f = formsFixture($root);
    $token = formsToken($this, $f);
    formsSend($this, $f, [], $token)->assertRedirect();
    $ref = FormSubmission::first()->submission_reference;
    formsSend($this, $f, ['name' => 'Changed', 'email' => 'changed@example.test'], $token)->assertRedirect();
    expect(FormSubmission::count())->toBe(1);
    expect($f->fresh()->submission_count)->toBe(1);
    expect(FormSubmission::first()->submission_reference)->toBe($ref);
    $this->post('/forms/'.$f->slug, ['submission_token' => 'invalid', 'values' => []])->assertSessionHasErrors('submission_token');
    $token = formsToken($this, $f);
    $this->withSession(['_token' => 'changed-session']);
    formsSend($this, $f, [], $token)->assertSessionHasErrors('submission_token');
    $token = formsToken($this, $f);
    $this->travel(121)->minutes();
    formsSend($this, $f, [], $token)->assertSessionHasErrors('submission_token');
});

it('enforces availability limits schema changes and closed-form visibility', function () {
    $root = formsRoot();
    $f = formsFixture($root, ['submission_limit' => 1]);
    $token = formsToken($this, $f);
    formsSend($this, $f, [], $token)->assertRedirect();
    $this->get('/forms/'.$f->slug)->assertOk()->assertSee('not currently accepting');
    formsSend($this, $f, [], $token)->assertRedirect();
    $f->submission_limit = null;
    $f->save();
    $token = formsToken($this, $f);
    $f->version++;
    $f->save();
    formsSend($this, $f, [], $token)->assertSessionHasErrors('submission_token');
    $f->ends_at = now()->subMinute();
    $f->save();
    $this->get('/forms/'.$f->slug)->assertSee('not currently accepting');
});

it('stores verified private attachments and requires download authority', function () {
    $root = formsRoot();
    $fields = formsFields();
    $fields[] = ['key' => 'document', 'type' => 'file', 'label' => 'Document', 'required' => true, 'extensions' => ['pdf'], 'max_kb' => 100];
    $f = formsFixture($root, [], $fields);
    formsSend($this, $f, ['name' => 'Visitor', 'email' => 'v@example.test', 'document' => UploadedFile::fake()->createWithContent('report.pdf', "%PDF-1.4\nsynthetic\n%%EOF")])->assertRedirect();
    $s = FormSubmission::firstOrFail();
    expect(Storage::disk('form_uploads')->exists($s->files[0]['path']))->toBeTrue();
    $this->get('/storage/'.$s->files[0]['path'])->assertForbidden();
    $this->actingAs($root)->get('/admin/form-submissions/'.$s->id.'/files/0')->assertOk()->assertHeader('Content-Type', 'application/octet-stream')->assertHeader('X-Content-Type-Options', 'nosniff');
    $s->files = [['path' => '../../.env', 'name' => 'bad', 'size' => 1, 'label' => 'Bad']];
    $s->save();
    $this->get('/admin/form-submissions/'.$s->id.'/files/0')->assertNotFound();
});

it('rejects executable mismatched and oversized uploads', function (string $name, string $bytes) {
    $root = formsRoot();
    $f = formsFixture($root, [], [['key' => 'file', 'type' => 'file', 'label' => 'File', 'extensions' => ['pdf'], 'max_kb' => 1]]);
    formsSend($this, $f, ['file' => formsRealUpload($name, $bytes)])->assertSessionHasErrors();
    expect(FormSubmission::count())->toBe(0);
})->with([['shell.php', '<?php inert_fixture();'], ['fake.pdf', 'plain invalid PDF'], ['large.pdf', "%PDF-1.4\n".str_repeat('x', 2000)]]);

it('preserves accepted data after queue admission failure and tracks safe delivery claims', function () {
    $root = formsRoot();
    $f = formsFixture($root, ['settings' => ['recipient_ids' => [$root->id], 'acknowledgment_field' => 'email', 'acknowledgment_message' => 'Gold-Cheers received your message.']]);
    Queue::shouldReceive('connection')->andThrow(new RuntimeException('synthetic queue unavailable'));
    formsSend($this, $f)->assertRedirect();
    $s = FormSubmission::firstOrFail();
    expect(FormDelivery::count())->toBe(2);
    expect($s->values)->not->toBeEmpty();
    expect(DB::table('form_deliveries')->first()->recipient)->not->toContain('@');
    Mail::shouldReceive('raw')->twice()->andReturnNull();
    foreach (FormDelivery::all() as $d) {
        (new SendFormDelivery($d->id))->handle();
        (new SendFormDelivery($d->id))->handle();
    }
    expect(FormDelivery::where('status', 'sent')->count())->toBe(2);
});

it('does not automatically resend ambiguous SMTP or crashed delivery outcomes', function () {
    $root = formsRoot();
    $f = formsFixture($root, ['settings' => ['recipient_ids' => [$root->id]]]);
    formsSend($this, $f)->assertRedirect();
    $d = FormDelivery::firstOrFail();
    Mail::shouldReceive('raw')->once()->andThrow(new RuntimeException('synthetic ambiguous transport outcome'));
    (new SendFormDelivery($d->id))->handle();
    expect($d->fresh()->status)->toBe('uncertain');
    (new SendFormDelivery($d->id))->handle();
    $this->artisan('forms:delivery-resolve', ['id' => $d->id, '--outcome' => 'retry'])->assertFailed();
    $this->artisan('forms:delivery-resolve', ['id' => $d->id, '--outcome' => 'retry', '--reviewed' => true])->assertSuccessful();
    expect($d->fresh()->status)->toBe('pending');
});

it('cancels notifications after recipient privilege revocation or anonymization', function () {
    $root = formsRoot();
    $f = formsFixture($root, ['settings' => ['recipient_ids' => [$root->id]]]);
    formsSend($this, $f)->assertRedirect();
    $d = FormDelivery::first();
    Mail::shouldReceive('raw')->never();
    app(SubmissionAdministration::class)->anonymize($root, $root->auth_version, FormSubmission::first()->id);
    (new SendFormDelivery($d->id))->handle();
    expect(FormDelivery::count())->toBe(0);
});

it('blocks access on failed purge and completes removal with snapshots retained for retry', function () {
    $root = formsRoot();
    $f = formsFixture($root, [], [['key' => 'file', 'type' => 'file', 'label' => 'Document', 'extensions' => ['pdf']]]);
    formsSend($this, $f, ['file' => UploadedFile::fake()->createWithContent('f.pdf', "%PDF-1.4\nfixture")])->assertRedirect();
    $s = FormSubmission::firstOrFail();
    $snapshot = $s->values;
    $real = app(PrivateFiles::class);
    $proxy = Mockery::mock($real)->makePartial();
    $proxy->shouldReceive('remove')->once()->andReturnFalse();
    app()->instance(PrivateFiles::class, $proxy);
    $this->actingAs($root)->delete('/admin/form-submissions/'.$s->id)->assertStatus(503);
    expect($s->fresh()->values)->toBe($snapshot);
    expect($s->fresh()->anonymization_pending_at)->not->toBeNull();
    $this->get('/admin/form-submissions/'.$s->id)->assertDontSee('Document');
    $this->get('/admin/form-submissions/'.$s->id.'/files/0')->assertNotFound();
    $this->get('/admin/form-submissions/export')->assertDontSee('Document');
    app()->instance(PrivateFiles::class, $real);
    $this->delete('/admin/form-submissions/'.$s->id)->assertRedirect();
    expect($s->fresh()->values)->toBe([]);
    expect($s->fresh()->files)->toBe([]);
    expect(Storage::disk('form_uploads')->allFiles())->toBe([]);
});

it('escapes CSV formulas values labels and form names and enforces export permission', function () {
    $root = formsRoot();
    $f = formsFixture($root, ['title' => '=Formula form'], [['key' => 'answer', 'type' => 'text', 'label' => '+Formula label']]);
    formsSend($this, $f, ['answer' => ' =HYPERLINK("inert")'])->assertRedirect();
    $csv = $this->actingAs($root)->get('/admin/form-submissions/export')->assertOk()->getContent();
    expect($csv)->toContain("'=Formula form")->toContain("'+Formula label")->toContain("'=HYPERLINK");
    $this->get('/admin/form-submissions?search=HYPERLINK')->assertOk()->assertSee(FormSubmission::first()->submission_reference);
});

it('stores CAPTCHA secrets encrypted rejects wrong hosts and never enables authentication CAPTCHA', function () {
    $root = formsRoot();
    $this->actingAs($root)->put('/admin/recaptcha', ['enabled' => true, 'type' => 'v2_checkbox', 'site_key' => 'synthetic-site', 'secret_key' => 'synthetic-secret', 'public_forms' => true, 'hostnames' => 'goldcheers.com.my', '_version' => 0])->assertSessionHasNoErrors();
    expect(DB::table('recaptcha_settings')->value('secret_key'))->not->toContain('synthetic-secret');
    $this->get('/admin/recaptcha')->assertOk()->assertDontSee('synthetic-secret');
    Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::sequence()->push(['success' => true, 'hostname' => 'goldcheers.com.my', 'challenge_ts' => now()->toIso8601String()])->push(['success' => true, 'hostname' => 'evil.test', 'challenge_ts' => now()->toIso8601String()])]);
    app(Recaptcha::class)->verify('synthetic-token');
    Http::assertSent(fn ($r) => $r->url() === 'https://www.google.com/recaptcha/api/siteverify' && $r['secret'] === 'synthetic-secret');
    expect(fn () => app(Recaptcha::class)->verify('synthetic-token'))->toThrow(ValidationException::class);
    expect(Schema::hasColumn('recaptcha_settings', 'auth_forms'))->toBeFalse();
    $this->get('/login')->assertRedirect('/dashboard');
});

it('fails closed for missing CAPTCHA credentials stale challenges and provider errors', function () {
    $root = formsRoot();
    $f = formsFixture($root, ['requires_recaptcha' => true]);
    formsSend($this, $f)->assertSessionHasErrors('g-recaptcha-response');
    expect(FormSubmission::count())->toBe(0);
    RecaptchaSetting::create(['enabled' => true, 'type' => 'v2_checkbox', 'site_key' => 'synthetic', 'secret_key' => 'synthetic', 'public_forms' => true, 'hostnames' => ['goldcheers.com.my']]);
    Http::fake(['*' => Http::sequence()->push(['success' => true, 'hostname' => 'goldcheers.com.my', 'challenge_ts' => now()->subHour()->toIso8601String()])->push(['success' => false], 503)]);
    expect(fn () => app(Recaptcha::class)->verify('token'))->toThrow(ValidationException::class);
    expect(fn () => app(Recaptcha::class)->verify('token'))->toThrow(ValidationException::class);
});

it('renders only defined sanitized WYSIWYG markers and keeps forms out of SEO discovery', function () {
    $root = formsRoot();
    $f = formsFixture($root);
    $p = Page::create(['page_name' => 'Enquiry', 'slug' => 'enquiry', 'is_active' => true, 'page_content' => '<p>[[form:'.$f->slug.']]</p><p>{{ config("app.key") }}</p>']);
    $this->get('/pages/enquiry')->assertOk()->assertSee('data-dynamic-form', false)->assertSee('{{ config("app.key") }}')->assertHeader('X-Robots-Tag', 'noindex,follow');
    $this->get('/forms/'.$f->slug)->assertHeader('X-Robots-Tag', 'noindex,follow')->assertDontSee('secret_key');
    $this->get('/sitemap.xml')->assertDontSee('/pages/enquiry')->assertDontSee('/forms/');
    $f->status = 'draft';
    $f->save();
    $this->get('/pages/enquiry')->assertSee('Form unavailable')->assertDontSee('data-dynamic-form', false);
});

it('applies retention with preview first and never drops populated Forms schema', function () {
    $root = formsRoot();
    $f = formsFixture($root, ['retention_days' => 1, 'retention_action' => 'anonymize']);
    formsSend($this, $f)->assertRedirect();
    $s = FormSubmission::first();
    $s->submitted_at = now()->subDays(2);
    $s->save();
    $this->artisan('forms:maintenance')->assertSuccessful();
    expect($s->fresh()->anonymized_at)->toBeNull();
    $this->artisan('forms:maintenance', ['--apply' => true])->assertSuccessful();
    expect($s->fresh()->anonymized_at)->not->toBeNull();
    $schema = require database_path('migrations/2026_11_19_600000_create_custom_forms.php');
    expect(fn () => $schema->down())->toThrow(RuntimeException::class);
    expect(fn () => $schema->up())->toThrow(RuntimeException::class);
});

it('requires checked consent and mandatory checkboxes and protects leading CSV controls', function () {
    $schema = app(FieldSchema::class);
    $f = $schema->definitions([['key' => 'agreement', 'type' => 'checkbox', 'label' => 'Agreement', 'required' => true]]);
    expect(fn () => $schema->values($f, ['agreement' => '0']))->toThrow(ValidationException::class);
    foreach (['=formula', '+formula', '-formula', '@formula', " \t=formula"] as $v) {
        expect(SubmissionController::csvCell($v))->toBe("'".$v);
    }
});

it('rolls back failed writes and safely cleans old unreferenced namespaces', function () {
    $root = formsRoot();
    $f = formsFixture($root, [], [['key' => 'file', 'type' => 'file', 'label' => 'File', 'extensions' => ['pdf']]]);
    $disk = Storage::disk('form_uploads');
    $proxy = Mockery::mock($disk)->makePartial();
    $proxy->shouldReceive('put')->andReturnFalse();
    Storage::shouldReceive('disk')->with('form_uploads')->andReturn($proxy);
    formsSend($this, $f, ['file' => UploadedFile::fake()->createWithContent('file.pdf', "%PDF-1.4\nfixture")])->assertServerError();
    expect(FormSubmission::count())->toBe(0);
    expect($f->fresh()->submission_count)->toBe(0);
    Storage::shouldReceive('disk')->with('form_uploads')->andReturn($disk);
    $prefix = app(PrivateFiles::class)->prefix($f->id, str_repeat('a', 64));
    $path = $prefix.'/00000000-0000-0000-0000-000000000000.pdf';
    $disk->put($path, '%PDF-1.4 synthetic orphan');
    touch($disk->path($path), now()->subDays(2)->timestamp);
    $this->artisan('forms:maintenance')->assertSuccessful();
    expect($disk->exists($path))->toBeTrue();
    $this->artisan('forms:maintenance', ['--apply' => true])->assertSuccessful();
    expect($disk->exists($path))->toBeFalse();
});

it('cancels a delivery when its reviewer loses permission before sending', function () {
    $root = formsRoot();
    $role = Rbac::mutate(function () {
        $r = Role::create(['name' => 'Submission Reviewer', 'guard_name' => 'web']);
        $r->syncPermissions(['submissions.view']);

        return $r;
    });
    $reviewer = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $reviewer, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $f = formsFixture($root, ['settings' => ['recipient_ids' => [$reviewer->id]]]);
    formsSend($this, $f)->assertRedirect();
    $d = FormDelivery::firstOrFail();
    app(RbacAdministration::class)->assign($root->fresh(), $reviewer->fresh(), ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]);
    Mail::shouldReceive('raw')->never();
    (new SendFormDelivery($d->id))->handle();
    expect($d->fresh()->status)->toBe('cancelled');
});

it('rolls back audit failures and rejects a revoked form operator inside the mutation', function () {
    $root = formsRoot();
    $snapshot = $root->fresh();
    $epoch = $snapshot->auth_version;
    DB::unprepared("CREATE TRIGGER reject_forms_audit BEFORE INSERT ON security_audit_logs WHEN NEW.action = 'form.created' BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    $this->actingAs($root)->post('/admin/forms', formsData())->assertServerError();
    expect(CustomForm::count())->toBe(0);
    DB::unprepared('DROP TRIGGER reject_forms_audit');
    Rbac::mutate(fn () => Rbac::revoke($root->fresh()));
    expect(fn () => app(FormAdministration::class)->save($snapshot, $epoch, null, [], [], null))->toThrow(AuthenticationException::class);
});

it('builds branded administrator and visitor mail through the isolated array transport only', function () {
    expect(config('mail.default'))->toBe('array');
    $root = formsRoot();
    $f = formsFixture($root, ['settings' => ['recipient_ids' => [$root->id], 'acknowledgment_field' => 'email']]);
    formsSend($this, $f, ['name' => 'Private Visitor Value', 'email' => 'visitor@example.test'])->assertRedirect();
    foreach (FormDelivery::all() as $d) {
        (new SendFormDelivery($d->id))->handle();
    }
    $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
    expect($messages)->toHaveCount(2);
    foreach ($messages as $message) {
        $mail = $message->getOriginalMessage();
        expect($mail->getFrom()[0]->getName())->toBe('Gold-Cheers');
        expect($mail->getTextBody())->toContain('Reference:')->not->toContain('Private Visitor Value')->not->toContain('visitor@example.test');
    }
    expect(FormDelivery::where('status', 'sent')->count())->toBe(2);
});

it('requires explicit new Forms grants even for an unmanaged pre-cutover legacy administrator', function () {
    $root = formsRoot();
    $legacy = User::factory()->create();
    Rbac::mutate(function () use ($legacy) {
        DB::table('rbac_state')->where('id', 1)->update(['enforced' => false]);
        $legacy->forceFill(['is_admin' => true, 'rbac_managed' => false])->save();
    });
    $this->actingAs($legacy->fresh())->get('/admin/pages')->assertOk();
    foreach (['/admin/forms', '/admin/form-submissions', '/admin/recaptcha'] as $path) {
        $this->get($path)->assertForbidden();
    }
    $this->post('/admin/forms', formsData())->assertForbidden();
    expect(CustomForm::count())->toBe(0);
});
