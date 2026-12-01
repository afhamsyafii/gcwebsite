<?php

use App\Jobs\SendContactNotification;
use App\Models\CompanyDetails;
use App\Models\Contact;
use App\Models\ContactReceipt;
use App\Models\Faq;
use App\Models\KnowledgeCategory;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Security\Rbac;
use App\Services\RbacAdministration;
use App\Services\Website\Administration;
use App\Services\Website\ContactAdministration;
use App\Services\Website\ContactSubmissions;
use App\Services\Website\NotificationAdministration;
use App\Support\ContactLinks;
use App\Support\PublicImages;
use App\Support\ServiceIcon;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function wiRoot(): User
{
    $u = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $u->id, '--reviewed' => true]);

    return $u->fresh();
}
function wiService(array $d = []): Service
{
    return Service::create($d + ['service_title' => 'Synthetic Integration Service', 'service_slug' => 'synthetic-service', 'service_desc' => 'Existing business description', 'service_content' => '<h2>Existing formatting</h2><p>Existing content</p>', 'file_path' => '', 'service_icon' => ServiceIcon::DEFAULT])->fresh();
}
function wiFields(array $d = []): array
{
    return $d + ['full_name' => 'Synthetic Contact', 'email' => 'inert@example.test', 'phone' => '0000000000', 'subject' => 'Synthetic Inquiry', 'message' => 'Synthetic private message'];
}
function wiToken($test, string $path = '/contact-us'): string
{
    $html = $test->get($path)->assertOk()->getContent();
    preg_match('/name="submission_token" value="([^"]+)"/', $html, $m);
    expect($m)->toHaveCount(2);

    return html_entity_decode($m[1], ENT_QUOTES);
}
function wiLimited(User $root, array $permissions): User
{
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Website Reader '.Str::uuid(), 'permissions' => $permissions]);
    $u = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $u, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);

    return $u->fresh();
}
function wiProduct(): Product
{
    $p = Product::create(['product_name' => 'Synthetic Product', 'product_group' => 'General', 'product_type' => 'Cloud', 'product_desc' => 'Existing product facts', 'file_path' => 'product_logo/original.png', 'product_url' => 'https://example.test/product', 'status' => true])->fresh();
    $p->features()->create(['feature_title' => 'Existing feature', 'sort_order' => 0]);

    return $p;
}
beforeEach(function () {
    Storage::fake('public');
    Http::preventStrayRequests();
    config(['mail.default' => 'array', 'queue.default' => 'database']);
    CompanyDetails::firstOrCreate(['company_name' => 'Synthetic Integration Company'], ['brand_name' => 'Gold-Cheers', 'email' => 'company@example.test', 'phone' => '+60 12-3456789']);
});

