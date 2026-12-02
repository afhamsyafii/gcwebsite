<?php

use App\Models\Institution;
use App\Models\Partner;
use App\Models\Role;
use App\Models\User;
use App\Services\RbacAdministration;
use App\Services\Website\Administration;
use App\Services\Website\OrganisationLogoFiles;
use App\Services\Website\OrganisationLogoPaths;
use App\Services\Website\PublicImageUploads;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Process\Process;

dataset('organisation logo modules', [
    'institutions' => ['institutions', Institution::class, 'institution_name', 'institution_logos'],
    'partners' => ['partners', Partner::class, 'partner_name', 'partner_images'],
]);

beforeEach(function () {
    Storage::fake('public');
    $root = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]);
    $this->logoRoot = $root->fresh();
});

function organisationPng(): string
{
    return UploadedFile::fake()->image('fixture.png', 36, 18)->getContent();
}

function organisationDirectoryLink(string $target, string $link): void
{
    if (PHP_OS_FAMILY === 'Windows') {
        (new Process(['cmd.exe', '/d', '/c', 'mklink', '/J', str_replace('/', '\\', $link), str_replace('/', '\\', $target)]))->mustRun();

        return;
    }

    expect(symlink($target, $link))->toBeTrue();
}

function removeOrganisationDirectoryLink(string $link): void
{
    expect(PHP_OS_FAMILY === 'Windows' ? rmdir($link) : unlink($link))->toBeTrue();
}

it('requires a logo on creation and validates all permitted raster formats', function ($module, $model, $name, $folder) {
    $index = '/admin/'.$module;
    $this->actingAs($this->logoRoot)->postJson($index, [$name => 'Organisation'])->assertUnprocessable()->assertJsonValidationErrors('file_path');
    foreach (['jpg', 'jpeg', 'png', 'gif'] as $extension) {
        $this->post($index, [$name => 'Synthetic '.$extension, 'file_path' => UploadedFile::fake()->image('logo.'.$extension)])
            ->assertRedirect($index);
        $current = $model::where($name, 'Synthetic '.$extension)->sole();
        expect($current->file_path)->toMatch('~^'.$folder.'/[a-f0-9-]{36}\.'.$extension.'$~D');
        Storage::disk('public')->assertExists($current->file_path);
    }
    $this->postJson($index, [$name => str_repeat('a', 256), 'file_path' => UploadedFile::fake()->image('file.png')])
        ->assertUnprocessable()->assertJsonValidationErrors($name);
})->with('organisation logo modules');

