<?php

use App\Models\CompanyDetails;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Branding\CompanyProfile;
use App\Services\Branding\Images;
use App\Services\Branding\Uploads;
use App\Services\RbacAdministration;
use App\Services\Website\ProcessingFailure;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;
use Tests\Support\BrandingFixtures as BF;

function cbRoot(): User
{
    $u = User::factory()->create(['email' => Str::uuid().'@branding.test']);
    Artisan::call('rbac:super-admin', ['user' => $u->id, '--reviewed' => true]);

    return $u->fresh();
}
function cbCompany(): CompanyDetails
{
    $d = Storage::disk('public');
    $d->put('company/original.png', BF::bytes());
    $d->put('company/original.ico', BF::ico());

    return CompanyDetails::create(['company_name' => 'Synthetic Company', 'brand_name' => 'Existing Brand', 'logo_path' => 'company/original.png', 'favicon_path' => 'company/original.ico', 'email' => 'office@example.test', 'phone' => '+60 12 3456789', 'address' => 'Existing address', 'operating_hour' => 'Existing hours', 'meta_description' => 'Existing description', 'meta_keywords' => 'Existing keywords', 'map_embed' => 'https://www.google.com/maps/embed?pb=fixture', 'facebook' => 'https://example.test/facebook', 'instagram' => 'https://example.test/instagram', 'tiktok' => 'https://example.test/tiktok', 'youtube' => 'https://example.test/youtube'])->fresh();
}
function cbPost($t, ?CompanyDetails $c, array $data = [])
{
    return $t->post('/admin/company-setting', $data + ['_version' => CompanyProfile::version($c), 'company_name' => $c?->company_name ?? 'First Company']);
}
function cbOriginals(CompanyDetails $c): void
{
    expect(CompanyDetails::findOrFail($c->id)->logo_path)->toBe($c->logo_path);
    expect(CompanyDetails::findOrFail($c->id)->favicon_path)->toBe($c->favicon_path);
    expect(Storage::disk('public')->get($c->logo_path))->toBe(BF::bytes());
    expect(Storage::disk('public')->get($c->favicon_path))->toBe(BF::ico());
}
beforeEach(function () {
    Storage::fake('public');
    Http::preventStrayRequests();
    config(['mail.default' => 'array']);
});