it('atomically accepts contact messages with one private notification and a durable receipt', function () {
    $token = wiToken($this);
    $redirect = $this->post('/contact-us', wiFields(['submission_token' => $token]))
        ->assertRedirect('/contact-us')->assertSessionHas('contact_enquiry_accepted', true)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($redirect->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $this->assertDatabaseCount('contacts', 1);
    $this->assertDatabaseCount('contact_receipts', 1);
    $note = Notification::sole();
    $r = ContactReceipt::sole();
    expect($note->message)->not->toContain('Synthetic Contact')->not->toContain('inert@example.test');
    expect($note->getRawOriginal('link'))->toBe('/admin/contacts/'.Contact::sole()->id);
    expect($r->contact_id)->toBe(Contact::sole()->id);
    expect($r->mail_status)->toBe('pending');
    $confirmation = $this->get('/contact-us')->assertHeader('X-Robots-Tag', 'noindex,follow')->assertSee('has been received')
        ->assertDontSee('Synthetic private message')->assertDontSee('inert@example.test')->assertDontSee($r->reference);
    expect($confirmation->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $this->get('/contact-us')->assertHeader('X-Robots-Tag', 'index,follow')->assertDontSee('Thank you for reaching out.');
    $this->get('/admin/contacts')->assertRedirect('/login');
});
it('retains accepted contact and notification after SMTP failure without duplicate retry records', function () {
    $token = wiToken($this);
    $data = wiFields(['submission_token' => $token]);
    $this->post('/contact-us', $data)->assertRedirect();
    $r = ContactReceipt::sole();
    Mail::shouldReceive('raw')->once()->andThrow(new RuntimeException('synthetic SMTP failure'));
    (new SendContactNotification($r->reference))->handle();
    expect($r->fresh()->mail_status)->toBe('uncertain');
    $this->post('/contact-us', $data)->assertRedirect();
    (new SendContactNotification($r->reference))->handle();
    $this->assertDatabaseCount('contacts', 1);
    $this->assertDatabaseCount('notifications', 1);
});
it('keeps acceptance independent of queue admission and permits pending recovery', function () {
    app()->bind(Dispatcher::class, fn () => new class implements Dispatcher
    {
        public function dispatch($command)
        {
            throw new RuntimeException('synthetic queue outage');
        }

        public function dispatchSync($command, $handler = null)
        {
            throw new RuntimeException;
        }

        public function dispatchNow($command, $handler = null)
        {
            throw new RuntimeException;
        }

        public function hasCommandHandler($command)
        {
            return false;
        }

        public function getCommandHandler($command)
        {
            return false;
        }

        public function pipeThrough(array $pipes)
        {
            return $this;
        }

        public function map(array $map)
        {
            return $this;
        }
    });
    $this->post('/contact-us', wiFields(['submission_token' => wiToken($this)]))->assertRedirect();
    $r = ContactReceipt::sole();
    expect($r->fresh()->dispatch_failures)->toBeGreaterThan(0);
    expect($r->fresh()->mail_status)->toBe('pending');
    $this->assertDatabaseCount('contacts', 1);
});
it('sends no PII in mail and suppresses duplicate or superseded delivery', function () {
    $r = app(ContactSubmissions::class)->accept(hash('sha256', 'send'), wiFields());
    (new SendContactNotification($r->reference))->handle();
    (new SendContactNotification($r->reference))->handle();
    expect($r->fresh()->mail_status)->toBe('sent');
    $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
    expect($messages)->toHaveCount(1);
    $body = $messages[0]->getOriginalMessage()->getTextBody();
    foreach (['Synthetic Contact', 'inert@example.test', 'Synthetic private message', 'Synthetic Inquiry'] as $private) {
        expect($body)->not->toContain($private);
    }
    expect($body)->toContain('/admin/contacts/');
});
it('rejects log and log-fallback mail transports before claiming delivery', function () {
    $r = app(ContactSubmissions::class)->accept(hash('sha256', 'log'), wiFields());
    config(['mail.default' => 'log']);
    (new SendContactNotification($r->reference))->handle();
    expect($r->fresh()->mail_status)->toBe('pending');
    expect($r->fresh()->dispatch_failures)->toBeGreaterThan(0);
});
it('rolls back contact and receipt if notification persistence fails and returns sanitized feedback', function () {
    Notification::creating(fn () => throw new RuntimeException('synthetic private failure'));
    try {
        $token = wiToken($this);
        $response = $this->post('/contact-us', wiFields(['submission_token' => $token]))->assertStatus(503)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('not accepted')->assertDontSee('synthetic private failure')->assertSee('Synthetic Contact')
            ->assertViewHas('submissionToken', $token)->assertDontSee('Thank you for reaching out.');
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_receipts', 0);
    } finally {
        Notification::flushEventListeners();
    }
});
it('rejects unknown fields files invalid values expired and cross-scope submission tokens', function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    $t = wiToken($this);
    foreach ([['email' => 'bad'], ['service_id' => 1], ['is_read' => true], ['extra' => UploadedFile::fake()->create('extra.txt')], ['subject' => str_repeat('a', 256)]] as $invalid) {
        $this->postJson('/contact-us', wiFields(['submission_token' => $t] + $invalid))->assertUnprocessable();
    }
    $service = wiService();
    $quoteToken = wiToken($this, '/services/'.$service->service_slug);
    $this->postJson('/contact-us', wiFields(['submission_token' => $quoteToken]))->assertUnprocessable();
    $this->travel(61)->minutes();
    $expired = $this->postJson('/contact-us', wiFields(['submission_token' => $t]))->assertUnprocessable()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($expired->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $this->assertDatabaseCount('contacts', 0);
});
it('requires a current service associates quotes and bounds the existing subject column', function () {
    $j = wiService(['service_title' => str_repeat('a', 255)]);
    $t = wiToken($this, '/services/'.$j->service_slug);
    $data = wiFields(['submission_token' => $t]);
    unset($data['subject']);
    $this->post('/services/'.$j->service_slug, $data)->assertRedirect('/services/'.$j->service_slug);
    expect(ContactReceipt::sole()->service_id)->toBe($j->id);
    expect(ContactReceipt::sole()->kind)->toBe('quote');
    expect(Str::length(Contact::sole()->subject))->toBeLessThanOrEqual(255);
    $this->post('/services/missing', $data)->assertNotFound();
    $j->delete();
    $this->post('/services/'.$j->service_slug, $data)->assertNotFound();
    expect(Contact::sole()->subject)->toStartWith('Service Quote Request: ');
});
it('protects CSRF and rate limits Contact and quote requests', function () {
    $t = wiToken($this);
    $this->app->instance('env', 'staging');
    $csrf = $this->post('/contact-us', wiFields(['submission_token' => $t]))->assertStatus(419)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($csrf->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $this->app->instance('env', 'testing');
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/contact-us', ['submission_token' => $t])->assertUnprocessable();
    }
    $throttled = $this->postJson('/contact-us', ['submission_token' => $t])->assertStatus(429)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($throttled->headers->get('Cache-Control'))->toContain('private', 'no-store');
});

it('shows configured contact data safely and keeps the validated map inert until activation', function () {
    CompanyDetails::first()->update([
        'email' => 'office@example.test', 'phone' => '+60 12-3456789', 'address' => "Suite 5 & 6\nSynthetic Street", 'operating_hour' => "Monday to Friday\n9 am to 5 pm",
        'facebook' => 'https://www.facebook.com/synthetic-company', 'instagram' => '/internal-profile',
        'youtube' => 'https://example.test/channel', 'tiktok' => 'https://www.tiktok.com/', 'map_embed' => 'https://www.google.com/maps/embed?pb=synthetic',
    ]);
    $page = $this->withSession(['success' => 'Unrelated success'])->get('/contact-us')->assertOk()->assertHeader('X-Robots-Tag', 'index,follow')
        ->assertSee('mailto:office%40example.test', false)->assertSee('tel:+60123456789', false)
        ->assertSee('destination=Suite%205%20%26%206%20Synthetic%20Street', false)->assertSee('Monday to Friday')->assertSee('9 am to 5 pm')
        ->assertSee('data-office-map="https://www.google.com/maps/embed?pb=synthetic"', false)->assertDontSee('<iframe', false)
        ->assertDontSee('98%')->assertDontSee('24/7')->assertDontSee('3.2k')->assertDontSee('within 24 hours')->assertDontSee('Thank you for reaching out.');
    $html = $page->getContent();
    expect(preg_match_all('/<h1\b/i', $html))->toBe(1);
    $social = Str::between($html, '<div class="contact-social">', '</ul>');
    expect($social)->toContain('https://www.facebook.com/synthetic-company')->not->toContain('/internal-profile', 'https://example.test/channel', 'https://www.tiktok.com/', 'href="#"');
});

it('handles absent settings, empty channels and invalid legacy values without generating actions', function () {
    $company = CompanyDetails::first();
    $company->update(['email' => 'not an email', 'phone' => ' ()---', 'address' => 'Synthetic office', 'operating_hour' => null,
        'facebook' => '#', 'map_embed' => 'https://www.google.com.example.test/maps/embed']);
    $this->get('/contact-us')->assertOk()->assertSee('not an email')->assertSee('Use Get directions to find the office.')
        ->assertDontSee('mailto:')->assertDontSee('tel:')->assertDontSee('Business hours')->assertDontSee('Follow our journey')->assertDontSee('data-office-map');
    $company->delete();
    $this->get('/contact-us')->assertOk()->assertSee('Send us an enquiry.')->assertDontSee('Office address')->assertDontSee('Find us')->assertDontSee('Get directions');
});

it('returns to the contact form with linked errors and safely retains other input after malformed fields', function () {
    $token = wiToken($this);
    $response = $this->post('/contact-us', wiFields(['submission_token' => $token, 'full_name' => ['malformed'], 'phone' => '', 'message' => '<b>Synthetic message</b>']))
        ->assertRedirect('/contact-us')->assertSessionHasErrors(['full_name', 'phone'])->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $this->get('/contact-us')->assertOk()->assertHeader('X-Robots-Tag', 'noindex,follow')->assertSee('href="#contact-full_name"', false)->assertSee('aria-describedby="contact-full_name-error"', false)
        ->assertSee('id="contact-phone-error"', false)->assertSee('aria-invalid="true"', false)->assertSee('&lt;b&gt;Synthetic message&lt;/b&gt;', false)
        ->assertDontSee('value="malformed"', false)->assertDontSee('Thank you for reaching out.');
    $this->assertDatabaseCount('contacts', 0);
});
it('rechecks current notification access and audits read mutations atomically', function () {
    $root = wiRoot();
    $contact = Contact::create(wiFields());
    $note = Notification::create(['type' => 'contact', 'title' => 'Private', 'link' => '/admin/contacts/'.$contact->id, 'is_read' => false]);
    $reader = wiLimited($root, ['notifications.view', 'notifications.update', 'contacts.view']);
    $this->actingAs($reader)->patch('/notifications/read/'.$note->id)->assertRedirect('/admin/contacts/'.$contact->id);
    expect(DB::table('security_audit_logs')->where('action', 'notification.read')->exists())->toBeTrue();
    $note->refresh()->update(['is_read' => false]);
    $snapshot = $reader->fresh();
    $epoch = $snapshot->auth_version;
    app(RbacAdministration::class)->assign($root, $reader, ['roles' => [], 'cms_access' => false, 'is_active' => true]);
    expect(fn () => app(NotificationAdministration::class)->read($snapshot, $epoch, $note->id))->toThrow(AuthenticationException::class);
    expect($note->fresh()->is_read)->toBeFalse();
});
it('never redirects notifications externally or to missing or mismatched destinations', function (string $url) {
    $u = wiRoot();
    $note = Notification::create(['type' => 'contact', 'title' => 'Legacy', 'link' => $url, 'is_read' => false]);
    $this->actingAs($u)->patch('/notifications/read/'.$note->id)->assertRedirect('/notifications');
    expect($note->fresh()->is_read)->toBeTrue();
})->with(['https://unapproved.example/', '//unapproved.example/', '/admin/contacts/999999', '/admin/applications/1', 'javascript:inert()', '/admin/contacts/1?next=anything']);
it('rolls back read-all and contact deletion when auditing fails without losing accepted data', function () {
    $u = wiRoot();
    $r = app(ContactSubmissions::class)->accept(hash('sha256', 'rollback'), wiFields());
    $note = Notification::sole();
    DB::statement("CREATE TRIGGER fail_website_audit BEFORE INSERT ON security_audit_logs BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    try {
        expect(fn () => app(NotificationAdministration::class)->read($u, $u->auth_version))->toThrow(QueryException::class);
        expect(fn () => app(ContactAdministration::class)->delete($u, $u->auth_version, $r->contact_id))->toThrow(QueryException::class);
        expect($note->fresh()->is_read)->toBeFalse();
        expect($r->fresh()->contact_id)->not->toBeNull();
        $this->assertDatabaseCount('contacts', 1);
    } finally {
        DB::statement('DROP TRIGGER fail_website_audit');
    }
});
it('retains deletion tombstones cancels pending delivery removes links and denies unauthorized deletion', function () {
    $u = wiRoot();
    $key = hash('sha256', 'delete');
    $r = app(ContactSubmissions::class)->accept($key, wiFields());
    $viewer = wiLimited($u, ['contacts.view']);
    $this->actingAs($viewer)->delete('/admin/contacts/'.$r->contact_id)->assertForbidden();
    $this->get('/admin/contacts')->assertOk()->assertDontSee('title="Delete"', false);
    $this->actingAs($u)->delete('/admin/contacts/'.$r->contact_id)->assertRedirect('/admin/contacts');
    expect($r->fresh()->contact_id)->toBeNull();
    expect($r->fresh()->mail_status)->toBe('cancelled');
    (new SendContactNotification($r->reference))->handle();
    expect(app(ContactSubmissions::class)->accept($key, wiFields())->reference)->toBe($r->reference);
    $this->assertDatabaseCount('contacts', 0);
    $this->assertDatabaseCount('notifications', 0);
});
it('creates services without optional images preserves slugs and uses the real delete redirect', function () {
    $u = wiRoot();
    $this->actingAs($u)->post('/admin/services', ['service_title' => 'Test Service', 'service_desc' => 'Existing facts', 'service_content' => '<h2>Formatting</h2>'])->assertRedirect('/admin/services');
    $j = Service::sole();
    expect($j->file_path)->toBe('');
    expect($j->getRawOriginal('service_icon'))->toBe(ServiceIcon::DEFAULT);
    $slug = $j->service_slug;
    $this->get('/admin/services/'.$j->id.'/edit')->assertOk()->assertSee('name="_version"', false);
    $data = ['_version' => Administration::version($j), 'service_title' => 'Renamed Service', 'service_desc' => $j->service_desc, 'service_content' => $j->service_content];
    $this->put('/admin/services/'.$j->id, $data)->assertRedirect();
    expect($j->fresh()->service_slug)->toBe($slug);
    $this->put('/admin/services/'.$j->id, $data)->assertStatus(409);
    $this->delete('/admin/services/'.$j->id, ['_version' => Administration::version($j->fresh())])->assertRedirect('/admin/services');
});

it('accepts installed Bootstrap glyphs and normalizes single and prefixed classes', function () {
    $this->actingAs(wiRoot());
    foreach ([' BI  BI-CLOCK ' => 'bi bi-clock', 'bi-wrench-adjustable-circle' => 'bi bi-wrench-adjustable-circle', '' => ServiceIcon::DEFAULT] as $input => $expected) {
        $this->post('/admin/services', [
            'service_title' => 'Icon fixture',
            'service_desc' => 'A service description.',
            'service_content' => '<p>A service page.</p>',
            'service_icon' => $input,
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/services');
        expect(Service::latest('id')->firstOrFail()->getRawOriginal('service_icon'))->toBe($expected);
    }
});

it('rejects unsupported icon input and retains the submitted form fields', function () {
    $service = wiService(['service_icon' => 'bi bi-code']);
    $edit = '/admin/services/'.$service->id.'/edit';
    $path = '/admin/services/'.$service->id;
    $data = ['_version' => Administration::version($service), 'service_title' => 'Unsaved title', 'service_desc' => 'Unsaved description', 'service_content' => '<p>Unsaved content</p>'];
    $this->actingAs(wiRoot());
    foreach (['bi bi-nonexistent-glyph', 'bi bi-clock fw-bold', 'service_icons/old.png', ['bi-clock'], str_repeat('x', 256)] as $invalid) {
        $this->from($edit)->put($path, $data + ['service_icon' => $invalid])->assertRedirect($edit)->assertSessionHasErrors('service_icon');
    }
    $this->from($edit)->put($path, $data + ['service_icon' => 'bi bi-unavailable'])
        ->assertRedirect($edit)->assertSessionHasErrors('service_icon');
    $this->get($edit)->assertOk()->assertSee('value="Unsaved title"', false)
        ->assertSee('value="Unsaved description"', false)->assertSee('value="bi bi-unavailable"', false)
        ->assertSee('&lt;p&gt;Unsaved content&lt;/p&gt;', false);
    $create = '/admin/services/create';
    $this->from($create)->post('/admin/services', $data + ['service_icon' => 'bi bi-unavailable'])
        ->assertRedirect($create)->assertSessionHasErrors('service_icon');
    $this->get($create)->assertOk()->assertSee('value="Unsaved title"', false)
        ->assertSee('value="Unsaved description"', false)->assertSee('value="bi bi-unavailable"', false)
        ->assertSee('&lt;p&gt;Unsaved content&lt;/p&gt;', false);
    expect($service->fresh()->getRawOriginal('service_icon'))->toBe('bi bi-code');
    $this->assertDatabaseCount('services', 1);
});

it('renders safe defaults for historical icons and handles omitted or blank icons on edit', function () {
    $this->actingAs(wiRoot());
    foreach (['', 'service_icons/legacy.png', 'legacy badge text'] as $index => $legacy) {
        $service = wiService(['service_slug' => 'legacy-'.$index, 'service_icon' => $legacy]);
        $path = '/admin/services/'.$service->id;
        $this->get($path.'/edit')->assertOk()->assertSee('value="'.ServiceIcon::DEFAULT.'"', false);
        $data = ['service_title' => $service->service_title, 'service_desc' => $service->service_desc, 'service_content' => $service->service_content];
        $this->put($path, $data + ['_version' => Administration::version($service)])->assertRedirect('/admin/services');
        expect($service->refresh()->getRawOriginal('service_icon'))->toBe(ServiceIcon::DEFAULT);
        $this->put($path, $data + ['_version' => Administration::version($service), 'service_icon' => 'bi-clock'])->assertRedirect('/admin/services');
        $this->put($path, $data + ['_version' => Administration::version($service->refresh())])->assertRedirect('/admin/services');
        expect($service->refresh()->getRawOriginal('service_icon'))->toBe('bi bi-clock');
        $this->put($path, $data + ['_version' => Administration::version($service), 'service_icon' => ''])->assertRedirect('/admin/services');
        expect($service->refresh()->getRawOriginal('service_icon'))->toBe(ServiceIcon::DEFAULT);
    }
    $this->get('/services')->assertOk()->assertSee('class="'.ServiceIcon::DEFAULT.'"', false)->assertDontSee('service_icons/legacy.png');
});

it('retains old service and product images on failed writes or rolled back replacements', function () {
    $u = wiRoot();
    $j = wiService(['file_path' => 'service_images/old.png']);
    Storage::disk('public')->put($j->file_path, 'old-image');
    $real = Storage::disk('public');
    $mock = Mockery::mock($real)->makePartial();
    $mock->shouldReceive('putFileAs')->andReturn(false);
    Storage::shouldReceive('disk')->with('public')->andReturn($mock);
    $this->actingAs($u)->put('/admin/services/'.$j->id, ['_version' => Administration::version($j), 'service_title' => $j->service_title, 'service_desc' => $j->service_desc, 'service_content' => $j->service_content, 'service_icon' => 'bi bi-clock', 'file_path' => UploadedFile::fake()->createWithContent('new.png', file_get_contents(public_path('img/ctabg.png')))])->assertStatus(503);
    expect($j->fresh()->file_path)->toBe('service_images/old.png');
    expect($real->get($j->file_path))->toBe('old-image');
    $p = wiProduct();
    $real->put($p->file_path, 'old-product');
    $this->put('/admin/products/'.$p->id, ['_version' => Administration::version($p), 'product_name' => $p->product_name, 'product_group' => $p->product_group, 'product_type' => $p->product_type, 'product_desc' => $p->product_desc, 'features' => [['feature_title' => 'Existing feature']], 'file_path' => UploadedFile::fake()->createWithContent('new.png', file_get_contents(public_path('img/ctabg.png')))])->assertStatus(503);
    expect($real->get($p->file_path))->toBe('old-product');
    expect($p->fresh()->file_path)->toBe($p->file_path);
});
it('preserves product pricing and safe links while rejecting stale feature replacements', function () {
    $u = wiRoot();
    $p = wiProduct();
    $p->pricing()->create(['pricing_name' => 'Existing plan', 'price' => 12.5, 'pricing_duration' => 'month']);
    $data = ['_version' => Administration::version($p), 'product_name' => $p->product_name, 'product_type' => $p->product_type, 'product_group' => $p->product_group, 'product_desc' => $p->product_desc, 'product_url' => $p->product_url, 'features' => [['feature_title' => 'Updated feature']]];
    $this->actingAs($u)->put('/admin/products/'.$p->id, $data)->assertRedirect();
    $this->put('/admin/products/'.$p->id, $data)->assertStatus(409);
    expect($p->pricing()->count())->toBe(1);
    expect($p->features()->sole()->feature_title)->toBe('Updated feature');
    $this->get('/software-solutions')->assertOk()->assertSee('Existing plan')->assertSee('12.50')->assertSee('noopener noreferrer');
});
it('uses safe image fallbacks for missing traversal symlink and invalid product destinations', function () {
    $j = wiService(['file_path' => '../private.png']);
    $p = wiProduct();
    $p->update(['product_url' => 'javascript:inert()', 'file_path' => 'absent.png']);
    expect(PublicImages::path('../private.png'))->toBeNull();
    expect(PublicImages::path('https://evil.example/a.png'))->toBeNull();
    $d = Storage::disk('public');
    $d->put('product_logo/valid.png', 'synthetic');
    symlink($d->path('product_logo/valid.png'), $d->path('product_logo/linked.png'));
    expect(PublicImages::path('product_logo/linked.png'))->toBeNull();
    expect(PublicImages::path('product_logo/valid.png'))->toBe('product_logo/valid.png');
    $this->get('/services')->assertOk()->assertSee('/img/services/cover-fallback-800.webp', false)->assertDontSee('/storage/../', false);
    $this->get('/software-solutions')->assertOk()->assertDontSee('javascript:', false)->assertDontSee('Visit Product')->assertSee('/img/default-logo.png', false);
});
it('renders accurate contact actions navigation footer and shared destination headings', function () {
    $this->get('/contact-us')->assertOk()->assertSee('mailto:company%40example.test', false)->assertSee('tel:+60123456789', false)->assertDontSee('smtpjs.com')->assertDontSee('index.html')->assertSee('aria-label="Open navigation menu"', false)->assertSee('aria-label="Breadcrumb"', false)->assertSeeText("Let's start a conversation.", false);
    expect(ContactLinks::email("bad@example.test\r\n"))->toBeNull();
    expect(ContactLinks::phone('javascript:bad'))->toBeNull();
    foreach (['/', '/about-us', '/services', '/software-solutions', '/insights', '/careers', '/contact-us', '/knowledge-center', '/faqs', '/robots.txt', '/sitemap.xml'] as $url) {
        $this->get($url)->assertOk();
    }
    $this->get('/services')->assertSee('<h1>Technology that moves your business forward.</h1>', false)
        ->assertSee('aria-current="page">Business Services', false)->assertDontSee('class="breadcrumb-header"', false);
    $insights = $this->get('/insights')->assertSee('aria-current="page">Insights', false)
        ->assertSee('<h1>Perspectives that move businesses forward.</h1>', false)
        ->assertDontSee('class="breadcrumb-header"', false)->assertDontSee('class="consult-hero"', false);
    expect(preg_match_all('~<h1\b~i', $insights->getContent()))->toBe(1);
});
it('guards populated receipt rollback and retains existing Contact schemas and history', function () {
    $m = require database_path('migrations/2026_11_20_900000_create_contact_receipts.php');
    expect(fn () => $m->up())->toThrow(RuntimeException::class);
    app(ContactSubmissions::class)->accept(hash('sha256', 'migration'), wiFields());
    expect(fn () => $m->down())->toThrow(RuntimeException::class);
    $this->assertDatabaseCount('contacts', 1);
});
it('requires explicit individual review for uncertain mail retries and never changes acceptance', function () {
    $r = app(ContactSubmissions::class)->accept(hash('sha256', 'uncertain'), wiFields());
    $r->update(['mail_status' => 'uncertain']);
    $this->artisan('contacts:mail-retry')->assertExitCode(0);
    expect($r->fresh()->mail_status)->toBe('uncertain');
    $this->artisan('contacts:mail-retry', ['--apply' => true])->assertExitCode(0);
    expect($r->fresh()->mail_status)->toBe('uncertain');
    $this->artisan('contacts:mail-retry', ['--apply' => true, '--confirm-uncertain' => true])->assertExitCode(1);
    $this->artisan('contacts:mail-retry', ['reference' => $r->reference, '--apply' => true, '--confirm-uncertain' => true])->assertExitCode(0);
    expect($r->fresh()->mail_status)->toBe('pending');
    $this->assertDatabaseCount('contacts', 1);
});

it('revokes an in-progress service replacement before adoption and removes only new bytes', function () {
    $u = wiRoot();
    $j = wiService(['file_path' => 'service_images/original.png']);
    $real = Storage::disk('public');
    $real->put($j->file_path, 'original');
    $mock = Mockery::mock($real)->makePartial();
    $mock->shouldReceive('putFileAs')->once()->andReturnUsing(function ($folder, $file, $name) use ($real, $u) {
        $p = $real->putFileAs($folder, $file, $name);
        Rbac::mutate(fn () => Rbac::revoke($u));

        return $p;
    });
    Storage::shouldReceive('disk')->with('public')->andReturn($mock);
    $this->actingAs($u)->put('/admin/services/'.$j->id, ['_version' => Administration::version($j), 'service_title' => 'Changed', 'service_desc' => $j->service_desc, 'service_content' => $j->service_content, 'service_icon' => 'bi bi-clock', 'file_path' => UploadedFile::fake()->createWithContent('new.png', file_get_contents(public_path('img/ctabg.png')))])->assertRedirect('/login');
    expect($j->fresh()->file_path)->toBe('service_images/original.png');
    expect($real->get($j->file_path))->toBe('original');
    expect($real->allFiles('service_images'))->toBe(['service_images/original.png']);
});
it('verifies successful image adoption and restores service data after later audit rollback', function () {
    $u = wiRoot();
    $j = wiService(['file_path' => 'service_images/original.png']);
    $disk = Storage::disk('public');
    $disk->put($j->file_path, 'original');
    $data = ['service_title' => $j->service_title, 'service_desc' => $j->service_desc, 'service_content' => $j->service_content, 'service_icon' => 'bi bi-clock'];
    $image = fn () => UploadedFile::fake()->createWithContent('new.png', file_get_contents(public_path('img/ctabg.png')));
    $this->actingAs($u)->put('/admin/services/'.$j->id, $data + ['_version' => Administration::version($j), 'file_path' => $image()])->assertRedirect();
    $current = $j->fresh();
    expect($current->getRawOriginal('service_icon'))->toBe('bi bi-clock');
    expect($current->file_path)->not->toBe($j->file_path);
    expect($disk->get($j->file_path))->toBe('original');
    expect(hash('sha256', $disk->get($current->file_path)))->toBe(hash_file('sha256', public_path('img/ctabg.png')));
    $before = $disk->allFiles('service_images');
    DB::statement("CREATE TRIGGER fail_service_audit BEFORE INSERT ON security_audit_logs BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    try {
        $this->put('/admin/services/'.$j->id, ['service_icon' => 'bi bi-code', '_version' => Administration::version($current), 'file_path' => $image()] + $data)->assertStatus(503);
        expect($j->fresh()->file_path)->toBe($current->file_path);
        expect($j->fresh()->getRawOriginal('service_icon'))->toBe('bi bi-clock');
        expect($disk->allFiles('service_images'))->toBe($before);
    } finally {
        DB::statement('DROP TRIGGER fail_service_audit');
    }
});
it('rejects Contact tokens copied to another session while allowing a fresh intended message', function () {
    $t = wiToken($this);
    $this->post('/contact-us', wiFields(['submission_token' => $t]))->assertRedirect();
    $this->post('/contact-us', wiFields(['submission_token' => $t]))->assertRedirect();
    $this->assertDatabaseCount('contacts', 1);
    $this->withSession(['_token' => Str::random(40)])->postJson('/contact-us', wiFields(['submission_token' => $t]))->assertUnprocessable();
    $fresh = wiToken($this);
    $this->post('/contact-us', wiFields(['submission_token' => $fresh, 'message' => 'Another intentional message']))->assertRedirect();
    $this->assertDatabaseCount('contacts', 2);
});

it('lets read-only notification reviewers navigate safely without mutating read state', function () {
    $root = wiRoot();
    $r = app(ContactSubmissions::class)->accept(hash('sha256', 'read-only'), wiFields());
    $note = Notification::sole();
    $reader = wiLimited($root, ['dashboard.view', 'contacts.view', 'notifications.view']);
    $this->actingAs($reader)->get('/dashboard')->assertOk()->assertSee('View all notifications')->assertSee('/admin/contacts/'.$r->contact_id, false);
    $this->get('/notifications')->assertOk()->assertDontSee('Mark visible notifications as read');
    $this->patch('/notifications/read/'.$note->id)->assertForbidden();
    expect($note->fresh()->is_read)->toBeFalse();
});

it('lists existing services by catalogue order and keeps homepage and related selection deterministic', function () {
    $this->get('/services')->assertOk()->assertSee('There are no services listed');
    $first = wiService(['service_title' => 'Service Alpha', 'service_slug' => 'alpha', 'sort_order' => 5]);
    wiService(['service_title' => 'Service Beta', 'service_slug' => 'beta', 'sort_order' => 2]);
    wiService(['service_title' => 'Service Gamma', 'service_slug' => 'gamma', 'sort_order' => 2]);
    wiService(['service_title' => 'Service Delta', 'service_slug' => 'delta', 'sort_order' => 6]);
    wiService(['service_title' => 'Service Extra', 'service_slug' => 'extra', 'sort_order' => 7]);

    $this->get('/services')->assertOk()->assertSeeInOrder(['Service Beta', 'Service Gamma', 'Service Alpha', 'Service Delta', 'Service Extra']);
    $this->get('/')->assertOk()->assertSeeInOrder(['Service Alpha', 'Service Beta', 'Service Gamma'])->assertDontSee('Service Delta');
    $this->get(route('services.show', $first->service_slug))->assertOk()->assertSeeInOrder(['Other services', 'Service Beta', 'Service Gamma', 'Service Delta'])->assertDontSee('Service Extra');
    $this->get('/sitemap.xml')->assertOk()->assertSee('/services/alpha')->assertSee('/services/extra');
});

it('saves ordered service sections and eligible FAQs with a stable URL and sanitised overview', function () {
    $root = wiRoot();
    $service = wiService();
    $category = KnowledgeCategory::create(['name' => 'Service FAQs', 'slug' => 'service-faqs']);
    $published = Faq::create(['category_id' => $category->id, 'question' => 'Public central question?', 'slug' => 'public-central-question', 'answer' => '<h1>FAQ heading</h1><p>Central answer</p>', 'status' => 'published', 'published_at' => now()]);
    Faq::create(['category_id' => $category->id, 'service_id' => $service->id, 'question' => 'Inherited question?', 'slug' => 'inherited-question', 'answer' => '<p>Inherited answer</p>', 'status' => 'published', 'published_at' => now()]);
    $draft = Faq::create(['category_id' => $category->id, 'question' => 'Unpublished question?', 'slug' => 'unpublished-question', 'answer' => '<p>Private answer</p>']);

    $url = route('services.update', $service);
    $data = [
        '_version' => Administration::version($service), 'service_title' => 'Updated service name',
        'service_desc' => 'Public overview summary', 'hero_tagline' => 'A useful tagline',
        'service_content' => '<h1>Existing article heading</h1><script>bad()</script><table><tr><td>Service table</td></tr></table>',
        'sort_order' => 3,
        'sections' => [
            'capability' => [
                ['title' => 'Second stage capability', 'description' => 'B comes first here.', 'icon' => 'BI-WINDOW'],
                ['title' => 'First stage capability', 'description' => 'A comes second here.'],
            ],
            'benefit' => [['title' => 'A practical benefit', 'description' => 'Clear handover.']],
            'process' => [['title' => 'Discovery workshop', 'description' => 'Review requirements.']],
        ],
    ];
    $this->actingAs($root)->putJson($url, $data + ['faq_ids' => [$published->id, $draft->id]])->assertUnprocessable()->assertJsonValidationErrors('faq_ids');
    expect($service->fresh()->service_title)->toBe('Synthetic Integration Service');
    $this->assertDatabaseCount('service_sections', 0);
    $this->put($url, $data + ['faq_ids' => [$published->id]])->assertSessionHasNoErrors()->assertRedirect('/admin/services');
    $service->refresh();
    expect($service->service_slug)->toBe('synthetic-service');
    expect($service->sections()->where('kind', 'capability')->firstOrFail()->icon)->toBe('bi bi-window');

    $response = $this->get(route('services.show', $service->service_slug))->assertOk()
        ->assertSeeInOrder(['Updated service name', 'A useful tagline', 'Service overview.', 'A practical benefit', 'Second stage capability', 'First stage capability', 'Discovery workshop'])
        ->assertSee('Public central question?')->assertSee('Inherited question?')->assertDontSee('Unpublished question?')
        ->assertSee('<h3>Existing article heading</h3>', false)->assertSee('<h3>FAQ heading</h3>', false)->assertDontSee('bad()');
    expect(preg_match_all('~<h1\\b~i', $response->getContent()))->toBe(1);
    expect($service->getRawOriginal('service_content'))->toContain('<h1>Existing article heading</h1>');

    $this->get(route('services.edit', $service))->assertOk()->assertSee('Public central question?')->assertDontSee('Unpublished question?');
    $published->update(['status' => 'draft']);
    $this->get(route('services.show', $service->service_slug))->assertDontSee('Public central question?')->assertSee('Inherited question?');
    $this->get(route('services.edit', $service))->assertOk()->assertSee('Currently unavailable FAQ')->assertDontSee('Public central question?');
});

it('hides empty service sections and removes the final row without losing existing service history', function () {
    $service = wiService(['service_content' => '<p>Overview remains.</p>']);
    $base = route('services.show', $service->service_slug);
    $this->get($base)->assertDontSee('id="capabilities"', false)->assertDontSee('id="benefits"', false)
        ->assertDontSee('id="approach"', false)->assertDontSee('id="service-faqs"', false)->assertDontSee('Other services')
        ->assertSee('id="service-form"', false)->assertDontSee('class="consult-hero"', false);
    $service->sections()->create(['kind' => 'benefit', 'title' => 'Existing benefit', 'description' => 'For deletion', 'sort_order' => 0]);
    $this->actingAs(wiRoot())->put(route('services.update', $service), [
        'landing_content' => 1, '_version' => Administration::version($service), 'service_title' => $service->service_title,
        'service_desc' => $service->service_desc, 'service_content' => $service->service_content,
    ])->assertSessionHasNoErrors()->assertRedirect();
    $this->get($base)->assertDontSee('id="benefits"', false)->assertSee('Overview remains.');
    $this->assertDatabaseCount('service_sections', 0);
});

it('rejects unauthorised, cross-service and stale structured saves', function () {
    $first = wiService(['service_slug' => 'first-structured']);
    $second = wiService(['service_slug' => 'second-structured']);
    $row = $second->sections()->create(['kind' => 'capability', 'title' => 'Second owner', 'description' => 'Second description', 'sort_order' => 0]);
    $current = $first->sections()->create(['kind' => 'capability', 'title' => 'First owner', 'description' => 'First description', 'sort_order' => 0]);
    $root = wiRoot();
    $reader = wiLimited($root, ['services.view']);
    $endpoint = route('services.update', $first);
    $data = [
        '_version' => Administration::version($first), 'service_title' => $first->service_title,
        'service_desc' => $first->service_desc, 'service_content' => $first->service_content,
    ];
    $this->actingAs($reader)->putJson($endpoint, $data)->assertForbidden();
    $this->actingAs($root)->putJson($endpoint, $data + ['sections' => ['capability' => [
        ['id' => $row->id, 'title' => 'Cross service attempt', 'description' => 'Unapproved row identity'],
    ]]])->assertUnprocessable()->assertJsonValidationErrors('sections.capability.0');
    $this->putJson($endpoint, $data + ['sections' => ['capability' => [
        ['title' => 'Wrong icon', 'description' => 'Description', 'icon' => 'bi bi-unavailable'],
    ]]])->assertUnprocessable()->assertJsonValidationErrors('sections.capability.0.icon');

    $current->update(['title' => 'Saved by another editor']);
    $this->putJson($endpoint, $data + ['sections' => ['capability' => []]])->assertStatus(409);
    expect($current->fresh()->title)->toBe('Saved by another editor');
    expect($row->fresh()->title)->toBe('Second owner');
});

it('rolls back a failed structured service write and staged cover together', function () {
    $service = wiService();
    $current = $service->sections()->create(['kind' => 'process', 'title' => 'Current step', 'description' => 'Current description', 'sort_order' => 0]);
    $image = UploadedFile::fake()->image('replacement.png');
    DB::statement("CREATE TRIGGER deny_service_section BEFORE INSERT ON service_sections BEGIN SELECT RAISE(ABORT, 'synthetic child failure'); END");
    try {
        $this->actingAs(wiRoot())->put(route('services.update', $service), [
            '_version' => Administration::version($service), 'service_title' => 'Uncommitted title',
            'service_desc' => $service->service_desc, 'service_content' => $service->service_content,
            'file_path' => $image, 'sections' => ['process' => [['title' => 'Uncommitted step', 'description' => 'Uncommitted description']]],
        ])->assertStatus(503);
    } finally {
        DB::statement('DROP TRIGGER deny_service_section');
    }
    expect($service->fresh()->service_title)->toBe($service->service_title);
    expect($current->fresh()->title)->toBe('Current step');
    expect(Storage::disk('public')->allFiles('service_images'))->toBe([]);
});

it('retains service landing data and recoverable quotation input on a 503', function () {
    $service = wiService();
    $service->sections()->create(['kind' => 'capability', 'title' => 'Visible on retry', 'description' => 'Shared data', 'sort_order' => 0]);
    $path = '/services/'.$service->service_slug;
    $payload = wiFields(['submission_token' => wiToken($this, $path), 'full_name' => 'Retry visitor']);
    unset($payload['subject']);
    DB::statement("CREATE TRIGGER deny_quote_receipt BEFORE INSERT ON contact_receipts BEGIN SELECT RAISE(ABORT, 'synthetic quote failure'); END");
    try {
        $this->post($path, $payload)->assertStatus(503)->assertSee('Visible on retry')
            ->assertSee('value="Retry visitor"', false)->assertSee('Your quotation request was not accepted')
            ->assertSee('name="submission_token" value="'.e($payload['submission_token']).'"', false);
        $this->assertDatabaseCount('contacts', 0);
    } finally {
        DB::statement('DROP TRIGGER deny_quote_receipt');
    }
    $this->post($path, $payload)->assertRedirect($path)->assertSessionHas('success');
    $this->post($path, $payload)->assertRedirect($path);
    $this->assertDatabaseCount('contact_receipts', 1);
    expect(ContactReceipt::sole()->service_id)->toBe($service->id);
});

it('adds service landing tables to populated existing service records without changing their data', function () {
    $migration = require database_path('migrations/2026_11_26_000002_add_business_service_landing_content.php');
    $migration->down();
    $legacy = wiService(['service_slug' => 'historical-service', 'file_path' => 'service_images/historical.png']);
    $snapshot = $legacy->getRawOriginal();

    $migration->up();

    expect($legacy->fresh()->getRawOriginal())->toMatchArray($snapshot + ['sort_order' => 0, 'hero_tagline' => null]);
    $this->assertDatabaseCount('service_sections', 0);
    $this->assertDatabaseCount('faq_service', 0);
});