it('rejects disallowed, mismatched, incomplete and oversized input on create and edit', function ($module, $model, $name, $folder) {
    $index = '/admin/'.$module;
    $record = $model::create([$name => 'Existing', 'file_path' => "$folder/previous.png"])->fresh();
    $this->actingAs($this->logoRoot);
    $image = organisationPng();
    $gif = UploadedFile::fake()->image('fixture.gif', 1, 1)->getContent();
    $canvas = 13 + ((ord($gif[10]) & 0x80) ? 3 * (1 << ((ord($gif[10]) & 7) + 1)) : 0);
    $frame = substr($gif, $canvas, -1);
    $frameLimit = substr($gif, 0, $canvas).str_repeat($frame, 65)."\x3b";
    foreach ([
        UploadedFile::fake()->createWithContent('sample.pdf', "%PDF-1.4\nSynthetic test file\n"),
        UploadedFile::fake()->create('sample.doc', 1, 'application/msword'),
        UploadedFile::fake()->create('sample.docx', 1, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        UploadedFile::fake()->create('sample.svg', 1, 'image/svg+xml'),
        UploadedFile::fake()->create('sample.exe', 1, 'application/octet-stream'),
        UploadedFile::fake()->create('sample.zip', 1, 'application/zip'),
        UploadedFile::fake()->createWithContent('sample.jpg', $image),
        UploadedFile::fake()->createWithContent('sample.png', substr($image, 0, -8)),
        UploadedFile::fake()->createWithContent('too-many-frames.gif', $frameLimit),
        UploadedFile::fake()->image('sample.png')->size(2049),
        UploadedFile::fake()->image('sample.png', 6001, 1),
        UploadedFile::fake()->image('sample.png', 4500, 4500),
    ] as $file) {
        $this->postJson($index, [$name => 'Synthetic', 'file_path' => $file])->assertUnprocessable()->assertJsonValidationErrors('file_path');
        $this->putJson("$index/{$record->id}", [$name => 'Synthetic', 'file_path' => $file, '_version' => Administration::version($record)])
            ->assertUnprocessable()->assertJsonValidationErrors('file_path');
    }
    expect($record->fresh()->file_path)->toBe("$folder/previous.png");
    expect(Storage::disk('public')->allFiles())->toBe([]);
})->with('organisation logo modules');

it('preserves original and shared bytes through edits, conflicts and deletes', function ($module, $model, $name, $folder) {
    $disk = Storage::disk('public');
    $path = "$folder/original.png";
    $disk->put($path, organisationPng());
    $record = $model::create([$name => 'Original', 'file_path' => $path])->fresh();
    $other = $model::create([$name => 'Shared', 'file_path' => $path])->fresh();
    $url = "/admin/$module/{$record->id}";
    $oldVersion = Administration::version($record);
    $this->actingAs($this->logoRoot)->put($url, [$name => 'Renamed', '_version' => $oldVersion])->assertRedirect("/admin/$module");
    expect($record->fresh()->file_path)->toBe($path);
    $this->put($url, [$name => 'Stale', '_version' => $oldVersion, 'file_path' => UploadedFile::fake()->image('logo.png')])->assertConflict();
    expect($disk->allFiles($folder))->toBe([$path]);
    $this->put($url, [$name => 'Replacement', '_version' => Administration::version($record->fresh()), 'file_path' => UploadedFile::fake()->image('logo.png')])
        ->assertRedirect("/admin/$module");
    $next = $record->fresh();
    expect($next->file_path)->not->toBe($path);
    app(PublicImageUploads::class)->discard([$next->file_path]);
    $disk->assertExists([$path, $next->file_path]);
    $this->delete($url, ['_version' => $oldVersion])->assertConflict();
    $this->delete($url, ['_version' => Administration::version($next)])->assertRedirect("/admin/$module");
    expect($record->fresh())->toBeNull();
    expect($other->fresh()->file_path)->toBe($path);
    $disk->assertExists([$path, $next->file_path]);
    $this->assertDatabaseHas('security_audit_logs', ['action' => str_replace('_name', '.deleted', $name), 'subject' => str_replace('_name', ':'.$record->id, $name)]);
})->with('organisation logo modules');

it('keeps original files when storage or a database mutation fails and removes unadopted output', function ($module, $model, $name, $folder) {
    $disk = Storage::disk('public');
    $path = "$folder/old.png";
    $disk->put($path, organisationPng());
    $record = $model::create([$name => 'Original', 'file_path' => $path])->fresh();
    $url = "/admin/$module/{$record->id}";
    $payload = [$name => 'Attempted replacement', '_version' => Administration::version($record), 'file_path' => UploadedFile::fake()->image('logo.png')];

    config(['filesystems.disks.public.driver' => 'unavailable']);
    $this->actingAs($this->logoRoot)->put($url, $payload)->assertServiceUnavailable();
    config(['filesystems.disks.public.driver' => 'local']);
    $disk->makeDirectory('another-folder');
    rename($disk->path($folder), $disk->path($folder.'-saved'));
    organisationDirectoryLink($disk->path('another-folder'), $disk->path($folder));
    try {
        $this->put($url, $payload)->assertServiceUnavailable();
        expect($disk->allFiles('another-folder'))->toBe([]);
    } finally {
        removeOrganisationDirectoryLink($disk->path($folder));
        rename($disk->path($folder.'-saved'), $disk->path($folder));
    }
    expect($disk->allFiles($folder))->toBe([$path]);

    DB::unprepared("CREATE TRIGGER reject_logo_update BEFORE UPDATE ON $module BEGIN SELECT RAISE(ABORT, 'Synthetic failure'); END");
    DB::unprepared("CREATE TRIGGER reject_logo_delete BEFORE DELETE ON $module BEGIN SELECT RAISE(ABORT, 'Synthetic failure'); END");
    try {
        $this->put($url, $payload)->assertServiceUnavailable();
        $this->delete($url, ['_version' => Administration::version($record)])->assertServiceUnavailable();
    } finally {
        DB::unprepared('DROP TRIGGER reject_logo_update');
        DB::unprepared('DROP TRIGGER reject_logo_delete');
    }
    expect($disk->allFiles($folder))->toBe([$path]);
    expect($record->fresh()->file_path)->toBe($path);
})->with('organisation logo modules');

it('enforces existing permissions and session epoch', function ($module, $model, $name, $folder) {
    $url = '/admin/'.$module;
    $payload = [$name => 'Synthetic', 'file_path' => UploadedFile::fake()->image('logo.png')];
    $this->post($url, $payload)->assertRedirect('/login');

    $viewer = User::factory()->create();
    app(RbacAdministration::class)->assign($this->logoRoot, $viewer, ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($viewer)->post($url, $payload)->assertForbidden();
    $this->actingAs($this->logoRoot)->withSession(['auth_version' => str_repeat('0', 64)])->post($url, $payload)->assertRedirect('/login');
    expect($model::count())->toBe(0);
    expect(Storage::disk('public')->allFiles($folder))->toBe([]);
})->with('organisation logo modules');

it('shows consistent accessible upload advice and versions on both administration routes', function ($module, $model, $name, $folder) {
    $record = $model::create([$name => 'Synthetic', 'file_path' => "$folder/example.png"])->fresh();
    foreach (["/admin/$module/create", "/admin/$module/{$record->id}/edit"] as $url) {
        $this->actingAs($this->logoRoot)->get($url)->assertOk()->assertSee('aria-describedby="file_path-help"', false)
            ->assertSee('accept=".jpg,.jpeg,.png,.gif"', false)->assertSee('Maximum 2 MB')->assertSee('Recommended 600 × 300 px')
            ->assertSee('Maximum 6,000 px per side and 20 megapixels');
    }
    $this->get("/admin/$module/{$record->id}/edit")->assertSee(Administration::version($record));
    $this->get("/admin/$module")->assertSee(Administration::version($record));
})->with('organisation logo modules');

it('serves only checked legacy logos through the original URLs and inventories without writing', function () {
    $disk = Storage::disk('public');
    $bytes = organisationPng();
    foreach (['institutions_files', 'institution_images'] as $folder) {
        $disk->put("$folder/checked.png", $bytes);
        $disk->put("$folder/historical.pdf", "%PDF-1.4\nSynthetic input\n");
        $disk->put("$folder/incorrect.png", 'Synthetic non-image file');
        $this->get("/storage/$folder/checked.png")->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Cache-Control', 'no-store, private')->assertContent($bytes);
        $this->head("/storage/$folder/checked.png")->assertOk()->assertHeader('Content-Length', (string) strlen($bytes));
        $this->get("/storage/$folder/historical.pdf")->assertNotFound();
        $this->get("/storage/$folder/incorrect.png")->assertNotFound();
    }

    $disk->put('unrelated/allowed.png', $bytes);
    // Windows may require extra privileges to create file symlinks. Directory
    // junctions are exercised unconditionally in the replacement and boundary tests.
    $symbolic = $disk->path('institutions_files/symbolic.png');
    if (PHP_OS_FAMILY !== 'Windows') {
        expect(symlink($disk->path('unrelated/allowed.png'), $symbolic))->toBeTrue();
    } elseif (@symlink($disk->path('unrelated/allowed.png'), $symbolic)) {
        expect(is_link($symbolic))->toBeTrue();
    }
    expect(link($disk->path('unrelated/allowed.png'), $disk->path('institution_images/shared-inode.png')))->toBeTrue();
    if (is_link($symbolic)) {
        $this->get('/storage/institutions_files/symbolic.png')->assertNotFound();
    }
    $this->get('/storage/institution_images/shared-inode.png')->assertNotFound();

    $paths = ['institutions_files/checked.png', 'institutions_files/historical.pdf', 'institution_images/incorrect.png',
        'institution_images/missing.png', 'institution_images/shared-inode.png'];
    foreach ($paths as $index => $path) {
        Institution::create(['institution_name' => 'Institution fixture '.$index, 'file_path' => $path]);
    }
    Partner::create(['partner_name' => 'Business fixture', 'file_path' => 'institutions_files/checked.png']);
    $this->get('/')->assertOk()->assertSee('Institution fixture 0')->assertDontSee('Institution fixture 1')->assertDontSee('Institution fixture 2');
    $this->get('/about-us')->assertOk()->assertSee('/storage/institutions_files/checked.png', false)
        ->assertDontSee('incorrect.png')->assertDontSee('historical.pdf');

    $before = Institution::pluck('file_path')->all();
    $this->artisan('institutions:inventory-logos')->expectsOutputToContain('verified-logo references=2')
        ->expectsOutputToContain('historical-document')->expectsOutputToContain('content-mismatch')->expectsOutputToContain('missing-file')
        ->expectsOutputToContain('unsafe-path')->assertSuccessful();
    $this->artisan('institutions:inventory-logos', ['--file' => 'institution_images/checked.png'])
        ->expectsOutputToContain(hash('sha256', $bytes))->assertSuccessful();
    expect(Institution::pluck('file_path')->all())->toBe($before);
    $disk->assertExists(['institutions_files/historical.pdf', 'unrelated/allowed.png']);
});

it('resolves native storage paths and preserves portable relative logo keys', function () {
    $disk = Storage::disk('public');
    $logical = 'institutions_files/Verified Logo.png';
    $image = organisationPng();
    $disk->put($logical, $image);
    $root = rtrim(realpath($disk->path('')), DIRECTORY_SEPARATOR);

    $configured = $root.DIRECTORY_SEPARATOR;
    if (PHP_OS_FAMILY === 'Windows') {
        $configured = strtolower(substr($root, 0, 1)).str_replace('\\', '/', substr($root, 1)).'/';
        $configured = str_replace('/disks/public/', '/DISKS/PUBLIC/', $configured);
    }
    Storage::set('public', Storage::build(['driver' => 'local', 'root' => $configured]));
    $resolved = OrganisationLogoPaths::absolute($logical);
    expect($resolved)->toBe($root.DIRECTORY_SEPARATOR.'institutions_files'.DIRECTORY_SEPARATOR.'Verified Logo.png');
    expect(file_get_contents($resolved))->toBe($image);
    expect(OrganisationLogoFiles::url($logical))->toEndWith('/storage/institutions_files/Verified%20Logo.png');
    $this->get('/storage/institutions_files/Verified%20Logo.png')->assertOk()->assertContent($image);
});

it('rejects traversal and canonical public/private overlap including missing directories and linked roots', function () {
    $disk = Storage::disk('public');
    $logical = 'institutions_files/checked.png';
    $disk->put($logical, organisationPng());
    $logos = app(OrganisationLogoFiles::class);
    $root = rtrim(realpath($disk->path('')), DIRECTORY_SEPARATOR);
    foreach (['../checked.png', 'institutions_files/../checked.png', 'institutions_files/./checked.png',
        'institutions_files//checked.png', 'institutions_files\\checked.png', '/checked.png', 'C:/checked.png'] as $unsafe) {
        expect($logos->inspect($unsafe)['status'])->toBe('unsafe-path');
    }
    if (PHP_OS_FAMILY === 'Windows') {
        foreach (['institutions_files/checked.png.', 'institutions_files/checked.png ', 'institutions_files/NUL.png'] as $unsafe) {
            expect($logos->inspect($unsafe)['status'])->toBe('unsafe-path');
        }
    }
    foreach ([$root, dirname($root), $root.DIRECTORY_SEPARATOR.'missing-private'] as $private) {
        if (PHP_OS_FAMILY === 'Windows') {
            $private = str_replace('\\', '/', strtoupper($private)).'/';
        }
        config(['filesystems.disks.fixture_private' => ['driver' => 'local', 'root' => $private]]);
        expect($logos->inspect($logical)['status'])->toBe('unsafe-path');
    }
    config(['filesystems.disks.fixture_private.root' => $root.'-adjacent']);
    expect($logos->inspect($logical)['status'])->toBe('verified-logo');

    $name = $root.'-alias-'.Str::uuid();
    organisationDirectoryLink($root, $name);
    try {
        if (PHP_OS_FAMILY === 'Windows') {
            $chained = $name.'-second';
            organisationDirectoryLink($name, $chained);
            try {
                config(['filesystems.disks.fixture_private.root' => $chained.DIRECTORY_SEPARATOR.'still-missing']);
                expect($logos->inspect($logical)['status'])->toBe('unsafe-path');
            } finally {
                removeOrganisationDirectoryLink($chained);
            }
        }
        config(['filesystems.disks.fixture_private.root' => $name.DIRECTORY_SEPARATOR.'still-missing']);
        expect($logos->inspect($logical)['status'])->toBe('unsafe-path');
        config(['filesystems.disks.fixture_private.root' => $root.'-adjacent']);
        Storage::set('public', Storage::build(['driver' => 'local', 'root' => $name]));
        expect($logos->inspect($logical)['status'])->toBe('unsafe-path');
    } finally {
        removeOrganisationDirectoryLink($name);
    }
});

it('checks nonzero named and open file identity and preserves exclusive creation', function () {
    $disk = Storage::disk('public');
    $id = Uuid::fromString('994048dd-192b-405a-80ba-54bd740be659');
    $original = 'institution_logos/'.$id.'.png';
    $another = 'institution_logos/another.png';
    $bytes = organisationPng();
    $disk->put($original, $bytes);
    $disk->put($another, $bytes);
    $logos = app(OrganisationLogoFiles::class);
    $path = OrganisationLogoPaths::absolute($original);
    $handle = fopen($path, 'rb');
    $otherHandle = fopen(OrganisationLogoPaths::absolute($another), 'rb');
    try {
        $identity = new ReflectionMethod($logos, 'assertInode');
        expect($identity->invoke($logos, $handle, $path))->toBe(strlen($bytes));
        expect(fn () => $identity->invoke($logos, $otherHandle, $path))->toThrow(RuntimeException::class, 'unsafe-path');
    } finally {
        fclose($handle);
        fclose($otherHandle);
    }

    Str::createUuidsUsing(fn () => $id);
    try {
        $this->actingAs($this->logoRoot)->post('/admin/institutions', [
            'institution_name' => 'Collision fixture',
            'file_path' => UploadedFile::fake()->image('logo.png', 1, 1),
        ])->assertServiceUnavailable();
    } finally {
        Str::createUuidsNormally();
    }
    expect($disk->get($original))->toBe($bytes);
    expect(Institution::count())->toBe(0);
});
