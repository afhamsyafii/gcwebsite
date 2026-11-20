<?php

use App\Models\Career;
use App\Models\CareerApplication;
use App\Models\CareerSubmissionReceipt;
use App\Models\CompanyDetails;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\ApplicantDocuments;
use App\Services\Careers\Access;
use App\Services\Careers\Applications;
use App\Services\Careers\ProcessingFailure;
use App\Services\Careers\Vacancies;
use App\Services\RbacAdministration;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

function careersRoot(): User
{
    CompanyDetails::firstOrCreate(['company_name' => 'Careers synthetic fixture'], ['brand_name' => 'Gold-Cheers']);
    $u = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $u->id, '--reviewed' => true]);

    return $u->fresh();
}
function careersJob(array $d = []): Career
{
    return Career::create(array_replace(['uuid' => Str::uuid(), 'career_title' => 'Laravel Developer', 'slug' => 'developer-'.Str::uuid(), 'career_description' => '<h2>Make a difference</h2><p>Build useful systems.</p>', 'work_type' => 'Hybrid', 'employment_type' => 'Full-Time', 'status' => 'open'], $d));
}
function careersPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('resume.pdf', '%PDF-1.4 inert synthetic document');
}
function careersPayload(array $d = []): array
{
    return array_replace(['full_name' => 'Synthetic Applicant', 'email' => 'applicant@example.test', 'phone' => '0000000000', 'address' => 'Synthetic address', 'other' => 'Synthetic information', 'start_date' => '2027-01-01', 'consent' => '1', 'resume_path' => careersPdf()], $d);
}
function careersToken($t, Career $j): string
{
    $html = $t->get('/careers/'.$j->slug.'/apply')->assertOk()->getContent();
    preg_match('/name="submission_token" value="([^"]+)"/', $html, $m);
    expect($m)->toHaveCount(2);

    return $m[1];
}
function careersSend($t, Career $j, array $d = [])
{
    $token = careersToken($t, $j);

    return $t->post('/careers/'.$j->slug.'/apply', careersPayload(['submission_token' => $token] + $d));
}
function careersLimited(User $root, array $permissions): User
{
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Recruitment '.Role::count(), 'permissions' => $permissions]);
    $u = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $u, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);

    return $u->fresh();
}
beforeEach(function () {
    Storage::fake('local');
    CompanyDetails::firstOrCreate(['company_name' => 'Careers test'], ['brand_name' => 'Gold-Cheers']);
    Http::preventStrayRequests();
});