it('replaces logo without touching favicon or historical bytes and audits only field names', function () {
    $u = cbRoot();
    $c = cbCompany();
    $this->actingAs($u);
    cbPost($this, $c, ['logo_path' => BF::upload('new.jpg', BF::bytes('jpg'))])->assertRedirect('/admin/company-setting')->assertSessionHas('success');
    $fresh = $c->fresh();
    expect($fresh->logo_path)->toMatch('~^company/[a-f0-9-]{36}\.jpg$~');
    expect($fresh->favicon_path)->toBe($c->favicon_path);
    expect(Storage::disk('public')->get($c->logo_path))->toBe(BF::bytes());
    expect(Storage::disk('public')->get($fresh->logo_path))->toBe(BF::bytes('jpg'));
    $audit = DB::table('security_audit_logs')->where('action', 'company.updated')->value('changes');
    expect($audit)->toContain('logo_path')->not->toContain('office@example.test')->not->toContain($fresh->logo_path);
});
it('accepts a complete PNG-backed or DIB-backed favicon and leaves logo intact', function (string $kind) {
    $u = cbRoot();
    $c = cbCompany();
    $this->actingAs($u);
    cbPost($this, $c, ['favicon_path' => BF::upload('favicon.ico', BF::ico($kind))])->assertRedirect();
    expect($c->fresh()->logo_path)->toBe($c->logo_path);
    expect($c->fresh()->favicon_path)->not->toBe($c->favicon_path);
    expect(Storage::disk('public')->get($c->fresh()->favicon_path))->toBe(BF::ico($kind));
    expect(Storage::disk('public')->get($c->favicon_path))->toBe(BF::ico());
})->with(['png', 'dib']);
it('verifies simultaneous replacement and empty file inputs preserve existing references', function () {
    $u = cbRoot();
    $c = cbCompany();
    $this->actingAs($u);
    cbPost($this, $c, ['logo_path' => BF::upload(), 'favicon_path' => BF::upload('icon.ico', BF::ico())])->assertRedirect();
    $fresh = $c->fresh();
    expect($fresh->logo_path)->not->toBe($c->logo_path);
    expect($fresh->favicon_path)->not->toBe($c->favicon_path);
    cbPost($this, $fresh, ['logo_path' => null, 'favicon_path' => null])->assertRedirect();
    expect($c->fresh()->logo_path)->toBe($fresh->logo_path);
    expect($c->fresh()->favicon_path)->toBe($fresh->favicon_path);
});
it('supports genuine JPEG PNG and animated-format GIF logos', function (string $type) {
    $u = cbRoot();
    $c = cbCompany();
    $this->actingAs($u);
    cbPost($this, $c, ['logo_path' => BF::upload('logo.'.$type, BF::bytes($type))])->assertRedirect();
    expect($c->fresh()->logo_path)->toEndWith('.'.$type);
})->with(['jpg', 'png', 'gif']);
it('rejects malformed disguised appended or oversized branding before touching originals', function (string $kind) {
    $u = cbRoot();
    $c = cbCompany();
    $data = match ($kind) {
        'script' => BF::upload('image.png', '<?php /* inert rejected fixture */ ?>'),
        'extension' => BF::upload('image.php'),
        'truncated-png' => BF::upload('image.png', substr(BF::bytes(), 0, 40)),
        'png-crc' => BF::upload('image.png', substr_replace(BF::bytes(), 'bad!', 29, 4)),
        'png-appended' => BF::upload('image.png', BF::bytes().'trailing'),
        'jpeg-appended' => BF::upload('image.jpg', BF::bytes('jpg').'trailing'),
        'gif-appended' => BF::upload('image.gif', BF::bytes('gif').'trailing'),
        'ico-offset' => BF::upload('icon.ico', substr_replace(BF::ico(), pack('V', 0xFFFFFFFF), 18, 4)),
        'ico-truncated' => BF::upload('icon.ico', substr(BF::ico('dib'), 0, -12)),
        'ico-count' => BF::upload('icon.ico', substr_replace(BF::ico(), pack('v', 65), 4, 2)),
        'ico-mismatch' => BF::upload('icon.ico', substr_replace(BF::ico(), "\x20", 6, 1)),
        'ico-appended' => BF::upload('icon.ico', BF::ico().'trailing'),
        'oversized' => BF::upload('image.png', BF::bytes().str_repeat("\0", 2048 * 1024)),
    };
    $field = str_starts_with($kind, 'ico') ? 'favicon_path' : 'logo_path';
    $this->actingAs($u);
    cbPost($this, $c, [$field => $data])->assertSessionHasErrors($field);
    cbOriginals($c);
    expect(Storage::disk('public')->allFiles('company'))->toHaveCount(2);
})->with(['script', 'extension', 'truncated-png', 'png-crc', 'png-appended', 'jpeg-appended', 'gif-appended', 'ico-offset', 'ico-truncated', 'ico-count', 'ico-mismatch', 'ico-appended', 'oversized']);
it('rejects excessive dimensions before decoding and verifies both files before the first write', function () {
    $u = cbRoot();
    $c = cbCompany();
    $png = BF::bytes();
    $ihdr = substr_replace(substr($png, 12, 17), pack('NN', 7000, 7000), 4, 8);
    $png = substr_replace($png, $ihdr.hex2bin(hash('crc32b', $ihdr)), 12, 21);
    $this->actingAs($u);
    cbPost($this, $c, ['logo_path' => BF::upload(), 'favicon_path' => BF::upload('large.png', $png)])->assertSessionHasErrors('favicon_path');
    cbOriginals($c);
    expect(Storage::disk('public')->allFiles('company'))->toHaveCount(2);
});
it('preserves both originals on failed second write partial write and hash failure', function (string $failure) {
    $u = cbRoot();
    $c = cbCompany();
    $real = Storage::disk('public');
    $mock = Mockery::mock($real)->makePartial();
    $calls = 0;
    $mock->shouldReceive('putFileAs')->andReturnUsing(function ($folder, $file, $name) use ($real, &$calls, $failure) {
        $calls++;
        $p = $folder.'/'.$name;
        if ($failure === 'second' && $calls === 2) {
            return false;
        }
        if ($failure === 'partial') {
            $real->put($p, 'partial');

            return $p;
        }
        if ($failure === 'hash') {
            $real->put($p, str_repeat('x', $file->getSize()));

            return $p;
        }

        return $real->putFileAs($folder, $file, $name);
    });
    Storage::shouldReceive('disk')->with('public')->andReturn($mock);
    $this->actingAs($u);
    cbPost($this, $c, ['logo_path' => BF::upload(), 'favicon_path' => BF::upload('icon.ico', BF::ico())])->assertStatus(503)->assertDontSee('SQLSTATE');
    cbOriginals($c);
    expect(count($real->allFiles('company')))->toBeGreaterThanOrEqual(3); // Uncertain new bytes retained for manual inventory.
})->with(['second', 'partial', 'hash']);
it('rolls back database and audit failures while retaining staged and historical files', function (string $table) {
    $u = cbRoot();
    $c = cbCompany();
    DB::statement('CREATE TRIGGER reject_branding BEFORE '.($table === 'company_details' ? 'UPDATE' : 'INSERT')." ON $table BEGIN SELECT RAISE(ABORT, 'synthetic failure'); END");
    try {
        $this->actingAs($u);
        cbPost($this, $c, ['company_name' => 'Changed', 'logo_path' => BF::upload(), 'favicon_path' => BF::upload('icon.ico', BF::ico())])->assertStatus(503);
        cbOriginals($c);
        expect($c->fresh()->company_name)->toBe($c->company_name);
        expect(Storage::disk('public')->allFiles('company'))->toHaveCount(4);
    } finally {
        DB::statement('DROP TRIGGER reject_branding');
    }
})->with(['company_details', 'security_audit_logs']);
it('rejects revoked session or permission after staging without adopting prepared files', function (string $mode) {
    $root = cbRoot();
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Branding Operator', 'permissions' => ['settings.view', 'settings.update']]);
    $u = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $u, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $u->refresh();
    $c = cbCompany();
    $real = Storage::disk('public');
    $mock = Mockery::mock($real)->makePartial();
    $mock->shouldReceive('putFileAs')->once()->andReturnUsing(function ($folder, $file, $name) use ($real, $root, $u, $mode, $role) {
        $path = $real->putFileAs($folder, $file, $name);
        if ($mode === 'session') {
            Rbac::mutate(fn () => Rbac::revoke($u));
        } else {
            app(RbacAdministration::class)->role($root, $role, ['name' => $role->name, 'permissions' => ['settings.view']]);
        }

        return $path;
    });
    Storage::shouldReceive('disk')->with('public')->andReturn($mock);
    $this->actingAs($u);
    cbPost($this, $c, ['logo_path' => BF::upload()])->assertRedirect('/login');
    cbOriginals($c);
    expect($real->allFiles('company'))->toHaveCount(3);
})->with(['session', 'permission']);
it('updates only submitted text fields preserves raw values and rejects stale or forged references', function () {
    $u = cbRoot();
    $c = cbCompany();
    $before = $c->getRawOriginal();
    $this->actingAs($u);
    cbPost($this, $c, ['brand_name' => 'Changed Brand'])->assertRedirect();
    $after = $c->fresh()->getRawOriginal();
    foreach ($before as $k => $v) {
        if (! in_array($k, ['brand_name', 'updated_at'])) {
            expect($after[$k])->toBe($v);
        }
    }
    cbPost($this, $c, ['company_name' => 'Stale'])->assertStatus(409);
    expect($c->fresh()->company_name)->toBe($c->company_name);
    cbPost($this, $c->fresh(), ['logo_path' => '../../private/document.pdf'])->assertSessionHasErrors('logo_path');
    cbOriginals($c);
});
it('creates a first profile safely and refuses a stale new or duplicate legacy profile', function () {
    $u = cbRoot();
    $this->actingAs($u)->get('/admin/company-setting')->assertOk()->assertSee('value="new"', false);
    cbPost($this, null, ['logo_path' => BF::upload()])->assertRedirect();
    $this->assertDatabaseCount('company_details', 1);
    cbPost($this, null)->assertStatus(409);
    CompanyDetails::create(['company_name' => 'Legacy duplicate']);
    cbPost($this, CompanyDetails::first())->assertStatus(409);
    $this->get('/admin/company-setting')->assertStatus(409);
    $this->assertDatabaseCount('company_details', 2);
});
it('enforces guests ordinary users and view-only versus current settings-update administrators', function () {
    $this->post('/admin/company-setting', ['company_name' => 'Denied'])->assertRedirect('/login');
    $u = cbRoot();
    $c = cbCompany();
    $normal = User::factory()->create();
    $this->actingAs($normal);
    cbPost($this, $c)->assertForbidden();
    $r = app(RbacAdministration::class)->role($u, null, ['name' => 'Settings reader', 'permissions' => ['settings.view']]);
    $viewer = User::factory()->create();
    app(RbacAdministration::class)->assign($u, $viewer, ['roles' => [$r->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($viewer->fresh())->get('/admin/company-setting')->assertOk()->assertDontSee('>Save</button>', false);
    cbPost($this, $c)->assertForbidden();
    cbOriginals($c);
});
it('rejects symlink escapes and private-disk overlap without deleting existing branding', function (string $mode) {
    $u = cbRoot();
    $c = cbCompany();
    $disk = Storage::disk('public');
    if ($mode === 'folder') {
        rename($disk->path('company'), $disk->path('retained-company'));
        symlink($disk->path('retained-company'), $disk->path('company'));
    } else {
        config(['filesystems.disks.local.root' => $disk->path('')]);
    }
    $this->actingAs($u);
    cbPost($this, $c, ['logo_path' => BF::upload()])->assertStatus(503);
    expect($c->fresh()->logo_path)->toBe($c->logo_path);
    expect($c->fresh()->favicon_path)->toBe($c->favicon_path);
    expect(file_get_contents($disk->path($c->logo_path)))->toBe(BF::bytes());
})->with(['folder', 'private-overlap']);
it('does not use client filenames as paths and never deletes shared or historical files', function () {
    $u = cbRoot();
    $c = cbCompany();
    $c->update(['favicon_path' => $c->logo_path]);
    $this->actingAs($u);
    cbPost($this, $c, ['logo_path' => BF::upload('../../path.png')])->assertRedirect();
    expect($c->fresh()->logo_path)->toMatch('~^company/[a-f0-9-]{36}\.png$~');
    expect(Storage::disk('public')->get($c->logo_path))->toBe(BF::bytes());
    expect($c->fresh()->favicon_path)->toBe($c->logo_path);
});
it('retains an interrupted preparation without changing live settings', function () {
    $c = cbCompany();
    $prepared = app(Uploads::class)->prepare(['logo_path' => BF::upload()]);
    cbOriginals($c);
    expect(Storage::disk('public')->exists($prepared['logo_path']['path']))->toBeTrue();
    Storage::disk('public')->put($prepared['logo_path']['path'], 'changed');
    expect(fn () => app(Uploads::class)->verify($prepared))->toThrow(ProcessingFailure::class);
    cbOriginals($c);
});
it('renders current safe branding in settings public navigation footer favicon and admin chrome', function () {
    $u = cbRoot();
    $c = cbCompany();
    $this->actingAs($u)->get('/admin/company-setting')->assertOk()->assertSee('name="_version"', false)->assertSee('alt="Logo"', false)->assertSee('alt="Favicon"', false)->assertSee('standard ICO');
    $this->get('/')->assertOk()->assertSee('/storage/'.$c->logo_path, false)->assertSee('/storage/'.$c->favicon_path, false);
    $this->get('/dashboard')->assertOk()->assertSee('/storage/'.$c->logo_path, false)->assertSee('/storage/'.$c->favicon_path, false);
});

it('supports first-time text-only setup without inventing branding references', function () {
    $u = cbRoot();
    $this->actingAs($u);
    cbPost($this, null, ['brand_name' => 'First Brand'])->assertRedirect();
    $c = CompanyDetails::sole();
    expect($c->logo_path)->toBeNull();
    expect($c->favicon_path)->toBeNull();
    expect($c->brand_name)->toBe('First Brand');
    expect(Storage::disk('public')->allFiles())->toBe([]);
});
it('validates every GIF frame and accepts ordinary multiple-image ICO containers', function () {
    $gif = BF::bytes('gif');
    $p = strpos($gif, "\x2c");
    $frame = substr($gif, $p, -1);
    $animated = substr($gif, 0, $p).$frame.$frame."\x3b";
    app(Images::class)->validate(BF::upload('animated.gif', $animated), 'logo_path');
    $data = BF::bytes();
    $entry = fn ($offset) => pack('CCCCvvVV', 16, 16, 0, 0, 1, 32, strlen($data), $offset);
    $ico = pack('vvv', 0, 1, 2).$entry(38).$entry(38 + strlen($data)).$data.$data;
    app(Images::class)->validate(BF::upload('multi.ico', $ico), 'favicon_path');
    $bad = pack('vvv', 0, 1, 2).$entry(38).$entry(38).$data;
    expect(fn () => app(Images::class)->validate(BF::upload('overlap.ico', $bad), 'favicon_path'))->toThrow(InvalidArgumentException::class);
});
it('enforces the separate 1 MB favicon limit and rejects ICO uploads in the logo field', function () {
    $u = cbRoot();
    $c = cbCompany();
    $this->actingAs($u);
    cbPost($this, $c, ['favicon_path' => BF::upload('large.ico', BF::ico().str_repeat("\0", 1024 * 1024))])->assertSessionHasErrors('favicon_path');
    cbPost($this, $c, ['logo_path' => BF::upload('wrong.ico', BF::ico())])->assertSessionHasErrors('logo_path');
    cbOriginals($c);
});

it('refuses filename collisions without overwriting an existing referenced image', function () {
    $u = cbRoot();
    $c = cbCompany();
    $uuid = '11111111-1111-4111-8111-111111111111';
    $path = 'company/'.$uuid.'.png';
    Storage::disk('public')->put($path, BF::bytes());
    $c->update(['logo_path' => $path]);
    $c->refresh();
    Str::createUuidsUsing(fn () => Uuid::fromString($uuid));
    try {
        $this->actingAs($u);
        cbPost($this, $c, ['logo_path' => BF::upload()])->assertStatus(503);
        expect(Storage::disk('public')->get($path))->toBe(BF::bytes());
        expect($c->fresh()->logo_path)->toBe($path);
    } finally {
        Str::createUuidsNormally();
    }
});

it('never rebases old form values onto a newer profile after upload validation fails', function (string $state) {
    $u = cbRoot();
    $c = $state === 'existing' ? cbCompany() : null;
    $oldVersion = CompanyProfile::version($c);
    app(CompanyProfile::class)->save($u, $u->auth_version, $oldVersion, ['company_name' => 'Concurrent Winner']);
    $winner = CompanyDetails::sole();
    $this->actingAs($u);
    $response = $this->followingRedirects()->from('/admin/company-setting')->post('/admin/company-setting', ['_version' => $oldVersion, 'company_name' => 'Stale Input', 'favicon_path' => BF::upload('bad.ico', 'inert invalid icon')])->assertOk();
    preg_match('/name="_version" value="([^"]*)"/', $response->getContent(), $m);
    expect($m[1])->toBe($oldVersion);
    // Retry corrected fields with the token the validation page actually supplied.
    $this->followRedirects = false;
    $this->post('/admin/company-setting', ['_version' => $m[1], 'company_name' => 'Stale Input', 'favicon_path' => BF::upload('good.ico', BF::ico())])->assertStatus(409);
    expect($winner->fresh()->company_name)->toBe('Concurrent Winner');
})->with(['existing', 'new']);

it('does not replace invalid old form versions with a current usable token', function ($version) {
    $u = cbRoot();
    $c = cbCompany();
    $this->actingAs($u);
    $response = $this->followingRedirects()->from('/admin/company-setting')->post('/admin/company-setting', ['_version' => $version, 'company_name' => 'Unversioned Input'])->assertOk();
    expect($response->getContent())->toContain('name="_version" value=""');
    expect($c->fresh()->company_name)->toBe('Synthetic Company');
})->with(['missing' => [null], 'invalid' => ['wrong'], 'array' => [[]]]);