it('lists only open vacancies with safe filters pagination and empty states', function () {
    $this->get('/careers')->assertOk()->assertSee('No open vacancies right now');
    for ($i = 0; $i < 11; $i++) {
        careersJob(['career_title' => 'Developer '.$i]);
    }careersJob(['career_title' => 'Hidden closed job', 'status' => 'closed']);
    careersJob(['career_title' => 'Remote designer', 'work_type' => 'Remote', 'employment_type' => 'Contract']);
    $this->get('/careers')->assertOk()->assertDontSee('Hidden closed job')->assertSee('Open positions');
    $this->get('/careers?q=designer&work_type=Remote')->assertOk()->assertSee('Remote designer')->assertDontSee('Developer 0');
    $this->get('/careers?page=2')->assertOk();
    $this->getJson('/careers?work_type[]=bad')->assertUnprocessable();
});
it('renders sanitized job details without inventing job attributes and denies closed or invalid jobs', function () {
    $j = careersJob();
    DB::table('careers')->where('id', $j->id)->update(['career_description' => '<h2>Safe role</h2><script>unused()</script><a href="javascript:unused()">Unsafe</a><p>{{ config("app.key") }}</p>']);
    $this->get('/careers/'.$j->slug)->assertOk()->assertSee('Safe role')->assertDontSee('<script>unused()', false)->assertDontSee('javascript:unused()', false)->assertSee('{{ config', false);
    $j->update(['status' => 'closed']);
    $this->get('/careers/'.$j->slug)->assertNotFound();
    $this->get('/careers/'.$j->slug.'/apply')->assertNotFound();
    $this->get('/careers/missing')->assertNotFound();
});
it('accepts a private application with one notification receipt and consent evidence without public PII', function () {
    $j = careersJob();
    careersSend($this, $j)->assertRedirect('/careers');
    $a = CareerApplication::firstOrFail();
    expect($a->status)->toBe('pending');
    Storage::disk('local')->assertExists($a->resume_path);
    expect(Notification::count())->toBe(1);
    expect(Notification::first()->message)->toContain($j->career_title)->not->toContain('Synthetic Applicant', 'applicant@example.test');
    expect(CareerSubmissionReceipt::first()->consent_version)->toBe('careers-v1');
    $this->get('/careers')->assertOk()->assertSee('Application received')->assertDontSee('applicant@example.test')->assertDontSee('Synthetic Applicant');
    $this->get('/admin/applications/'.$a->id)->assertRedirect('/login');
    $this->get('/storage/'.$a->resume_path)->assertNotFound();
});
it('deduplicates replays and retains receipt tombstones after authorized deletion', function () {
    $root = careersRoot();
    $j = careersJob();
    $token = careersToken($this, $j);
    $url = '/careers/'.$j->slug.'/apply';
    $this->post($url, careersPayload(['submission_token' => $token]))->assertRedirect();
    $a = CareerApplication::firstOrFail();
    $reference = CareerSubmissionReceipt::first()->public_reference;
    $this->post($url, careersPayload(['submission_token' => $token]))->assertRedirect();
    expect(CareerApplication::count())->toBe(1);
    expect(Notification::count())->toBe(1);
    expect(Storage::disk('local')->allFiles())->toHaveCount(1);
    app(Applications::class)->delete($root, $root->auth_version, $a->id, Access::version($a));
    expect(CareerSubmissionReceipt::first()->application_id)->toBeNull();
    $this->post($url, careersPayload(['submission_token' => $token]))->assertRedirect();
    expect(CareerApplication::count())->toBe(0);
    expect(CareerSubmissionReceipt::first()->public_reference)->toBe($reference);
});
it('rejects privileged unexpected and invalid form parameters before any acceptance', function (array $extra) {
    $j = careersJob();
    $token = careersToken($this, $j);
    $this->postJson('/careers/'.$j->slug.'/apply', careersPayload(['submission_token' => $token] + $extra))->assertUnprocessable();
    expect(CareerApplication::count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
})->with(array_map(fn ($x) => [$x], [['status' => 'approved'], ['career_id' => 999], ['internal_notes' => 'tamper'], ['public_reference' => 'tamper'], ['consent' => '0'], ['email' => 'bad-email']]));
it('rejects expired session form tokens and malformed or executable uploads', function () {
    $j = careersJob();
    $token = careersToken($this, $j);
    $this->travel(61)->minutes();
    $this->post('/careers/'.$j->slug.'/apply', careersPayload(['submission_token' => $token]))->assertSessionHasErrors('submission_token');
    $token = careersToken($this, $j);
    foreach (['shell.php', 'fake.pdf', 'macro.docx'] as $file) {
        $this->post('/careers/'.$j->slug.'/apply', careersPayload(['submission_token' => $token, 'resume_path' => UploadedFile::fake()->createWithContent($file, '<?php inert ?>')]))->assertStatus(302)->assertSessionHasErrors('resume_path');
    }expect(CareerApplication::count())->toBe(0);
});
it('rejects a vacancy closing during document staging and cleans pending files', function () {
    $root = careersRoot();
    $j = careersJob();
    $token = careersToken($this, $j);
    $disk = Storage::disk('local');
    $mock = Mockery::mock($disk)->makePartial();
    $mock->shouldReceive('putFileAs')->andReturnUsing(function (...$args) use ($disk, $root, $j) {
        $p = $disk->putFileAs(...$args);
        app(Vacancies::class)->save($root, $root->auth_version, $j->id, ['status' => 'closed'], Access::version($j));

        return $p;
    });
    Storage::shouldReceive('disk')->with('local')->andReturn($mock);
    $this->post('/careers/'.$j->slug.'/apply', careersPayload(['submission_token' => $token]))->assertNotFound();
    expect(CareerApplication::count())->toBe(0);
    expect($disk->allFiles())->toBe([]);
});
it('rolls back acceptance and files on notification failure without leaking applicant data', function () {
    $j = careersJob();
    $token = careersToken($this, $j);
    DB::statement("CREATE TRIGGER career_notification_fail BEFORE INSERT ON notifications BEGIN SELECT RAISE(ABORT, 'synthetic notification failure'); END");
    try {
        $this->post('/careers/'.$j->slug.'/apply', careersPayload(['submission_token' => $token]))->assertStatus(503)->assertDontSee('SQLSTATE')->assertSee('not accepted');
    } finally {
        DB::statement('DROP TRIGGER career_notification_fail');
    }expect(CareerApplication::count())->toBe(0);
    expect(CareerSubmissionReceipt::count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});
it('preserves the original resume on failed admin replacement and current status checks', function () {
    $root = careersRoot();
    $j = careersJob();
    careersSend($this, $j);
    $a = CareerApplication::firstOrFail();
    $old = $a->resume_path;
    $version = Access::version($a);
    $disk = Storage::disk('local');
    $mock = Mockery::mock($disk)->makePartial();
    $mock->shouldReceive('putFileAs')->andReturn(false);
    Storage::shouldReceive('disk')->with('local')->andReturn($mock);
    $this->actingAs($root)->putJson('/admin/applications/'.$a->id, ['full_name' => $a->full_name, 'email' => $a->email, 'status' => 'on-hold', '_version' => $version, 'resume_path' => careersPdf()])->assertStatus(503);
    expect($a->fresh()->resume_path)->toBe($old);
    expect($a->fresh()->status)->toBe('pending');
    expect($disk->exists($old))->toBeTrue();
});
it('requires download permission and current session for private bytes and rejects symlink paths', function () {
    $root = careersRoot();
    $j = careersJob();
    careersSend($this, $j);
    $a = CareerApplication::firstOrFail();
    $limited = careersLimited($root, ['applications.view']);
    $url = route('applications.document', [$a, 'resume']);
    $this->actingAs($limited)->get($url)->assertForbidden();
    $this->actingAs($root)->get($url)->assertOk()->assertDownload(basename($a->resume_path))->assertHeader('Content-Security-Policy', "sandbox; default-src 'none'");
    $file = app(ApplicantDocuments::class)->path($a->resume_path);
    $link = dirname($file).'/linked.pdf';
    symlink($file, $link);
    $a->update(['resume_path' => 'resumes/linked.pdf']);
    $this->get($url)->assertNotFound();
    unlink($link);
});
it('supports all historical statuses notes filters stale denial and atomic audit rollback', function () {
    $root = careersRoot();
    $j = careersJob();
    careersSend($this, $j);
    $a = CareerApplication::firstOrFail();
    $this->actingAs($root)->get('/admin/applications?career_id='.$j->id.'&q=Synthetic')->assertOk()->assertSee('Synthetic Applicant')->assertSee($j->career_title);
    $v = Access::version($a);
    $this->patch('/admin/applications/'.$a->id.'/update-status', ['status' => 'on-hold', '_version' => $v])->assertRedirect();
    $this->patch('/admin/applications/'.$a->id.'/update-status', ['status' => 'approved', '_version' => $v])->assertConflict();
    expect($a->fresh()->status)->toBe('on-hold');
    $a->refresh();
    DB::statement("CREATE TRIGGER career_audit_fail BEFORE INSERT ON security_audit_logs BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    try {
        expect(fn () => app(Applications::class)->update($root, $root->auth_version, $a->id, Access::version($a), ['status' => 'approved', 'internal_notes' => 'Private reviewer notes']))->toThrow(ProcessingFailure::class);
    } finally {
        DB::statement('DROP TRIGGER career_audit_fail');
    }expect($a->fresh()->status)->toBe('on-hold');
    expect($a->fresh()->internal_notes)->toBeNull();
});
it('rechecks session revocation inside mutations and protects historical vacancy applications', function () {
    $root = careersRoot();
    $j = careersJob();
    careersSend($this, $j);
    $a = CareerApplication::firstOrFail();
    $u = careersLimited($root, ['applications.update', 'careers.update']);
    $epoch = $u->auth_version;
    Rbac::mutate(fn () => Rbac::revoke($u));
    expect(fn () => app(Applications::class)->update($u, $epoch, $a->id, Access::version($a), ['status' => 'approved']))->toThrow(AuthenticationException::class);
    expect(fn () => app(Vacancies::class)->delete($root, $root->auth_version, $j->id, Access::version($j)))->toThrow(ValidationException::class);
    expect(CareerApplication::count())->toBe(1);
});
it('preserves vacancy slugs and free form legacy work types while denying stale updates', function () {
    $root = careersRoot();
    $j = careersJob(['work_type' => 'Legacy arrangement']);
    $v = Access::version($j);
    expect(Access::version($j->fresh()->loadCount('applications')))->toBe($v);
    app(Vacancies::class)->save($root, $root->auth_version, $j->id, ['career_title' => 'Renamed title'], $v);
    expect($j->fresh()->slug)->toBe($j->slug);
    expect($j->fresh()->work_type)->toBe('Legacy arrangement');
    $this->actingAs($root)->put('/admin/careers/'.$j->id, ['career_title' => 'Stale', 'status' => 'closed', '_version' => $v])->assertConflict();
});
it('shows job notifications only to staff with both notification and application access', function () {
    $root = careersRoot();
    $j = careersJob();
    careersSend($this, $j);
    $limited = careersLimited($root, ['notifications.view']);
    $this->actingAs($limited)->get('/notifications')->assertOk()->assertDontSee('New Job Application');
    $this->actingAs($root)->get('/notifications')->assertOk()->assertSee('New Job Application');
});
it('indexes only open job pages and always excludes application forms and data from discovery', function () {
    $j = careersJob();
    $this->get('/careers/'.$j->slug)->assertOk()->assertSee('https://goldcheers.com.my/careers/'.$j->slug, false)->assertDontSee('JobPosting', false);
    $this->get('/careers/'.$j->slug.'/apply')->assertOk()->assertSee('noindex,follow');
    $this->get('/sitemap.xml')->assertOk()->assertSee('/careers/'.$j->slug)->assertDontSee('/apply');
    $this->get('/robots.txt')->assertDontSee('Disallow: /careers')->assertSee('Disallow: /admin');
    $j->update(['status' => 'closed']);
    $this->get('/sitemap.xml')->assertDontSee('/careers/'.$j->slug);
});

it('denies even signed generic storage URLs for applicant namespaces while retaining unrelated disk serving', function () {
    $j = careersJob();
    careersSend($this, $j);
    $a = CareerApplication::firstOrFail();
    $url = URL::temporarySignedRoute('storage.local', now()->addHour(), ['path' => $a->resume_path], absolute: false);
    $this->get($url)->assertNotFound();
    Storage::disk('local')->put('unrelated-test.txt', 'Unrelated private bytes');
    $other = URL::temporarySignedRoute('storage.local', now()->addHour(), ['path' => 'unrelated-test.txt'], absolute: false);
    $this->get($other)->assertOk();
});

it('accepts bounded ordinary DOCX and additional images while rejecting unsafe archives', function () {
    $path = tempnam(sys_get_temp_dir(), 'career-docx-');
    $z = new ZipArchive;
    $z->open($path, ZipArchive::OVERWRITE);
    $z->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
    $z->addFromString('word/document.xml', '<document><p>Synthetic</p></document>');
    $z->close();
    try {
        $f = new UploadedFile($path, 'resume.docx', null, null, true);
        app(ApplicantDocuments::class)->validate($f, 'resume_path');
        $z = new ZipArchive;
        $z->open($path);
        $z->addFromString('../escape.php', 'inert');
        $z->close();
        expect(fn () => app(ApplicantDocuments::class)->validate($f, 'resume_path'))->toThrow(ValidationException::class);
    } finally {
        unlink($path);
    }
    $j = careersJob();
    $image = UploadedFile::fake()->createWithContent('extra.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aS1sAAAAASUVORK5CYII='));
    careersSend($this, $j, ['additional_doc_path' => $image])->assertRedirect();
    expect(CareerApplication::first()->additional_doc_path)->not->toBeNull();
});
it('rolls back deletion and retains original bytes if auditing fails', function () {
    $root = careersRoot();
    $j = careersJob();
    careersSend($this, $j);
    $a = CareerApplication::firstOrFail();
    DB::statement("CREATE TRIGGER career_delete_audit_fail BEFORE INSERT ON security_audit_logs BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    try {
        expect(fn () => app(Applications::class)->delete($root, $root->auth_version, $a->id, Access::version($a)))->toThrow(ProcessingFailure::class);
    } finally {
        DB::statement('DROP TRIGGER career_delete_audit_fail');
    }
    expect($a->fresh())->not->toBeNull();
    Storage::disk('local')->assertExists($a->resume_path);
    expect(CareerSubmissionReceipt::first()->application_id)->toBe($a->id);
});
it('retains shared legacy documents on deletion and journals cleanup failures', function () {
    $root = careersRoot();
    $j = careersJob();
    careersSend($this, $j);
    $a = CareerApplication::firstOrFail();
    $other = CareerApplication::create(['career_id' => $j->id, 'full_name' => 'Second synthetic', 'email' => 'second@example.test', 'resume_path' => $a->resume_path]);
    app(Applications::class)->delete($root, $root->auth_version, $a->id, Access::version($a));
    Storage::disk('local')->assertExists($other->resume_path);
    $this->assertDatabaseHas('document_file_tasks', ['path' => $other->resume_path]);
});
it('rejects revocation during replacement and removes only the newly staged bytes', function () {
    $root = careersRoot();
    $j = careersJob();
    careersSend($this, $j);
    $a = CareerApplication::firstOrFail();
    $u = careersLimited($root, ['applications.update']);
    $epoch = $u->auth_version;
    $disk = Storage::disk('local');
    $mock = Mockery::mock($disk)->makePartial();
    $mock->shouldReceive('putFileAs')->andReturnUsing(function (...$args) use ($disk, $u) {
        $p = $disk->putFileAs(...$args);
        Rbac::mutate(fn () => Rbac::revoke($u->fresh()));

        return $p;
    });
    Storage::shouldReceive('disk')->with('local')->andReturn($mock);
    expect(fn () => app(Applications::class)->update($u, $epoch, $a->id, Access::version($a), ['status' => 'approved'], ['resume_path' => careersPdf()]))->toThrow(AuthenticationException::class);
    expect($disk->allFiles())->toBe([$a->resume_path]);
    expect($a->fresh()->status)->toBe('pending');
});
it('refuses populated receipt rollback and pre-existing schema reconciliation without data loss', function () {
    $j = careersJob();
    careersSend($this, $j);
    $m = require database_path('migrations/2026_11_20_800000_extend_career_applications.php');
    expect(fn () => $m->up())->toThrow(RuntimeException::class);
    expect(fn () => $m->down())->toThrow(RuntimeException::class);
    expect(CareerApplication::count())->toBe(1);
});
it('preserves legacy statuses on unrelated notes edits and supports a protected closed-vacancy reader', function () {
    $root = careersRoot();
    $j = careersJob(['status' => 'closed']);
    $a = CareerApplication::create(['career_id' => $j->id, 'full_name' => 'Historical', 'email' => 'historical@example.test', 'status' => 'on-hold'])->fresh();
    app(Applications::class)->update($root, $root->auth_version, $a->id, Access::version($a), ['internal_notes' => 'Notes kept separately']);
    expect($a->fresh()->status)->toBe('on-hold');
    expect($a->fresh()->internal_notes)->toBe('Notes kept separately');
    $u = careersLimited($root, ['careers.view']);
    $this->actingAs($u)->get('/admin/careers/'.$j->id)->assertOk()->assertSee('closed')->assertDontSee('Edit vacancy');
});
